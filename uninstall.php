<?php
/**
 * Deleting the plugin removes what it stored, on every site of a network. The agent and its chats stay
 * in ReplyBash.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	// number 0: all of them, not the first 100.
	$replybash_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $replybash_sites as $replybash_site ) {
		switch_to_blog( $replybash_site );
		delete_option( 'replybash_connection' );
		delete_option( 'replybash_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'replybash_connection' );
	delete_option( 'replybash_settings' );
}
