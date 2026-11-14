<?php
/**
 * Deleting the plugin removes what it stored. The agent and its chats stay in ReplyBash.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'replybash_connection' );
delete_option( 'replybash_settings' );
