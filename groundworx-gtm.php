<?php
/**
 * Plugin Name: Groundworx GTM
 * Description: Adds Google Tag Manager to your site using native WordPress hooks. Lets you exclude tracking for specific user roles.
 * Version: 1.1.0
 * Plugin URI: https://wordpress.org/plugins/groundworx-gtm
 * Requires at least: 5.2
 * Tested up to: 6.9
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author: Groundworx
 * Author URI: https://groundworx.dev
 * Text Domain: groundworx-gtm
 * Donate link: https://ko-fi.com/groundworx
 * GitHub URI: https://github.com/groundworx-dev/groundworx-gtm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Groundworx_GTM {

	/** Option keys. */
	const OPTION_GTM_ID         = 'groundworx_gtm_id';
	const OPTION_EXCLUDED_ROLES = 'groundworx_gtm_excluded_roles';

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_admin_menu' ], 5 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_scripts' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_action( 'admin_notices', [ $this, 'admin_notice_theme_check' ] );
		add_action( 'wp_head', [ $this, 'inject_head_script' ], 0 );
		add_action( 'wp_body_open', [ $this, 'inject_noscript_body' ], 0 );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [ $this, 'add_plugin_action_links' ] );
	}

	/**
	 * Add settings link to plugin action links.
	 */
	public function add_plugin_action_links( $links ) {
		array_unshift( $links, '<a href="' . admin_url( 'admin.php?page=gwx-gtm' ) . '">' . __( 'Settings', 'groundworx-gtm' ) . '</a>' );
		return $links;
	}

	/**
	 * Register the top-level Groundworx menu and GTM submenu.
	 */
	public function register_admin_menu() {
		global $groundworx_menu_registered;

		if ( empty( $groundworx_menu_registered ) ) {
			add_menu_page(
				__( 'Groundworx', 'groundworx-gtm' ),
				__( 'Groundworx', 'groundworx-gtm' ),
				'manage_options',
				'gwx-settings',
				'__return_null',
				'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-5.707 -5 70 90"><g><path d="M40.271,32.641c.548,1.594.85,3.301.85,5.078,0,8.634-7.024,15.658-15.658,15.658s-15.658-7.024-15.658-15.658c0-8.531,6.859-15.485,15.351-15.65l3.106-9.657c-.92-.101-1.853-.156-2.799-.156-14.063,0-25.463,11.4-25.463,25.463s11.4,25.463,25.463,25.463,25.463-11.4,25.463-25.463c0-3.346-.652-6.539-1.825-9.466l-8.83,4.389Z" fill="currentColor"/><path d="M29.649,80c-3.745,0-7.497-.688-11.1-2.067l3.507-9.157c5.287,2.025,11.046,1.87,16.216-.437,5.171-2.306,9.133-6.488,11.158-11.775l9.157,3.507c-2.962,7.733-8.758,13.849-16.32,17.223-4.039,1.802-8.325,2.706-12.619,2.706Z" fill="currentColor"/><polygon points="38.968 0 45.082 12.381 58.238 16.575 28.957 31.127 38.968 0" fill="currentColor"/></g></svg>' ),
				81
			);
			$groundworx_menu_registered = true;
		}

		add_submenu_page(
			'gwx-settings',
			__( 'GTM', 'groundworx-gtm' ),
			__( 'GTM', 'groundworx-gtm' ),
			'manage_options',
			'gwx-gtm',
			[ $this, 'render_settings_page' ]
		);

		// Remove the auto-generated duplicate submenu item.
		remove_submenu_page( 'gwx-settings', 'gwx-settings' );
	}

	/**
	 * Render the GTM settings page.
	 */
	public function render_settings_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Google Tag Manager', 'groundworx-gtm' ); ?></h1>
			<div id="groundworx-gtm-settings"></div>
		</div>
		<?php
	}

	/**
	 * Enqueue admin scripts for settings page.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'groundworx_page_gwx-gtm' !== $hook ) {
			return;
		}

		$asset_file = plugin_dir_path( __FILE__ ) . 'build/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = include $asset_file;

		wp_enqueue_script(
			'groundworx-gtm-admin',
			plugins_url( 'build/index.js', __FILE__ ),
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'groundworx-gtm-admin',
			plugins_url( 'build/index.css', __FILE__ ),
			[ 'wp-components' ],
			$asset['version']
		);
	}

	/**
	 * Register REST API routes.
	 */
	public function register_rest_routes() {
		register_rest_route( 'groundworx-gtm/v1', '/settings', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'rest_get_settings' ],
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			],
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'rest_save_settings' ],
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			],
		] );
	}

	/**
	 * REST GET callback.
	 */
	public function rest_get_settings() {
		$roles = [];
		foreach ( wp_roles()->roles as $key => $role ) {
			$roles[] = [
				'key'  => $key,
				'name' => $role['name'],
			];
		}

		return rest_ensure_response( [
			'gtmId'         => get_option( self::OPTION_GTM_ID, '' ),
			'excludedRoles' => get_option( self::OPTION_EXCLUDED_ROLES, [] ),
			'roles'         => $roles,
		] );
	}

	/**
	 * REST POST callback.
	 */
	public function rest_save_settings( $request ) {
		$params = $request->get_json_params();

		if ( isset( $params['gtmId'] ) ) {
			update_option( self::OPTION_GTM_ID, sanitize_text_field( $params['gtmId'] ) );
		}

		if ( isset( $params['excludedRoles'] ) ) {
			$roles = array_filter( (array) $params['excludedRoles'], function ( $role ) {
				return is_string( $role ) && preg_match( '/^[a-z0-9_]+$/', $role );
			} );
			update_option( self::OPTION_EXCLUDED_ROLES, array_values( $roles ) );
		}

		return rest_ensure_response( [
			'success'       => true,
			'gtmId'         => get_option( self::OPTION_GTM_ID, '' ),
			'excludedRoles' => get_option( self::OPTION_EXCLUDED_ROLES, [] ),
		] );
	}

	/**
	 * Check if the current user should be excluded from tracking.
	 */
	private function should_exclude_user() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$excluded_roles = get_option( self::OPTION_EXCLUDED_ROLES, [] );
		$user           = wp_get_current_user();

		if ( is_multisite() && in_array( 'administrator', $excluded_roles, true ) && is_super_admin( $user->ID ) ) {
			return true;
		}

		foreach ( (array) $user->roles as $role ) {
			if ( in_array( $role, $excluded_roles, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Inject GTM head script.
	 */
	public function inject_head_script() {
		if ( $this->should_exclude_user() ) {
			return;
		}

		$gtm_id = get_option( self::OPTION_GTM_ID, '' );
		if ( ! $gtm_id ) {
			return;
		}

		echo "<!-- GTM Head -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start': new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $gtm_id ) . "');</script>
<!-- End GTM Head -->";
	}

	/**
	 * Inject GTM noscript body fallback.
	 */
	public function inject_noscript_body() {
		if ( $this->should_exclude_user() ) {
			return;
		}

		$gtm_id = get_option( self::OPTION_GTM_ID, '' );
		if ( ! $gtm_id ) {
			return;
		}

		echo "<!-- GTM Body -->
<noscript><iframe src='https://www.googletagmanager.com/ns.html?id=" . esc_attr( $gtm_id ) . "' height='0' width='0' style='display:none;visibility:hidden'></iframe></noscript>
<!-- End GTM Body -->";
	}

	/**
	 * Admin notice if theme doesn't support wp_body_open.
	 */
	public function admin_notice_theme_check() {
		if ( ! has_action( 'wp_body_open' ) ) {
			echo '<div class="notice notice-warning is-dismissible">
			<p><strong>' . esc_html__( 'Groundworx GTM Warning:', 'groundworx-gtm' ) . '</strong> ' .
				sprintf(
					esc_html__(
						'Your active theme does not call %1$s. The %2$s GTM fallback may not be injected properly. Please ensure your theme includes %3$s right after the opening %4$s tag.',
						'groundworx-gtm'
					),
					'<code>wp_body_open()</code>',
					'<code>&lt;noscript&gt;</code>',
					'<code>wp_body_open()</code>',
					'<code>&lt;body&gt;</code>'
				) .
			'</p></div>';
		}
	}
}

new Groundworx_GTM();
