<?php
/**
 * Conditional Payment Gateways for WooCommerce - Settings
 *
 * @version 2.7.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Conditional_Payment_Gateways\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CPG_Settings' ) ) :

	/**
	 * Alg_WC_CPG_Settings class.
	 *
	 * @version 2.7.0
	 * @since   2.0.0
	 */
	class Alg_WC_CPG_Settings extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 2.7.0
		 * @since   2.0.0
		 */
		public function __construct() {
			$this->id    = 'alg_wc_cpg';
			$this->label = __( 'Conditional Payment Gateways', 'conditional-payment-gateways-for-woocommerce' );
			parent::__construct();

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cpg-settings-section.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cpg-settings-general.php';
			do_action( 'alg_wc_cpg_settings_sections' );
			foreach ( alg_wc_cpg()->core->get_modules() as $module ) {
				new Alg_WC_CPG_Settings_Section( $module->get_id(), $module->get_title(), $module );
			}

			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

			// Header.
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

			// Output.
			add_action( 'woocommerce_admin_field_alg_wc_cpg_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_cpg_card_end', array( $this, 'output_card_end' ) );
			add_action( 'woocommerce_admin_field_alg_wc_cpg_pro_row', array( $this, 'output_pro_row' ) );
			add_action( 'woocommerce_admin_field_alg_wc_cpg_pro_card', array( $this, 'output_pro_card' ) );
		}

		/**
		 * Is it the plugin's settings tab?
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return bool
		 */
		public function is_plugin_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			return (
				isset( $_GET['page'], $_GET['tab'] ) &&
				'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
				$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Enqueue admin scripts.
		 *
		 * @version 2.7.0
		 * @since   2.1.0
		 *
		 * @param string $hook The current admin page hook.
		 */
		public function enqueue_admin_scripts( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
				return;
			}

			// Styles.
			wp_enqueue_style(
				'alg-wc-cpg-admin-settings',
				alg_wc_cpg()->plugin_url() . '/includes/css/alg-wc-cpg-admin.css',
				array(),
				alg_wc_cpg()->version . '.' . filemtime( dirname( __DIR__ ) . '/css/alg-wc-cpg-admin.css' ) // Caches must not serve an older file.
			);

			// Scripts.
			wp_register_script(
				'alg-wc-cpg-admin-settings',
				false,
				array( 'jquery' ),
				alg_wc_cpg()->version,
				true
			);

			wp_enqueue_script( 'alg-wc-cpg-admin-settings' );

			wp_add_inline_script(
				'alg-wc-cpg-admin-settings',
				"jQuery( document ).ready( function () {
					jQuery( '.alg-wc-cpg-select-all' ).click( function ( event ) {
						event.preventDefault();
						jQuery( this ).closest( 'td' ).find( 'select.chosen_select' ).select2( 'destroy' ).find( 'option' ).prop( 'selected', 'selected' ).end().select2();
						return false;
					} );
					jQuery( '.alg-wc-cpg-deselect-all' ).click( function ( event ) {
						event.preventDefault();
						jQuery( this ).closest( 'td' ).find( 'select.chosen_select' ).val( '' ).change();
						return false;
					} );
					jQuery( '.alg-wc-cpg-header nav' ).each( function () {
						var current = this.querySelector( '.current' );
						if ( current && this.scrollWidth > this.clientWidth ) {
							var a = this.getBoundingClientRect(), b = current.getBoundingClientRect();
							this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
						}
					} );
				} );"
			);
		}

		/**
		 * Output the bar at the top of the settings: logo, name, version, links and sections.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function output_header() {
			if ( ! $this->is_plugin_tab() ) {
				return;
			}
			global $current_section;

			$this->remove_library_title();

			$sections = $this->get_sections();
			$has_tabs = ( count( $sections ) > 1 );
			$groups   = $this->get_section_groups( $sections );
			$current  = array();
			foreach ( $groups as $group ) {
				if ( isset( $group['sections'][ (string) $current_section ] ) ) {
					$current = $group;
				}
			}
			?>
			<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="alg-wc-cpg-header wpfam-woocommerce-layout__header<?php echo ( $has_tabs ? ' has-tabs' : '' ); ?>">
				<div class="alg-wc-cpg-header__top">
					<img src="<?php echo esc_url( alg_wc_cpg()->plugin_url() . '/includes/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-cpg-header__name">
						<h1><?php esc_html_e( 'WooCommerce Conditional Payment Methods', 'conditional-payment-gateways-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'conditional-payment-gateways-for-woocommerce' ), alg_wc_cpg()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-cpg-header__links">
						<a href="https://wpfactory.com/docs/conditional-payment-methods/" target="_blank"><?php esc_html_e( 'Documentation', 'conditional-payment-gateways-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'conditional-payment-gateways-for-woocommerce' ); ?></a>
					</div>
				</div>
				<?php if ( $has_tabs ) : ?>
					<nav class="alg-wc-cpg-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'conditional-payment-gateways-for-woocommerce' ); ?>">
						<?php foreach ( $groups as $group ) : ?>
							<a href="<?php echo esc_url( $this->get_section_url( key( $group['sections'] ) ) ); ?>"<?php echo ( $group === $current ? ' class="current" aria-current="' . ( count( $group['sections'] ) > 1 ? 'true' : 'page' ) . '"' : '' ); ?>><?php echo esc_html( $group['title'] ); ?></a>
						<?php endforeach; ?>
					</nav>
					<?php if ( $current && count( $current['sections'] ) > 1 ) : ?>
						<nav class="alg-wc-cpg-header__subtabs" aria-label="<?php echo esc_attr( $current['title'] ); ?>">
							<?php foreach ( $current['sections'] as $id => $label ) : ?>
								<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>"<?php echo ( (string) $id === (string) $current_section ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get URL of a settings section.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param string $id Section ID.
		 *
		 * @return string
		 */
		public function get_section_url( $id ) {
			return admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) );
		}

		/**
		 * Get section groups: the tabs in the header.
		 *
		 * A section that is not in a group gets its own tab. The order of the sections is not changed inside a group.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param array $sections Sections.
		 *
		 * @return array
		 */
		public function get_section_groups( $sections ) {
			$titles = array(
				'customer' => __( 'Customer', 'conditional-payment-gateways-for-woocommerce' ),
				'cart'     => __( 'Cart', 'conditional-payment-gateways-for-woocommerce' ),
				'product'  => __( 'Product', 'conditional-payment-gateways-for-woocommerce' ),
			);

			$section_groups = apply_filters(
				'alg_wc_cpg_section_groups',
				array(
					'ip'                     => 'customer',
					'user'                   => 'customer',
					'user_role'              => 'customer',
					'country'                => 'customer',
					'language'               => 'customer',
					'cart_total'             => 'cart',
					'currency'               => 'cart',
					'product'                => 'product',
					'product_cat'            => 'product',
					'product_tag'            => 'product',
					'product_shipping_class' => 'product',
					'product_taxonomy'       => 'product',
					'product_title'          => 'product',
				)
			);

			$groups = array();
			foreach ( $sections as $id => $label ) {
				$group = ( isset( $section_groups[ $id ], $titles[ $section_groups[ $id ] ] ) ? $section_groups[ $id ] : '' );
				$key   = ( '' !== $group ? 'group_' . $group : 'section_' . $id );
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'title'    => ( '' !== $group ? $titles[ $group ] : $label ),
						'sections' => array(),
					);
				}
				$groups[ $key ]['sections'][ $id ] = $label;
			}
			return $groups;
		}

		/**
		 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output sections.
		 *
		 * The sections are tabs in the header.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @see Alg_WC_CPG_Settings::output_header()
		 */
		public function output_sections() {}

		/**
		 * Output.
		 *
		 * Each settings section is printed as a card. The settings themselves are not changed.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function output() {
			global $current_section;

			$fields = array();
			foreach ( $this->get_settings() as $field ) {
				if ( 'title' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_cpg_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_cpg_card_end' );
				}
			}

			// Pro version.
			$pro_box = apply_filters( 'alg_wc_cpg_settings', $this->get_pro_box_html() );
			if ( '' !== $pro_box && '' === (string) $current_section ) {
				$fields = $this->add_pro_fields( $fields );
			}

			echo '<div class="alg-wc-cpg' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-cpg-main">';
			WC_Admin_Settings::output_fields( $fields );
			echo '</div></div>';
		}

		/**
		 * Output card start.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function output_card_start() {
			echo '<div class="alg-wc-cpg-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Get URL of the Pro version.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/conditional-payment-gateways-for-woocommerce/';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Join conditions with "and" and "or" in one rule', 'conditional-payment-gateways-for-woocommerce' ),
				__( 'A fallback gateway when nothing else is left', 'conditional-payment-gateways-for-woocommerce' ),
				__( 'Rules for new and returning customers', 'conditional-payment-gateways-for-woocommerce' ),
				__( 'Rules by coupon', 'conditional-payment-gateways-for-woocommerce' ),
				__( 'Rules by number of items and cart weight', 'conditional-payment-gateways-for-woocommerce' ),
				__( 'Rules for virtual, downloadable and backordered products', 'conditional-payment-gateways-for-woocommerce' ),
			);
			return '<div class="alg-wc-cpg-card alg-wc-cpg-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'conditional-payment-gateways-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'conditional-payment-gateways-for-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * Add fields that show what is in the Pro version. They are disabled and never saved.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param array $fields Fields.
		 *
		 * @return array
		 */
		public function add_pro_fields( $fields ) {
			$result = array();
			foreach ( $fields as $field ) {
				$id = ( isset( $field['id'] ) ? $field['id'] : '' );
				if ( $this->id . '__reset_options' === $id && 'title' === $field['type'] ) {
					$card_start = array_pop( $result );
					$result[]   = array(
						'type'  => 'alg_wc_cpg_pro_card',
						'title' => __( 'Combined Rules', 'conditional-payment-gateways-for-woocommerce' ),
						'desc'  => __( 'One rule with many conditions. For example, hide "Cash on delivery" when the country is Germany and the cart total is at least 200.', 'conditional-payment-gateways-for-woocommerce' ),
						'rows'  => array(),
					);
					$result[]   = array(
						'type'  => 'alg_wc_cpg_pro_card',
						'title' => __( 'More Conditions', 'conditional-payment-gateways-for-woocommerce' ),
						'desc'  => '',
						'rows'  => array(
							__( 'Previous Orders', 'conditional-payment-gateways-for-woocommerce' ) => __( 'New or returning customers.', 'conditional-payment-gateways-for-woocommerce' ),
							__( 'Coupon', 'conditional-payment-gateways-for-woocommerce' )          => __( 'One coupon, a group of coupons, or any coupon.', 'conditional-payment-gateways-for-woocommerce' ),
							__( 'Cart Quantity', 'conditional-payment-gateways-for-woocommerce' )   => __( 'Minimum and maximum number of items.', 'conditional-payment-gateways-for-woocommerce' ),
							__( 'Cart Weight', 'conditional-payment-gateways-for-woocommerce' )     => __( 'Minimum and maximum weight.', 'conditional-payment-gateways-for-woocommerce' ),
							__( 'Product Type', 'conditional-payment-gateways-for-woocommerce' )    => __( 'Virtual, physical, downloadable, and types added by other plugins.', 'conditional-payment-gateways-for-woocommerce' ),
							__( 'Product Stock', 'conditional-payment-gateways-for-woocommerce' )   => __( 'Products in stock or on backorder.', 'conditional-payment-gateways-for-woocommerce' ),
						),
					);
					$result[]   = $card_start;
				}
				$result[] = $field;
				if ( 'alg_wc_cpg_no_gateways_message' === $id ) {
					$result[] = array(
						'type'  => 'alg_wc_cpg_pro_row',
						'title' => __( 'Fallback gateway', 'conditional-payment-gateways-for-woocommerce' ),
						'desc'  => __( 'Shown when your conditions hide all gateways.', 'conditional-payment-gateways-for-woocommerce' ),
					);
				}
			}
			return $result;
		}

		/**
		 * Output a row that is only in the Pro version.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_row( $field ) {
			?>
			<tr>
				<th scope="row" class="titledesc">
					<?php echo esc_html( $field['title'] ); ?>
					<a class="alg-wc-cpg-pro-badge" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Pro', 'conditional-payment-gateways-for-woocommerce' ); ?></a>
				</th>
				<td class="forminp">
					<select disabled aria-label="<?php echo esc_attr( $field['title'] ); ?>"><option><?php esc_html_e( 'None', 'conditional-payment-gateways-for-woocommerce' ); ?></option></select>
					<p class="description"><?php echo esc_html( $field['desc'] ); ?></p>
				</td>
			</tr>
			<?php
		}

		/**
		 * Output a card that is only in the Pro version.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_card( $field ) {
			?>
			<div class="alg-wc-cpg-card is-pro">
				<div class="alg-wc-cpg-pro-head">
					<div>
						<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-cpg-pro-badge"><?php esc_html_e( 'Pro', 'conditional-payment-gateways-for-woocommerce' ); ?></span></h2>
						<?php if ( '' !== $field['desc'] ) : ?>
							<p><?php echo esc_html( $field['desc'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'conditional-payment-gateways-for-woocommerce' ); ?></a>
				</div>
				<?php if ( ! empty( $field['rows'] ) ) : ?>
					<table class="form-table">
						<?php foreach ( $field['rows'] as $title => $desc ) : ?>
							<tr>
								<th scope="row" class="titledesc"><?php echo esc_html( $title ); ?></th>
								<td class="forminp forminp-checkbox"><label><input type="checkbox" disabled> <?php echo esc_html( $desc ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get settings.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function get_settings() {
			global $current_section;
			return array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				array(
					array(
						'title' => __( 'Reset Settings', 'conditional-payment-gateways-for-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'    => __( 'Reset section settings', 'conditional-payment-gateways-for-woocommerce' ),
						'desc'     => '<strong>' . __( 'Reset', 'conditional-payment-gateways-for-woocommerce' ) . '</strong>',
						'desc_tip' => __( 'Check the box and save changes to reset.', 'conditional-payment-gateways-for-woocommerce' ),
						'id'       => $this->id . '_' . $current_section . '_reset',
						'default'  => 'no',
						'type'     => 'checkbox',
					),
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['id'] ) ) {
						$id = explode( '[', $value['id'] );
						delete_option( $id[0] );
					}
				}
				if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
					WC_Admin_Settings::add_message(
						__( 'Your settings have been reset.', 'conditional-payment-gateways-for-woocommerce' )
					);
				} else {
					add_action(
						'admin_notices',
						array( $this, 'admin_notices_settings_reset_success' )
					);
				}
			}
		}

		/**
		 * Admin notices settings reset success.
		 *
		 * @version 2.5.0
		 * @since   2.0.0
		 */
		public function admin_notices_settings_reset_success() {
			echo '<div class="notice notice-success is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'conditional-payment-gateways-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function save() {
			parent::save();
			$this->maybe_reset_settings();
		}
	}

endif;

return new Alg_WC_CPG_Settings();
