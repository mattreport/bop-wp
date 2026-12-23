<?php // mu-plugin for the test site: a payment add-on that always succeeds, on Gravity Forms's own payment framework.
add_action( 'gform_loaded', function () {
	GFForms::include_payment_addon_framework();
	class BopalTestPay extends GFPaymentAddOn {
		protected $_version = '1.0'; protected $_min_gravityforms_version = '2.5'; protected $_slug = 'testpay'; protected $_path = 'x/testpay.php'; protected $_full_path = __FILE__; protected $_title = 'Test Pay'; protected $_short_title = 'Test Pay'; protected $_requires_credit_card = false; protected $_supports_callbacks = false;
		private static $i; public static function get_instance() { return self::$i ??= new self(); }
		public function authorize( $feed, $data, $form, $entry ) { $t = 'ch_' . wp_generate_password( 8, false ); return array( 'is_authorized' => true, 'transaction_id' => $t, 'captured_payment' => array( 'is_success' => true, 'transaction_id' => $t, 'amount' => $data['payment_amount'], 'payment_method' => 'test' ) ); }
		public function subscribe( $feed, $data, $form, $entry ) { return array( 'is_success' => true, 'subscription_id' => 'sub_' . wp_generate_password( 8, false ), 'amount' => $data['payment_amount'] ); }
	}
	GFAddOn::register( 'BopalTestPay' );
}, 5 );
