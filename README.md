# SureCart Connector for ChatGPT

Lets ChatGPT connect to a SureCart store over MCP. ChatGPT's connectors sign in with OAuth 2.1, which WordPress doesn't provide yet; this plugin adds that sign-in on top of the [MCP Adapter](https://github.com/WordPress/mcp-adapter), and only ChatGPT may use it.

It is a bridge for [SUR-6378](https://linear.app/surecart/issue/SUR-6378). When the MCP Adapter or WordPress core ships OAuth ([WordPress/mcp-adapter#437](https://github.com/WordPress/mcp-adapter/pull/437), WordPress 7.3), the plugin steps aside.

## Requirements

- SureCart, connected to a store, with AI Assistants turned on
- The MCP Adapter plugin, 0.6.0 or newer, active
- A public HTTPS site (ChatGPT can't reach `.local` sites; use a tunnel to test)

## Setup

SureCart > Settings > AI Assistants > Connect your AI > ChatGPT shows the server URL and steps (SureCart with [surecart-wp#5066](https://github.com/surecart/surecart-wp/pull/5066)). On older SureCart, the plugin's Settings link on the Plugins screen opens its own setup page.

## How it works

- OAuth comes from [wp-media/mcp-oauth](https://github.com/wp-media/mcp-oauth), pinned to one commit in `composer.json`. It serves the `/.well-known/` discovery documents, the authorize/consent/token/revoke endpoints and an MCP server at `/wp-json/mcp/mcp-oauth-server`. Each approved connection is an application password, so revoking it disconnects ChatGPT.
- ChatGPT identifies itself with its client metadata document, `https://chatgpt.com/oauth/client.json`. It is the only trusted client, and untrusted clients are refused before the consent screen.
- `patches/mcp-oauth-accept-none-in-supported-auth-methods.patch`: ChatGPT's document asks for `private_key_jwt` but lists `none` as supported. The library only accepted `none`, so it refused ChatGPT. Drop the patch once upstream accepts it.
- `redirect_canonical` is turned off for the OAuth URLs: on sites whose permalinks end in `/`, WordPress otherwise 301s `/.well-known/oauth-*` to a slashed URL.
- The MCP Adapter is not bundled (`replace` in `composer.json`); the active MCP Adapter plugin provides it.
- The plugin fills SureCart's `surecart/mcp/chatgpt_connector` filter with its server URL and the discovery addresses to check.
- ChatGPT reaches SureCart's abilities only (`src/AbilityScope.php`). To allow another plugin's, add its namespace. SureCart's switches don't cover those abilities; the approving user's capabilities still do:

  ```php
  add_filter( 'surecart_chatgpt_connector_ability_namespaces', function ( $namespaces ) {
      $namespaces[] = 'my-plugin'; // The part of the ability name before the slash.
      return $namespaces;
  } );
  ```
- What ChatGPT can do follows SureCart's AI Assistants switches (read, edit, delete) and the approving user's capabilities.

## Development

Conventions, git rules, the release process and the manual test flow are in [CLAUDE.md](CLAUDE.md).

```bash
composer install
vendor/bin/phpcs
```

Build the zip to share (production dependencies, patch applied):

```bash
bash bin/build-zip.sh
```

Pushing a `v*` tag builds the zip and attaches it to a GitHub release; the workflow can also be run by hand from Actions.
