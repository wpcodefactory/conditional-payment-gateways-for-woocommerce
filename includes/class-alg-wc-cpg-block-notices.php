<?php
/**
 * Conditional Payment Gateways for WooCommerce - Block Notices Class
 *
 * Shows the "Additional notices" on the Checkout block.
 *
 * @version 2.7.0
 * @since   2.7.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Block_Notices' ) ) :

	/**
	 * Alg_WC_CPG_Block_Notices class.
	 *
	 * @version 2.7.0
	 * @since   2.7.0
	 */
	class Alg_WC_CPG_Block_Notices {

		/**
		 * Constructor.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function __construct() {
			add_action( 'init', array( $this, 'register' ) );
			add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_after', array( $this, 'enqueue_script' ) );
		}

		/**
		 * Register cart data.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function register() {
			if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
				return;
			}
			woocommerce_store_api_register_endpoint_data(
				array(
					'endpoint'        => 'cart',
					'namespace'       => 'alg-wc-cpg',
					'data_callback'   => array( $this, 'get_data' ),
					'schema_callback' => array( $this, 'get_schema' ),
					'schema_type'     => ARRAY_A,
				)
			);
		}

		/**
		 * Get data.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return array
		 */
		public function get_data() {
			$notices = array();
			if ( isset( WC()->cart ) && ! WC()->cart->is_empty() && WC()->cart->needs_payment() ) {
				WC()->payment_gateways()->get_available_payment_gateways();
				$notices = ( 'yes' === get_option( 'alg_wc_cpg_block_notices', 'no' ) ? alg_wc_cpg()->core->notices : array() );
				$message = alg_wc_cpg()->core->get_no_gateways_message();
				if ( '' !== $message ) {
					array_unshift( $notices, $message );
				}
			}
			return array( 'notices' => array_map( 'wp_kses_post', array_values( array_unique( $notices ) ) ) );
		}

		/**
		 * Get schema.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return array
		 */
		public function get_schema() {
			return array(
				'notices' => array(
					'description' => __( 'Notices about the payment gateways that are not available.', 'conditional-payment-gateways-for-woocommerce' ),
					'type'        => 'array',
					'items'       => array( 'type' => 'string' ),
					'readonly'    => true,
				),
			);
		}

		/**
		 * Enqueue script.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function enqueue_script() {
			$notice_type = get_option( 'alg_wc_cpg_notice_type', 'notice' );
			wp_enqueue_script(
				'alg-wc-cpg-block-notices',
				alg_wc_cpg()->plugin_url() . '/includes/js/alg-wc-cpg-block-notices.js',
				array( 'wp-data', 'wc-blocks-data-store' ),
				alg_wc_cpg()->version,
				true
			);
			wp_add_inline_script(
				'alg-wc-cpg-block-notices',
				'window.algWcCpgNoticeStatus = ' . wp_json_encode( 'notice' === $notice_type ? 'info' : $notice_type ) . ';',
				'before'
			);
		}
	}

endif;

return new Alg_WC_CPG_Block_Notices();
