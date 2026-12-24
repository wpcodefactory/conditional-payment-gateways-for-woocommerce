<?php
/**
 * Conditional Payment Gateways for WooCommerce - Module - Product Shipping Class
 *
 * @version 2.7.0
 * @since   2.4.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways\Modules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Module_Product_Shipping_Class' ) ) :

	class Alg_WC_CPG_Module_Product_Shipping_Class extends Alg_WC_CPG_Module {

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
		 * get_id.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_id() {
			return 'product_shipping_class';
		}

		/**
		 * process.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function process( $value ) {
			$current_value = $this->get_current_value();
			$result        = ( ! empty( array_intersect( $current_value, $value ) ) );
			if ( alg_wc_cpg()->core->do_debug ) {
				alg_wc_cpg()->core->add_to_log(
					sprintf(
						/* translators: %1$s: Module title, %2$s: Value, %3$s: Current value, %4$s: Result */
						__( '[%1$s] Value: %2$s; Current: %3$s; Result: %4$s;', 'conditional-payment-gateways-for-woocommerce' ),
						$this->get_title(),
						implode( ',', $value ),
						implode( ',', $current_value ),
						( $result ? 'yes' : 'no' )
					)
				);
			}
			return $result;
		}

		/**
		 * get_default_priority.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_default_priority() {
			return 1100;
		}

		/**
		 * get_title.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_title() {
			return __( 'Product Shipping Class', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * get_desc.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_desc() {
			return __( 'Hides payment gateways by cart product shipping classes.', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * get_default_notice.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_default_notice( $submodule ) {
			return __( '"%gateway_title%" is not available for the cart products.', 'conditional-payment-gateways-for-woocommerce' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		}

		/**
		 * get_shortcode_settings_notes.
		 *
		 * @version 2.6.0
		 * @since   2.4.0
		 */
		function get_shortcode_settings_notes() {
			return array(
				__( 'You can use shortcodes when setting the "Additional notice" values.', 'conditional-payment-gateways-for-woocommerce' ),
			);
		}

		/**
		 * get_settings_field_type.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_settings_field_type() {
			return 'multiselect';
		}

		/**
		 * get_settings_field_default.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_settings_field_default() {
			return array();
		}

		/**
		 * get_settings_field_options.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 *
		 * @todo    (dev) add "No shipping class" option?
		 */
		function get_settings_field_options() {
			$terms = get_terms(
				array(
					'taxonomy'   => 'product_shipping_class',
					'hide_empty' => false,
				)
			);
			$terms = ( $terms && ! empty( $terms ) && ! is_wp_error( $terms ) ?
			wp_list_pluck( $terms, 'name', 'term_id' ) :
			array()
			);
			return $terms;
		}

		/**
		 * get_settings_field_class.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_settings_field_class() {
			return 'chosen_select';
		}

		/**
		 * get_settings_field_desc.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_settings_field_desc() {
			return '<a href="#" class="button alg-wc-cpg-select-all">' . __( 'Select all', 'conditional-payment-gateways-for-woocommerce' ) . '</a>' . ' ' .
			'<a href="#" class="button alg-wc-cpg-deselect-all">' . __( 'Deselect all', 'conditional-payment-gateways-for-woocommerce' ) . '</a>';
		}

		/**
		 * get_current_value.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_current_value() {
			if ( ! isset( $this->current_value ) ) {
				$this->current_value = array();
				foreach ( alg_wc_cpg()->core->get_items() as $item ) {
					if ( ( $product = $item['data'] ) ) {
						$this->current_value[] = $product->get_shipping_class_id();
					}
				}
				$this->current_value = array_unique( $this->current_value );
			}
			return $this->current_value;
		}
	}

endif;

return new Alg_WC_CPG_Module_Product_Shipping_Class();
