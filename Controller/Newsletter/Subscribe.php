<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Controller\Newsletter;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Validator\EmailAddress;
use Magento\Store\Model\ScopeInterface;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\ProviderRegistry;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\SignupRateLimiter;
use Psr\Log\LoggerInterface;

class Subscribe extends Action implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly EmailAddress $emailValidator,
        private readonly ScopeConfigInterface $config,
        private readonly ProviderRegistry $providers,
        private readonly SignupRateLimiter $rateLimiter,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $result = $this->resultRedirectFactory->create()->setUrl($this->_redirect->getRedirectUrl());
        $request = $this->getRequest();
        $provider = $this->providers->selected();

        if (!$this->formKeyValidator->validate($request)
            || !$this->config->isSetFlag('promo_widget/general/enabled', ScopeInterface::SCOPE_STORE)
            || !$this->config->isSetFlag('promo_widget/newsletter/enabled', ScopeInterface::SCOPE_STORE)
            || $provider === null
        ) {
            $this->messageManager->addErrorMessage(__('Newsletter signup is unavailable.'));

            return $result;
        }

        $email = $request->getPost('email');
        if (!is_string($email) || strlen(trim($email)) > 254 || !$this->emailValidator->isValid(trim($email))) {
            $this->messageManager->addErrorMessage(__('Please enter a valid email address.'));

            return $result;
        }

        $email = trim($email);
        try {
            if (!$this->rateLimiter->allow($email)) {
                $this->messageManager->addErrorMessage(__('Too many signup attempts. Please try again later.'));

                return $result;
            }

            $provider->subscribe($email);
            $this->messageManager->addSuccessMessage(
                __('We received your signup request. If confirmation is required, check your inbox.')
            );
        } catch (\Exception $exception) {
            $this->logger->warning('PromoWidget external newsletter subscription failed.', [
                'exception_type' => get_class($exception),
                'code' => $exception->getCode(),
            ]);
            $this->messageManager->addErrorMessage(__('Unable to process your subscription. Please try again later.'));
        }

        return $result;
    }
}
