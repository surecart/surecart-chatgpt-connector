<?php
/**
 * Plugin Name: SureCart Connector for ChatGPT
 * Description: Lets ChatGPT connect to your SureCart store over MCP, signing in with OAuth 2.1.
 * Version: 0.1.0
 * Author: SureCart
 * Author URI: https://surecart.com
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: surecart-chatgpt-connector
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * Requires Plugins: surecart
 *
 * @package SureCartChatGPTConnector
 */

defined( 'ABSPATH' ) || exit;

define( 'SURECART_CHATGPT_CONNECTOR_FILE', __FILE__ );
define( 'SURECART_CHATGPT_CONNECTOR_VERSION', '0.1.0' );

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	return;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/Plugin.php';
require_once __DIR__ . '/src/SettingsPage.php';

// Priority -1 so the OAuth library's own plugins_loaded@0 wiring sees our filters.
add_action( 'plugins_loaded', array( SureCartChatGPTConnector\Plugin::class, 'boot' ), -1 );
