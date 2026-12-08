# Hutana.ir SEO MCP Tools Specification

> **2026-12-08:** SEO fields and collections are read-only (user decision). `seo_stage_metadata_update`, `seo_list_proposals`, `seo_apply_proposals`, `seo_revert_change` and the three `catalog_*_collection_proposals` tools, with their Actions, policies and admin pages, were removed; the `seo_proposals`, `seo_change_log` and `collection_proposals` tables and models stay as history. Only the tag and synonym tools write. Where this file describes the removed tools, it is history; the code wins.

Complete reference of Model Context Protocol (MCP) tools designed to cover every section (1–18) and every public page/catalog scope (**PDP**, **Categories**, **Subcategories**, **Brands**, **Tags [PLP]**, **Catalog**, **Search**, **Delivery**, **Static & Contact pages**, and **Educational/YMYL Articles**) for **Hutana.ir** (`hutana.ir`).

## Global Safety, Scope & Execution Rules

1. **Public & Catalog Scope:** Covers PDP, Categories, Subcategories, Brands, Tags (in PLP), Catalog, Search, Delivery, Static/Contact pages, and Educational/Health/Supplement articles.
2. **Permission Boundaries:**
   - **Read / Audit Tools:** Read catalog entities, SEO fields, URLs, HTTP/canonical/indexability state, internal links, structured data, search/analytics telemetry, and SEO audit logs.
   - **Restricted Write Tools:** Modify **only** whitelisted SEO fields on **existing** records (`seo_title`, `meta_description`, `h1`, `seo_description`, `canonical_url`, `robots_directive`, `image_alt_map`, `faq_schema_items`).
   - **Strictly Forbidden:** Creating or deleting catalog/content/page/user/order records; changing prices, discounts, stock quantities, delivery logic, or URLs without an approved migration record; exposing unauthenticated endpoints; or bypassing human approval.
3. **Staging, Audit & Cache Discipline:** Every proposed SEO field change is staged first (`seo_stage_metadata_update`), applied only after explicit approval (`seo_publish_and_log_seo_changes`), recorded in an immutable audit log (`before` vs. `after`), and paired with cache invalidation and post-change validation.
4. **Zero Hallucination, YMYL & Performance Guardrails:** Never invent product facts, ingredients, prices, stock, reviews, or unverified medical/supplement claims; require expert/medical review flags on health/supplement content; respect Core Web Vitals targets (`LCP <= 2.5s`, `INP <= 200ms`, `CLS <= 0.1`).
5. **Standard Error Handling:** Return structured errors (`isError: true`) with explicit codes and remediation hints for invalid IDs, disallowed fields, missing approval, or validation failures.

---

## Toolset Overview (15 Tools Across 5 Groups)

| # | Tool Name | Access Level | Primary Roadmap Sections Covered |
| :--- | :--- | :--- | :--- |
| 1 | `seo_get_keyword_clusters` | Read | 1.1 Keyword Research |
| 2 | `seo_map_keywords_to_urls` | Read / Audit | 1.2 Keyword-to-URL Mapping |
| 3 | `seo_analyze_competitors` | Read / Audit | 1.3 Competitor SEO Analysis |
| 4 | `seo_audit_sitemap` | Read / Audit | 2.1 XML Sitemap |
| 5 | `seo_audit_robots_and_crawl` | Read / Audit | 2.2 Robots.txt, 2.5 HTTP Status Codes |
| 6 | `seo_audit_canonicals_and_indexability` | Read / Audit | 2.3 Canonical URLs, 2.4 Indexability Management, 2.6 Faceted Navigation & Filtering |
| 7 | `seo_audit_core_web_vitals_and_images` | Read / Audit | 9.1 Image Optimization, 9.2 Image Discoverability, 10.1–10.3 Core Web Vitals |
| 8 | `seo_get_entity_snapshot` | Read | All entity & page types (PDP, PLP, Catalog, Search, Delivery, Static/Contact, Articles) |
| 9 | `seo_audit_onpage_and_links` | Read / Audit | 3.1–3.5 On-Page SEO, 8.1–8.2 Internal Linking & Anchor Text |
| 10 | `seo_audit_catalog_commerce_and_schema` | Read / Audit | 4.1–4.4 Product SEO, 5.1–5.3 Category SEO, 6.1 Brand SEO, 7.1–7.3 Content & Clusters, 11.1–11.3 E-Commerce SEO, 12 Structured Data |
| 11 | `seo_get_search_and_analytics_metrics` | Read | 14.1 Google Search Console, 14.2 Google Analytics, 17 Success Metrics (KPIs) |
| 12 | `seo_audit_offpage_and_authority` | Read / Audit | 13.1 Quality Backlinks, 13.2 Brand Mentions, E-E-A-T / Expert Review checks |
| 13 | `seo_run_automated_seo_scan` | Read / Audit | 15.2 Content Quality Validation, 15.3 SEO Monitoring Automation, 16 SEO Priority Matrix |
| 14 | `seo_stage_metadata_update` | Restricted Write (Draft) | 15.1 Metadata Automation, 15.2 Validation, 18 Engineering Principles |
| 15 | `seo_publish_and_log_seo_changes` | Restricted Write (Publish) | 15.1 Audit Log, 15.3 Reporting, 18 Engineering Principles |

---

## Detailed Tool Definitions

### Group 1: Strategy, Keyword Mapping & Competitor Intelligence

#### 1. `seo_get_keyword_clusters`
- **Purpose:** Retrieve or organize keyword research data across primary, secondary, long-tail, branded, transactional, informational, and seasonal queries with intent, commercial value, search volume, and difficulty.
- **Roadmap Coverage:** Section 1.1 (Keyword Research).
- **Inputs:**
  - `entity_type` (`product` | `category` | `subcategory` | `brand` | `tag` | `article` | `static_page` | `delivery_page`)
  - `entity_id` (string/int, optional)
  - `locale` (string, default `"fa"`)
  - `intent_filter` (array of `transactional` | `commercial_investigation` | `informational` | `navigational`, optional)
- **Outputs:** Structured keyword clusters with intent labels, seasonality markers, commercial value tiers, volume/difficulty metrics, and target entity context.

#### 2. `seo_map_keywords_to_urls`
- **Purpose:** Map target keywords and keyword clusters to canonical Hutana URLs across PDP, PLP (categories, subcategories, brands, tags, search/catalog), articles, and static pages, while detecting keyword cannibalization or missing landing pages.
- **Roadmap Coverage:** Section 1.2 (Keyword-to-URL Mapping).
- **Inputs:**
  - `keywords` (array of strings)
  - `scope_types` (array of page/entity types, optional)
  - `detect_cannibalization` (boolean, default `true`)
- **Outputs:** Recommended 1:1 keyword-to-URL mappings, cannibalization conflicts, duplicate landing page warnings, and net-new page recommendations.

#### 3. `seo_analyze_competitors`
- **Purpose:** Analyze direct and category-level competitors across ranking keywords, category hierarchy, PDP content depth, backlink/internal-link patterns, and keyword/content gaps versus Hutana.
- **Roadmap Coverage:** Section 1.3 (Competitor SEO Analysis).
- **Inputs:**
  - `category_or_keyword` (string)
  - `competitor_urls` (array of strings, optional)
  - `include_gaps` (boolean, default `true`)
- **Outputs:** Competitor benchmarks, taxonomy/content observations, prioritized keyword and content gap opportunities, and backlink/internal-link notes.

---

### Group 2: Technical SEO, Sitemaps, Robots, Canonicals & Faceted Navigation

#### 4. `seo_audit_sitemap`
- **Purpose:** Validate XML sitemap health, inclusion of indexable PDP/category/subcategory/brand/article/static URLs, exclusion of `3xx`/`404`/`410`/`noindex`/non-canonical/parameterized URLs, `<lastmod>` accuracy, and 50,000-URL split compliance.
- **Roadmap Coverage:** Section 2.1 (XML Sitemap).
- **Inputs:**
  - `sitemap_url` (string, optional; defaults to primary Hutana sitemap index)
  - `check_live_status` (boolean, default `true`)
- **Outputs:** Sitemap index & child sitemap inventory, invalid/excluded URL violations, `<lastmod>` staleness flags, and split recommendations.

#### 5. `seo_audit_robots_and_crawl`
- **Purpose:** Audit `robots.txt` directives and HTTP status codes across target paths and public URLs—checking `200`, `301`, `404`/`410`, unauthorized/admin protection, redirect chains/loops, soft-404s, and render-blocking rules on CSS/JS/images.
- **Roadmap Coverage:** Section 2.2 (Robots.txt), Section 2.5 (HTTP Status Codes).
- **Inputs:**
  - `urls_or_paths` (array of strings)
  - `check_render_assets` (boolean, default `true`)
- **Outputs:** Per-URL HTTP status trace, redirect hop chain/loop report, soft-404 alerts, and `robots.txt` directive/resource-access findings.

#### 6. `seo_audit_canonicals_and_indexability`
- **Purpose:** Audit canonical URLs, `noindex` / `index, follow` indexability, and faceted navigation/filtering/sorting/pagination/search/tag/delivery/empty-category/out-of-stock/discontinued URL handling.
- **Roadmap Coverage:** Section 2.3 (Canonical URLs), Section 2.4 (Indexability Management), Section 2.6 (Faceted Navigation & Filtering).
- **Inputs:**
  - `entity_type` (`product` | `category` | `subcategory` | `brand` | `tag` | `search` | `catalog` | `delivery_page` | `static_page`)
  - `limit` (integer, default `100`)
  - `include_query_variants` (boolean, default `true`)
- **Outputs:** Canonical chain/mismatch/relative-path report, indexability classification, high-demand vs. crawl-bloat facet/tag/search recommendations, and stock/discontinued indexability flags.

#### 7. `seo_audit_core_web_vitals_and_images`
- **Purpose:** Audit image optimization (WebP/AVIF, dimensions, compression, responsive sizing, CDN, explicit `width`/`height`, lazy-loading exclusions on LCP), image discoverability (crawlable URLs, filenames, ALT text, image sitemap), and Core Web Vitals (`LCP <= 2.5s`, `INP <= 200ms`, `CLS <= 0.1`).
- **Roadmap Coverage:** Section 9.1 (Image Optimization), Section 9.2 (Image Discoverability), Section 10.1–10.3 (LCP, INP, CLS).
- **Inputs:**
  - `urls` (array of strings)
  - `page_type` (`pdp` | `plp` | `home` | `article` | `static` | `delivery`)
- **Outputs:** CWV metric measurements/diagnostics (`LCP`, `INP`, `CLS`), image format/dimension/LCP-lazy-load issues, and image crawlability/ALT findings.

---

### Group 3: Catalog Entities, On-Page SEO, Content Clusters & E-Commerce Integrity

#### 8. `seo_get_entity_snapshot`
- **Purpose:** Fetch a complete, read-only live snapshot of an existing Hutana record—covering PDP, Categories, Subcategories, Brands, Tags (PLP), Catalog/Search pages, Delivery pages, Static/Contact pages, or Articles—including existing SEO fields, verified catalog facts, pricing/stock status, internal links, and JSON-LD.
- **Roadmap Coverage:** Sections 3–8, 11–12 (Entity Inspection Foundation).
- **Inputs:**
  - `entity_type` (`product` | `category` | `subcategory` | `brand` | `tag` | `search` | `catalog` | `delivery_page` | `static_page` | `article`)
  - `identifier` (string—ID, slug, SKU, or URL)
- **Outputs:** Current SEO fields (`seo_title`, `meta_description`, `h1`, `seo_description`, `canonical_url`, `robots_directive`, `image_alt_map`), verified factual attributes (no invented data), commerce status, and rendered structured data.

#### 9. `seo_audit_onpage_and_links`
- **Purpose:** Audit SEO titles, meta descriptions, `H1`–`H3` heading hierarchy, image ALT attributes, URL slug conventions, internal linking paths (homepage, categories, subcategories, brands, tags, PDPs, articles, delivery/static pages), and anchor text quality/diversity.
- **Roadmap Coverage:** Section 3.1–3.5 (On-Page SEO), Section 8.1–8.2 (Internal Linking & Anchor Text).
- **Inputs:**
  - `urls_or_ids` (array of strings)
  - `check_anchor_diversity` (boolean, default `true`)
- **Outputs:** Title/meta/heading/ALT/URL findings, orphan or under-linked page alerts, internal link graph gaps, and generic/over-optimized anchor text warnings.

#### 10. `seo_audit_catalog_commerce_and_schema`
- **Purpose:** Audit PDP content completeness, out-of-stock/discontinued lifecycle handling, category hierarchy/descriptions/keyword focus, brand landing pages, educational/YMYL articles & content clusters, price/stock/review consistency, and JSON-LD schemas (`Organization`, `WebSite`, `Product`, `Offer`, `BreadcrumbList`, `Article`).
- **Roadmap Coverage:** Sections 4.1–4.4, 5.1–5.3, 6.1, 7.1–7.3, 11.1–11.3, 12 (Structured Data).
- **Inputs:**
  - `scope` (`products` | `categories` | `brands` | `tags` | `articles` | `delivery` | `static` | `sitewide`)
  - `ids` (array of strings, optional)
  - `validate_jsonld` (boolean, default `true`)
- **Outputs:** Content & taxonomy completeness checks, out-of-stock/redirect hygiene checks, price/stock/review parity checks, and JSON-LD schema validation errors/warnings.

---

### Group 4: Off-Page, Search Console, Analytics & Automation Monitoring

#### 11. `seo_get_search_and_analytics_metrics`
- **Purpose:** Query Google Search Console and Google Analytics / organic revenue telemetry—clicks, impressions, CTR, average position, search queries, indexed/excluded counts, crawl/rich-result errors, organic sessions, add-to-cart, checkout, purchases, conversion rate, organic revenue, non-branded traffic, and top-3 / top-10 ranking counts.
- **Roadmap Coverage:** Section 14.1 (Google Search Console), Section 14.2 (Google Analytics), Section 17 (Success Metrics / KPIs).
- **Inputs:**
  - `date_range_days` (integer, default `28`)
  - `dimension` (`query` | `page` | `category` | `subcategory` | `brand` | `tag` | `overview`)
  - `filter_prefix` (string, optional)
- **Outputs:** Search & conversion KPIs segmented by page/query/entity type, highlighting high-impression/low-CTR opportunities, non-branded growth, and revenue/conversion performance.

#### 12. `seo_audit_offpage_and_authority`
- **Purpose:** Evaluate backlink quality/referring domains, spam/manipulative link risks, brand mention opportunities, and E-E-A-T / medical expert reviewer coverage on health, skincare, and supplement content.
- **Roadmap Coverage:** Section 13.1 (Quality Backlinks), Section 13.2 (Brand Mentions), Section 7.2 / 18 (E-E-A-T & Health Trustworthiness).
- **Inputs:**
  - `domain_or_topic` (string, optional)
  - `include_ymyl_eeat_check` (boolean, default `true`)
- **Outputs:** Referring domain & link-risk summary, brand mention/PR/partnership ideas, and YMYL author/reviewer/citation gap report.

#### 13. `seo_run_automated_seo_scan`
- **Purpose:** Run a comprehensive automated scan across existing SEO fields, Persian text quality, fact/claim alignment, health/YMYL compliance, and technical/on-page anomalies, ranked by the Section 16 Priority Matrix (`CRITICAL`, `HIGH`, `MEDIUM`, `CONTINUOUS`).
- **Roadmap Coverage:** Section 15.2 (Content Quality Validation), Section 15.3 (SEO Monitoring Automation), Section 16 (SEO Priority Matrix).
- **Inputs:**
  - `entity_types` (array of supported entity types, optional)
  - `priority_tiers` (array of `CRITICAL` | `HIGH` | `MEDIUM` | `CONTINUOUS`, optional)
- **Outputs:** Prioritized issue list with exact entity IDs/URLs, rule codes, Persian/YMYL/factual flags, and recommended next tool actions.

---

### Group 5: Controlled SEO Field Writes, Approval & Audit Trail

#### 14. `seo_stage_metadata_update`
- **Purpose:** Stage proposed updates to **whitelisted SEO fields on an existing record** without modifying live production data yet. Enforces factual grounding against verified entity data, natural Persian phrasing, length/uniqueness rules, no unverified health/product claims, and medical-review flagging where applicable.
- **Roadmap Coverage:** Section 15.1 (Metadata Automation), Section 15.2 (Content Quality Validation), Section 18 (Final Engineering Principles).
- **Inputs:**
  - `entity_type` (`product` | `category` | `subcategory` | `brand` | `tag` | `delivery_page` | `static_page` | `article`)
  - `entity_id` (string/int)
  - `updates` (object restricted to whitelisted SEO fields: `seo_title`, `meta_description`, `h1`, `seo_description`, `canonical_url`, `robots_directive`, `image_alt_map`, `faq_schema_items`)
  - `rationale` (string)
  - `requires_medical_review` (boolean, optional)
- **Outputs:** `proposal_id`, target entity & URL, `before` vs. `after` diff, automated quality/YMYL/canonical validation checks, and `PENDING_APPROVAL` status.

#### 15. `seo_publish_and_log_seo_changes`
- **Purpose:** Publish **only explicitly approved** staged proposals to existing records' SEO fields, write an immutable audit log entry (`before`, `after`, `proposal_id`, `approved_by`, `timestamp`), invalidate relevant caches, and verify the updated state.
- **Roadmap Coverage:** Section 15.1 (Audit Log & Verification), Section 15.3 (Periodic Reporting), Section 18 (Final Engineering Principles).
- **Inputs:**
  - `proposal_ids` (array of strings)
  - `approved_by` (string—operator/reviewer identifier)
  - `invalidate_cache` (boolean, default `true`)
- **Outputs:** Published entity count, `isError: true` if any proposal lacks approval or fails post-write validation, immutable audit log IDs, cache invalidation confirmation, and post-publish verification summary.