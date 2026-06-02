<?php
/*
 * Plugin Name: M4W Phone Input
 * Description: International phone input with country calling code prefix for WooCommerce checkout.
 * Version: 1.1.0
 * Author: m4g4
 * License: MIT
 * Text Domain: m4w-phone-input
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'M4W_PHONE_INPUT_VERSION', '1.1.0' );
define( 'M4W_PHONE_INPUT_DIR', __DIR__ );

if ( ! class_exists( 'M4W_Phone_Input' ) ) {

	class M4W_Phone_Input {

		public function __construct() {
			add_action( 'plugins_loaded', [ $this, 'load_textdomain' ] );
			add_action( 'wp_footer', [ $this, 'enqueue_styles' ] );
			add_action( 'wp_footer', [ $this, 'enqueue_scripts' ] );
		}

		public function load_textdomain() {
			load_plugin_textdomain(
				'm4w-phone-input',
				false,
				dirname( plugin_basename( __FILE__ ) ) . '/languages/'
			);
		}

		public function enqueue_styles() {
			if ( ! is_checkout() && ! is_account_page() ) {
				return;
			}

			wp_enqueue_style(
				'm4w-phone-input',
				plugins_url( 'css/m4w-phone-input.css', __FILE__ ),
				[],
				M4W_PHONE_INPUT_VERSION
			);
		}

		public function enqueue_scripts() {
			if ( ! is_checkout() && ! is_account_page() ) {
				return;
			}

			wp_enqueue_script(
				'm4w-phone-input',
				plugins_url( 'js/m4w-phone-input.js', __FILE__ ),
				[ 'jquery', 'wp-i18n' ],
				M4W_PHONE_INPUT_VERSION,
				true
			);

			wp_localize_script( 'm4w-phone-input', 'm4w_phone_input_params', [
				'shop_country'                => M4W_Phone_Validator::get_shop_country(),
				'phone_country_calling_codes' => M4W_Phone_Validator::get_country_calling_codes(),
				'phone_nsn_ranges'            => M4W_Phone_Validator::get_nsn_ranges(),
			] );

			wp_set_script_translations( 'm4w-phone-input', 'm4w-phone-input', M4W_PHONE_INPUT_DIR . '/languages' );
		}
	}
}

if ( ! function_exists( 'm4w_phone_input_bootstrap' ) ) {
	function m4w_phone_input_bootstrap() {
		static $loaded = false;

		if ( $loaded || ( ! class_exists( 'WooCommerce' ) && ! function_exists( 'WC' ) ) ) {
			return;
		}

		$loaded = true;
		require_once M4W_PHONE_INPUT_DIR . '/includes/class-m4w-phone-validator.php';
		new M4W_Phone_Validator();
		new M4W_Phone_Input();
	}
}

if ( did_action( 'plugins_loaded' ) ) {
	m4w_phone_input_bootstrap();
} else {
	add_action( 'plugins_loaded', 'm4w_phone_input_bootstrap', 0 );
}
