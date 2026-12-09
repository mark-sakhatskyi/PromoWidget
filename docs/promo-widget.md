# Promo Widget for Magento

Promo Widget adds a floating button and a popup with a promotion, an optional linked image, and a newsletter signup form. This branch is `feature/newsletter-providers`.

## 1. Set up the widget

In Magento Admin, go to **Marketing → Communications → Promo Widget**. The same page is available under **Stores → Configuration → Marketing → Promo Widget**. Use **Scope** to set up the offer for the intended store view and enable the widget.

| Section | What you can control |
| --- | --- |
| Display | Eligible page types, launcher label, accent, shared header and button colour, automatic opening and repeat interval |
| Welcome and Offer | Popup heading, offer text, image and alt text, call to action and link |
| Newsletter | Form visibility, heading and description, and signup provider |
| Alternate Popup | A second offer with rules for login status, completed orders and newsletter subscription |

## 2. Publish an offer

1. In **Display**, select where the widget should appear.
2. In **Welcome and Offer**, set the heading and offer text. For an image, start with **700 × 384 px** and keep important details near the centre.
3. Add an offer link if needed. The image and button can both open that link.
4. Save the configuration and open an eligible storefront page.

## 3. Choose when it opens

Visitors can always open the popup with the floating button on eligible pages. To open it automatically, set **Open Automatically** to **Yes** and leave the delay at **5 seconds** or enter another value. The visitor can stay on the page without moving the mouse or clicking.

**Minutes Between Automatic Opens** defaults to **15** on new installations. Set it to `0` for one automatic opening per browser tab session. A manual opening also counts towards this interval. To see the first automatic opening again while testing, use a fresh private session.

## 4. Collect newsletter signups

The widget uses the Magento newsletter form by default. Enable newsletter subscriptions in Magento and turn on **Show Newsletter Form** for the intended store view. This branch also connects to Mailchimp, Klaviyo, Brevo, MailerLite, ActiveCampaign, GetResponse, Omnisend, Mailjet, Campaign Monitor and Kit. See the [README](../README.md) for credentials and confirmation behaviour.

## 5. Show a second offer

Enable **Alternate Popup** and set the audience conditions. For example, combine **Signed-in customers only**, **Has a completed order**, and **Customers without a subscription**. All the selected conditions must match. Orders are checked on the current Magento website. Visitors who do not qualify see the standard offer.

## Compatibility and installation

This branch uses PHP 8.1+ and Hyvä. Check the Magento and theme versions in the installation instructions. See the [README](../README.md) for setup.
