# AI visibility checks

## Tools to ask
| Tool | Where | Note |
|---|---|---|
| ChatGPT | chatgpt.com with search on | answers cite sources when search runs; ChatGPT search leans on Bing's index |
| Perplexity | perplexity.ai | always cites sources |
| Gemini | gemini.google.com | Google's index |
| Google AI Overviews / AI Mode | google.com search | shown only for some queries and places; record "not shown" |
Use the user's Chrome (Claude in Chrome), signed in as they are; never sign in or change settings. A tool blocked from
Iran or asking for a login goes in `gaps`.

## Recording an answer
tool · date (UTC) · prompt (exact Persian) · mentioned (yes/no) · linked URL (or none) · source position (1 = first
cited) · competitors named · what is said about Hutana (correct / wrong / missing, with the wrong part quoted briefly)
· sources cited (domains). Ask the most important prompts twice; keep both.

## Brand checks (always)
«هوتانا چیست؟» · «فروشگاه اینترنتی هوتانا معتبر است؟» · «hutana.ir» · «خرید از هوتانا» — what the AI knows, whether it
is right, and where it learned it (the sources).

## AI crawlers (user agents)
| Crawler | Owner | Kind |
|---|---|---|
| OAI-SearchBot | OpenAI | search (ChatGPT search results) |
| ChatGPT-User | OpenAI | agent fetching a page a user asked about |
| GPTBot | OpenAI | training |
| PerplexityBot | Perplexity | search |
| Perplexity-User | Perplexity | agent |
| ClaudeBot / Claude-User / Claude-SearchBot | Anthropic | training / agent / search |
| Google-Extended | Google | a robots.txt token for Gemini training (no own visits; Googlebot crawls) |
| Bingbot | Microsoft | search (feeds Copilot and ChatGPT search) |
| Applebot / Applebot-Extended | Apple | search / training token |
| CCBot | Common Crawl | training |
| Bytespider | ByteDance | training |

Read-only counts on production (no writes, per CLAUDE.md):
```
ssh root@185.221.237.81 'zcat -f /var/log/nginx/access.log* | grep -oiE "OAI-SearchBot|ChatGPT-User|GPTBot|PerplexityBot|Perplexity-User|ClaudeBot|Claude-User|Claude-SearchBot|bingbot|Applebot|CCBot|Bytespider" | sort | uniq -c | sort -rn'
```
Top paths and statuses per crawler: filter the log lines by user agent, then count the request path and status
fields. The log covers about two weeks (14 rotated files); say the window.

## Readability checklist
| Check | How | Who fixes |
|---|---|---|
| `/llms.txt` answers 200 and lists categories, brands, tags, collections, pages | fetch it | developer |
| robots.txt: AI search crawlers not blocked; training crawlers per the owner's decision | fetch it | developer, owner decides |
| Product schema complete (price, availability, brand, sku) on product pages | `seo_audit_catalog_commerce_and_schema` | developer |
| Organization facts: name, logo, contact, address, social profiles | the home and about pages' JSON-LD | developer, admin |
| About, contact, pharmacist pages state who Hutana is | `seo_get_entity_snapshot` (pages) | admin, through hutana-seo-optimize |
| Category and product pages open with a direct factual answer | `seo_get_entity_snapshot`, the rendered page | hutana-seo-optimize |
| Key text present without JavaScript | `seo_audit_onpage_and_links` (renders in the app) | developer |
| Bing Webmaster Tools and IndexNow | ask the user | owner |
