# Changelog

## 1.2.2 – 2026-06-05

### Changed
- `normalizeBillingPhoneField` now accepts a `setValidationClasses` parameter.
- Validation classes (`woocommerce-validated`/`woocommerce-invalid`) are only toggled when the parameter is `true`, preventing the green border on page load for pre-filled phone numbers.

## 1.2.1 – 2026-06-04

### Changed
- Source strings changed from Slovak to English (WordPress convention).
- JS translations migrated from `wp.i18n.__` to `wp_localize_script` for translatable strings.
- Plugin header version synced with constant.

### Added
- `.pot`, `sk_SK.po`/`.mo`, `cs_CZ.po`/`.mo` translation files.
- Translation files copied to `wp-content/languages/plugins/` and `wp-content/languages/mu-plugins/`.

## 1.2.0 – earlier

### Changed
- Simplified bootstrap to `woocommerce_loaded` action.
