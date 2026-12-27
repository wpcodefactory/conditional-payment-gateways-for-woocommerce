<?php
/**
 * Conditional Payment Gateways for WooCommerce - Module - Date Time
 *
 * @version 2.7.1
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways\Modules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Module_Date_Time' ) ) :

	class Alg_WC_CPG_Module_Date_Time extends Alg_WC_CPG_Module {

		/**
		 * get_id.
		 *
		 * @version 2.7.0
		 * @since   2.0.0
		 */
		function get_id() {
			return 'date_time';
		}

		/**
		 * get_default_priority.
		 *
		 * @version 2.3.0
		 * @since   2.0.0
		 */
		function get_default_priority() {
			return 100;
		}

		/**
		 * get_title.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_title() {
			return __( 'Date/Time', 'conditional-payment-gateways-for-woocommerce' );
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
			return __( 'Hides payment gateways by current date and time.', 'conditional-payment-gateways-for-woocommerce' );
		}

		/**
		 * get_default_notice.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_default_notice( $submodule ) {
			return __( 'Currently "%gateway_title%" is not available.', 'conditional-payment-gateways-for-woocommerce' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		}

		/**
		 * get_settings_notes.
		 *
		 * @version 2.2.0
		 * @since   2.0.0
		 *
		 * @todo    (dev) fix: hyphen is not allowed
		 */
		function get_settings_notes() {
			return array(
				sprintf(
					/* translators: %1$s: Date format, %2$s: Hyphen symbol */
					__( 'Options must be set as date range(s) in %1$s format, i.e., dates must be separated with the hyphen %2$s symbol.', 'conditional-payment-gateways-for-woocommerce' ),
					'<code>from-to</code>',
					'<code>-</code>'
				),
				sprintf(
					/* translators: %s: Example list of date ranges */
					__( 'You can add multiple date ranges, one per line (algorithm stops on first matching date range), i.e.: %s', 'conditional-payment-gateways-for-woocommerce' ),
					'<pre' . $this->get_pre_style() . '>' . implode( PHP_EOL, array( 'from1-to1', 'from2-to2' ) ) . '</pre>'
				),
				sprintf(
					/* translators: %1$s: PHP strtotime() function page link, %2$s: Hyphen symbol, %3$s: "from", %4$s: "to" */
					__( 'Dates can be set in any format parsed by the PHP %1$s function, except you can\'t use hyphen %2$s symbol, as it\'s reserved for separating %3$s and %4$s values.', 'conditional-payment-gateways-for-woocommerce' ),
					'<a target="_blank" href="https://www.php.net/manual/en/function.strtotime.php"><code>strtotime()</code></a>',
					'<code>-</code>',
					'<code>from</code>',
					'<code>to</code>'
				),
				sprintf(
					/* translators: %s: Current date */
					__( 'Current date: %s', 'conditional-payment-gateways-for-woocommerce' ),
					'<code>' . date( 'Y/m/d H:i:s', current_time( 'timestamp' ) ) . '</code>' // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				),
			);
		}

		/**
		 * get_settings_examples.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function get_settings_examples( $submodule ) {
			switch ( $submodule ) {
				case 'incl':
					return array(
						sprintf(
							/* translators: %s: Example time range */
							__( 'Enable payment gateway only before 3:00 PM each day: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . '00:00:00-14:59:59' . '</pre>'
						),
						sprintf(
							/* translators: %s: Example time range */
							__( 'Enable payment gateway only before 3:00 PM each day, or before 5:00 PM on Mondays: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . implode( PHP_EOL, array( '00:00:00-14:59:59', 'Monday 00:00:00-Monday 16:59:59' ) ) . '</pre>'
						),
						sprintf(
							/* translators: %s: Example date range */
							__( 'Enable payment gateway for the summer months only: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . 'first day of June - last day of August 23:59:59' . '</pre>'
						),
						sprintf(
							/* translators: %s: Example date range */
							__( 'Enable payment gateway for the February only: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . 'first day of February - last day of February 23:59:59' . '</pre>'
						),
					);
				case 'excl':
					return array(
						sprintf(
							/* translators: %s: Example time range */
							__( 'Disable payment gateway each day after 4:00 PM: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . '16:00:00-23:59:59' . '</pre>'
						),
						sprintf(
							/* translators: %s: Example time range */
							__( 'Disable payment gateway each day after 4:00 PM, and for the whole day on weekends: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . implode( PHP_EOL, array( '16:00:00-23:59:59', 'Saturday 00:00:00-Saturday 23:59:59', 'Sunday 00:00:00-Sunday 23:59:59' ) ) . '</pre>'
						),
						sprintf(
							/* translators: %s: Example date range */
							__( 'Disable payment gateway for the summer months: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . 'first day of June - last day of August 23:59:59' . '</pre>'
						),
						sprintf(
							/* translators: %s: Example date range */
							__( 'Disable payment gateway for the February: %s', 'conditional-payment-gateways-for-woocommerce' ),
							'<pre' . $this->get_pre_style() . '>' . 'first day of February - last day of February 23:59:59' . '</pre>'
						),
					);
			}
		}

		/**
		 * split_range.
		 *
		 * Same as splitting by the hyphen, but dates like `2026-12-24` can be used too.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function split_range( $range ) {
			$date = '\d{4}-\d{1,2}-\d{1,2}(?:[ T]+\d[\d:]*)?';
			if ( preg_match( "/^({$date})\s*-\s*({$date})$/", $range, $matches ) ) {
				return array( $matches[1], $matches[2] );
			}
			return array_map( 'trim', explode( '-', $range ) );
		}

		/**
		 * has_year.
		 *
		 * Four digits are not always a year: `2200` is a time (10 PM).
		 *
		 * @version 2.7.1
		 * @since   2.7.1
		 */
		function has_year( $range ) {
			foreach ( $range as $part ) {
				$date = date_parse( $part );
				if ( false !== $date['year'] ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * is_in_range.
		 *
		 * Also works for ranges that go over midnight, over the end of the week, or over the end of the year.
		 *
		 * @version 2.7.1
		 * @since   2.7.0
		 */
		function is_in_range( $range, $start_time, $end_time, $current_time ) {
			if ( false === $start_time || false === $end_time ) {
				return false;
			}
			if ( $start_time <= $end_time || $this->has_year( $range ) ) {
				return ( $current_time >= $start_time && $current_time <= $end_time );
			}
			if ( preg_match( '/^(mon|tue|wed|thu|fri|sat|sun)/i', $range[0] ) ) {
				return ( $current_time >= $start_time - WEEK_IN_SECONDS && $current_time <= $end_time );
			}
			return ( $current_time >= $start_time || $current_time <= $end_time );
		}

		/**
		 * get_value_warnings.
		 *
		 * @version 2.7.1
		 * @since   2.7.0
		 */
		function get_value_warnings( $value ) {
			$warnings = array();
			if ( ! is_string( $value ) || false !== strpos( $value, '[' ) ) {
				return $warnings;
			}
			$is_improved = alg_wc_cpg()->core->is_improved_matching();
			$monday      = strtotime( 'Monday 00:00:00', current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			foreach ( array_filter( array_map( 'trim', explode( "\n", $value ) ), 'strlen' ) as $line ) {
				$range = $this->split_range( $line );
				$code  = '<code>' . esc_html( $line ) . '</code>';
				if ( 2 !== count( $range ) || false === strtotime( $range[0], $monday ) || false === strtotime( $range[1], $monday ) ) {
					/* translators: %s: Line of the setting */
					$warnings[] = sprintf( __( '%s is not a date range, so it is ignored.', 'conditional-payment-gateways-for-woocommerce' ), $code );
				} elseif ( ! $is_improved && 2 !== count( explode( '-', $line ) ) ) {
					/* translators: %1$s: Line of the setting, %2$s: Date example */
					$warnings[] = sprintf( __( '%1$s is ignored. Write dates without hyphens, e.g., %2$s.', 'conditional-payment-gateways-for-woocommerce' ), $code, '<code>2026/12/24</code>' ) . ' ' . $this->get_improved_matching_note();
				} elseif ( ! $is_improved && strtotime( $range[0], $monday ) > strtotime( $range[1], $monday ) && ! $this->has_year( $range ) ) {
					/* translators: %s: Line of the setting */
					$warnings[] = sprintf( __( '%s starts after it ends, so it does not work. Split it into two lines.', 'conditional-payment-gateways-for-woocommerce' ), $code ) . ' ' . $this->get_improved_matching_note();
				} elseif ( ! $is_improved && $this->is_weekday_range( $range ) ) {
					/* translators: %s: Line of the setting */
					$warnings[] = sprintf( __( '%s works on its first day only. Use one line for each day.', 'conditional-payment-gateways-for-woocommerce' ), $code ) . ' ' . $this->get_improved_matching_note();
				}
			}
			return $warnings;
		}

		/**
		 * is_weekday_range.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function is_weekday_range( $range ) {
			$days = array();
			foreach ( $range as $part ) {
				if ( ! preg_match( '/^(mon|tue|wed|thu|fri|sat|sun)/i', $part, $matches ) ) {
					return false;
				}
				$days[] = strtolower( $matches[1] );
			}
			return ( $days[0] !== $days[1] );
		}

		/**
		 * get_log_value.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		function get_log_value( $value ) {
			return (
				is_int( $value ) ?
				date( 'l Y/m/d H:i:s', $value ) : // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				parent::get_log_value( $value )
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
				$this->current_value = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
			}
			return $this->current_value;
		}

		/**
		 * process.
		 *
		 * @version 2.6.0
		 * @since   2.0.0
		 */
		function process( $value ) {
			$current_value = $this->get_current_value();
			$value         = array_map( 'trim', explode( "\n", $value ) );
			$is_improved   = alg_wc_cpg()->core->is_improved_matching();
			foreach ( $value as $_value ) {
				$_value = ( $is_improved ? $this->split_range( $_value ) : array_map( 'trim', explode( '-', $_value ) ) );
				if ( 2 === count( $_value ) ) {
					$start_time  = strtotime( $_value[0], $current_value );
					$end_time    = strtotime( $_value[1], $current_value );
					$is_in_range = (
						$is_improved ?
						$this->is_in_range( $_value, $start_time, $end_time, $current_value ) :
						( $current_value >= $start_time && $current_value <= $end_time )
					);
					if ( alg_wc_cpg()->core->do_debug ) {
						$_value = sprintf(
							/* translators: %1$s: Start date/time, %2$s: End date/time */
							__( 'from %1$s to %2$s', 'conditional-payment-gateways-for-woocommerce' ),
							date( 'Y/m/d H:i:s', $start_time ), // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
							date( 'Y/m/d H:i:s', $end_time ) // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
						);
						alg_wc_cpg()->core->add_to_log(
							sprintf(
								/* translators: %1$s: Module title, %2$s: Value, %3$s: Current value, %4$s: Result */
								__( '[%1$s] Value: %2$s; Current: %3$s; Result: %4$s;', 'conditional-payment-gateways-for-woocommerce' ),
								$this->get_title(),
								$_value,
								date( 'Y/m/d H:i:s', $current_value ), // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
								( $is_in_range ? 'yes' : 'no' )
							)
						);
					}
					if ( $is_in_range ) {
						return true;
					}
				}
			}
			return false;
		}
	}

endif;

return new Alg_WC_CPG_Module_Date_Time();
