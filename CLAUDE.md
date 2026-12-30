# SureCart Connector for ChatGPT - Claude Context

A small WordPress plugin that lets **ChatGPT, and only ChatGPT,** sign in to a SureCart store over MCP. ChatGPT's connectors require OAuth 2.1, and WordPress has no OAuth server yet, so this plugin adds one on top of the MCP Adapter. Origin: [SUR-6378](https://linear.app/surecart/issue/SUR-6378), a SureCart customer whose custom GPT stopped working when OpenAI retired custom GPTs.

It is a **bridge**. When the MCP Adapter ([WordPress/mcp-adapter#437](https://github.com/WordPress/mcp-adapter/pull/437)) or WordPress core (planned for 7.3) ships OAuth, the plugin steps aside, and it can then be retired. Keep it small, and don't grow it into a general OAuth product.

## Coding Guidelines

Follow the **`karpathy-guidelines`** skill (`.claude/skills/karpathy-guidelines/SKILL.md`) when writing, reviewing or refactoring code: think before coding, simplicity first, surgical changes, goal-driven execution.

This repo follows **SureCart's conventions** (`surecart/surecart-wp`, its `CLAUDE.md` and `app/CLAUDE.md`). When unsure how to do something, do it the way SureCart does it. Don't add tooling, patterns or build steps SureCart doesn't use.

## Architecture

```
ChatGPT ──POST /wp-json/mcp/mcp-oauth-server──▶ 401 + WWW-Authenticate (resource_metadata)
        ──GET /.well-known/oauth-protected-resource──▶ resource + authorization server
        ──GET /.well-known/oauth-authorization-server──▶ endpoints, S256, CIMD supported
        ──GET /oauth/authorize?client_id=https://chatgpt.com/oauth/client.json──▶ wp-login → consent screen
        ──POST /oauth/token (code + PKCE)──▶ access + refresh token (backed by an Application Password)
        ──Bearer → MCP server (discover / get-info / execute ability)──▶ SureCart abilities
```

- **`src/Plugin.php`** boots on `plugins_loaded` priority -1, so its filters exist before the library wires itself at priority 0. It:
  - steps aside for a native OAuth server (`WP\OAuth\Server`) or a missing MCP Adapter
  - makes ChatGPT the only trusted client and refuses all other clients
  - stops canonical redirects on the OAuth URLs
  - fills SureCart's filter
- **`src/AbilityScope.php`** keeps ChatGPT to the `surecart/` abilities, on our server only. It filters the adapter's tool calls, which needs MCP Adapter 0.6.0; on an older one the plugin stays off rather than run unrestricted.
- **`src/SettingsPage.php`** provides the fallback setup page plus the Settings link on the Plugins screen.
- **`vendor/wp-media/mcp-oauth`** does all the OAuth work: discovery, authorize/consent/token/revoke, JWT tokens, CIMD fetching, and the `mcp-oauth-server` MCP server. It is pinned to one commit in `composer.json`.
- **MCP Adapter:** the active `mcp-adapter` plugin provides it. It is **not bundled** (`replace` in `composer.json`), so the site's adapter is the only copy.
- **SureCart abilities:** what ChatGPT can do comes from SureCart's own options (`surecart_mcp_abilities_enabled`, `surecart_mcp_edit_abilities_enabled`, `surecart_mcp_delete_abilities_enabled`) and from the approving user's capabilities. This plugin never widens either.

### SureCart coupling

- **The filter:** SureCart's `surecart/mcp/chatgpt_connector` filter ([surecart-wp#5066](https://github.com/surecart/surecart-wp/pull/5066)) takes `[ 'server_url' => ..., 'discovery_urls' => [ ... ] ]`. When it's filled, choosing ChatGPT in SureCart > Settings > AI Assistants shows the server URL, the ChatGPT steps, an HTTPS warning, and a warning when `discovery_urls` don't answer. Setup UI belongs **there**, not in this plugin.
- **Detecting SureCart support:** `Plugin::surecart_shows_setup()` checks `method_exists( MCPSettings::class, 'chatgptConnector' )`.
  - On SureCart without that method, the plugin registers its own setup page (hidden from the menu, with Settings highlighted).
  - On SureCart with it, the Plugins-screen Settings link points to AI Assistants.
  - If SureCart renames that method, update the check.

## Rules

- **ChatGPT only.**
  - Keep `wpmedia_mcp_oauth_allow_untrusted_providers` returning a real `false`. A non-boolean is ignored, and every client is then allowed.
  - Keep `trust_chatgpt()` *replacing* the publisher list, not adding to it. The library trusts Claude by default.
  - Adding a client is a product decision, not a code tweak.
- **SureCart abilities only.**
  - Refuse the call as well as hiding the ability from the list: ChatGPT can call a name it was never shown.
  - SureCart's read, edit and delete switches don't cover other plugins' abilities, so widening the default would make "read only" untrue. Sites opt in with `surecart_chatgpt_connector_ability_namespaces`.
- **Never edit `vendor/`.** Change the library with a patch in `patches/`, listed under `extra.patches` in `composer.json`. `composer-exit-on-patch-failure` makes a patch that no longer applies fail the install.
- **PHP 7.4 minimum** (`Requires PHP` in the plugin header). Don't use PHP 8+ syntax or functions:
  - `str_contains`
  - `str_starts_with`
  - `match`
  - named arguments
  - nullsafe `?->`
  - union types

  Use `0 === strpos( $haystack, $needle )` instead. `PHPCompatibilityWP` in `phpcs.xml` enforces this.
- **Coding standard:** `phpcs.xml` is SureCart's ruleset with this plugin's text domain. It must pass.
- **Short arrays** (`[]`), like SureCart.
- **Don't put a `\` before WordPress functions.** Write `is_wp_error()`, not `\is_wp_error()`.
- **Classes, not global functions:** classes live under `SureCartChatGPTConnector\` in `src/`, autoloaded with PSR-4.
- **Text domain** is `surecart-chatgpt-connector` for every i18n call.
- **Hooks:** this plugin's own hooks use the `surecart_chatgpt_connector_` prefix. Hooks owned by SureCart keep SureCart's `surecart/...` names.
- **Comments:**
  - PHP gets full WordPress-style docblocks (class, method, `@param`/`@return`). Make the summary line say something meaningful.
  - Other comments explain *why* or a non-obvious edge, in 1–2 lines. Never restate the code.
- **Don't bundle the MCP Adapter,** and don't add a second OAuth server. Two servers would both claim `/.well-known/oauth-*`.

## Git

- **Never commit or push without the user's explicit request.** Always ask for a review before committing.
- **Never add `Co-Authored-By` lines to commit messages.** Commits use the developer's git account only.
- Mention the Linear issue (`SUR-xxxx`) in commit messages and PR descriptions.
- **Don't create tags or releases unless asked.**

## Releasing

The plugin is not published on WordPress.org. It is shared as a zip.

1. Bump the version in **three places**:
   - the `Version:` plugin header
   - `SURECART_CHATGPT_CONNECTOR_VERSION` in `surecart-chatgpt-connector.php`
   - `Stable tag` in `readme.txt`
2. Add a changelog entry to `readme.txt`.
3. When the user asks, push a `v*` tag. `.github/workflows/release.yml` builds the zip and attaches it to a GitHub release. The workflow can also be run by hand, which builds an artifact without a release.

## Commands

```bash
composer install            # dev install (applies patches/)
vendor/bin/phpcs            # coding standard + PHP 7.4 compatibility
bash bin/build-zip.sh       # build/surecart-chatgpt-connector.zip, production deps only
```

## Testing

There are no automated tests yet. Before declaring a change done, check this flow against a local site with SureCart, the MCP Adapter and this plugin active:

1. `curl -X POST {site}/wp-json/mcp/mcp-oauth-server` returns **401** with `WWW-Authenticate: Bearer ... resource_metadata="{site}/.well-known/oauth-protected-resource"`.
2. Both `/.well-known/oauth-protected-resource` and `/.well-known/oauth-authorization-server` return **200 JSON**, not a 301. The authorization server document lists `S256` and `client_id_metadata_document_supported: true`.
3. Send a `GET /oauth/authorize` with `client_id=https://chatgpt.com/oauth/client.json`, `redirect_uri=https://chatgpt.com/connector_platform_oauth_redirect`, an S256 `code_challenge`, `state` and `resource`. It returns **302** to `wp-login.php`.
4. The same request with Claude's client ID (`https://claude.ai/oauth/mcp-oauth-client-metadata`) or any other URL returns **400**.
5. Logged in, the consent screen shows ChatGPT as a **Verified publisher**. Allowing it redirects to ChatGPT with `code`, `state` and `iss`.
6. Exchange the code at `/oauth/token`. The token works for MCP `initialize`, `tools/list` and `mcp-adapter-execute-ability`. Refresh works too.
7. With another plugin's public ability on the site, `mcp-adapter-discover-abilities` lists only `surecart/` names, and executing the other one by name returns an error.
8. Delete the "ChatGPT" Application Password. The token now gets **401** "session has been revoked".

A real ChatGPT test needs a public HTTPS URL, such as a tunnel. On a ChatGPT Business workspace, an admin may need to allow custom connectors (developer mode).

## Updating the OAuth library

1. Change the commit in `composer.json` (`"wp-media/mcp-oauth": "dev-main#<sha>"`), then run `composer update wp-media/mcp-oauth`.
2. If the patch fails, check whether upstream fixed the issue, which would mean deleting the patch, or rebase the patch.
3. Run the Testing flow above. Library filters this plugin relies on:
   - `wpmedia_mcp_oauth_trusted_publishers`
   - `wpmedia_mcp_oauth_allow_untrusted_providers`
   - the `mcp_oauth_discovery` and `mcp_oauth_endpoint` query vars
   - the `mcp/mcp-oauth-server` route, whose server ID is `Plugin::SERVER_ID`

## Gotchas

- **Two different auth-method fields:** ChatGPT's client document says `token_endpoint_auth_method: private_key_jwt` and lists `none` under `token_endpoint_auth_methods_supported`. The library rejected it until our patch, and PR #437 as written has the same problem. Check this against any new OAuth server before retiring the plugin.
- **ChatGPT's redirect URI needs `iss`:** `https://chatgpt.com/connector_platform_oauth_redirect` only works if the authorization response includes `iss` (RFC 9207). The library sends it.
- **Trailing-slash redirects:** with a trailing-slash permalink structure, WordPress 301s `/.well-known/oauth-*`. `Plugin::keep_oauth_urls()` stops that.
- **Blocked `/.well-known/`:** some hosts route all `/.well-known/` requests away from WordPress. The library adds a Site Health test for it.
- **Tokens are Application Passwords:** they appear on the user's profile and are revoked there. Their `app_id` is ChatGPT's client ID.
- **Local by Flywheel and WP-CLI:** WP-CLI needs the site's *own* MySQL socket. Look up the site's ID in `~/Library/Application Support/Local/sites.json` and pass `php -d mysqli.default_socket=~/Library/Application\ Support/Local/run/<id>/mysql/mysqld.sock`. Another site's socket silently changes the wrong database.
