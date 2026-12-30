=== SureCart Connector for ChatGPT ===
Requires at least: 6.9
Requires PHP: 7.4
Requires Plugins: surecart
Stable tag: 1.0.2
License: GPL-3.0-or-later

Connect ChatGPT to your SureCart store, so it can look up and manage products, orders, customers and more.

== Description ==

ChatGPT's connectors sign in with OAuth 2.1, which WordPress does not offer yet. This plugin adds that sign-in to the MCP Adapter, for ChatGPT only, so it can use the SureCart abilities you have turned on in SureCart > Settings > AI Assistants.

It is a bridge. When the MCP Adapter or WordPress core ships its own OAuth server, this plugin steps aside, and you can deactivate it.

Requirements: SureCart with AI Assistants turned on, the MCP Adapter plugin (0.6.0 or newer), and a public HTTPS site.

Setup: go to SureCart > Settings > AI Assistants, start Connect your AI and choose ChatGPT. On SureCart versions without that step, the plugin's Settings link on the Plugins screen opens its own setup page instead.

== Development ==

OAuth comes from wp-media/mcp-oauth (GPL), installed with Composer and pinned to one commit. Run `composer install --no-dev` before zipping; ship `vendor/`.

The MCP Adapter itself is not bundled (`replace` in composer.json); the active MCP Adapter plugin provides it.

patches/mcp-oauth-accept-none-in-supported-auth-methods.patch: ChatGPT's client document asks for `private_key_jwt` but also lists `none` as supported. The library only accepted `none`, so it turned ChatGPT away. Drop the patch once upstream accepts it.

== Changelog ==

= 1.0.2 =
* Change: ChatGPT now reaches SureCart only. Before, it could also use the abilities of other plugins on the site, which SureCart's read, edit and delete switches don't cover. Developers can allow more with the `surecart_chatgpt_connector_ability_namespaces` filter.
* Change: The MCP Adapter must be version 0.6.0 or newer.

= 1.0.1 =
* New: The setup page now checks that ChatGPT can find your site's sign-in page, and tells you when your host blocks it.
* Fix: The setup steps pointed to a ChatGPT screen that no longer exists. They now use Plugins > Add > Add custom MCP server.

= 1.0.0 =
* First version.
