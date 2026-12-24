<?php
/**
 * Conditional Payment Gateways for WooCommerce - Module - Customer IP
 *
 * @version 2.7.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways\Modules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Module_Customer_IP' ) ) :

	class Alg_WC_CPG_Module_Customer_IP extends Alg_WC_CPG_Module {

		/**
		 * get_id.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_id() {
			return 'ip';
		}

		/**
		 * get_title.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_title() {
			return __( 'Customer IP', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * process.
		 *
		 * @version 2.2.2
		 * @since   2.2.2
		 */
		function process( $value ) {
			$current_ip = $this->get_current_value();
			$ips        = array_map( 'trim', explode( "\n", $value ) );
			$result     = ( false === strpos( $value, '/' ) ?
			( in_array( $current_ip, $ips ) || $this->process_cidr( $current_ip, $ips ) ) :
			$this->process_cidr( $current_ip, $ips )
			);
			if ( alg_wc_cpg()->core->do_debug ) {
				alg_wc_cpg()->core->add_to_log(
					sprintf(
						/* translators: %1$s: Module title, %2$s: Value, %3$s: Current value, %4$s: Result */
						__( '[%1$s] Value: %2$s; Current: %3$s; Result: %4$s;', 'conditional-payment-gateways-for-woocommerce' ),
						$this->get_title(),
						implode( ',', $ips ),
						$current_ip,
						( $result ? 'yes' : 'no' )
					)
				);
			}
			return $result;
		}

		/**
		 * process_cidr.
		 *
		 * @version 2.6.0
		 * @since   2.2.2
		 *
		 * @see     https://gist.github.com/jonavon/2028872
		 */
		function process_cidr( $current_ip, $ips ) {
			if ( ! class_exists( 'Alg_WC_CPG_CIDR' ) ) {
				require_once alg_wc_cpg()->plugin_path() . '/includes/class-alg-wc-cpg-cidr.php';
			}
			$result = false;
			foreach ( $ips as $ip ) {
				$ip_parts = count( explode( '/', $ip ) );
				if ( 1 == $ip_parts ) {
					if ( $current_ip == $ip || $this->is_same_ipv6( $current_ip, $ip ) ) {
						$result = true;
						break;
					}
				} elseif ( 2 == $ip_parts ) {
					if ( $this->is_ip_in_range( $current_ip, $ip ) ) {
						$result = true;
						break;
					}
				}
			}
			return $result;
		}

		/**
		 * is_same_ipv6.
		 *
		 * The same IPv6 address can be written in different ways.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function is_same_ipv6( $ip1, $ip2 ) {
			return (
				alg_wc_cpg()->core->is_improved_matching() &&
				filter_var( $ip1, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) &&
				filter_var( $ip2, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) &&
				inet_pton( $ip1 ) === inet_pton( $ip2 )
			);
		}

		/**
		 * is_ip_in_range.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function is_ip_in_range( $current_ip, $range ) {
			list( $network, $bits ) = array_map( 'trim', explode( '/', $range ) );
			if (
				false !== strpos( $network, ':' ) &&
				( (int) $bits > 32 || alg_wc_cpg()->core->is_improved_matching() )
			) {
				return $this->is_ip_in_ipv6_range( $current_ip, $network, $bits );
			}
			if ( (int) $bits < 0 || (int) $bits > 32 ) {
				return false;
			}
			if (
				alg_wc_cpg()->core->is_improved_matching() &&
				( ! filter_var( $network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) || ! ctype_digit( $bits ) )
			) {
				return false;
			}
			return Alg_WC_CPG_CIDR::IPisWithinCIDR( $current_ip, $range );
		}

		/**
		 * is_ip_in_ipv6_range.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function is_ip_in_ipv6_range( $current_ip, $network, $bits ) {
			if (
				! filter_var( $current_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ||
				! filter_var( $network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ||
				! ctype_digit( $bits ) ||
				(int) $bits > 128
			) {
				return false;
			}
			$current_ip = unpack( 'C*', inet_pton( $current_ip ) );
			$network    = unpack( 'C*', inet_pton( $network ) );
			$bits       = (int) $bits;
			foreach ( $network as $i => $byte ) {
				if ( $bits <= 0 ) {
					break;
				}
				$mask = ( $bits >= 8 ? 0xFF : ( 0xFF << ( 8 - $bits ) ) & 0xFF );
				if ( ( $byte & $mask ) !== ( $current_ip[ $i ] & $mask ) ) {
					return false;
				}
				$bits -= 8;
			}
			return true;
		}

		/**
		 * get_value_warnings.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function get_value_warnings( $value ) {
			$warnings = array();
			if ( ! is_string( $value ) || false !== strpos( $value, '[' ) ) {
				return $warnings;
			}
			foreach ( array_filter( array_map( 'trim', explode( "\n", $value ) ), 'strlen' ) as $line ) {
				$parts = array_map( 'trim', explode( '/', $line ) );
				$is_v6 = (bool) filter_var( $parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 );
				if (
					count( $parts ) > 2 ||
					! filter_var( $parts[0], FILTER_VALIDATE_IP ) ||
					( isset( $parts[1] ) && ( ! ctype_digit( $parts[1] ) || (int) $parts[1] > ( $is_v6 ? 128 : 32 ) ) )
				) {
					$warnings[] = sprintf(
						/* translators: %s: Line of the setting */
						__( '%s is not an IP address or a range.', 'conditional-payment-gateways-for-woocommerce' ),
						'<code>' . esc_html( $line ) . '</code>'
					);
				} elseif ( $is_v6 && isset( $parts[1] ) && (int) $parts[1] <= 32 && ! alg_wc_cpg()->core->is_improved_matching() ) {
					$warnings[] = sprintf(
						/* translators: %s: Line of the setting */
						__( '%s matches every visitor with an IPv6 address, not only this range.', 'conditional-payment-gateways-for-woocommerce' ),
						'<code>' . esc_html( $line ) . '</code>'
					) . ' ' . $this->get_improved_matching_note();
				}
			}
			return $warnings;
		}

		/**
		 * get_default_priority.
		 *
		 * @version 2.3.0
		 * @since   2.0.0
		 */
		function get_default_priority() {
			return 200;
		}

		/**
		 * get_desc.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @todo    (desc) better desc?
		 */
		function get_desc() {
			return __( 'Hides payment gateways by current customer IP.', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * get_default_notice.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_default_notice( $submodule ) {
			return __( '"%gateway_title%" is not available for your IP address.', 'conditional-payment-gateways-for-woocommerce' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		}

		/**
		 * get_settings_notes.
		 *
		 * @version 2.3.0
		 * @since   2.0.0
		 *
		 * @todo    (desc) CIDR: add link to https://en.wikipedia.org/wiki/Classless_Inter-Domain_Routing
		 */
		function get_settings_notes() {
			return array(
				sprintf(
					/* translators: %s: Example list of IPs */
					__( 'Options must be set as a list of IPs, one IP per line, accepts CIDR ranges, e.g.: %s', 'conditional-payment-gateways-for-woocommerce' ),
					'<pre' . $this->get_pre_style() . '>' . implode( PHP_EOL, array( '127.0.0.1', '172.16.0.9', '192.0.0.7', '10.0.0.0/8' ) ) . '</pre>'
				),
			);
		}

		/**
		 * get_current_value.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @todo    (feature) wildcards, etc.
		 */
		function get_current_value() {
			if ( ! isset( $this->current_value ) ) {
				$this->current_value = WC_Geolocation::get_ip_address();
			}
			return $this->current_value;
		}
	}

endif;

return new Alg_WC_CPG_Module_Customer_IP();
