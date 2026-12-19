<?php
/**
 * Wires the OAuth layer and the settings screen.
 *
 * @package SureCartChatGPTConnector
 */

namespace SureCartChatGPTConnector;

use WP\MCP\Core\McpAdapter;
use WPMedia\MCP\OAuth\Bootstrap;

defined( 'ABSPATH' ) || exit;

/**
 * Starts the bundled OAuth server unless WordPress or the MCP Adapter already provides one.
 */
class Plugin {

	/**
	 * ChatGPT's Client ID Metadata Document, which it presents as its OAuth client_id.
	 */
	const CHATGPT_CLIENT_ID = 'https://chatgpt.com/oauth/client.json';

	/**
	 * Why the OAuth server is not running, or empty when it is.
	 *
	 * @var string One of '', 'native_oauth', 'no_mcp_adapter'.
	 */
	private static $inactive_reason = '';

	/**
	 * Boots the plugin on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		( new SettingsPage() )->register();

		if ( self::has_native_oauth() ) {
			self::$inactive_reason = 'native_oauth';
			return;
		}

		if ( ! class_exists( McpAdapter::class ) ) {
			self::$inactive_reason = 'no_mcp_adapter';
			return;
		}

		// ChatGPT only: other apps are refused before the consent screen, not merely warned about.
		add_filter( 'wpmedia_mcp_oauth_trusted_publishers', array( __CLASS__, 'trust_chatgpt' ) );
		add_filter( 'wpmedia_mcp_oauth_allow_untrusted_providers', '__return_false' );
		add_filter( 'redirect_canonical', array( __CLASS__, 'keep_oauth_urls' ) );
		add_filter( 'surecart/mcp/chatgpt_connector', array( __CLASS__, 'describe_for_surecart' ) );

		Bootstrap::instance();
	}

	/**
	 * Tells SureCart's Settings > AI Assistants screen how to connect ChatGPT.
	 *
	 * @return array
	 */
	public static function describe_for_surecart() {
		return array(
			'server_url' => self::server_url(),
		);
	}

	/**
	 * Whether SureCart shows the ChatGPT setup in Settings > AI Assistants (SureCart with surecart-wp#5066).
	 *
	 * Older versions don't, so this plugin shows its own setup page for them.
	 *
	 * @return bool
	 */
	public static function surecart_shows_setup() {
		return method_exists( 'SureCart\Controllers\Admin\Settings\MCPSettings', 'chatgptConnector' );
	}

	/**
	 * Stops canonical redirects on the OAuth and discovery URLs.
	 *
	 * With a trailing-slash permalink structure WordPress 301s /.well-known/oauth-* to a
	 * slashed URL, and OAuth clients expect the metadata at the exact address.
	 *
	 * @param string|false $redirect_url The URL WordPress would redirect to.
	 *
	 * @return string|false
	 */
	public static function keep_oauth_urls( $redirect_url ) {
		if ( get_query_var( 'mcp_oauth_discovery' ) || get_query_var( 'mcp_oauth_endpoint' ) ) {
			return false;
		}

		return $redirect_url;
	}

	/**
	 * Whether an OAuth server from the MCP Adapter (WordPress/mcp-adapter#437) or core is present.
	 *
	 * Two servers would both claim /.well-known/oauth-*, so this plugin steps aside for the native one.
	 *
	 * @return bool
	 */
	public static function has_native_oauth() {
		/**
		 * Filters whether a native WordPress OAuth server is available.
		 *
		 * @param bool $has_native_oauth True when the MCP Adapter or core ships an OAuth server.
		 */
		return (bool) apply_filters( 'surecart_chatgpt_connector_has_native_oauth', class_exists( 'WP\OAuth\Server' ) );
	}

	/**
	 * Why the OAuth server is not running.
	 *
	 * @return string Empty when it is running.
	 */
	public static function inactive_reason() {
		return self::$inactive_reason;
	}

	/**
	 * Makes ChatGPT the only client allowed to sign in, replacing the library's default (Claude).
	 *
	 * @return array
	 */
	public static function trust_chatgpt() {
		return array(
			'chatgpt' => array(
				'client_ids' => array( self::CHATGPT_CLIENT_ID ),
				'host'       => 'chatgpt.com',
			),
		);
	}

	/**
	 * The MCP server URL to paste into ChatGPT.
	 *
	 * @return string
	 */
	public static function server_url() {
		return get_rest_url( null, 'mcp/mcp-oauth-server' );
	}
}
