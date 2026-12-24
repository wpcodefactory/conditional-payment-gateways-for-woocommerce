<?php
/**
 * Conditional Payment Gateways for WooCommerce - Module - Product Taxonomy
 *
 * @version 2.7.0
 * @since   2.4.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways\Modules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Module_Product_Taxonomy' ) ) :

	class Alg_WC_CPG_Module_Product_Taxonomy extends Alg_WC_CPG_Module {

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
			return 'product_taxonomy';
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
			return 1200;
		}

		/**
		 * get_title.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_title() {
			return __( 'Product Taxonomy', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * get_desc.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 */
		function get_desc() {
			return __( 'Hides payment gateways by cart product custom taxonomy, e.g., brands.', 'conditional-payment-gateways-for-woocommerce' ) . '<br>' .
			__( 'Start by setting the "Taxonomy slug" option at the bottom of the page.', 'conditional-payment-gateways-for-woocommerce' );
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
		 */
		function get_settings_field_options() {
			$terms = array();
			if ( '' !== ( $taxonomy_slug = $this->get_option( false, 'slug', false, '' ) ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => $taxonomy_slug,
						'hide_empty' => false,
					)
				);
				$terms = ( $terms && ! empty( $terms ) && ! is_wp_error( $terms ) ?
				wp_list_pluck( $terms, 'name', 'term_id' ) :
				array()
				);
			}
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
		 * get_extra_settings.
		 *
		 * @version 2.4.0
		 * @since   2.4.0
		 *
		 * @todo    (dev) move to the top of the settings page?
		 * @todo    (dev) taxonomy list (i.e., select box instead of text)?
		 * @todo    (feature) multiple taxonomies?
		 */
		function get_extra_settings() {
			return array(
				array(
					'title' => __( 'Settings', 'conditional-payment-gateways-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cpg_product_taxonomy_extra_options',
				),
				array(
					'title'   => __( 'Taxonomy slug', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'    => sprintf(
						/* translators: %s: example taxonomy slug */
						__( 'E.g., %s.', 'conditional-payment-gateways-for-woocommerce' ),
						'<code>pwb-brand</code>'
					),
					'id'      => 'alg_wc_cpg_product_taxonomy_slug',
					'default' => '',
					'type'    => 'text',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_cpg_product_taxonomy_extra_options',
				),
			);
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
				if (
				'' !== ( $taxonomy_slug = $this->get_option( false, 'slug', false, '' ) )
				) {
					foreach ( alg_wc_cpg()->core->get_items() as $item ) {
						$this->current_value = array_merge( $this->current_value, wc_get_product_term_ids( $item['product_id'], $taxonomy_slug ) );
						$this->current_value = array_merge( $this->current_value, wc_get_product_term_ids( $item['variation_id'], $taxonomy_slug ) );
					}
					$this->current_value = array_unique( $this->current_value );
				}
			}
			return $this->current_value;
		}
	}

endif;

return new Alg_WC_CPG_Module_Product_Taxonomy();
