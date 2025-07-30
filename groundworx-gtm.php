<?php
/**
 * Plugin Name: Groundworx Google Tag Manager
 * Description: Adds Google Tag Manager to your site using native WordPress hooks. Lets you exclude tracking for specific user roles.
 * Version: 1.0.0
 * Plugin URI: https://wordpress.org/plugins/groundworx-gtm
 * Requires at least: 5.2
 * Tested up to: 6.8
 * Requires PHP: 8.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author: Johanne Courtright
 * Author URI: https://groundworx.dev
 * Donate link: https://ko-fi.com/groundworx
 * GitHub URI: https://github.com/groundworx-dev/groundworx-gtm
 */

if (!defined('ABSPATH')) exit;

class Groundworx_GTM {
	public function __construct() {
		add_action('admin_init', [$this, 'register_settings']);
		add_action('admin_menu', [$this, 'add_settings_menu']);
		add_action('admin_notices', [$this, 'admin_notice_theme_check']);
		add_action('wp_head', [$this, 'inject_head_script'], 0);
		add_action('wp_body_open', [$this, 'inject_noscript_body'], 0);
	}

	public function register_settings() {
		register_setting('groundworx_gtm_options', 'groundworx_gtm_id', [
			'type' => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'capability' => 'manage_options',
		]);

		register_setting('groundworx_gtm_options', 'groundworx_gtm_excluded_roles', [
			'type' => 'array',
			'sanitize_callback' => function ($roles) {
				return array_filter((array) $roles, function ($role) {
					return is_string($role) && preg_match('/^[a-z0-9_]+$/', $role);
				});
			},
			'capability' => 'manage_options',
		]);

		add_settings_section('groundworx_gtm_main', __('Groundworx Google Tag Manager Settings', 'groundworx-gtm'), [$this, 'render_section'], 'groundworx-gtm');

		add_settings_field('gtm_id', __('GTM ID', 'groundworx-gtm'), [$this, 'render_id_field'], 'groundworx-gtm', 'groundworx_gtm_main');
		add_settings_field('groundworx_gtm_excluded_roles', __('Exclude Roles from Tracking', 'groundworx-gtm'), [$this, 'render_roles_field'], 'groundworx-gtm', 'groundworx_gtm_main');
	}

	public function render_section() {
		echo esc_html__('Enter your GTM container ID and specify which user roles should be excluded from tracking.', 'groundworx-gtm');
	}

	public function render_id_field() {
		echo '<input type="text" name="groundworx_gtm_id" value="' . esc_attr(get_option('groundworx_gtm_id', '')) . '" />';
	}

	public function render_roles_field() {
		$selected = get_option('groundworx_gtm_excluded_roles', []);
		$roles = wp_roles()->roles;

		foreach ($roles as $role_key => $role) {
            echo sprintf(
                '<label><input type="checkbox" name="groundworx_gtm_excluded_roles[]" value="%s" %s> %s</label><br>',
                esc_attr($role_key),
                checked(in_array($role_key, $selected), true, false),
                esc_html($role['name'])
            );
		}
	}

	public function add_settings_menu() {
		add_options_page('Groundworx GTM', 'Groundworx GTM', 'manage_options', 'groundworx-gtm', [$this, 'render_settings_page']);
	}

	public function render_settings_page() {
		echo '<div class="wrap"><h1>Groundworx GTM</h1><form method="post" action="options.php">';
		settings_fields('groundworx_gtm_options');
		do_settings_sections('groundworx-gtm');
		submit_button();
		echo '</form></div>';
	}

	private function should_exclude_user() {
        if (!is_user_logged_in()) return false;

        $excluded_roles = get_option('groundworx_gtm_excluded_roles', []);
        $user = wp_get_current_user();

        // Treat super admins as "administrator"
        if (is_multisite() && in_array('administrator', $excluded_roles) && is_super_admin($user->ID)) {
            return true;
        }

        // Check regular roles
        foreach ((array) $user->roles as $role) {
            if (in_array($role, $excluded_roles)) {
                return true;
            }
        }

        return false;
    }

	public function inject_head_script() {
		if ($this->should_exclude_user()) return;
		$gtm_id = get_option('groundworx_gtm_id', '');
		if (!$gtm_id) return;

		echo "<!-- GTM Head -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start': new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js($gtm_id) . "');</script>
<!-- End GTM Head -->";
	}

	public function inject_noscript_body() {
		if ($this->should_exclude_user()) return;
		$gtm_id = get_option('groundworx_gtm_id', '');
		if (!$gtm_id) return;

		echo "<!-- GTM Body -->
<noscript><iframe src='https://www.googletagmanager.com/ns.html?id=" . esc_attr($gtm_id) . "' height='0' width='0' style='display:none;visibility:hidden'></iframe></noscript>
<!-- End GTM Body -->";
	}

	public function admin_notice_theme_check() {
		if (!has_action('wp_body_open')) {
            echo '<div class="notice notice-warning is-dismissible">
            <p><strong>' . esc_html__('Groundworx GTM Warning:', 'groundworx-gtm') . '</strong> ' .
                sprintf(
                    /* translators: 1: wp_body_open(), 2: <noscript>, 3: wp_body_open(), 4: <body> */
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
