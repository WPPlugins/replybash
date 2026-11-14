<?php
/**
 * Plugin Name:       ReplyBash AI Chat
 * Plugin URI:        https://replybash.com/integrations/wordpress
 * Description:       Adds your ReplyBash AI agent to every page: it answers visitors from your website's content and captures leads.
 * Version:           1.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            ReplyBash
 * Author URI:        https://replybash.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       replybash
 *
 * Plan: docs/tasks/wordpress-plugin.md in the ReplyBash repository.
 */

defined( 'ABSPATH' ) || exit;

define( 'REPLYBASH_VERSION', '1.1.0' );
define( 'REPLYBASH_FILE', __FILE__ );

// The ReplyBash app this site talks to. Define it in wp-config.php to point at another one.
// The zip from Embed (/api/wordpress/plugin) has the app's own address here, so a local or staging app hands out a plugin that talks to itself.
if ( ! defined( 'REPLYBASH_APP_URL' ) ) {
	define( 'REPLYBASH_APP_URL', 'https://replybash.com' );
}

require_once __DIR__ . '/includes/class-replybash-options.php';
require_once __DIR__ . '/includes/class-replybash-admin.php';
require_once __DIR__ . '/includes/class-replybash-frontend.php';

ReplyBash_Admin::init();
ReplyBash_Frontend::init();
