# Promo Widget for Hyvä

Promo Widget adds a floating launcher and a promotional panel to Hyvä storefronts. Configure the offer, optional linked image, call to action, and newsletter signup separately per store view.

## PHP 7.4 compatibility

The `feature/php-7.4-legacy` branch targets existing Magento Open Source and Adobe Commerce 2.4.3 installations running PHP 7.4. It includes the floating launcher, optional promo image and button, and the native Magento newsletter form.

| Component | Target |
| --- | --- |
| PHP | 7.4.x |
| Magento | 2.4.3, using 2.4.3-p2 as the reference |
| Hyvä Theme Module | 1.2.3 or later in the 1.2 series |
| Storefront | An existing Hyvä theme compatible with the installed Theme Module |

The Magento 2.4.3-p2 source uses Framework 103.0.x, Config 101.2.x, Newsletter 100.4.x, and Store 101.1.x. Hyvä Theme Module 1.2.3 provides the reCAPTCHA methods used by the newsletter template. For PHP 8.1 and later, use `main` and check the platform requirements in its README.

[Magento 2.4.3-p2 source](https://github.com/magento/magento2/tree/2.4.3-p2) · [Hyvä 1.2.3 release notes](https://docs.hyva.io/hyva-themes/upgrading/upgrading-to-1-2-3.html)

## Install with Composer

Run these commands from the Magento project root, with PHP 7.4 and the compatible Hyvä packages already installed. If the VCS repository is already configured, skip the first command.

```bash
composer config repositories.promo-widget vcs https://github.com/mark-sakhatskyi/PromoWidget.git
composer require mark-sakhatskyi/promo-widget:dev-feature/php-7.4-legacy
bin/magento module:enable MarkSakhatskyi_PromoWidget
bin/magento setup:upgrade
bin/magento cache:clean
```

In production mode, run your regular DI compilation and static-content deployment for the storefront locales. The widget ships its own CSS and JavaScript, so it requires no Tailwind rebuild.

## Update an existing installation

Use `composer require` as shown above to switch an existing project to this branch. If the project already requires this branch, update it with:

```bash
composer update mark-sakhatskyi/promo-widget
bin/magento cache:clean
```

In production mode, rebuild DI and deploy updated static assets as part of the normal deployment.

## Configure

In the Magento Admin, open **Stores → Configuration → General → Promo Widget**. Select a store view if needed, then enable the widget.

- **Display** controls page types, the launcher label, panel accent and button color. Enter the button color as `#RRGGBB`. Set an automatic opening delay and a repeat interval in minutes. New installations default to 15 minutes between automatic opens. Enter zero for once per tab session. Existing saved day intervals are honored until a minute interval is set.
- **Welcome and Offer** controls the panel heading, bestsellers card, image and text below it. Set the call-to-action URL to a product or a bestsellers category. The image and button both use this link. Use a 700 × 384 px image and keep the subject near the centre so it stays visible when cropped.
- **Newsletter** controls whether to show the form and the copy next to it. The Magento newsletter feature also needs to be enabled in **Stores → Configuration → Customers → Newsletter**.

The signup posts to Magento's native newsletter controller. Subscriber records, guest restrictions, confirmation emails and feedback after the redirect follow the store's Magento settings. The form uses the Hyvä newsletter reCAPTCHA integration when configured. The newsletter is rendered as a child block so a theme can override its template or supply a different integration later.

The widget is disabled by default. Once enabled, it shows a manual launcher on the home page, CMS pages, category pages and product pages by default.

The widget JavaScript loads on the Hyvä `init-external-scripts` event. Browsers can also load it on the first storefront interaction or launcher click when the theme does not dispatch that event. The auto-open delay starts after the widget script initializes.

## Verification

PHP 7.4.33 parsed all 10 PHP files and templates. JavaScript syntax and XML parsing also passed. The dependency ranges and template APIs were checked against Magento 2.4.3-p2 and Hyvä Theme Module 1.2.3. A full Magento installation, DI compilation, and browser submission with reCAPTCHA still need to be verified on the target storefront.

On staging, enable the widget for a store view and check the launcher, offer image and link, and automatic opening. Submit the newsletter form and check the redirect, the Magento subscriber record, and reCAPTCHA if it is enabled for newsletter signup. If the page also has a footer signup form, check both forms.
