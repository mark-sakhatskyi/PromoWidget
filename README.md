# Promo Widget for Hyvä

Promo Widget adds a floating launcher and a promotional panel to Hyvä storefronts. Configure the offer, optional linked image, call to action, and newsletter signup separately per store view.

## Compatibility

Promo Widget requires PHP 8.1 or later within the PHP 8 series and Hyvä Theme Module 1.2.3 or later within the 1.x series. Your PHP version must also be supported by your Magento release and the Hyvä version installed in your store.

| Magento release line | PHP versions listed by Adobe |
| --- | --- |
| 2.4.4 and 2.4.5 | 8.1 |
| 2.4.6 | 8.1, 8.2 |
| 2.4.7 | 8.2, 8.3 |
| 2.4.8 | 8.3, 8.4 |
| 2.4.9 | 8.5 |

This table describes the platform requirements. Promo Widget has yet to be verified on all of these combinations. Check the requirements for your exact Magento patch release and Hyvä version before installing. PHP 7.4 and 8.0 are outside the package requirements.

[Adobe Commerce system requirements](https://experienceleague.adobe.com/en/docs/commerce-operations/installation-guide/system-requirements) · [Hyvä Theme system requirements](https://docs.hyva.io/hyva-themes/getting-started/)

## Install with Composer

Run these commands from an existing Magento 2.4 project with Hyvä installed:

```bash
composer config repositories.promo-widget vcs https://github.com/mark-sakhatskyi/PromoWidget.git
composer require mark-sakhatskyi/promo-widget:dev-main
bin/magento module:enable MarkSakhatskyi_PromoWidget
bin/magento setup:upgrade
bin/magento cache:clean
```

In production mode, run your regular DI compilation and static-content deployment for the storefront locales. The widget ships its own CSS and JavaScript, so it requires no Tailwind rebuild.

### Test the newsletter provider branch on staging

The external newsletter providers are available on `feature/newsletter-providers`, not `main`. From the root of a staging Magento project with Hyvä installed, add the VCS repository if it is not already configured:

```bash
composer config repositories.promo-widget vcs https://github.com/mark-sakhatskyi/PromoWidget.git
```

Then install the feature branch or switch an existing installation to it:

```bash
composer require 'mark-sakhatskyi/promo-widget:dev-feature/newsletter-providers'
bin/magento module:enable MarkSakhatskyi_PromoWidget
bin/magento setup:upgrade
bin/magento cache:clean
```

On production-mode staging, also run your usual DI compilation and static-content deployment. In **Marketing → Communications → Promo Widget → Newsletter**, verify that **Subscription Provider** lists the external providers for the intended store view. Use test credentials and an email address you control to verify signup.

## Update an existing installation

```bash
composer update mark-sakhatskyi/promo-widget
bin/magento cache:clean
```

In production mode, rebuild DI and deploy updated static assets as part of the normal deployment.

[Promo Widget presentation](docs/promo-widget.md)

## Configure

In the Magento Admin, open **Marketing → Communications → Promo Widget**. Select a store view if needed, then enable the widget.

- **Display** controls page types, the launcher label, panel accent and a shared header and button color. Enter the custom color as `#RRGGBB`. Set an automatic opening delay and a repeat interval in minutes. New installations default to 15 minutes between automatic opens. Enter zero for once per tab session. Existing saved day intervals are honored until a minute interval is set.
- **Welcome and Offer** controls the panel heading, bestsellers card, image and text below it. Set the call-to-action URL to a product or a bestsellers category. The image and button both use this link.
- **Newsletter** controls whether to show the form and the copy next to it. The Magento newsletter feature also needs to be enabled in **Stores → Configuration → Customers → Newsletter**.

With **Magento Newsletter** selected, signup posts to Magento's native newsletter controller. Subscriber records, guest restrictions, confirmation emails and feedback after the redirect follow the store's Magento settings. The form uses the Hyvä newsletter reCAPTCHA integration when configured. The newsletter is rendered as a child block so a theme can override its template or supply a different integration later.

### Alternate popup

Enable **Alternate Popup** for a store view to define a second offer with its own heading, title, text, image and button. Set the **Visitor Type**, **Purchase History** and **Subscription Status** rules. All selected conditions must match. Purchase history covers completed orders on the current website. Order and subscription rules that require customer information apply to signed-in customers.

The default offer is used when the alternate rules do not match or audience resolution fails. **Hide Signup Form for Confirmed Subscribers** is a separate newsletter setting and applies to both offers. The widget uses Magento Newsletter or the configured Mailchimp audience to check subscription status. Pending confirmations do not qualify as unsubscribed.

Audience selection uses an uncached, same-origin request on pages where the widget is active. The response contains only display flags. Offer copy is storefront content, so use it for public marketing copy and keep private coupon codes in the confirmation or welcome email.

### External newsletter providers

Under **Newsletter → Subscription Provider**, select the service and enter its credentials for the current Store View. With an external provider selected, the popup sends the signup directly to that service. Magento newsletter forms elsewhere in the storefront keep their native behavior.

| Provider | Setup | Confirmation and audience checks |
| --- | --- | --- |
| Mailchimp | API Key and Audience ID | New contacts use double opt-in. Checks are scoped to the audience. |
| Klaviyo | Private API key with `lists:read`, `lists:write`, `profiles:read`, `profiles:write` and `subscriptions:write`, plus List ID | Confirmation follows list settings. The lookup checks email marketing consent in the configured list. |
| Brevo | API key, List ID and a double opt-in template ID | The template needs the DOI link. Confirmed contacts are checked against the list. |
| MailerLite | API key and Group ID | Enable double opt-in for API signups in MailerLite if required. The lookup checks active membership in the configured group. |
| ActiveCampaign | API key, API hostname and List ID | Direct API signup to the selected list. This does not use an ActiveCampaign form's confirmation workflow. |
| GetResponse | API key and List Token | Confirmation follows the list's API subscription settings. Pending confirmation and missing contacts are checked separately. Standard GetResponse accounts are supported. |
| Omnisend | API key with contact read and write access | Direct email-channel signup. The lookup uses the account email-channel status. |
| Mailjet | Public API key, secret API key and List ID | Direct list signup. Existing opt-outs are preserved. |
| Campaign Monitor | API key and List ID | Confirmation follows list settings. Existing opt-outs are preserved. |
| Kit (ConvertKit) | v4 API key | Direct account-level signup. This does not use a Kit form or its incentive email. |

External signups are limited to 10 attempts per IP and 3 per email in each 15-minute window. On multi-node installations, use a shared Magento cache and lock backend so the counters are shared across nodes.

Test each configured service with an address you control before enabling the widget on a storefront. Check confirmation delivery when enabled, active status after confirmation, and that the contact appears at the intended destination. If a provider reports an unknown or pending status, the alternate popup rules do not treat it as an unsubscribed contact.

Services that already sync native Magento Newsletter subscriptions can use **Magento Newsletter** mode. A separate Magento module can register additional adapters implementing `Model\\Newsletter\\ProviderInterface` in `ProviderRegistry` and supply the corresponding admin options.

#### Mailchimp signup

In **Newsletter**, select **Mailchimp** under **Subscription Provider** and enter the **Mailchimp API Key** and **Mailchimp Audience ID** for the store view. Choose an audience that accepts email-only signup. The widget sends new contacts to Mailchimp with double opt-in and preserves the status of existing contacts. Mailchimp handles confirmation and subscriber records for this form. Magento's native newsletter forms still use Magento.

The API key is encrypted in Magento configuration and only used on the server. To verify setup, submit a fresh address on the storefront, confirm the message from Mailchimp, and check that the contact is subscribed in the configured audience.

The widget is disabled by default. Once enabled, it shows a manual launcher on the home page, CMS pages, category pages and product pages by default.

When **Open Automatically** is enabled, the delay starts as the widget renders. The default is 5 seconds. A recent opening can suppress the next automatic opening according to the repeat interval.

## Provider tests

Run the standalone newsletter adapter tests with PHP 8.1 or later:

```bash
php tests/newsletter-providers.php
```

The tests use in-memory HTTP responses and test credentials. They cover all ten external adapters and can run without a Magento installation. Validate real API credentials and end-to-end storefront signup separately on a Magento staging instance.

## Widget tests

Run the storefront regression tests with Node.js 18 or later:

```bash
node --test tests/widget.test.cjs
```
