<?php
/**
 * Limits what ChatGPT's connection can reach.
 *
 * @package SureCartChatGPTConnector
 */

namespace SureCartChatGPTConnector;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps ChatGPT to SureCart's abilities.
 *
 * The MCP Adapter offers every public ability on the site, and SureCart's read, edit and
 * delete switches don't cover other plugins' abilities.
 */
class AbilityScope {

	/**
	 * The adapter's tool that lists abilities.
	 */
	const DISCOVER_TOOL = 'mcp-adapter-discover-abilities';

	/**
	 * Hooks the MCP Adapter's tool calls.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'mcp_adapter_pre_tool_call', [ $this, 'refuse_other_abilities' ], 10, 4 );
		add_filter( 'mcp_adapter_tool_call_result', [ $this, 'hide_other_abilities' ], 10, 5 );
	}

	/**
	 * Refuses to describe or run an ability outside the allowed namespaces.
	 *
	 * @param array|\WP_Error        $args      The tool arguments.
	 * @param string                 $tool_name The tool being called.
	 * @param object                 $mcp_tool  The tool instance.
	 * @param \WP\MCP\Core\McpServer $server    The server handling the call.
	 *
	 * @return array|\WP_Error
	 */
	public function refuse_other_abilities( $args, $tool_name, $mcp_tool, $server ) {
		if ( Plugin::SERVER_ID !== $server->get_server_id() || ! is_array( $args ) || ! isset( $args['ability_name'] ) ) {
			return $args;
		}

		if ( $this->allows( $args['ability_name'] ) ) {
			return $args;
		}

		return new \WP_Error( 'ability_not_allowed', __( 'This ability is not available to ChatGPT on this site.', 'surecart-chatgpt-connector' ) );
	}

	/**
	 * Leaves abilities outside the allowed namespaces out of the list ChatGPT sees.
	 *
	 * @param mixed                  $result    The tool result.
	 * @param array                  $args      The tool arguments.
	 * @param string                 $tool_name The tool that was called.
	 * @param object                 $mcp_tool  The tool instance.
	 * @param \WP\MCP\Core\McpServer $server    The server handling the call.
	 *
	 * @return mixed
	 */
	public function hide_other_abilities( $result, $args, $tool_name, $mcp_tool, $server ) {
		if ( Plugin::SERVER_ID !== $server->get_server_id() || self::DISCOVER_TOOL !== $tool_name || ! isset( $result['abilities'] ) ) {
			return $result;
		}

		$result['abilities'] = array_values(
			array_filter(
				$result['abilities'],
				function ( $ability ) {
					return $this->allows( $ability['name'] );
				}
			)
		);

		return $result;
	}

	/**
	 * Whether ChatGPT may use an ability.
	 *
	 * @param mixed $ability_name Full ability name, such as surecart/list-products.
	 *
	 * @return bool
	 */
	private function allows( $ability_name ) {
		/**
		 * Filters which plugins' abilities ChatGPT may use.
		 *
		 * SureCart's read, edit and delete switches apply to SureCart's abilities only.
		 *
		 * @param string[] $namespaces Ability namespaces, the part of the name before the slash.
		 */
		$namespaces = (array) apply_filters( 'surecart_chatgpt_connector_ability_namespaces', [ 'surecart' ] );

		return is_string( $ability_name ) && in_array( strstr( $ability_name, '/', true ), $namespaces, true );
	}
}
