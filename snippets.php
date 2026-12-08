<?php

defined( 'ABSPATH' ) || exit;

/**
 * Spam email domains blocked at WooCommerce registration and checkout.
 * Add more for one site with: add_filter( 'kd_site_essentials_blocked_email_domains', ... ).
 */
function kd_site_essentials_is_blocked_email( $email ) {
	$domains = apply_filters( 'kd_site_essentials_blocked_email_domains', array( 'abbuzz.com', 'demo.com' ) );
	$email   = strtolower( trim( (string) $email ) );
	$at      = strrpos( $email, '@' );

	if ( false === $at ) {
		return false;
	}

	return in_array( substr( $email, $at + 1 ), array_map( 'strtolower', $domains ), true );
}

// Reject WooCommerce account registration from blocked domains.
function kd_site_essentials_reject_registration_email( $username, $email, $validation_errors ) {
	if ( kd_site_essentials_is_blocked_email( $email ) ) {
		$validation_errors->add(
			'registration-error-invalid-email',
			__( 'Your email address is not valid, check your input please.', 'woocommerce' )
		);
	}
}
add_action( 'woocommerce_register_post', 'kd_site_essentials_reject_registration_email', 10, 3 );

// Reject WooCommerce checkout from blocked domains.
function kd_site_essentials_reject_checkout_email( $data, $errors ) {
	if ( isset( $data['billing_email'] ) && kd_site_essentials_is_blocked_email( $data['billing_email'] ) ) {
		$errors->add( 'validation', __( 'Your email address is not valid, check your input please.', 'woocommerce' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'kd_site_essentials_reject_checkout_email', 10, 2 );

/*
 * Loads on Elementor's frontend editor
 */
function kd_site_essentials_hide_elementor_editor_nags() {
	?>
	<style id="kd-hide-elementor-editor-nags">
		.elementor-control-media__promotions.elementor-descriptor,
		.elementor-control-media__promotions.elementor-descriptor[role="alert"] {
			display: none !important;
		}

		/* Hide Elementor AI button */
		.e-ai-button {
			display: none !important;
		}
	</style>
	<?php
}
add_action( 'elementor/editor/before_enqueue_styles', 'kd_site_essentials_hide_elementor_editor_nags' );

/*
 * Hide Elementor image optimization ads
 */
function kd_site_essentials_hide_elementor_admin_nags() {
	?>
	<style id="kd-hide-elementor-admin-nags">
		.elementor-control-notice.elementor-control-notice-type-info,
		.e-notice--cta {
			display: none !important;
		}

		.css-1hboo5q:first-child,
		.css-1hboo5q {
			opacity: 0 !important;
			height: 258.36px;
			width: 401.9px;
			pointer-events: none;
			cursor: none;
			position: relative;
			z-index: 1;
		}
	</style>
	<?php
}
add_action( 'admin_head', 'kd_site_essentials_hide_elementor_admin_nags' );

/**
 * Block simple author enumeration attempts like ?author=1
 */
function kd_site_essentials_block_author_enumeration() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	if ( isset( $_GET['author'] ) && is_numeric( $_GET['author'] ) ) {
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
}
add_action( 'template_redirect', 'kd_site_essentials_block_author_enumeration', 1 );

/**
 * Close the other two places WordPress lists usernames to anyone:
 * the REST API (/wp-json/wp/v2/users) and the core users sitemap.
 * Logged-in users (the block editor, etc.) still get the REST endpoint.
 */
function kd_site_essentials_block_rest_users( $result, $server, $request ) {
	if ( is_user_logged_in() ) {
		return $result;
	}

	if ( preg_match( '#^/wp/v2/users(/|$)#', $request->get_route() ) ) {
		return new WP_Error(
			'rest_user_cannot_view',
			__( 'Sorry, you are not allowed to list users.', 'kd-site-essentials' ),
			array( 'status' => 401 )
		);
	}

	return $result;
}
add_filter( 'rest_pre_dispatch', 'kd_site_essentials_block_rest_users', 10, 3 );

function kd_site_essentials_remove_users_sitemap( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'kd_site_essentials_remove_users_sitemap', 10, 2 );

/**
 * Replace wp-login errors with one generic message,
 * but only after an actual failed login attempt.
 */
function kd_site_essentials_generic_wp_login_errors( $errors, $redirect_to ) {
	if ( ! is_wp_error( $errors ) ) {
		return $errors;
	}

	$error_codes = $errors->get_error_codes();

	// No real errors yet → do nothing.
	if ( empty( $error_codes ) ) {
		return $errors;
	}

	// Leave non-login states alone.
	$ignore_codes = array(
		'loggedout',
		'password_reset_mismatch',
		'password_reset_empty',
		'registerdisabled',
	);

	$meaningful_errors = array_diff( $error_codes, $ignore_codes );

	if ( empty( $meaningful_errors ) ) {
		return $errors;
	}

	// Wipe all current errors and replace with one generic message.
	foreach ( $error_codes as $code ) {
		$errors->remove( $code );
	}

	$errors->add(
		'kd_generic_login_error',
		__( 'Login failed. Please check your details or reset your password.', 'kd-site-essentials' )
	);

	return $errors;
}
add_filter( 'wp_login_errors', 'kd_site_essentials_generic_wp_login_errors', 999, 2 );

/**
 * Replace standard lost password success text with a more generic version.
 */
function kd_site_essentials_generic_lost_password_message( $translated_text, $text, $domain ) {
	$targets = array(
		'Check your email for the confirmation link.',
		'Check your email for your new password.',
		'If the username or email address exists, a password reset link has been sent.',
	);

	if ( in_array( $text, $targets, true ) ) {
		return __( 'If the account exists, password reset instructions have been sent.', 'kd-site-essentials' );
	}

	return $translated_text;
}
// Only on wp-login.php, so this doesn't run on every translated string site-wide.
function kd_site_essentials_add_login_text_filter() {
	add_filter( 'gettext', 'kd_site_essentials_generic_lost_password_message', 20, 3 );
}
add_action( 'login_init', 'kd_site_essentials_add_login_text_filter' );

/**
 * Get best-guess client IP address.
 */
function kd_site_essentials_get_request_ip() {
	$keys = array(
		'HTTP_CF_CONNECTING_IP',
		'HTTP_X_FORWARDED_FOR',
		'HTTP_CLIENT_IP',
		'REMOTE_ADDR',
	);

	foreach ( $keys as $key ) {
		if ( empty( $_SERVER[ $key ] ) ) {
			continue;
		}

		$value = wp_unslash( $_SERVER[ $key ] );

		if ( 'HTTP_X_FORWARDED_FOR' === $key ) {
			$parts = explode( ',', $value );
			$value = trim( $parts[0] );
		}

		if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
			return $value;
		}
	}

	return '0.0.0.0';
}

/**
 * Increment a transient-backed counter.
 */
function kd_site_essentials_increment_counter( $key, $ttl ) {
	$count = (int) get_transient( $key );
	$count++;
	set_transient( $key, $count, $ttl );

	return $count;
}

/**
 * Throttle lost password requests by IP and account identifier.
 */
function kd_site_essentials_throttle_lost_password_requests( $errors, $user_data ) {
	if ( ! $errors instanceof WP_Error ) {
		return;
	}

	$reset_window_seconds  = 15 * MINUTE_IN_SECONDS;
	$reset_max_by_ip       = 5;
	$reset_max_by_account  = 3;
	$reset_lockout_seconds = 30 * MINUTE_IN_SECONDS;

	$ip = kd_site_essentials_get_request_ip();

	$submitted_raw = '';
	if ( isset( $_POST['user_login'] ) ) {
		$submitted_raw = wp_unslash( $_POST['user_login'] );
	}

	$submitted   = sanitize_text_field( $submitted_raw );
	$account_key = trim( strtolower( $submitted ) );

	$ip_lock_key      = 'kd_reset_lock_ip_' . md5( $ip );
	$account_lock_key = 'kd_reset_lock_acct_' . md5( $account_key );

	if ( get_transient( $ip_lock_key ) || ( $account_key && get_transient( $account_lock_key ) ) ) {
		$errors->add(
			'kd_reset_throttled',
			__( 'Too many password reset attempts. Please wait and try again later.', 'kd-site-essentials' )
		);
		return;
	}

	$ip_count = kd_site_essentials_increment_counter(
		'kd_reset_count_ip_' . md5( $ip ),
		$reset_window_seconds
	);

	$account_count = 0;
	if ( $account_key ) {
		$account_count = kd_site_essentials_increment_counter(
			'kd_reset_count_acct_' . md5( $account_key ),
			$reset_window_seconds
		);
	}

	if ( $ip_count > $reset_max_by_ip ) {
		set_transient( $ip_lock_key, 1, $reset_lockout_seconds );
		$errors->add(
			'kd_reset_throttled',
			__( 'Too many password reset attempts. Please wait and try again later.', 'kd-site-essentials' )
		);
		return;
	}

	if ( $account_key && $account_count > $reset_max_by_account ) {
		set_transient( $account_lock_key, 1, $reset_lockout_seconds );
		$errors->add(
			'kd_reset_throttled',
			__( 'Too many password reset attempts. Please wait and try again later.', 'kd-site-essentials' )
		);
		return;
	}
}
add_action( 'lostpassword_post', 'kd_site_essentials_throttle_lost_password_requests', 1, 2 );

/**
 * Admin notices for risky user setup.
 */
function kd_site_essentials_admin_user_warnings() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$messages = array();

	$admin_user = get_user_by( 'login', 'admin' );
	if ( $admin_user ) {
		$messages[] = __( 'Security note: a user with the username "admin" exists on this site.', 'kd-site-essentials' );
	}

	$user_one = get_user_by( 'id', 1 );
	if ( $user_one && user_can( $user_one, 'manage_options' ) ) {
		$messages[] = sprintf(
			__( 'Security note: admin-level user ID 1 exists on this site and belongs to "%s".', 'kd-site-essentials' ),
			esc_html( $user_one->user_login )
		);
	}

	if ( empty( $messages ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'KD Site Essentials Security Check', 'kd-site-essentials' ) . '</strong></p><ul style="margin-left:1.2em;list-style:disc;">';

	foreach ( $messages as $message ) {
		echo '<li>' . wp_kses_post( $message ) . '</li>';
	}

	echo '</ul></div>';
}
add_action( 'admin_notices', 'kd_site_essentials_admin_user_warnings' );