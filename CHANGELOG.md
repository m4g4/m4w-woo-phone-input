# Changelog

## 1.2.1

- Changed the way how the plugin is loaded (Woocommerce dependency loading mechanism changed)

## 1.2.0

- Added inline validation error message below the phone field on invalid input.
- Updated Czech and Slovak translations.

## 1.1.0

- Added NSN (National Significant Number) range validation per country for more accurate phone number validation.
- Added visual validation feedback on the checkout field (woocommerce-invalid/woocommerce-validated classes).
- Changed error codes from `m4w_invalid_billing_phone` to `billing_phone_required`/`billing_phone` for better WooCommerce compatibility.
- Re-normalize phone on `updated_checkout` and `checkout_error` events.
- Pass `phone_nsn_ranges` parameter to the frontend script.

## 1.0.0

- Initial release.
