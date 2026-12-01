# Promo Widget for Hyvä

Promo Widget adds a floating launcher and a promotional panel to Hyvä storefronts. Configure the offer, optional image, call to action, coupon text, and newsletter signup separately per store view.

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

## Configure

In the Magento Admin, open **Stores → Configuration → General → Promo Widget**. Select a store view if needed, then enable the widget.

- **Display** controls page types, the launcher label, accent color and optional automatic opening. The interval is per store view and browser. Use zero days to open automatically once per tab session.
- **Welcome and Offer** controls the panel heading, offer text, image, coupon and link. Create the coupon in Magento Cart Price Rules before adding its code here.
- **Newsletter** controls whether to show the form and the copy next to it. The Magento newsletter feature also needs to be enabled in **Stores → Configuration → Customers → Newsletter**.

The signup posts to Magento's native newsletter controller. Subscriber records, guest restrictions, confirmation emails and feedback after the redirect follow the store's Magento settings. The form uses the Hyvä newsletter reCAPTCHA integration when configured. The newsletter is rendered as a child block so a theme can override its template or supply a different integration later.

The widget is disabled by default. Once enabled, it shows a manual launcher on the home page, CMS pages, category pages and product pages by default.
