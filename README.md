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

### Mailchimp signup

In **Newsletter**, select **Mailchimp** under **Subscription Provider** and enter the **Mailchimp API Key** and **Mailchimp Audience ID** for the store view. Choose an audience that accepts email-only signup. The widget sends new contacts to Mailchimp with double opt-in and preserves the status of existing contacts. Mailchimp handles confirmation and subscriber records for this form. Magento's native newsletter forms still use Magento.

The API key is encrypted in Magento configuration and only used on the server. To verify setup, submit a fresh address on the storefront, confirm the message from Mailchimp, and check that the contact is subscribed in the configured audience.

The widget is disabled by default. Once enabled, it shows a manual launcher on the home page, CMS pages, category pages and product pages by default.

When **Open Automatically** is enabled, the delay starts as the widget renders. The default is 5 seconds. A recent opening can suppress the next automatic opening according to the repeat interval.

## Widget tests

Run the storefront regression tests with Node.js 18 or later:

```bash
node --test tests/widget.test.cjs
```
