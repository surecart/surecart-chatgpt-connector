<?php
/**
 * The SureCart > ChatGPT screen.
 *
 * @package SureCartChatGPTConnector
 */

namespace SureCartChatGPTConnector;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the server URL, what still blocks a connection, and the ChatGPT setup steps.
 */
class SettingsPage {

	const SLUG = 'sc-chatgpt-connector';

	/**
	 * Hooks the admin menu entry.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'plugin_action_links_' . plugin_basename( SURECART_CHATGPT_CONNECTOR_FILE ), [ $this, 'action_links' ] );

		if ( Plugin::surecart_shows_setup() ) {
			return;
		}

		add_action( 'admin_menu', [ $this, 'add_menu' ], 20 );
		add_action( 'admin_head', [ $this, 'hide_menu_item' ] );
		add_filter( 'submenu_file', [ $this, 'highlight_settings' ], 10, 2 );
	}

	/**
	 * Where to set up ChatGPT: SureCart's AI Assistants tab, or this page on older SureCart.
	 *
	 * @return string
	 */
	public static function url() {
		if ( Plugin::surecart_shows_setup() ) {
			return admin_url( 'admin.php?page=sc-settings&tab=mcp' );
		}

		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Registers the page under the SureCart menu, so it gets SureCart's admin chrome.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_submenu_page(
			'sc-dashboard',
			__( 'ChatGPT', 'surecart-chatgpt-connector' ),
			__( 'ChatGPT', 'surecart-chatgpt-connector' ),
			'manage_options',
			self::SLUG,
			[ $this, 'render' ]
		);
	}

	/**
	 * Drops the menu item once the page is registered: the page belongs under Settings, which has no room for it.
	 *
	 * Done on admin_head rather than admin_menu so WordPress still finds the page's parent and permissions.
	 *
	 * @return void
	 */
	public function hide_menu_item() {
		remove_submenu_page( 'sc-dashboard', self::SLUG );
	}

	/**
	 * Keeps SureCart > Settings highlighted while this page is open.
	 *
	 * @param string|null $submenu_file The submenu item to highlight.
	 * @param string      $parent_file  The top-level menu item to highlight.
	 *
	 * @return string|null
	 */
	public function highlight_settings( $submenu_file, $parent_file ) {
		if ( 'sc-dashboard' === $parent_file && isset( $_GET['page'] ) && self::SLUG === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return 'sc-settings';
		}

		return $submenu_file;
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 *
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'surecart-chatgpt-connector' ) ) );

		return $links;
	}

	/**
	 * Each requirement for a working connection, with whether it is met.
	 *
	 * @return array[] Items with label, ok, and help.
	 */
	public function checks() {
		$reason = Plugin::inactive_reason();

		$checks = [
			[
				'label' => __( 'Site is served over HTTPS', 'surecart-chatgpt-connector' ),
				'ok'    => 0 === strpos( Plugin::server_url(), 'https://' ),
				'help'  => __( 'ChatGPT only connects to public HTTPS sites. Local sites need a tunnel.', 'surecart-chatgpt-connector' ),
			],
			[
				/* translators: %s: version number. */
				'label' => sprintf( __( 'MCP Adapter %s or newer is active', 'surecart-chatgpt-connector' ), Plugin::MIN_ADAPTER_VERSION ),
				'ok'    => 'no_mcp_adapter' !== $reason,
				'help'  => __( 'Install and activate the MCP Adapter plugin from SureCart > Settings > AI Assistants, or update it if you already have it.', 'surecart-chatgpt-connector' ),
			],
			[
				'label' => __( 'SureCart abilities are turned on', 'surecart-chatgpt-connector' ),
				'ok'    => (bool) get_option( 'surecart_mcp_abilities_enabled', true ),
				'help'  => __( 'Turn them on in SureCart > Settings > AI Assistants.', 'surecart-chatgpt-connector' ),
			],
		];

		// Without the OAuth server these addresses are not served at all, and the row above already says why.
		if ( '' === $reason ) {
			$checks[] = [
				'label' => __( 'ChatGPT can find the sign-in page', 'surecart-chatgpt-connector' ),
				'ok'    => $this->discovery_reachable(),
				'help'  => __( 'This site did not answer at the /.well-known/ addresses ChatGPT reads first, so ChatGPT will say it could not discover the OAuth settings. Some hosts block these addresses: ask your host to let them reach WordPress. Tools > Site Health has more detail.', 'surecart-chatgpt-connector' ),
			];
		}

		return $checks;
	}

	/**
	 * Whether this site answers at both addresses ChatGPT reads to find the sign-in page.
	 *
	 * Asked from the server to itself, so a block that only applies to outside visitors is not seen.
	 *
	 * @return bool
	 */
	private function discovery_reachable() {
		foreach ( Plugin::discovery_urls() as $url ) {
			$response = wp_safe_remote_get( $url, [ 'timeout' => 5 ] );

			if ( 200 !== wp_remote_retrieve_response_code( $response ) || ! is_array( json_decode( wp_remote_retrieve_body( $response ), true ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render() {
		$reason       = Plugin::inactive_reason();
		$checks       = $this->checks();
		$edit_on      = (bool) get_option( 'surecart_mcp_edit_abilities_enabled', true );
		$delete_on    = $edit_on && (bool) get_option( 'surecart_mcp_delete_abilities_enabled', true );
		$mcp_settings = admin_url( 'admin.php?page=sc-settings&tab=mcp' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Connect ChatGPT', 'surecart-chatgpt-connector' ); ?></h1>

			<?php if ( 'native_oauth' === $reason ) : ?>
				<div class="notice notice-info inline"><p>
					<?php esc_html_e( 'WordPress already provides OAuth sign-in for MCP clients, so this plugin has stepped aside. Connect ChatGPT using the MCP Adapter\'s own server, then you can deactivate this plugin.', 'surecart-chatgpt-connector' ); ?>
				</p></div>
				<?php
				echo '</div>';
				return;
			endif;
			?>

			<h2><?php esc_html_e( 'Requirements', 'surecart-chatgpt-connector' ); ?></h2>
			<ul>
				<?php foreach ( $checks as $check ) : ?>
					<li>
						<span class="dashicons <?php echo esc_attr( $check['ok'] ? 'dashicons-yes-alt' : 'dashicons-warning' ); ?>" style="color:<?php echo esc_attr( $check['ok'] ? '#00a32a' : '#d63638' ); ?>"></span>
						<?php echo esc_html( $check['label'] ); ?>
						<?php if ( ! $check['ok'] ) : ?>
							<br><span class="description"><?php echo esc_html( $check['help'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<h2><?php esc_html_e( 'Server URL', 'surecart-chatgpt-connector' ); ?></h2>
			<p><input type="text" class="large-text code" readonly value="<?php echo esc_attr( Plugin::server_url() ); ?>" onclick="this.select()"></p>

			<h2><?php esc_html_e( 'Add it to ChatGPT', 'surecart-chatgpt-connector' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'In ChatGPT, open Plugins, then choose Add > Add custom MCP server. On a Business workspace, an admin may need to allow custom MCP servers first.', 'surecart-chatgpt-connector' ); ?></li>
				<li><?php esc_html_e( 'Give it a name, paste the server URL above into Server URL, and leave Authentication set to OAuth.', 'surecart-chatgpt-connector' ); ?></li>
				<li><?php esc_html_e( 'ChatGPT opens your site. Log in as the WordPress user ChatGPT should act as, then approve the connection.', 'surecart-chatgpt-connector' ); ?></li>
			</ol>

			<h2><?php esc_html_e( 'What ChatGPT can do', 'surecart-chatgpt-connector' ); ?></h2>
			<p>
				<?php
				if ( ! $edit_on ) {
					esc_html_e( 'Read only: it can look up products, orders, customers and reports, but not change them.', 'surecart-chatgpt-connector' );
				} elseif ( ! $delete_on ) {
					esc_html_e( 'Read and edit: it can create and update store data, but not delete anything or issue refunds.', 'surecart-chatgpt-connector' );
				} else {
					esc_html_e( 'Read, edit and delete: it can also delete records, cancel subscriptions and issue refunds. ChatGPT asks you to confirm before it changes anything.', 'surecart-chatgpt-connector' );
				}
				?>
				<a href="<?php echo esc_url( $mcp_settings ); ?>"><?php esc_html_e( 'Change this in SureCart settings.', 'surecart-chatgpt-connector' ); ?></a>
			</p>
			<p class="description"><?php esc_html_e( 'ChatGPT reaches SureCart only, not your other plugins, and is limited to what the WordPress user who approved the connection is allowed to do.', 'surecart-chatgpt-connector' ); ?></p>

			<h2><?php esc_html_e( 'Disconnect', 'surecart-chatgpt-connector' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: profile screen URL. */
					wp_kses_post( __( 'Each connection is an application password named after the app. Revoke it from <a href="%s">your profile</a> to disconnect ChatGPT.', 'surecart-chatgpt-connector' ) ),
					esc_url( admin_url( 'profile.php#application-passwords-section' ) )
				);
				?>
			</p>
		</div>
		<?php
	}
}
