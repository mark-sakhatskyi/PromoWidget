<?php
declare(strict_types=1);

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\StoreManagerInterface;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\ActiveCampaign;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\ApiClient;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\Brevo;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\CampaignMonitor;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\GetResponse;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\Kit;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\Klaviyo;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\Mailchimp;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\MailerLite;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\Mailjet;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\Omnisend;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\ProviderRegistry;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\SignupRateLimiter;

require __DIR__ . '/fixtures/magento.php';

foreach (['CURLOPT_CONNECTTIMEOUT' => 78, 'CURLOPT_FOLLOWLOCATION' => 52, 'CURLOPT_CUSTOMREQUEST' => 10036] as $option => $value) {
    if (!defined($option)) {
        define($option, $value);
    }
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'MarkSakhatskyi\\PromoWidget\\';
    if (str_starts_with($class, $prefix)) {
        require dirname(__DIR__) . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

final class NewsletterConfig implements ScopeConfigInterface
{
    public function __construct(private readonly array $settings)
    {
    }

    public function getValue($path, $scopeType, $scopeCode = null)
    {
        same('store', $scopeType);
        return $this->settings[str_replace('promo_widget/newsletter/', '', $path)] ?? null;
    }
}

final class NewsletterEncryptor implements EncryptorInterface
{
    public function decrypt($value)
    {
        same(true, str_starts_with($value, 'encrypted:'));

        return substr($value, strlen('encrypted:'));
    }
}

function same(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new LogicException(
            'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

function withClient(array $settings, array $responses, callable $test): void
{
    $factory = new CurlFactory($responses);
    $config = new NewsletterConfig($settings);
    $encryptor = new NewsletterEncryptor();
    $api = new ApiClient($config, $encryptor, $factory, new Json());
    $test($api, $factory, $config, $encryptor);
    same(0, $factory->pendingResponses());
    foreach ($factory->requests as $request) {
        same(false, $request['followRedirects']);
    }
}

$email = 'reader+test@example.com';
$tests = [
    'registry selects a Store View provider and leaves Magento on its native route' => static function (): void {
        withClient(['provider' => 'kit'], [], static function ($api, $factory, $config): void {
            $kit = new Kit($api);
            same($kit, (new ProviderRegistry($config, ['kit' => $kit]))->selected());
            same(null, (new ProviderRegistry(new NewsletterConfig(['provider' => 'magento']), ['kit' => $kit]))->selected());
        });
    },
    'API 401, 429, and 500 fail without disclosing upstream payload' => static function (): void {
        foreach ([401, 429, 500] as $status) {
            withClient([], [[$status, ['detail' => 'private upstream details']]], static function ($api) use ($status): void {
                try {
                    $api->request('https://example.com', []);
                    throw new LogicException('Upstream failure was accepted.');
                } catch (RuntimeException $failure) {
                    same($status, $failure->getCode());
                    same(false, str_contains($failure->getMessage(), 'private upstream details'));
                }
            });
        }
    },
    'invalid credentials cannot inject an HTTP header' => static function (): void {
        withClient(['kit_api_key' => "encrypted:key\r\nX-Injected: value"], [], static function ($api): void {
            try {
                $api->apiKey('kit');
                throw new LogicException('Invalid API key was accepted.');
            } catch (RuntimeException $failure) {
                same('The newsletter API key is missing or invalid.', $failure->getMessage());
            }
        });
    },
    'Mailchimp keeps pending distinct from unsubscribed and submits a double opt-in upsert' => static function () use ($email): void {
        $settings = ['mailchimp_api_key' => 'encrypted:key-us1', 'mailchimp_audience_id' => 'list123'];
        withClient($settings, [[200, ['status' => 'pending']], [200]], static function ($api, $http, $config, $encryptor) use ($email): void {
            $mailchimp = new Mailchimp($config, $encryptor, $http, new Json());
            same(null, $mailchimp->getSubscriptionStatus($email));
            $mailchimp->subscribe($email);
            $call = $http->requests[1];
            same('PUT', $call['method']);
            same('https://us1.api.mailchimp.com/3.0/lists/list123/members/' . md5($email), $call['url']);
            same(['email_address' => $email, 'status_if_new' => 'pending'], $call['payload']);
        });
    },
    'Klaviyo posts subscriptions to the configured list and accepts a 202 without a body' => static function () use ($email): void {
        withClient(['klaviyo_api_key' => 'encrypted:key', 'klaviyo_list_id' => 'L42'], [[200, ['data' => []]], [202]], static function ($api, $http) use ($email): void {
            (new Klaviyo($api))->subscribe($email);
            $data = $http->requests[1]['payload']['data'];
            same('L42', $data['relationships']['list']['data']['id']);
            same($email, $data['attributes']['profiles']['data'][0]['attributes']['email']);
            same('application/vnd.api+json', $http->requests[1]['headers']['Content-Type']);
        });
    },
    'Klaviyo refuses to clear a marketing suppression' => static function () use ($email): void {
        $profile = ['attributes' => ['subscriptions' => ['email' => ['marketing' => ['suppression' => [['reason' => 'SPAM_REPORT']]]]]]];
        withClient(['klaviyo_api_key' => 'encrypted:key', 'klaviyo_list_id' => 'L42'], [[200, ['data' => [$profile]]]], static function ($api, $http) use ($email): void {
            try {
                (new Klaviyo($api))->subscribe($email);
                throw new LogicException('Suppressed profile was accepted.');
            } catch (RuntimeException $failure) {
                same('GET', $http->requests[0]['method']);
            }
        });
    },
    'Brevo sends list, template and Store View confirmation URL' => static function () use ($email): void {
        $settings = ['brevo_api_key' => 'encrypted:key', 'brevo_list_id' => '42', 'brevo_template_id' => '7'];
        $stores = new class implements StoreManagerInterface {
            public function getStore($storeId = null)
            {
                return new class {
                    public function getBaseUrl(): string
                    {
                        return 'https://store.example/';
                    }
                };
            }
        };
        withClient($settings, [[404], [201]], static function ($api, $http) use ($stores, $email): void {
            (new Brevo($api, $stores))->subscribe($email);
            same('https://api.brevo.com/v3/contacts/' . rawurlencode($email), $http->requests[0]['url']);
            same([
                'email' => $email, 'includeListIds' => [42], 'templateId' => 7, 'redirectionUrl' => 'https://store.example/',
            ], $http->requests[1]['payload']);
        });
    },
    'MailerLite keeps unconfirmed subscribers unknown and sends group membership' => static function () use ($email): void {
        withClient(['mailerlite_api_key' => 'encrypted:key', 'mailerlite_group_id' => '42'], [[200, ['data' => ['status' => 'unconfirmed']]], [201]], static function ($api, $http) use ($email): void {
            $provider = new MailerLite($api);
            same(null, $provider->getSubscriptionStatus($email));
            $provider->subscribe($email);
            same(['email' => $email, 'groups' => ['42']], $http->requests[1]['payload']);
        });
    },
    'ActiveCampaign adds the synced contact to the selected list' => static function () use ($email): void {
        $settings = ['activecampaign_api_key' => 'encrypted:key', 'activecampaign_host' => 'example.api-us1.com', 'activecampaign_list_id' => '42'];
        withClient($settings, [[201, ['contact' => ['id' => '7']]], [200, ['contacts' => []]], [200, ['contacts' => []]], [201]], static function ($api, $http) use ($email): void {
            (new ActiveCampaign($api))->subscribe($email);
            same('https://example.api-us1.com/api/3/contactLists', $http->requests[3]['url']);
            same(['contactList' => ['list' => 42, 'contact' => 7, 'status' => 1]], $http->requests[3]['payload']);
        });
    },
    'ActiveCampaign rejects an API hostname outside the provider domain' => static function () use ($email): void {
        withClient(['activecampaign_host' => 'example.api-us1.com.invalid', 'activecampaign_list_id' => '42'], [], static function ($api) use ($email): void {
            try {
                (new ActiveCampaign($api))->getSubscriptionStatus($email);
                throw new LogicException('Invalid hostname was accepted.');
            } catch (RuntimeException $failure) {
                same('A newsletter integration identifier is missing or invalid.', $failure->getMessage());
            }
        });
    },
    'GetResponse sends the list token and accepts asynchronous creation' => static function () use ($email): void {
        withClient(['getresponse_api_key' => 'encrypted:key', 'getresponse_campaign_id' => 'AB12'], [[200, []], [200, []], [202]], static function ($api, $http) use ($email): void {
            (new GetResponse($api))->subscribe($email);
            same(['email' => $email, 'campaign' => ['campaignId' => 'AB12']], $http->requests[2]['payload']);
        });
    },
    'Omnisend modifies the matching email channel on an existing contact' => static function () use ($email): void {
        $contact = ['contactID' => '42', 'identifiers' => [['type' => 'email', 'id' => $email, 'channels' => ['email' => ['status' => 'nonSubscribed']]]]];
        withClient(['omnisend_api_key' => 'encrypted:key'], [[200, ['contacts' => [$contact]]], [204]], static function ($api, $http) use ($email): void {
            (new Omnisend($api))->subscribe($email);
            same('PATCH', $http->requests[1]['method']);
            same('https://api.omnisend.com/api/contacts/42', $http->requests[1]['url']);
            same('subscribed', $http->requests[1]['payload']['identifiers'][0]['channels']['email']['status']);
        });
    },
    'Kit sends only email and active state and distinguishes pending from active' => static function () use ($email): void {
        withClient(['kit_api_key' => 'encrypted:key'], [[200, ['subscribers' => [['state' => 'inactive']]]], [201]], static function ($api, $http) use ($email): void {
            $kit = new Kit($api);
            same(null, $kit->getSubscriptionStatus($email));
            $kit->subscribe($email);
            same(['email_address' => $email, 'state' => 'active'], $http->requests[1]['payload']);
        });
    },
    'Mailjet submits signup without overriding opt-outs' => static function () use ($email): void {
        $settings = ['mailjet_api_key' => 'encrypted:secret', 'mailjet_public_key' => 'public', 'mailjet_list_id' => '42'];
        withClient($settings, [[201, ['Data' => [['JobID' => 1]]]]], static function ($api, $http) use ($email): void {
            (new Mailjet($api))->subscribe($email);
            same('Basic ' . base64_encode('public:secret'), $http->requests[0]['headers']['Authorization']);
            same(['Action' => 'addnoforce', 'Contacts' => [['Email' => $email]]], $http->requests[0]['payload']);
        });
    },
    'Campaign Monitor distinguishes missing subscriber and preserves existing opt-outs' => static function () use ($email): void {
        $settings = ['campaignmonitor_api_key' => 'encrypted:key', 'campaignmonitor_list_id' => 'list42'];
        withClient($settings, [[200, ['State' => 'Unsubscribed']], [400, ['Code' => 203]], [201, $email]], static function ($api, $http) use ($email): void {
            $provider = new CampaignMonitor($api);
            $provider->subscribe($email);
            $provider->subscribe($email);
            same(['GET', 'GET', 'POST'], array_column($http->requests, 'method'));
            same(false, $http->requests[2]['payload']['Resubscribe']);
        });
    },
    'rate limit counts case-insensitive email and IP attempts across separate instances' => static function (): void {
        $cache = new class implements CacheInterface {
            private array $records = [];

            public function load($identifier)
            {
                return $this->records[$identifier] ?? false;
            }

            public function save($data, $identifier, $tags = [], $lifeTime = null): bool
            {
                same(true, $lifeTime > 0 && $lifeTime <= 900);
                $this->records[$identifier] = $data;

                return true;
            }
        };
        $locks = new class implements LockManagerInterface {
            public bool $available = true;
            private ?string $held = null;

            public function lock(string $name, int $timeout = -1): bool
            {
                same(null, $this->held);
                if (!$this->available) {
                    return false;
                }
                $this->held = $name;

                return true;
            }

            public function unlock(string $name): bool
            {
                same($this->held, $name);
                $this->held = null;

                return true;
            }
        };
        $address = new RemoteAddress('192.0.2.1');
        for ($i = 0; $i < 3; $i++) {
            same(true, (new SignupRateLimiter($cache, $locks, $address))->allow('Person@example.com'));
        }
        $address->address = '192.0.2.2';
        $limiter = new SignupRateLimiter($cache, $locks, $address);
        same(false, $limiter->allow('person@example.com'));
        for ($i = 0; $i < 9; $i++) {
            same(true, $limiter->allow("person$i@example.com"));
        }
        same(false, $limiter->allow('another@example.com'));

        $address->address = '192.0.2.3';
        $locks->available = false;
        same(false, $limiter->allow('another@example.com'));
    },
    'Klaviyo filters subscription status by configured list and consent' => static function () use ($email): void {
        $settings = ['klaviyo_api_key' => 'encrypted:key', 'klaviyo_list_id' => 'L42'];
        $profile = ['attributes' => ['subscriptions' => ['email' => ['marketing' => [
            'consent' => 'SUBSCRIBED', 'can_receive_email_marketing' => true,
        ]]]]];
        withClient($settings, [[200, ['data' => []]], [200, ['data' => [$profile]]]], static function ($api, $http) use ($email): void {
            $provider = new Klaviyo($api);
            same('unsubscribed', $provider->getSubscriptionStatus($email));
            same('subscribed', $provider->getSubscriptionStatus($email));
            same('/api/lists/L42/profiles/', parse_url($http->requests[0]['url'], PHP_URL_PATH));
            parse_str(parse_url($http->requests[0]['url'], PHP_URL_QUERY), $query);
            same('equals(email,"' . $email . '")', $query['filter']);
        });
    },
    'MailerLite only counts active members of the configured group' => static function () use ($email): void {
        $settings = ['mailerlite_api_key' => 'encrypted:key', 'mailerlite_group_id' => '42'];
        $responses = [
            [200, ['data' => ['status' => 'active', 'groups' => [['id' => '71']]]]],
            [200, ['data' => ['status' => 'active', 'groups' => [['id' => '42']]]]],
            [200, ['data' => ['status' => 'active']]],
        ];
        withClient($settings, $responses, static function ($api) use ($email): void {
            $provider = new MailerLite($api);
            same('unsubscribed', $provider->getSubscriptionStatus($email));
            same('subscribed', $provider->getSubscriptionStatus($email));
            same(null, $provider->getSubscriptionStatus($email));
        });
    },
    'GetResponse distinguishes absent, unconfirmed and subscribed contacts' => static function () use ($email): void {
        $settings = ['getresponse_api_key' => 'encrypted:key', 'getresponse_campaign_id' => 'AB12'];
        $contact = ['email' => $email];
        $responses = [[200, []], [200, []], [200, []], [200, [$contact]], [200, [$contact]]];
        withClient($settings, $responses, static function ($api, $http) use ($email): void {
            $provider = new GetResponse($api);
            same('unsubscribed', $provider->getSubscriptionStatus($email));
            same(null, $provider->getSubscriptionStatus($email));
            same('subscribed', $provider->getSubscriptionStatus($email));
            $payload = $http->requests[1]['payload'];
            same(['unconfirmed'], $payload['subscribersType']);
            same(['AB12'], $payload['section'][0]['campaignIdsList']);
            same('is', $payload['section'][0]['conditions'][0]['operator']);
            same($email, $payload['section'][0]['conditions'][0]['value']);
        });
    },
    'GetResponse rejects an empty API body in place of a contact list' => static function () use ($email): void {
        $settings = ['getresponse_api_key' => 'encrypted:key', 'getresponse_campaign_id' => 'AB12'];
        withClient($settings, [[200, []], [200]], static function ($api) use ($email): void {
            try {
                (new GetResponse($api))->getSubscriptionStatus($email);
                throw new LogicException('An empty API response was accepted as a contact list.');
            } catch (RuntimeException $failure) {
                same('The newsletter provider returned an unexpected response.', $failure->getMessage());
            }
        });
    },
];

$failures = 0;
foreach ($tests as $label => $test) {
    try {
        $test();
        echo "PASS $label\n";
    } catch (Throwable $failure) {
        ++$failures;
        echo "FAIL $label\n", $failure->getMessage(), "\n";
    }
}

printf("%d tests, %d failures\n", count($tests), $failures);
exit($failures === 0 ? 0 : 1);
