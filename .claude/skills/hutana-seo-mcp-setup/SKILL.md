---
name: hutana-seo-mcp-setup
description: Put Hutana's SEO MCP server (hutana-seo) into use: check it's deployed, connect Claude Code to it locally or on production, verify the tools, and troubleshoot the connection. Use when the user asks to install, apply, deploy, connect, start or check the SEO MCP server. To build or change the server's code use hutana-seo-mcp; to optimize content through it use hutana-seo-optimize.
---

# Set up and connect the Hutana SEO MCP server

The server is `hutana-seo` (`app/Modules/Seo/Mcp/HutanaSeoServer.php`, registered with `Mcp::local` in
`SeoServiceProvider`). It runs over **stdio** through `php artisan mcp:start hutana-seo`. It opens no port and has
no web route. Claude Code starts it as a subprocess, locally through Docker or remotely through SSH.

## 1. Check it's ready

- [ ] The phase 1 code is committed and its tests pass: `docker exec pharmacy-app-1 php artisan test --compact app/Modules/Seo/Tests`.
- [ ] `laravel/mcp` is in `require` (not `require-dev`) in `composer.json`, so the production build includes it.
- [ ] Locally, migrations ran: `docker exec pharmacy-app-1 php artisan migrate --no-interaction`, which creates
      `seo_proposals` and `seo_change_log`.
- [ ] For production, the user has merged `dev` into `main`. CI deploys from `main` only, and `deploy/release.sh`
      runs the migrations. **Never push to `main` or deploy yourself.** Say what's needed and wait.

## 2. Connect locally (safe default, try it here first)

The project `.mcp.json` already has `laravel-boost`. Add this entry next to it:

```json
"hutana-seo": {
    "command": "docker",
    "args": ["exec", "-i", "pharmacy-app-1", "php", "artisan", "mcp:start", "hutana-seo"]
}
```

`-i` keeps stdin open; without it the server exits at once. Ask the user to restart Claude Code (or run `/mcp`) so
it picks up the server, then go to step 4.

## 3. Connect to production (only when the user asks)

Production is the live store. The user has granted **read-only** access to its data. Two consequences:

- Audit and read tools are fine.
- `seo_stage_metadata_update` and `seo_revert_change` **write a pending row** to production's `seo_proposals`. The
  live site doesn't change. Before the first stage on production in a conversation, ask the user and wait for a
  clear yes.
- `seo_apply_proposals` **changes the live site.** Call it only after the user has seen the before and after of
  exactly those proposals in chat and said yes to them. Each batch needs its own yes.

**Authentication is an SSH key that can do nothing but start this server.** There's no token, no `.env` value and no
open port. The user runs these steps; never type passwords or copy private keys.

1. On the user's computer, make a separate key: `ssh-keygen -t ed25519 -f ~/.ssh/hutana_seo_mcp -C hutana-seo-mcp`.
2. On the server, append one line to the `deploy` user's `~/.ssh/authorized_keys` (the user pastes their **public**
   key, `~/.ssh/hutana_seo_mcp.pub`):
   ```
   restrict,command="cd /var/www/hutana/current && exec php artisan mcp:start hutana-seo" ssh-ed25519 AAAA… hutana-seo-mcp
   ```
   `restrict` turns off the shell, port forwarding and the terminal; `command=` forces the MCP server whatever the
   client asks to run. The key runs as `deploy`, the owner of the app files, so no root and no `sudo` are needed.
   `current` follows each deploy (it's a symlink), so the line never needs updating.
3. Add the server at **user scope**, so the server address isn't committed to the repo:
   ```bash
   claude mcp add hutana-seo-prod -s user -- ssh -T -i ~/.ssh/hutana_seo_mcp -o IdentitiesOnly=yes deploy@185.221.237.81
   ```
   `-T`: no terminal, so banners or MOTD text don't corrupt the JSON on stdio.
4. To revoke access, delete that line from `authorized_keys`.

Don't connect with the root key: it can do anything on the server, and running artisan as root leaves root-owned
cache and log files that break the site. Every proposal is recorded as `agent:stdio`; the change log also records
how it was approved (`user-confirmed-in-chat` or the admin).
- Keep the two names apart (`hutana-seo` local, `hutana-seo-prod` production), and always say which one you're using.

## 4. Verify

1. `/mcp` lists the server as connected.
2. Its tools are: `seo_list_entities`, `seo_get_entity_snapshot`, `seo_run_automated_seo_scan`,
   `seo_audit_onpage_and_links`, `seo_audit_canonicals_and_indexability`, `seo_audit_sitemap`,
   `seo_audit_robots_and_crawl`, `seo_audit_catalog_commerce_and_schema`, `seo_map_keywords_to_urls`,
   `seo_audit_core_web_vitals_and_images`, `seo_stage_metadata_update`, `seo_list_proposals`, and (phase 1b)
   `seo_apply_proposals` and `seo_revert_change`. If a delete, create or any other writing tool shows up, stop and
   report it: the server is wrong.
3. **Permissions:** read tools may be allowlisted ("always allow"). **Never allowlist `seo_apply_proposals`**, in
   `.claude/settings*.json` or by choosing "don't ask again". Its permission prompt is the user's click on every
   live change. If you find it allowlisted, tell the user and suggest removing it.
4. Call `seo_list_entities` with `{"entity_type": "category"}` and check the categories match the admin.
5. Call `seo_get_entity_snapshot` for one product and check `rendered.title` ends with « | هوتانا».
6. Don't stage or apply anything as a test on production. Test the stage, apply and revert round trip locally.

## 5. Who can approve

Two ways, both through `ApplySeoProposal` (validated, one field, logged, refused if stale):
- **In chat:** the user says yes to the shown before and after, Claude calls `seo_apply_proposals`, and the user
  allows the tool call. The log records `user-confirmed-in-chat`. Undo with `seo_revert_change` plus apply.
- **In the admin:** /admin → «سیستم» → «پیشنهادهای سئو». The policy checks `Approve:SeoProposal`, and only
super_admin has it. To let another role approve, add the key to that role in
`app/Modules/Identity/Database/Seeders/RolesSeeder.php` and re-run the seeder. That's a permission change, so ask
first.

## 6. Connect Search Console (optional, read-only)

The `gsc_*`, `seo_find_*` and `seo_detect_*` Search Console tools answer `phase_not_enabled` until this is done. The
user does the Google side; Claude never handles the key's contents.
1. Google Cloud console: a project, **Google Search Console API** enabled, a service account, a JSON key.
2. Search Console → `hutana.ir` (Domain property) → Settings → Users and permissions → add the service account's
   email as **Restricted**.
3. On the server, as root: put the key outside the release (for example `/var/www/hutana/shared/gsc-key.json`,
   owner `deploy`, mode 600), then in the shared `.env`: `GSC_CREDENTIALS=/var/www/hutana/shared/gsc-key.json`
   (`GSC_PROPERTY` defaults to `sc-domain:hutana.ir`). Then `php artisan config:cache` as `deploy` and restart Octane.
4. Verify with `gsc_list_sitemaps`. `search_console_failed` with "sufficient permission" means step 2 is missing;
   `search_console_unreachable`, or a 403 about the region, means Google refuses the server's address: set
   `GSC_PROXY` to an HTTP proxy the user provides.

## Troubleshooting

| Symptom | Cause and fix |
|---|---|
| Server exits at once (local) | `-i` is missing in `docker exec`, or the container isn't running (`docker ps`). |
| `Command "mcp:start" is not defined` | `laravel/mcp` isn't installed in that environment (production not deployed yet, or the build ran without it). |
| `Unknown MCP server [hutana-seo]` | `SeoServiceProvider` isn't registering it, or the config cache is stale: `php artisan optimize:clear` (production: as `deploy`). |
| JSON parse errors on connect | Something prints to stdout before the server: an SSH banner (use `-T`), a shell profile echo, or PHP warnings. Run the same command by hand and look at the first line. |
| `Permission denied` in storage | Artisan ran as the wrong user (root). Connect with the `deploy` key from step 3; ask the user before fixing ownership on the server. |
| Scans time out | Lower `max_pages` (default 150) and continue with `page_offset` = the last `next_offset`; or scan records only with `entity_types`. |
| SSH asks for a password, or gives a shell | The key isn't in `deploy`'s `authorized_keys`, or `-i` points at the wrong key. Password login is off; never type passwords. A shell instead of the server means the `command=` line is missing. |
