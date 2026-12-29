# Storage, approval and publishing

> **2026-12-08:** SEO fields and collections are read-only (user decision). `seo_stage_metadata_update`, `seo_list_proposals`, `seo_apply_proposals`, `seo_revert_change` and the three `catalog_*_collection_proposals` tools, with their Actions, policies and admin pages, were removed; the `seo_proposals`, `seo_change_log` and `collection_proposals` tables and models stay as history. Only the tag and synonym tools write. Where this file describes the removed tools, it is history; the code wins.

> **2026-12-29:** All staged changes are rows of `marketing_suggestions` (owner): SEO field proposals, search synonym proposals, tag proposals and product category moves (`change_kind` seo_field, synonym, tag, category_move; what is particular to each in the `change` JSON column, SEO before and after in `before_text` and `after_text`, the reason in `detail`, `proposed_by` in `created_by`). Their models (`SeoProposal`, `SynonymProposal`, `TagProposal`, `ProductCategoryMove`) extend `StagedChange` and see only their kind. Stored statuses are the marketing ones (proposed, dismissed, applied, stale); the tools still say pending, rejected, applied, stale. The tables `seo_proposals`, `synonym_proposals`, `tag_proposals` and `product_category_moves` were copied over and dropped; `seo_change_log.seo_proposal_id` points at `marketing_suggestions`. Admins apply or reject on «پیشنهادها» (`/admin/marketing/suggestions`, «اعمال» and «رد», same `Approve:*` permissions per kind). Tool names, inputs and ids (now suggestion ids) are unchanged; the marketing tools (`marketing_list_suggestions`, `marketing_get_suggestion`, status changes) keep to the ideas.

Both tables live in `app/Modules/Seo/Database/Migrations`, one table per migration and schema only (no data). Create
them with `php artisan make:migration` and match the sibling `create_seo_redirects_table` style. Models use
`COLUMN_*` constants and getters like the other modules.

## `seo_proposals`

| Column | Type | Notes |
|---|---|---|
| `id` | bigIncrements | |
| `entity_type` | string(32) | `product`, `category`, `subcategory`, `brand`, `page` (the allowlist key, not a class name) |
| `entity_id` | unsignedBigInteger | |
| `url` | string(2048) | public URL at proposal time |
| `field` | string(32) | `seo_title` or `seo_description` |
| `before` | text, nullable | live value when proposed |
| `after` | text, nullable | proposed value (null clears the override) |
| `rationale` | text | |
| `flags` | json | for example `["ymyl_review"]` |
| `status` | string(16) | enum `SeoProposalStatus`: `pending`, `rejected`, `applied`, `stale` (approving applies at once, so there is no separate `approved`) |
| `proposed_by` | string(120) | `agent:<identity>` |
| `reviewed_by` | foreignId → `admin_users`, nullable | |
| `review_note` | text, nullable | required when `flags` has `ymyl_review` and the status is `approved` |
| `reviewed_at`, `applied_at` | timestamp, nullable | |
| timestamps | | |

Indexes: (`entity_type`, `entity_id`, `field`, `status`), (`status`, `created_at`).

## `seo_change_log` (append-only)

| Column | Type |
|---|---|
| `id` | bigIncrements |
| `seo_proposal_id` | foreignId → seo_proposals, restrictOnDelete |
| `entity_type`, `entity_id`, `field`, `url` | as above |
| `before`, `after` | text, nullable |
| `proposed_by` | string(120) |
| `approved_by` | foreignId → `admin_users` |
| `created_at` | timestamp (no `updated_at`) |

The model sets `const UPDATED_AT = null` and throws `LogicException` from `update`, `delete` and `forceDelete`
(override the methods, or use `updating`/`deleting` model events). There's no Filament create, edit or delete for it,
only a read-only list.

## `ApplySeoProposal` (`app/Modules/Seo/Actions`)

`__invoke(SeoProposal $proposal, AdminUser $approver, ?string $note): void`. In order:

1. Authorize: `$approver->can('Approve:SeoProposal')`, otherwise refuse.
2. The proposal is `pending`. If it has `ymyl_review` and an empty `$note`, refuse.
3. `DB::transaction`: load the entity through `SeoFieldAllowlist` with `lockForUpdate()`, excluding trashed records.
4. **Stale check:** if the live value of `field` ≠ `before`, set the status to `stale` and stop (don't write).
5. Validate `after` again with the entity's request rule for that column.
6. `forceFill([$field => $after])->save()`. Only that column; assert `getDirty()` contains nothing else.
7. Create a `seo_change_log` row, then set the proposal to `applied` with `reviewed_by`, `reviewed_at`, `applied_at`
   and `review_note`.
8. After the transaction commits, run the post-save side effects that touch SEO output. As of 2026-12-06 there
   are none. Re-check these points when implementing:
   - SEO columns aren't in any `toSearchableArray()` (Product, Category, Subcategory, Brand), so there's no
     re-index. If they're ever added, dispatch the entity's existing `*SearchFieldsChanged` event.
   - `CategoryTree`, `BrandMenu` and `MenuLinks` cache no SEO fields, so there's nothing to forget.
   - Sitemaps (`seo:sitemap:*`, 1 hour) list URLs only, not titles, so there's nothing to clear.
   - Don't add new caches or a page cache.

## Phase 2 additions

- `entity_type` gains `media` (for `image_alt`, writing `Media::PROPERTY_ALT_FA` through `setAltFa()` then
  `save()`), and `field` gains `h1_override` once its columns exist. `ApplySeoProposal` dispatches on the allowlist
  entry, so it doesn't need a new Action.
- The approval page shows the image thumbnail for `media` proposals.

## Filament `SeoProposalResource`

- Navigation group: the existing SEO group (next to Redirects). Policy `SeoProposalPolicy`, written like
  `SeoRedirectPolicy`: `ViewAny:SeoProposal`, `View:SeoProposal` and a custom `Approve:SeoProposal` (add it to the
  Shield config as a custom permission, then regenerate Shield permissions). Custom permissions are off today
  (`config/filament-shield.php`: `custom_permissions` is `false` and the list is empty), so this is a config change:
  ask first.
- List: status tabs (pending first), entity type, a link to the public URL, field, before and after shown
  side by side with character counts, flags, proposed_by and created_at.
- Actions: **Approve** (with an optional note, required when `ymyl_review` is set) calls `ApplySeoProposal`.
  **Reject** (requires a note) sets the status to `rejected`. Bulk approve and reject work on up to 20 selected rows,
  and each row goes through `ApplySeoProposal` separately, so one stale row doesn't block the others. There's no
  edit action: to change the wording, reject the proposal and propose again.
- After a bulk action, show a notification with the counts of applied, stale and refused proposals.
