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
      `marketing_suggestions` (staged changes, since 2026-12-29) and `seo_change_log`.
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

- Audit, catalog and Search Console tools are read-only and fine. SEO fields and collections can't be changed
  through the server at all (user decision, 2026-12-08); their skills write a PDF report.
- `catalog_stage_tag_proposals` and `search_stage_synonym_proposals` **write a pending row** to production. The live
  site doesn't change. Before the first stage on production in a conversation, ask the user and wait for a clear yes.
- `catalog_apply_tag_proposals` and `search_apply_synonym_proposals` **change the live site.** Call them only after
  the user has seen exactly those proposals in chat and said yes to them. Each batch needs its own yes.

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
cache and log files that break the site. Every tag and synonym proposal is recorded as `agent:stdio`, with
`user-confirmed-in-chat` or the admin's note when applied.
- Keep the two names apart (`hutana-seo` local, `hutana-seo-prod` production), and always say which one you're using.

## 4. Verify

1. `/mcp` lists the server as connected.
2. Its tools are: `seo_list_entities`, `seo_get_entity_snapshot`, `seo_run_automated_seo_scan`,
   `seo_audit_onpage_and_links`, `seo_audit_canonicals_and_indexability`, `seo_audit_sitemap`,
   `seo_audit_robots_and_crawl`, `seo_audit_catalog_commerce_and_schema`, `seo_map_keywords_to_urls`,
   `seo_audit_core_web_vitals_and_images`, the `catalog_list_*` tools, the Search Console tools (`gsc_*`,
   `seo_find_*`, `seo_detect_*`), and the tag and synonym tools (`catalog_stage_tag_proposals`,
   `catalog_list_tag_proposals`, `catalog_apply_tag_proposals`, `search_list_synonym_material`,
   `search_stage_synonym_proposals`, `search_list_synonym_proposals`, `search_apply_synonym_proposals`). If
   `seo_stage_metadata_update`, `seo_apply_proposals`, a collection stage or apply tool, or any delete tool shows up,
   the server runs an old release: ask the user to reconnect (`/mcp`), and report it if it stays.
   After a deploy, the first call to a process started from the old release answers "…a deploy replaced… so it has
   stopped" and the process exits; the server then shows as failed. Reconnect it (`/mcp`, or the app's reconnect for a
   failed server) and call the tool again.
3. **Permissions:** read tools may be allowlisted ("always allow"). **Never allowlist the two apply tools**
   (`catalog_apply_tag_proposals`, `search_apply_synonym_proposals`), in `.claude/settings*.json` or by choosing
   "don't ask again". Their permission prompt is the user's click on every live change. If you find one allowlisted,
   tell the user and suggest removing it.
4. Call `seo_list_entities` with `{"entity_type": "category"}` and check the categories match the admin.
5. Call `seo_get_entity_snapshot` for one product and check `rendered.title` ends with « | هوتانا».
6. Don't stage or apply anything as a test on production. Test the tag and synonym round trips locally.

## 5. Who can approve

Only tags and synonyms are approved, two ways, both through `ApplyTagProposal` / `ApplySynonymProposal`:
- **In chat:** the user says yes to the shown proposals, Claude calls the apply tool, and the user allows the tool
  call. The review note records `user-confirmed-in-chat`.
- **In the admin:** /admin → «پیشنهادها» («اعمال» or «رد» on a staged change). The policies check `Approve:TagProposal` and
  `Approve:SynonymProposal`. To let another role approve, add the key to that role in
  `app/Modules/Identity/Database/Seeders/RolesSeeder.php` and re-run the seeder. That's a permission change, so ask
  first.

## 6. Connect Search Console (optional, read-only)

The `gsc_*`, `seo_find_*` and `seo_detect_*` Search Console tools answer `phase_not_enabled` until this is done. The
user does the Google side; Claude never handles the key's contents.
1. Google Cloud console: a project, **Google Search Console API** enabled, a service account, a JSON key.
2. Search Console → `hutana.ir` (Domain property) → Settings → Users and permissions → add the service account's
   email as **Restricted**.
3. On the server, as root: put the key outside the release (for example `/var/www/hutana/shared/gsc-key.json`,
   owner `deploy`, group `www-data`, mode 640: Horizon and the web app run as `www-data` and the marketing panel's
   refreshes fail with «Search Console وصل نیست» if they can't read it; fixed on production 2026-12-10), then in the
   shared `.env`: `GSC_CREDENTIALS=/var/www/hutana/shared/gsc-key.json`
   (`GSC_PROPERTY` defaults to `sc-domain:hutana.ir`). Then `php artisan config:cache` as `deploy` and restart Octane.
4. Verify with `gsc_list_sitemaps`. `search_console_failed` with "sufficient permission" means step 2 is missing;
   `search_console_unreachable`, or a 403 about the region, means Google refuses the server's address: set
   `GSC_PROXY` to an HTTP proxy the user provides.

## 7. Connect Google Analytics 4 (optional, read-only)

The `ga4_*` tools answer `phase_not_enabled`, and `marketing_get_context` says `ga4: false`, until this is done. It
reuses Search Console's service account and key; the user does the Google side.
1. Google Cloud console, the same project as the Search Console key: enable **Google Analytics Data API** and
   **Google Analytics Admin API**.
2. Google Analytics → Admin → Property access management (the property of stream `G-QKEX48M80L`) → add the service
   account's email (the `client_email` of the key) as **Viewer**.
3. Admin → Property details: copy the **property ID** (a number such as `512345678`, not the `G-` id).
4. On the server, in the shared `.env`: `GA4_PROPERTY_ID=<that number>`. Only if GA4 must use another key or proxy:
   `GA4_CREDENTIALS`, `GA4_PROXY`. Then `php artisan config:cache` as `deploy` and restart Octane.
5. Verify with `ga4_realtime` (answers even before the site sends events) and `marketing_get_context` (`ga4: true`).
   `google_analytics_failed` with "sufficient permissions" means step 2 is missing; "has not been used in project" or
   "disabled" means step 1; `google_analytics_unreachable` means Google refuses the server's address (`GA4_PROXY`).
6. Fill the panel: run `analytics-attribution-cro` (every GA4 tool, saved on «آنالیتیکس و نرخ تبدیل»).

## 8. Connect Google Tag Manager (optional; it can write, only after confirmation)

The `gtm_*` tools answer `phase_not_enabled`, and `marketing_get_context` says `tag_manager: false`, until this is done.
1. Google Cloud, the Search Console key's project (654395419290): enable **Tag Manager API**.
2. GTM → Admin → User Management: add the service account's email to the account (User) and to container
   `GTM-MSTTDHZP` with **Publish** (Edit if the user will publish in GTM themselves).
3. In the shared `.env` (ask the user first): `GOOGLE_TAG_MANAGER_ID=GTM-MSTTDHZP` (the site's snippet),
   `GTM_ACCOUNT_ID=6437039625`, `GTM_CONTAINER_ID=327282608`, `GTM_WORKSPACE_ID=2`; then `php artisan config:cache` as
   `deploy` and restart Octane.
4. Verify with `gtm_get_container`. `gtm_failed` with "does not have permission" means step 2; "has not been used in
   project" means step 1.

## 9. Connect page speed (optional, read-only)

The `speed_*` tools answer `phase_not_enabled`, and `marketing_get_context` says `pagespeed: false`, until this is done.
1. Google Cloud, project 654395419290: enable **PageSpeed Insights API** and **Chrome UX Report API**, then APIs &
   Services → Credentials → Create credentials → **API key**; restrict it to those two APIs.
2. In the shared `.env` (ask the user first): `PAGESPEED_API_KEY=<the key>`; then the next deploy (or
   `php artisan config:cache` as `deploy` and an Octane restart) picks it up.
3. Verify with `speed_field_data` (no arguments). `pagespeed_failed` with "API key not valid" or "has not been used"
   means step 1.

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
