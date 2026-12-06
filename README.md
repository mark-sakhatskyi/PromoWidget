# Promo Widget for Hyvä

Promo Widget adds a floating launcher and a promotional panel to Hyvä storefronts. Configure the offer, optional linked image, call to action, and newsletter signup separately per store view.

## Compatibility

This is the PHP 7.4 legacy branch. It targets Magento Open Source / Adobe Commerce 2.4.3-p2 with PHP 7.4 and Hyvä Theme Module 1.1.13 or a compatible 1.1.x release.

| Component | Supported version |
| --- | --- |
| PHP | 7.4 |
| Magento | 2.4.3-p2 (2.4.3 patch line) |
| Hyvä Theme Module | 1.1.13 (1.1.x) |

Magento 2.4.4 and newer require PHP 8.1 or later and are not supported by this branch. Use the `main` branch for the current PHP 8.1+ / Magento 2.4.4+ line. This legacy branch is pinned to the Magento 2.4.3 dependency line and does not receive features added to `main` automatically.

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

## Configure

In the Magento Admin, open **Stores → Configuration → General → Promo Widget**. Select a store view if needed, then enable the widget.

- **Display** controls page types, the launcher label, panel accent and button color. Enter the button color as `#RRGGBB`. Set an automatic opening delay and a repeat interval in minutes. New installations default to 15 minutes between automatic opens. Enter zero for once per tab session. Existing saved day intervals are honored until a minute interval is set.
- **Welcome and Offer** controls the panel heading, bestsellers card, image and text below it. Set the call-to-action URL to a product or a bestsellers category. The image and button both use this link.
- **Newsletter** controls whether to show the form and the copy next to it. The Magento newsletter feature also needs to be enabled in **Stores → Configuration → Customers → Newsletter**.

The signup posts to Magento's native newsletter controller. Subscriber records, guest restrictions, confirmation emails and feedback after the redirect follow the store's Magento settings. The form uses the Hyvä newsletter reCAPTCHA integration when configured. The newsletter is rendered as a child block so a theme can override its template or supply a different integration later.

The widget is disabled by default. Once enabled, it shows a manual launcher on the home page, CMS pages, category pages and product pages by default.

The widget JavaScript loads on the Hyvä `init-external-scripts` event. Browsers can also load it on the first storefront interaction or launcher click when the theme does not dispatch that event. The auto-open delay starts after the widget script initializes.
