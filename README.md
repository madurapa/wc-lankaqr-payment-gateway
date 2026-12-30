# Payment Gateway for LANKAQR on WooCommerce

<!-- only:wp -->
Contributors: maduka
Tags: lankaqr, woocommerce, payment, srilanka, lk
Requires at least: 4.4
Tested up to: 7.2
Stable tag: 1.2.16
Requires PHP: 8.2
License: GPLv3 or later
License URI: http://www.gnu.org/licenses/gpl-3.0.html
<!-- /only:wp -->

LANKAQR Payment Gateway for WooCommerce - accept QR code based payments.

## Description

**Payment Gateway for LANKAQR on WooCommerce** allows you to accept payments via any QR code base mobile apps to save payment gateway charges in Sri Lanka.

LANKAQR is a project initiative from the Central Bank of Sri Lanka to ensure all QR codes and QR based transactions in Sri Lanka are standardized and interoperable.

When this plugin is installed, a customer will see LANKAQR as a payment option. Customers can choose an app to scan the QR code and pay the required amount.

Like **Payment Gateway for LANKAQR on WooCommerce** plugin? Consider leaving a [5 star review](https://wordpress.org/support/plugin/wc-lankaqr-payment-gateway/reviews/?rate=5#new-post).

### Benefits

* Simple & Easy to Setup.
* No Renewal/Subscription.
* No Hidden or Additional Charges.
* Instant Money Settlement.
* Avoid Payment Gateway Fees.
* Direct Payment.
* Send QR Code link to Customer.
* 24x7 Availability.
* Multisite Network Supported.


### Fees And Charges (Refer CBSL circulars below)
* [CBSL Circular No. 02 of 2019](https://www.cbsl.gov.lk/sites/default/files/cbslweb_documents/laws/cdg/Payment_and_settlement_systems_circular_no_02_of_2019_e1.pdf)
* [CBSL Circular No. 02 of 2019 - Addendum 1](https://www.cbsl.gov.lk/sites/default/files/cbslweb_documents/laws/cdg/PSD_Addendum_to_Circular_No_02_of_2019_e.pdf)
* [CBSL Circular No. 02 of 2019 - Addendum 2](https://www.cbsl.gov.lk/sites/default/files/cbslweb_documents/laws/cdg/psd_20201127_addendum_2_circular_no_2_of_2019_e.pdf)
* [CBSL Circular No. 02 of 2019 - Addendum 3](https://www.cbsl.gov.lk/sites/default/files/cbslweb_documents/laws/cdg/psd_20210610_addendum_3_circular_no_2_of_2019_e.pdf)
* [CBSL Circular No. 02 of 2019 - Addendum 4](https://www.cbsl.gov.lk/sites/default/files/cbslweb_documents/laws/cdg/psd_20211227_addendum_4_circular_no_2_of_2019_e.pdf)
* [CBSL Circular No. 02 of 2019 - Addendum 5](https://www.cbsl.gov.lk/sites/default/files/cbslweb_documents/laws/cdg/psd_addendum_5_circular_no_02_of_2019_e.pdf)
* [CBSL Circular No. 02 of 2026 - Addendum 1](https://www.cbsl.gov.lk/sites/default/files/cbslweb_documents/laws/cdg/psd_20260617_addendum_1_circular_no_2_of_2026_e.pdf)


### Supported Banks or Finance companies
* Bank of Ceylon - Not Yet
* Cargills Bank - Not Yet
* DFCC Bank - Not Yet
* People's Bank - Not Yet
* LOLC Finance - Not Yet
* National Savings Bank - Not Yet
* Sampath Bank - Not Yet
* Commercial Bank - **YES**
* Nations Trust Bank - Not Yet
* SDB Bank - Not Yet
* NDB Bank - Not Yet
* LB Finance - Not Yet
* People’s Leasing & Finance - Not Yet

(currently only commercial bank supported but other bank also will be support upon the request)

### Compatibility
* This plugin is fully compatible with WordPress V4.6+ and WooCommerce V3.5+ also compatible with any WordPress theme.

### Support
* Community support via the [support forum](https://wordpress.org/support/plugin/wc-lankaqr-payment-gateway) at WordPress.org.

### Suggestions, Features Request or Bugs Report
* [GitHub](https://github.com/madurapa/wc-lankaqr-payment-gateway/issues)
* [WordPress](https://wordpress.org/support/plugin/wc-lankaqr-payment-gateway)

### Contribute
* Active development of this plugin is handled [on GitHub](https://github.com/madurapa/wc-lankaqr-payment-gateway).
* Feel free to [fork the project on GitHub](https://github.com/madurapa/wc-lankaqr-payment-gateway) and submit your contributions via pull request.

## Installation

1. Visit **Plugins > Add New**.
1. Search for **Payment Gateway for LANKAQR on WooCommerce** and install it.
1. Or you can upload the `wc-lankaqr-payment-gateway` folder to the `/wp-content/plugins/` directory manually.
1. Activate **Payment Gateway for LANKAQR on WooCommerce** from your Plugins page.
1. After activation go to **WooCommerce > Settings > Payments > LANKAQR**.
1. Enable options and save changes.

## Frequently Asked Questions

= Is there any admin interface for this plugin? =

Yes. You can access this from **WooCommerce > Settings > Payments > LANKAQR**.

= How to use this plugin? =

Go to **WooCommerce > Settings > Payments > LANKAQR**, enable/disable options as per your need and save your changes.

= Is this plugin compatible with any themes? =

Yes, this plugin is compatible with any theme.

= The plugin isn't working or has a bug? =

Post detailed information about the issue in the [support forum](https://wordpress.org/support/plugin/wc-lankaqr-payment-gateway) or [GitHub](https://github.com/madurapa/wc-lankaqr-payment-gateway/issues)

## Screenshots

1. LANKAQR payment gateway option on the WooCommerce checkout page.
2. LANKAQR payment settings in WooCommerce > Settings > Payments.

## Changelog

### 1.2.16 - December 30, 2026

* Chore: routine dependency and compatibility check; no functional changes.

### 1.2.15 - December 26, 2026

### 1.2.14 - December 26, 2026

* Refactor: PHP 8.2 compatibility, modern WooCommerce API syntax, typed properties, security hardening (nonce verification, input sanitization, output escaping), replaced deprecated `woocommerce_api_*` patterns, replaced `update_post_meta` with `$order->update_meta_data()` + `save()`, replaced `rand()` with `random_int()`, replaced `get_woocommerce_currency()` with `WC()->get_currency()`.

### 1.2.13 - December 26, 2026

* Fix: readme.txt section headers now use `== Section ==` format for Installation, Frequently Asked Questions, Changelog, and Screenshots so WordPress.org renders all plugin tabs correctly. FAQ entries use `= Question =` format.

### 1.2.11 - December 26, 2026

* Fix: readme.txt section headers now use `== Section ==` format for Installation, Frequently Asked Questions, and Changelog so WordPress.org renders the plugin tabs correctly.

### 1.2.10 - December 26, 2026

* Docs: limited the plugin tags to 5 (WordPress.org rejects more).

### 1.2.9 - December 26, 2026

* Docs: restored the only:wp readme metadata block (Stable tag, License, etc.) and shortened the short description, so the generated readme.txt is valid for WordPress.org import.

### 1.2.8 - December 26, 2026

* Docs: changelog entries are now listed newest-first (this release carries the corrected ordering of the 1.2.7 entry).

### 1.2.7 - December 26, 2026

* Security: capture_payment() no longer marks an unpaid order as paid (paid flag, "Payment has been completed" note and lankaqrwc_after_payment_verify action) based on a client-submitted wc_transaction_id; payment confirmation now only happens via the authenticated push notification
* Credit: security report and PoC by Restu Zuhur (zuhurrestu@gmail.com)

### 1.2.6 - December 26, 2026

* Fixed: Short Description too long (truncated to 150 characters)

### 1.2.5 - December 26, 2026

* Tested with the latest WordPress (7.2)

### 1.2.4 - December 01, 2020

* Added: Multiple API providers

### 1.2.3 - November 13, 2020

* Fixed: Some CSS & JS issues.
* Clean ups.

### 1.2.2 - October 22, 2020

* Fixed: Some JS issues.

### 1.2.1 - October 16, 2020

* Added: Merchant forced to add username and password in order to get updates from the notification API

### 1.2.0 - October 10, 2020

* Tweak: Improved the refund process.

### 1.1.9 - September 29, 2020

* Added: Can refund via Woocommerce

### 1.1.8 - September 21, 2020

* Fixed: Some JS issues.

### 1.1.7 - September 13, 2020

* Fixed: LANKAQR ID is not showing as a WooCommerce transaction ID.
* Fixed: Some CSS & JS issues.
* Other Improvements.

### 1.1.6 - September 5, 2020

* Added: Option to change payment confirmation message.
* Added: Some validations.

### 1.1.5 - September 5, 2020

* Tweak: Added some styles on the order payment page to enhance the checkout experience.
* Tweak: Cancel button will redirect customers to the checkout page.

### 1.1.4 - September 5, 2020

* Tweak: Cart will be automatically cleared if payment is actually completed.
* Fixed: 404 not found issue and other permaalinks issues.
* WC Compatibility upto v4.2.

### 1.1.3 - September 5, 2020

* NEW: Added configurable timeout duration via wp-admin

### 1.1.2 - September 5, 2020

* NEW: Added timeout feature where the user redirects to the checkout page if inactive time has exceeded. 

### 1.1.1 - September 5, 2020

* Fixed: Some CSS & JS issues.

### 1.1.0 - August 27, 2020

* NEW: Can enable, disable debug in setting for better experience.
* Fixed: Some CSS & JS issues.
* Fixed: Button text is not working.

### 1.0.9 - August 23, 2020

* NEW: Added automated payment confirmation without user interaction for better UX
* Fixed: A PHP error.
* Fixed: Wrong tooltips.

### 1.0.8 - August 17, 2020

* Fixed: Some CSS Errors.
* Fixed: Some typo.

### 1.0.7 - August 11, 2020

* NEW: added extra email notification with pay link to customers.

### 1.0.6 - August 3, 2020

* NEW: Added languages support

### 1.0.5 - July 22, 2020

* Improved: Order Confirm mechanism.
* Fixed: Dialog Box issue on Mobile devices.

### 1.0.4 - July 20, 2020

* NEW: Major UI Changes in Payment Confirm Process.
* Fixed: some bugs

### 1.0.3 - July 7, 2020

* Fixed: Some CSS Errors.

### 1.0.2 - July 5, 2020

* NEW: Can enable/disable test mode for testing
* Fixed: Some typo.

### 1.0.1 - July 3, 2020

* Fixed: Some CSS Errors.
* Tested upto WordPress v5.4 and WooCommerce v4.0.

### 1.0.0 - June 30, 2020

* Initial release.
