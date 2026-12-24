<?php
/**
 * Conditional Payment Gateways for WooCommerce - Core Class
 *
 * @version 2.7.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Core' ) ) :

	/**
	 * Alg_WC_CPG_Core class.
	 *
	 * @version 2.7.0
	 * @since   2.0.0
	 */
	class Alg_WC_CPG_Core {

		/**
		 * Modules.
		 *
		 * @version 2.2.0
		 * @since   2.2.0
		 *
		 * @var array
		 */
		public $modules;

		/**
		 * Do debug.
		 *
		 * @version 2.2.0
		 * @since   2.2.0
		 *
		 * @var bool
		 */
		public $do_debug;

		/**
		 * Notices of the last check.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @var array
		 */
		public $notices = array();

		/**
		 * Notices waiting for the result of the checkout validation.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @var array
		 */
		public $checkout_notices = array();

		/**
		 * Gateways hidden in the last check, with the conditions that hid them.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @var array
		 */
		public $hidden = array();

		/**
		 * Did the conditions leave no gateway in the last check.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @var bool
		 */
		public $is_none_left = false;

		/**
		 * Use improved matching, even if the option is disabled.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @var bool
		 */
		public $force_improved_matching = false;

		/**
		 * Lines already added to the log in this request.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @var array
		 */
		public $logged = array();

		/**
		 * Constructor.
		 *
		 * @version 2.7.0
		 * @since   2.0.0
		 *
		 * @todo (feature) Optional "After checkout validation" (only or both).
		 */
		public function __construct() {
			if ( 'yes' === get_option( 'alg_wc_cpg_plugin_enabled', 'yes' ) ) {

				$this->do_debug = ( 'yes' === get_option( 'alg_wc_cpg_debug_enabled', 'no' ) );

				require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cpg-shortcodes.php';

				add_filter(
					'woocommerce_available_payment_gateways',
					array( $this, 'available_payment_gateways' ),
					PHP_INT_MAX
				);

				// Notices: Order is being placed.
				add_action(
					'woocommerce_after_checkout_validation',
					array( $this, 'add_checkout_notices' ),
					PHP_INT_MAX,
					2
				);

				// Message when no gateway is left.
				add_filter(
					'woocommerce_no_available_payment_methods_message',
					array( $this, 'no_gateways_message' ),
					PHP_INT_MAX
				);

				// Notices: Checkout block.
				if (
					'yes' === get_option( 'alg_wc_cpg_block_notices', 'no' ) ||
					'' !== get_option( 'alg_wc_cpg_no_gateways_message', '' )
				) {
					require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cpg-block-notices.php';
				}
			}

			// Core loaded.
			do_action( 'alg_wc_cpg_core_loaded' );
		}

		/**
		 * Get modules.
		 *
		 * @version 2.7.0
		 * @since   2.0.0
		 *
		 * @todo (dev) `$this->modules`: Add keys?
		 */
		public function get_modules() {
			if ( ! isset( $this->modules ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'modules/classes/class-alg-wc-cpg-module.php';
				$this->modules = array(
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-date-time.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-customer-ip.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-user.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-user-role.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-cart-total.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-currency.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-country.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-product.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-product-category.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-product-tag.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-product-shipping-class.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-product-taxonomy.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-product-title.php',
					require_once plugin_dir_path( __FILE__ ) . 'modules/class-alg-wc-cpg-module-language.php',
				);
				$this->modules = apply_filters( 'alg_wc_cpg_modules', $this->modules );
				uasort( $this->modules, array( $this, 'sort_modules_by_priority' ) );
			}
			return $this->modules;
		}

		/**
		 * Sort modules by priority.
		 *
		 * @version 2.6.0
		 * @since   2.0.0
		 *
		 * @param object $a First module to compare.
		 * @param object $b Second module to compare.
		 *
		 * @return int Comparison result for sorting.
		 */
		public function sort_modules_by_priority( $a, $b ) {
			if ( $a->get_priority() === $b->get_priority() ) {
				return 0;
			}
			return ( $a->get_priority() < $b->get_priority() ) ? -1 : 1;
		}

		/**
		 * Is improved matching enabled.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return bool
		 */
		public function is_improved_matching() {
			return ( $this->force_improved_matching || 'yes' === get_option( 'alg_wc_cpg_improved_matching', 'no' ) );
		}

		/**
		 * Get the order that is being paid on the "Pay for order" page.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return WC_Order|false
		 */
		public function get_pay_order() {
			global $wp;
			if (
				empty( $wp->query_vars['order-pay'] ) ||
				'yes' !== get_option( 'alg_wc_cpg_order_pay', 'no' )
			) {
				return false;
			}
			$order = wc_get_order( absint( $wp->query_vars['order-pay'] ) );
			return ( $order instanceof WC_Order ? $order : false );
		}

		/**
		 * Get cart items (or order items on the "Pay for order" page).
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return array
		 */
		public function get_items() {
			$order = $this->get_pay_order();
			if ( $order ) {
				$items = array();
				foreach ( $order->get_items() as $item ) {
					$items[] = array(
						'product_id'   => $item->get_product_id(),
						'variation_id' => $item->get_variation_id(),
						'data'         => $item->get_product(),
						'quantity'     => $item->get_quantity(),
						'order_item'   => $item,
					);
				}
				return $items;
			}
			return ( isset( WC()->cart ) ? WC()->cart->get_cart() : array() );
		}

		/**
		 * Is there no cart to check, i.e., "My account > Add payment method" page.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return bool
		 */
		public function is_no_cart_page() {
			return (
				did_action( 'wp' ) &&
				'yes' === get_option( 'alg_wc_cpg_order_pay', 'no' ) &&
				is_add_payment_method_page()
			);
		}

		/**
		 * Does the text start with a number.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param mixed $value Value.
		 *
		 * @return bool
		 */
		public function is_number( $value ) {
			return (
				! is_string( $value ) ||
				1 === preg_match( '/^\s*[+-]?(\d|\.\d)/', $value )
			);
		}

		/**
		 * Get amount.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param mixed $value Value from the settings.
		 *
		 * @return mixed Amount, or false if there is no number in the value.
		 */
		public function get_amount( $value ) {
			if ( $this->is_improved_matching() && ! is_numeric( trim( $value ) ) ) {
				$value         = preg_replace( '/[^\d.,-]/', '', html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES, 'UTF-8' ) );
				$last_comma    = strrpos( $value, ',' );
				$last_dot      = strrpos( $value, '.' );
				$is_comma_only = ( false !== $last_comma && false === $last_dot );
				if (
					( false !== $last_comma && false !== $last_dot && $last_comma > $last_dot ) ||
					( $is_comma_only && ! preg_match( '/^-?\d{1,3}(,\d{3})+$/', $value ) )
				) {
					// Decimal comma, e.g., `15,50` or `1.000,50`.
					$value = str_replace( ',', '.', str_replace( '.', '', $value ) );
				} else {
					// Thousands comma, e.g., `1,000` or `1,000.50`.
					$value = str_replace( ',', '', $value );
				}
				return ( is_numeric( $value ) ? $value : false );
			}
			return ( $this->is_number( $value ) ? $value : false );
		}

		/**
		 * Is equal float.
		 *
		 * @version 2.7.0
		 * @since   2.0.0
		 *
		 * @param float $float1 First float to compare.
		 * @param float $float2 Second float to compare.
		 *
		 * @return bool True if floats are equal, false otherwise.
		 */
		public function is_equal_float( $float1, $float2 ) {
			if ( ! $this->is_number( $float1 ) || ! $this->is_number( $float2 ) ) {
				return ( (string) $float1 === (string) $float2 );
			}
			return ( abs( (float) $float1 - (float) $float2 ) < ( defined( 'PHP_FLOAT_EPSILON' ) ? PHP_FLOAT_EPSILON : 0.000000001 ) );
		}

		/**
		 * Add to log.
		 *
		 * @version 2.6.0
		 * @since   2.0.0
		 *
		 * @param string $message Message to add to the log.
		 */
		public function add_to_log( $message ) {
			if ( ! function_exists( 'wc_get_logger' ) ) {
				return;
			}
			$log = wc_get_logger();
			if ( $log ) {
				$log->log(
					'info',
					$message,
					array( 'source' => 'conditional-payment-gateways-for-woocommerce' )
				);
			}
		}

		/**
		 * Available payment gateways.
		 *
		 * @version 2.7.0
		 * @since   2.0.0
		 *
		 * @param array $available_gateways Array of available payment gateways.
		 *
		 * @return array Filtered array of available payment gateways.
		 *
		 * @todo (dev) Notices: `wc_clear_notices()`?
		 * @todo (feature) Require/exclude *all* products (vs at least one product in the cart).
		 * @todo (dev) Notices: `wp_doing_ajax()`?
		 */
		public function available_payment_gateways( $available_gateways ) {
			$all_gateways = $available_gateways;
			$this->hidden = array();

			// Check gateways.
			$is_no_cart_page = $this->is_no_cart_page();
			foreach ( $this->get_modules() as $module ) {
				if ( $is_no_cart_page && $module->is_cart_condition() ) {
					continue;
				}

				// The cart or the customer may have changed since the last check in the same request.
				$module->refresh_current_value();

				foreach ( $module->get_submodules() as $submodule ) {
					if ( 'yes' === $module->get_option( $submodule, 'enabled', false, 'no' ) ) {
						$values = $module->get_option( $submodule, false, false, array() );
						if ( ! empty( $values ) ) {
							foreach ( $available_gateways as $key => $gateway ) {
								$value = (
									isset( $values[ $key ] ) && ! $module->is_empty_value( $values[ $key ] ) ?
									(
										is_array( $values[ $key ] ) ?
										$values[ $key ] :
										do_shortcode( $values[ $key ] )
									) :
									false
								);
								if ( in_array( $submodule, array( 'min', 'max' ), true ) ) {
									$value = $this->get_amount( $value );
								}
								if ( ! $module->is_empty_value( $value ) ) {
									$result = $module->process( $value );
									if ( ! $this->is_active( $submodule, $result, $value ) ) {
										$this->hide_gateway(
											$available_gateways,
											$key,
											array(
												'module'    => $module,
												'submodule' => $submodule,
												'gateway'   => $gateway,
												'value'     => $value,
												'result'    => $result,
											)
										);
									}
								}
							}
						}
					}
				}
			}

			// E.g., combined rules, fallback gateway.
			$available_gateways = apply_filters( 'alg_wc_cpg_available_gateways', $available_gateways, $all_gateways );

			// Gateways that were put back are not hidden.
			$this->hidden       = array_diff_key( $this->hidden, $available_gateways );
			$this->is_none_left = ( empty( $available_gateways ) && ! empty( $this->hidden ) );
			$notices            = array_values( array_filter( wp_list_pluck( $this->hidden, 'notice' ), 'strlen' ) );

			$this->notices = $notices;

			$this->log_hidden_gateways();

			// Add notices.
			if ( ! empty( $notices ) && is_checkout() && wp_doing_ajax() ) {
				if ( $this->is_placing_order() ) {
					$this->checkout_notices = $notices;
				} else {
					$this->add_notices( $notices );
				}
			}

			return $available_gateways;
		}

		/**
		 * Is the gateway active, i.e., does the condition allow it.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param string $submodule Submodule.
		 * @param mixed  $result    Result of the module's `process()`.
		 * @param mixed  $value     Value from the settings.
		 *
		 * @return bool
		 */
		public function is_active( $submodule, $result, $value ) {
			switch ( $submodule ) {
				case 'incl':
					return $result;
				case 'excl':
					return ! $result;
				case 'min':
					return ( $this->is_equal_float( $result, $value ) || $result > $value );
				case 'max':
					return ( $this->is_equal_float( $result, $value ) || $result < $value );
			}
			return true;
		}

		/**
		 * Hide gateway.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param array  $available_gateways Available gateways (by reference).
		 * @param string $key                Gateway key.
		 * @param array  $args               Condition: `module`, `submodule`, `gateway`, `value`, `result`; or `title`, `notice`.
		 */
		public function hide_gateway( &$available_gateways, $key, $args ) {
			if (
				! isset( $available_gateways[ $key ] ) ||
				(
					'no' !== get_option( 'alg_wc_cpg_leave_at_least_one_gateway', 'no' ) &&
					count( $available_gateways ) <= 1
				)
			) {
				return;
			}

			if ( isset( $args['module'] ) ) {
				$module    = $args['module'];
				$submodule = $args['submodule'];
				if ( $this->do_debug ) {
					$this->add_to_log(
						sprintf(
							/* Translators: %1$s: Module, %2$s: Submodule, %3$s: Key. */
							__( '[%1$s > %2$s] Disabling: %3$s;', 'conditional-payment-gateways-for-woocommerce' ),
							$module->get_title(),
							$submodule,
							$key
						)
					);
				}
				$args['title']  = $module->get_title() . ' > ' . $module->get_submodule_title( $submodule );
				$args['notice'] = (
					'yes' === $module->get_option( $submodule, 'notice_enabled', false, 'yes' ) ?
					$module->get_notice(
						$submodule,
						$args['gateway'],
						( is_array( $args['value'] ) ? implode( ', ', $args['value'] ) : $args['value'] ),
						$args['result']
					) :
					''
				);
			}

			$this->hidden[ $key ] = $args;
			unset( $available_gateways[ $key ] );
		}

		/**
		 * Log hidden gateways, i.e., which condition hid each gateway.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function log_hidden_gateways() {
			if ( empty( $this->hidden ) || 'yes' !== get_option( 'alg_wc_cpg_log_hidden', 'no' ) ) {
				return;
			}
			foreach ( $this->hidden as $key => $args ) {
				$gateway_title = wp_strip_all_tags( $args['gateway']->get_title() ) . " ({$key})";
				$message       = (
					isset( $args['module'] ) ?
					sprintf(
						/* Translators: %1$s: Gateway title, %2$s: Condition title, %3$s: Value from the settings, %4$s: Current value. */
						__( '%1$s was hidden by "%2$s". Set to: %3$s. Now: %4$s.', 'conditional-payment-gateways-for-woocommerce' ),
						$gateway_title,
						$args['title'],
						$args['module']->get_log_value( $args['value'] ),
						$args['module']->get_log_value( $args['module']->get_current_value() )
					) :
					sprintf(
						/* Translators: %1$s: Gateway title, %2$s: Condition title. */
						__( '%1$s was hidden by "%2$s".', 'conditional-payment-gateways-for-woocommerce' ),
						$gateway_title,
						$args['title']
					)
				);
				if ( ! in_array( $message, $this->logged, true ) ) {
					$this->logged[] = $message;
					$this->add_to_log( $message );
				}
			}
		}

		/**
		 * Get message for the customer when the conditions leave no gateway.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return string
		 */
		public function get_no_gateways_message() {
			return (
				$this->is_none_left ?
				wp_kses_post( do_shortcode( get_option( 'alg_wc_cpg_no_gateways_message', '' ) ) ) :
				''
			);
		}

		/**
		 * No gateways message.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param string $message WooCommerce message.
		 *
		 * @return string
		 */
		public function no_gateways_message( $message ) {
			$no_gateways_message = $this->get_no_gateways_message();
			return ( '' !== $no_gateways_message ? $no_gateways_message : $message );
		}

		/**
		 * Is the order being placed (classic checkout).
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return bool
		 */
		public function is_placing_order() {
			return (
				did_action( 'woocommerce_before_checkout_process' ) ||
				( isset( $_GET['wc-ajax'] ) && 'checkout' === $_GET['wc-ajax'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			);
		}

		/**
		 * Add notices.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param array $notices Notices.
		 */
		public function add_notices( $notices ) {
			$notice_type = get_option( 'alg_wc_cpg_notice_type', 'notice' );
			foreach ( $notices as $notice ) {
				if ( ! wc_has_notice( $notice, $notice_type ) ) {
					wc_add_notice( $notice, $notice_type );
				}
			}
		}

		/**
		 * Add notices when the order is being placed.
		 *
		 * Only if the order is refused for some other reason. Otherwise a notice in the "Error" style
		 * would stop the order, and other notices would be shown on the next page the customer opens.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param array    $data   Posted data.
		 * @param WP_Error $errors Validation errors.
		 */
		public function add_checkout_notices( $data, $errors ) {
			if (
				! empty( $this->checkout_notices ) &&
				(
					( is_wp_error( $errors ) && $errors->has_errors() ) ||
					wc_notice_count( 'error' ) > 0
				)
			) {
				$this->add_notices( $this->checkout_notices );
			}
			$this->checkout_notices = array();
		}
	}

endif;

return new Alg_WC_CPG_Core();
