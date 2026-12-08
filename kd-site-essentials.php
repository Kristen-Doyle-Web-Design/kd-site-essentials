<?php
/**
 * Plugin Name: KD Site Essentials
 * Description: Security fixes, settings and client dashboard. Please don't deactivate or delete.
 * Version: 2.4.0
 * Author: Kristen Doyle Web Design
 * Author URI: https://kristendoyle.co
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: kd-site-essentials
 */

defined( 'ABSPATH' ) || exit;

/*
 * Keep this file named kd-site-essentials.php and the folder named kd-site-essentials.
 * WordPress tracks the plugin by that path. Renaming either one deactivates it on every site.
 */

// Updates come from published GitHub Releases on this repo.
define( 'KDSE_GITHUB_REPO', 'https://github.com/kristendoyleco/kd-site-essentials/' );
define( 'KDSE_DIR', plugin_dir_path( __FILE__ ) );
define( 'KDSE_URL', plugin_dir_url( __FILE__ ) );

require_once KDSE_DIR . 'snippets.php';

/*
 * Dashboard updates (Plugin Update Checker). The library is added to the zip by the
 * GitHub Action when a Release is published, so it isn't in the repo itself.
 * Only the zip attached to a published Release counts as an update.
 */
$kdse_puc = KDSE_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';
if ( file_exists( $kdse_puc ) ) {
	require_once $kdse_puc;
	$kdse_updates = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		KDSE_GITHUB_REPO,
		__FILE__,
		'kd-site-essentials'
	);
	$kdse_api      = $kdse_updates->getVcsApi();
	$kdse_required = get_class( $kdse_api ) . '::REQUIRE_RELEASE_ASSETS';
	if ( defined( $kdse_required ) ) {
		// Never fall back to GitHub's raw source zip (it wouldn't include the update library).
		$kdse_api->enableReleaseAssets( '/kd-site-essentials\.zip/', constant( $kdse_required ) );
	} else {
		$kdse_api->enableReleaseAssets( '/kd-site-essentials\.zip/' );
	}
	unset( $kdse_updates, $kdse_api, $kdse_required );
}
unset( $kdse_puc );

/*
 * Replaces the old KD Care Plan Snippets plugin. Activating this one switches the old one off,
 * and a notice links to the Plugins page until the old one is deleted.
 */
define( 'KDSE_OLD_PLUGIN', 'kd-care-plan-snippets/dashboard.php' );

function kd_site_essentials_deactivate_old_plugin() {
	if ( ! function_exists( 'deactivate_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( KDSE_OLD_PLUGIN ) ) {
		deactivate_plugins( KDSE_OLD_PLUGIN, true );
	}
}
register_activation_hook( __FILE__, 'kd_site_essentials_deactivate_old_plugin' );

function kd_site_essentials_old_plugin_notice() {
	if ( ! current_user_can( 'delete_plugins' ) || ! file_exists( WP_PLUGIN_DIR . '/' . KDSE_OLD_PLUGIN ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html__( 'KD Site Essentials replaces the old KD Care Plan Snippets plugin.', 'kd-site-essentials' ) . ' <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Delete KD Care Plan Snippets', 'kd-site-essentials' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'kd_site_essentials_old_plugin_notice' );

/**
 * Is the current admin screen the main Dashboard?
 */
function kd_site_essentials_is_dashboard() {
	if ( function_exists( 'get_current_screen' ) ) {
		$screen = get_current_screen();
		if ( $screen && isset( $screen->base ) ) {
			return 'dashboard' === $screen->base;
		}
	}

	global $pagenow;
	return 'index.php' === $pagenow;
}

/**
 * Client portal box at the top of the Dashboard.
 */
function kd_site_essentials_dashboard_notice() {
	if ( ! kd_site_essentials_is_dashboard() ) {
		return;
	}

	$portal_url = 'https://clients.kristendoyle.co/';

	echo '<div class="kd-client-portal-notice">';
		echo '<div class="kd-portal-grid">';

			// Left: CTA
			echo '<div class="kd-portal-cta">';
				echo '<h2>KristenDoyle.co Client Resources</h2>';
				echo '<a class="kd-portal-button" href="' . esc_url( $portal_url ) . '" target="_blank" rel="noopener">';
					echo 'Go to your client portal →';
				echo '</a>';
				echo '<p class="kd-portal-note"><em>Bookmark this link so you can access support even if your site is down.</em></p>';
			echo '</div>';

			// Right: Content
			echo '<div class="kd-portal-content">';
				echo '<p><strong>Need help? Support, tutorials, and invoicing are all in one place</strong></p>';

				echo '<ul class="kd-portal-list">';
					echo '<li><span class="dashicons dashicons-sos"></span> Submit a support ticket</li>';
					echo '<li><span class="dashicons dashicons-video-alt3"></span> Access your tutorials</li>';
					echo '<li><span class="dashicons dashicons-book-alt"></span> Website owner&#8217;s guide</li>';
					echo '<li><span class="dashicons dashicons-money"></span> Billing &amp; invoices</li>';
				echo '</ul>';

				echo '<p class="kd-portal-helper">';
					echo 'New here? ';
					echo '<a href="https://kristendoyle.co/portal-help-video" target="_blank" rel="noopener">';
						echo 'Here&#8217;s how to access your client portal';
					echo '</a>';
				echo '</p>';
			echo '</div>';

		echo '</div>';
	echo '</div>';
}
add_action( 'admin_notices', 'kd_site_essentials_dashboard_notice' );

/**
 * Portal box styles, loaded on the Dashboard only.
 */
function kd_site_essentials_dashboard_styles( $hook_suffix ) {
	if ( 'index.php' !== $hook_suffix ) {
		return;
	}

	$css_file = KDSE_DIR . 'style.css';

	wp_enqueue_style(
		'kd-site-essentials-dashboard',
		KDSE_URL . 'style.css',
		array( 'dashicons' ),
		file_exists( $css_file ) ? filemtime( $css_file ) : '2.4.0'
	);
}
add_action( 'admin_enqueue_scripts', 'kd_site_essentials_dashboard_styles' );
