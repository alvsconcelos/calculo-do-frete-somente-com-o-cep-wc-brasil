<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes lifecycle options, the per-user donation dismiss flag and all paid
 * order count transients created by the plugin.
 *
 * @link       mailto:ialvsconcelos@gmail.com
 * @since      1.3.3
 *
 * @package    WC_Br_Shipping_Only_With_Cep
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$wcsowc_options = array(
	'wcsowc_installed_at',
	'wcsowc_updated_at',
	'wcsowc_version',
	'shippingonlywithcep_mask',
);

foreach ( $wcsowc_options as $wcsowc_option ) {
	delete_option( $wcsowc_option );
}

// Remove the dismiss user meta for every user.
if ( function_exists( 'delete_metadata' ) ) {
	delete_metadata( 'user', 0, 'wcsowc_donation_notice_dismissed', '', true );
}

// Remove all count transients (current installed_at mode, total_half and any legacy ones).
global $wpdb;

if ( isset( $wpdb ) && is_object( $wpdb ) && isset( $wpdb->options ) && method_exists( $wpdb, 'esc_like' ) && method_exists( $wpdb, 'prepare' ) ) {
	$wcsowc_transient_like = $wpdb->esc_like( '_transient_wcsowc_paid_order_count_' ) . '%';
	$wcsowc_timeout_like   = $wpdb->esc_like( '_transient_timeout_wcsowc_paid_order_count_' ) . '%';

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wcsowc_transient_like,
			$wcsowc_timeout_like
		)
	);
}
