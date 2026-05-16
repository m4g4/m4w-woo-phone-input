<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'M4W_Phone_Validator' ) ) {

	class M4W_Phone_Validator {

		const FIELD_CALLING_CODE = 'billing_phone_calling_code';

		public static function get_shop_country() {
			if ( function_exists( 'WC' ) && WC()->countries ) {
				return WC()->countries->get_base_country();
			}

			return substr( get_option( 'woocommerce_default_country', '' ), 0, 2 );
		}

		public static function get_country_calling_codes() {
			static $codes = null;

			if ( $codes !== null ) {
				return $codes;
			}

			if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
				$codes = [];
				return $codes;
			}

			$codes = [];
			foreach ( array_keys( WC()->countries->get_countries() ) as $country ) {
				$code = WC()->countries->get_country_calling_code( $country );
				if ( ! empty( $code ) ) {
					$codes[ $country ] = $code;
				}
			}

			return $codes;
		}

		public function __construct() {
			add_filter( 'woocommerce_checkout_fields', [ $this, 'update_checkout_phone_field' ] );
			add_filter( 'woocommerce_checkout_posted_data', [ $this, 'normalize_checkout_phone' ] );
			add_action( 'woocommerce_after_checkout_validation', [ $this, 'validate_checkout_phone' ], 10, 2 );
			add_action( 'woocommerce_after_save_address_validation', [ $this, 'validate_account_billing_phone' ], 10, 4 );
			add_action( 'woocommerce_store_api_checkout_update_customer_from_request', [ $this, 'validate_store_api_billing_phone' ], 10, 2 );
			add_action( 'woocommerce_store_api_cart_update_customer_from_request', [ $this, 'validate_store_api_billing_phone' ], 10, 2 );
		}

		public function update_checkout_phone_field( $fields ) {
			if ( ! isset( $fields['billing']['billing_phone'] ) ) {
				return $fields;
			}

			$fields['billing']['billing_phone']['placeholder'] = __( 'Napr. 987 654 321', 'm4w-phone-input' );
			$fields['billing']['billing_phone']['custom_attributes']['inputmode'] = 'numeric';
			$fields['billing']['billing_phone']['custom_attributes']['pattern'] = '[0-9]*';
			$fields['billing']['billing_phone']['custom_attributes']['autocomplete'] = 'tel-national';

			$fields['billing'][ self::FIELD_CALLING_CODE ] = [
				'type'     => 'hidden',
				'required' => false,
				'priority' => isset( $fields['billing']['billing_phone']['priority'] )
					? $fields['billing']['billing_phone']['priority'] + 1
					: 101,
			];

			return $fields;
		}

		public function normalize_checkout_phone( $data ) {
			if ( ! empty( $data['billing_phone'] ) ) {
				$country      = isset( $data['billing_country'] ) ? sanitize_text_field( $data['billing_country'] ) : '';
				$calling_code = isset( $data[ self::FIELD_CALLING_CODE ] ) ? sanitize_text_field( $data[ self::FIELD_CALLING_CODE ] ) : '';
				$normalized   = $this->normalize_phone( $data['billing_phone'], $country, $calling_code );

				if ( $normalized !== '' ) {
					$data['billing_phone'] = $normalized;
				}
			}

			return $data;
		}

		public function validate_checkout_phone( $data, $errors ) {
			$phone        = isset( $data['billing_phone'] ) ? $data['billing_phone'] : '';
			$country      = isset( $data['billing_country'] ) ? $data['billing_country'] : '';
			$calling_code = isset( $data[ self::FIELD_CALLING_CODE ] ) ? $data[ self::FIELD_CALLING_CODE ] : '';

			if ( $this->is_valid_phone( $phone, $country, $calling_code ) ) {
				return;
			}

			$errors->add(
				'm4w_invalid_billing_phone',
				$this->get_error_message()
			);
		}

		public function validate_account_billing_phone( $user_id, $load_address, $address, $customer ) {
			if ( $load_address !== 'billing' ) {
				return;
			}

			$phone        = isset( $_POST['billing_phone'] ) ? wc_clean( wp_unslash( $_POST['billing_phone'] ) ) : '';
			$country      = isset( $_POST['billing_country'] ) ? wc_clean( wp_unslash( $_POST['billing_country'] ) ) : '';
			$calling_code = isset( $_POST[ self::FIELD_CALLING_CODE ] ) ? wc_clean( wp_unslash( $_POST[ self::FIELD_CALLING_CODE ] ) ) : '';

			if ( $this->is_valid_phone( $phone, $country, $calling_code ) ) {
				$normalized = $this->normalize_phone( $phone, $country, $calling_code );
				if ( $normalized !== '' && is_callable( [ $customer, 'set_billing_phone' ] ) ) {
					$customer->set_billing_phone( $normalized );
				}
				return;
			}

			wc_add_notice( $this->get_error_message(), 'error' );
		}

		public function validate_store_api_billing_phone( $customer, $request ) {
			$billing_address = isset( $request['billing_address'] ) ? (array) $request['billing_address'] : [];
			$phone           = isset( $billing_address['phone'] ) ? $billing_address['phone'] : '';
			$country         = isset( $billing_address['country'] ) ? $billing_address['country'] : '';

			if ( ! $this->is_valid_phone( $phone, $country ) ) {
				throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'm4w_invalid_billing_phone',
					$this->get_error_message(),
					400
				);
			}

			$normalized = $this->normalize_phone( $phone, $country );
			if ( $normalized !== '' && is_callable( [ $customer, 'set_billing_phone' ] ) ) {
				$customer->set_billing_phone( $normalized );
			}
		}

		public function is_valid_phone( $phone, $country = '', $calling_code = '' ) {
			if ( $phone === '' ) {
				return true;
			}

			return $this->is_valid_e164_phone( $this->normalize_phone( $phone, $country, $calling_code ) );
		}

		private function normalize_phone( $phone, $country = '', $calling_code = '' ) {
			$digits = $this->digits_with_prefix( $phone );
			if ( $digits === '' ) {
				return '';
			}

			if ( strpos( $digits, '00' ) === 0 ) {
				return '+' . substr( $digits, 2 );
			}

			if ( strpos( $digits, '+' ) === 0 ) {
				return $digits;
			}

			$calling_code = $this->normalize_calling_code( $calling_code );

			if ( strpos( $digits, '0' ) === 0 ) {
				$calling_code = $calling_code ?: $this->get_calling_code( $country );
				if ( $calling_code === '' ) {
					return $digits;
				}

				return $calling_code . ltrim( $digits, '0' );
			}

			if ( $calling_code !== '' ) {
				return $calling_code . $digits;
			}

			return $digits;
		}

		private function is_valid_e164_phone( $phone ) {
			return (bool) preg_match( '/^\+[1-9][0-9]{6,14}$/', $phone );
		}

		private function digits_with_prefix( $phone ) {
			$phone = trim( (string) $phone );
			$phone = preg_replace( '/[^\d+]/', '', $phone );

			if ( substr_count( $phone, '+' ) > 1 || ( strpos( $phone, '+' ) !== false && strpos( $phone, '+' ) !== 0 ) ) {
				return '';
			}

			return $phone;
		}

		private function get_calling_code( $country ) {
			$country = strtoupper( (string) $country );

			if ( $country === '' ) {
				$country = self::get_shop_country();
			}

			if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
				return '';
			}

			return WC()->countries->get_country_calling_code( $country );
		}

		private function normalize_calling_code( $calling_code ) {
			$calling_code = preg_replace( '/[^\d+]/', '', (string) $calling_code );

			if ( strpos( $calling_code, '00' ) === 0 ) {
				$calling_code = '+' . substr( $calling_code, 2 );
			}

			return preg_match( '/^\+[1-9][0-9]{0,3}$/', $calling_code ) ? $calling_code : '';
		}

		private function get_error_message() {
			return __( 'Zadajte <strong>telefónne číslo</strong> v platnom formáte.', 'm4w-phone-input' );
		}
	}
}
