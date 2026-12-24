<?php
/**
 * Conditional Payment Gateways for WooCommerce - General Section Settings
 *
 * @version 2.7.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Settings_General' ) ) :

	/**
	 * Alg_WC_CPG_Settings_General class.
	 *
	 * @version 2.7.0
	 * @since   2.0.0
	 */
	class Alg_WC_CPG_Settings_General extends Alg_WC_CPG_Settings_Section {

		/**
		 * Get settings.
		 *
		 * @version 2.7.0
		 * @since   2.0.0
		 *
		 * @todo (desc) `alg_wc_cpg_leave_at_least_one_gateway`: Better desc?
		 */
		public function get_settings() {
			$plugin_settings = array(
				array(
					'title' => __( 'Conditional Payment Gateways Options', 'conditional-payment-gateways-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cpg_plugin_options',
				),
				array(
					'title'   => __( 'Conditional Payment Gateways', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'    => '<strong>' . __( 'Enable plugin', 'conditional-payment-gateways-for-woocommerce' ) . '</strong>',
					'id'      => 'alg_wc_cpg_plugin_enabled',
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'title'    => __( 'Debug', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip' => sprintf(
						/* Translators: %s: Link. */
						__( 'Will add a log to %s.', 'conditional-payment-gateways-for-woocommerce' ),
						'<a href="' . admin_url( 'admin.php?page=wc-status&tab=logs' ) . '">' .
							__( 'WooCommerce > Status > Logs', 'conditional-payment-gateways-for-woocommerce' ) .
						'</a>'
					),
					'id'       => 'alg_wc_cpg_debug_enabled',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Log hidden gateways', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip' => sprintf(
						/* Translators: %s: Link. */
						__( 'Will add one short line to %s for each hidden gateway, with the condition that hid it.', 'conditional-payment-gateways-for-woocommerce' ),
						'<a href="' . admin_url( 'admin.php?page=wc-status&tab=logs' ) . '">' .
							__( 'WooCommerce > Status > Logs', 'conditional-payment-gateways-for-woocommerce' ) .
						'</a>'
					),
					'id'       => 'alg_wc_cpg_log_hidden',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Leave at least one gateway', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip' => __( 'Will ensure that when all payment gateways do not match "enabled" criteria, one last remaining gateway will still remain active in any case.', 'conditional-payment-gateways-for-woocommerce' ),
					'id'       => 'alg_wc_cpg_leave_at_least_one_gateway',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'       => __( 'Message when no gateway is left', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'        => __( 'Shown on the checkout page when your conditions hide all gateways. Leave empty to use the WooCommerce text.', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip'    => __( 'You can use HTML and/or shortcodes here.', 'conditional-payment-gateways-for-woocommerce' ),
					'id'          => 'alg_wc_cpg_no_gateways_message',
					'default'     => '',
					'type'        => 'textarea',
					'css'         => 'width:100%;',
					'placeholder' => __( 'E.g., We cannot take this order online. Please call us.', 'conditional-payment-gateways-for-woocommerce' ),
				),
				array(
					'title'    => __( 'Notice styling', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip' => __( 'Will be used for all additional (optional) notices.', 'conditional-payment-gateways-for-woocommerce' ),
					'id'       => 'alg_wc_cpg_notice_type',
					'default'  => 'notice',
					'type'     => 'select',
					'class'    => 'chosen_select',
					'options'  => array(
						'notice'  => __( 'Notice', 'conditional-payment-gateways-for-woocommerce' ),
						'error'   => __( 'Error', 'conditional-payment-gateways-for-woocommerce' ),
						'success' => __( 'Success', 'conditional-payment-gateways-for-woocommerce' ),
					),
				),
				array(
					'title'    => __( 'Notices on block checkout', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip' => __( 'Will also show the additional notices on the "Checkout" block. If disabled, they are shown on the classic checkout only.', 'conditional-payment-gateways-for-woocommerce' ),
					'id'       => 'alg_wc_cpg_block_notices',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( '"Pay for order" page', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'     => __( 'Use order data', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip' => __( 'When a customer pays for an existing order, conditions will check the products, total, currency and country of that order. If disabled, they check the cart, which is usually empty then.', 'conditional-payment-gateways-for-woocommerce' ) . ' ' .
						__( 'Will also skip the product and cart total conditions on the "My account > Add payment method" page.', 'conditional-payment-gateways-for-woocommerce' ),
					'id'       => 'alg_wc_cpg_order_pay',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Improved matching', 'conditional-payment-gateways-for-woocommerce' ),
					'desc'     => __( 'Enable', 'conditional-payment-gateways-for-woocommerce' ),
					'desc_tip' => __( 'Understands more ways to write the values: amounts like 1.000,50, dates like 2026-12-24, time ranges over midnight or the weekend, IPv6 ranges, a single 0 for guests, titles with the & symbol. Empty lines are ignored.', 'conditional-payment-gateways-for-woocommerce' ) . ' ' .
						__( 'Please check your conditions after enabling it.', 'conditional-payment-gateways-for-woocommerce' ),
					'id'       => 'alg_wc_cpg_improved_matching',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_cpg_plugin_options',
				),
			);

			$modules_settings = array(
				array(
					'title' => __( 'Available Conditions', 'conditional-payment-gateways-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_cpg_modules',
				),
			);
			$modules          = alg_wc_cpg()->core->get_modules();
			$modules_total    = count( $modules );
			$modules_counter  = 0;
			foreach ( $modules as $module ) {
				++$modules_counter;
				$module_link        = admin_url( 'admin.php?page=wc-settings&tab=alg_wc_cpg&section=' . $module->get_id() );
				$module_title       = esc_html( wp_strip_all_tags( $module->get_title() . ': ' . $module->get_desc() ) );
				$submodules         = $module->get_submodules();
				$submodules_total   = count( $submodules );
				$submodules_counter = 0;
				foreach ( $submodules as $submodule ) {
					++$submodules_counter;
					$modules_settings = array_merge(
						$modules_settings,
						array(
							array(
								'title'         => (
									1 === $modules_counter && 1 === $submodules_counter ?
									__( 'Conditions', 'conditional-payment-gateways-for-woocommerce' ) :
									''
								),
								'desc'          => '<a title="' . $module_title . '" href="' . $module_link . '">' .
									$module->get_submodule_title( $submodule ) .
								'</a>',
								'type'          => 'checkbox',
								'id'            => $module->get_option_name( $submodule, 'enabled', false ),
								'default'       => 'no',
								'checkboxgroup' => (
									1 === $modules_counter && 1 === $submodules_counter ?
									'start' :
									(
										$modules_total === $modules_counter && $submodules_total === $submodules_counter ?
										'end' :
										''
									)
								),
							),
						)
					);
				}
			}
			$modules_settings = array_merge(
				$modules_settings,
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'alg_wc_cpg_modules',
					),
				)
			);

			return apply_filters( 'alg_wc_cpg_settings_general', array_merge( $plugin_settings, $modules_settings ), $this );
		}
	}

endif;

return new Alg_WC_CPG_Settings_General( '', __( 'General', 'conditional-payment-gateways-for-woocommerce' ) );
