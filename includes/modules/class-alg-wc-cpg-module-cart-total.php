<?php
/**
 * Conditional Payment Gateways for WooCommerce - Module - Cart Total
 *
 * @version 2.7.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways\Modules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Module_Cart_Total' ) ) :

	class Alg_WC_CPG_Module_Cart_Total extends Alg_WC_CPG_Module {

		/**
		 * Cart state the current value was calculated for.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @var string
		 */
		public $cart_state;

		/**
		 * get_id.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_id() {
			return 'cart_total';
		}

		/**
		 * get_default_priority.
		 *
		 * @version 2.3.0
		 * @since   2.0.0
		 */
		function get_default_priority() {
			return 500;
		}

		/**
		 * get_title.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_title() {
			return __( 'Cart Total', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * get_desc.
		 *
		 * @version 2.2.0
		 * @since   2.0.0
		 *
		 * @todo    (desc) better desc?
		 */
		function get_desc() {
			return __( 'Hides payment gateways based on min/max cart (i.e., order) amounts.', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * get_submodule_desc.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @todo    (desc) better desc?
		 */
		function get_submodule_desc( $submodule ) {
			switch ( $submodule ) {
				case 'min':
					return __( 'Payment gateway will be hidden if cart total is <strong>below</strong> this amount.', 'conditional-payment-gateways-for-woocommerce' );
				case 'max':
					return __( 'Payment gateway will be hidden if cart total <strong>exceeds</strong> this amount.', 'conditional-payment-gateways-for-woocommerce' );
			}
		}

		/**
		 * get_settings_field_type.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_settings_field_type() {
			return 'text';
		}

		/**
		 * get_submodules.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_submodules() {
			return array( 'min', 'max' );
		}

		/**
		 * get_default_notice.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_default_notice( $submodule ) {
			switch ( $submodule ) {
				case 'min':
					return __( 'Minimum amount for "%gateway_title%" is %value%. Your cart total is %result%.', 'conditional-payment-gateways-for-woocommerce' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				case 'max':
					return __( 'Maximum amount for "%gateway_title%" is %value%. Your cart total is %result%.', 'conditional-payment-gateways-for-woocommerce' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			}
		}

		/**
		 * get_notice_placeholders.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @todo    (feature) add: `%diff_amount%`
		 * @todo    (dev) aliases: `%cart_total%`, `%amount%`?
		 * @todo    (dev) check: `wc_has_notice()` shouldn't work with `%result%`? if so, then maybe this can be solved with `wc_clear_notices()`?
		 */
		function get_notice_placeholders() {
			return array( '%gateway_title%', '%value%', '%result%' );
		}

		/**
		 * format_notice_value.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function format_notice_value( $value ) {
			return wc_price( $value );
		}

		/**
		 * get_extra_settings.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @todo    (desc) `alg_wc_cpg_cart_total_calc`: add link to shortcode description on wpfactory.com
		 * @todo    (dev) `alg_wc_cpg_cart_total_calc`: better default value?
		 */
		function get_extra_settings() {
			return array(
				array(
					'title' => __( 'Cart Total Calculation', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'  => __( 'This section sets how cart total should be calculated when comparing it with min/max amounts.', 'conditional-payment-gateways-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cpg_cart_total_calc_options',
				),
				array(
					'title'   => __( 'Cart total', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'    => sprintf(
						/* translators: %s: shortcode */
						__( 'You should use %s shortcode here.', 'conditional-payment-gateways-for-woocommerce' ),
						'<code>[alg_wc_cpg_cart_total]</code>'
					),
					'id'      => 'alg_wc_cpg_cart_total_calc',
					'default' => '[alg_wc_cpg_cart_total exclude_taxes="yes" exclude_shipping="no" exclude_discounts="no"]',
					'type'    => 'text',
					'css'     => 'width:100%;',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_cpg_cart_total_calc_options',
				),
			);
		}

		/**
		 * get_settings_notes.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @todo    (desc) better desc
		 * @todo    (dev) fix: use dot symbol
		 */
		function get_settings_notes() {
			return array(
				__( 'If set to zero - option is ignored.', 'conditional-payment-gateways-for-woocommerce' ),
				sprintf(
					/* translators: %s: dot symbol */
					__( 'For decimal values use dot %s symbol.', 'conditional-payment-gateways-for-woocommerce' ),
					'<code>.</code>'
				),
				sprintf(
					/* translators: %1$s: section title, %2$s: current cart total placeholder, %3$s: current gateway min or max amount placeholder */
					__( 'In "%1$s": %2$s will output current cart total, and %3$s will output current gateway min or max amount.', 'conditional-payment-gateways-for-woocommerce' ),
					__( 'Additional notice', 'conditional-payment-gateways-for-woocommerce' ),
					'<code>%result%</code>',
					'<code>%value%</code>'
				),
			);
		}

		/**
		 * get_current_value.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		function get_current_value() {
			if ( ! isset( $this->current_value ) ) {
				$this->current_value = do_shortcode(
					$this->get_option(
						false,
						'calc',
						false,
						'[alg_wc_cpg_cart_total exclude_taxes="yes" exclude_shipping="no" exclude_discounts="no"]'
					)
				);
				$this->cart_state    = $this->get_cart_state();
			}
			return $this->current_value;
		}

		/**
		 * refresh_current_value.
		 *
		 * Calculating the total is slow, so it is done again only if the cart has changed.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function refresh_current_value() {
			if ( isset( $this->current_value ) && $this->cart_state !== $this->get_cart_state() ) {
				$this->current_value = null;
			}
		}

		/**
		 * get_cart_state.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function get_cart_state() {
			$order = alg_wc_cpg()->core->get_pay_order();
			if ( $order ) {
				return 'order-' . $order->get_id();
			}
			if ( ! isset( WC()->cart ) ) {
				return '';
			}
			return md5(
				wp_json_encode(
					array(
						WC()->cart->get_cart_hash(),
						WC()->cart->get_totals(),
						WC()->cart->get_applied_coupons(),
						( isset( WC()->session ) ? WC()->session->get( 'chosen_shipping_methods' ) : '' ),
						( isset( WC()->session ) ? WC()->session->get( 'chosen_payment_method' ) : '' ),
						( isset( WC()->customer ) ? array( WC()->customer->get_billing(), WC()->customer->get_shipping() ) : '' ),
						get_woocommerce_currency(),
						get_current_user_id(),
					)
				)
			);
		}

		/**
		 * is_cart_condition.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function is_cart_condition() {
			return true;
		}

		/**
		 * get_value_warnings.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function get_value_warnings( $value ) {
			if ( ! is_string( $value ) || '' === trim( $value ) || false !== strpos( $value, '[' ) || is_numeric( trim( $value ) ) ) {
				return array();
			}
			$amount = alg_wc_cpg()->core->get_amount( $value );
			if ( false === $amount ) {
				return array( __( 'This is not a number, so it is ignored.', 'conditional-payment-gateways-for-woocommerce' ) );
			}
			if ( alg_wc_cpg()->core->is_improved_matching() ) {
				return array();
			}
			return array(
				sprintf(
					/* translators: %s: Amount example */
					__( 'This amount is not read correctly. Use numbers and a dot only, e.g., %s.', 'conditional-payment-gateways-for-woocommerce' ),
					'<code>1000.50</code>'
				) . ' ' . $this->get_improved_matching_note(),
			);
		}

		/**
		 * process.
		 *
		 * @version 2.1.0
		 * @since   2.0.0
		 */
		function process( $value ) {
			$current_value = $this->get_current_value();
			if ( alg_wc_cpg()->core->do_debug ) {
				alg_wc_cpg()->core->add_to_log(
					sprintf(
						/* translators: %1$s: title, %2$s: value, %3$s: current value */
						__( '[%1$s] Value: %2$s; Current: %3$s;', 'conditional-payment-gateways-for-woocommerce' ),
						$this->get_title(),
						$value,
						$current_value
					)
				);
			}
			return $current_value;
		}
	}

endif;

return new Alg_WC_CPG_Module_Cart_Total();
