# Hutana's GTM plan: how the site and the container split the work

## The split

| Where | What | Who builds it |
|---|---|---|
| Site code | The GTM container snippet in `<head>` (and the `<noscript>` iframe after `<body>`) on storefront pages only, when `GOOGLE_TAG_MANAGER_ID` is set; never on `/admin`. `dataLayer.push` of each approved event with the GA4 shape (`event`, `ecommerce` with `items`, `value`, `currency`), clearing `ecommerce` first (`dataLayer.push({ ecommerce: null })`). | `hutana-analytics-events`, from approved proposals, on `dev` |
| GTM container | The Google tag for `G-QKEX48M80L`, one GA4 event tag per event, Custom Event triggers, Data Layer variables. | The user, in the GTM interface, following the setup guide (below) that `hutana-tag-manager` saves as a suggestion (fixer `hutana-tag-manager`). The skill never stages, applies or publishes (owner, 2026-12-15). |
| GA4 | Key events (Admin → Key events), custom definitions for custom parameters, data retention. | The user, in GA4 |

No hard-coded gtag next to GTM: GTM's Google tag is the only GA4 loader.

## Target container

Naming: `<type> - <what>`, e.g. `GA4 - Event - add_to_cart`, `CE - add_to_cart`, `DLV - ecommerce.value`.

### Tags
| Name | Type | Settings | Fires on |
|---|---|---|---|
| `Google tag - G-QKEX48M80L` | Google tag | Tag ID `G-QKEX48M80L`; send page_view on (Enhanced measurement handles history changes from `wire:navigate`) | `Initialization - All Pages` |
| `GA4 - Event - <event>` (one per approved event) | Google Analytics: GA4 Event | Measurement ID `G-QKEX48M80L`; Event name `{{Event}}` or the literal name; **Send Ecommerce data** from Data Layer for e-commerce events; parameters from DLV variables for custom ones | `CE - <event>` |

### Triggers
| Name | Type | Settings |
|---|---|---|
| `Initialization - All Pages` | Initialization | all pages |
| `CE - <event>` | Custom Event | Event name exactly as pushed (`add_to_cart`, `purchase` …) |
| `CE - ecommerce events` (optional) | Custom Event | regex `^(view_item_list|select_item|view_item|add_to_cart|remove_from_cart|view_cart|begin_checkout|add_shipping_info|add_payment_info|purchase)$`, with one tag using `{{Event}}` — fewer tags, same result |

### Variables
| Name | Type | Path |
|---|---|---|
| `DLV - ecommerce.value` | Data Layer Variable (v2) | `ecommerce.value` |
| `DLV - ecommerce.currency` | Data Layer Variable (v2) | `ecommerce.currency` |
| `DLV - ecommerce.transaction_id` | Data Layer Variable (v2) | `ecommerce.transaction_id` |
| `DLV - <param>` | Data Layer Variable (v2) | for custom events' parameters (`method`, `filter_type` …) |
| built-in `Event`, `Page Path`, `Page URL` | Built-in | enable in Variables → Configure |

Consent: Iran has no consent law Hutana must meet today; leave Consent Mode off unless the user decides otherwise,
and say so in the run.

## Ways to read the container

1. `gtm_get_container` on the `hutana-seo` server (Tag Manager API v2, the service account on the container with
   Publish; `GTM_ACCOUNT_ID` 6437039625, `GTM_CONTAINER_ID` 327282608, `GTM_WORKSPACE_ID` 2).
2. **Container export** (preferred today): GTM → Admin → Export container → choose the live version → download the
   JSON. Its `containerVersion` holds `tag[]`, `trigger[]`, `variable[]`, `builtInVariable[]`, with `name`, `type`,
   `parameter[]`, `firingTriggerId[]`, `paused`. Map trigger ids to names before reporting.
3. **GTM interface** in Chrome, read only: Workspace → Tags / Triggers / Variables; Versions for the live version and
   its date; the workspace header shows unpublished changes.

Verification the user does: GTM **Preview** (Tag Assistant) on `https://hutana.ir`, perform the action, check the tag
fired once with the right parameters, then GA4 **DebugView** or `ga4_realtime`.

## Audit checklist

| Check | Severity when it fails |
|---|---|
| The site loads the container once, on the storefront only, `/admin` excluded | critical |
| No hard-coded gtag or second Google tag (double counting) | critical |
| One Google tag for `G-QKEX48M80L` firing on Initialization | critical |
| Each approved event: pushed by the site, a Custom Event trigger with the exact name, a GA4 event tag with Ecommerce data on, received by GA4 | high |
| No variable or parameter reads personal data (forms, query strings, identity cookies) | critical |
| No paused, orphaned (no trigger) or duplicate tags; no unused triggers or variables | medium |
| Custom HTML tags reviewed (what they load, from where) | high |
| Live version recent; no workspace changes left unpublished for long | medium |
| Names follow the convention | low |

## The setup guide (the suggestion's `detail`, in Persian)

Write it for someone who has never used GTM, numbered, one action per line, with the exact values to type. Fill the
tags, triggers and variables from this run's plan; keep this order:

0. **پیش از شروع:** وارد https://tagmanager.google.com شوید، حساب و کانتینر `GTM-MSTTDHZP` را باز کنید (Workspace پیش‌فرض).
   در GA4 (https://analytics.google.com) ← Admin ← Data streams مطمئن شوید شناسهٔ اندازه‌گیری `G-QKEX48M80L` است.
1. **متغیرهای داخلی:** Variables ← Built-In Variables ← Configure ← تیک `Event` و `Page Path` (اگر نیست).
2. **متغیرهای Data Layer:** برای هر متغیر: Variables ← User-Defined Variables ← New ← Variable Configuration ←
   «Data Layer Variable» ← Data Layer Variable Name: `<نام>` ← Version 2 ← نام متغیر: `DLV - <نام>` ← Save.
3. **تریگرها:** برای هر تریگر: Triggers ← New ← Trigger Configuration ← «Custom Event» ← Event name: `<نام رویداد>`
   (برای چند رویداد: regex و تیک «Use regex matching») ← This trigger fires on: All Custom Events ← نام: `CE - <نام>` ← Save.
4. **تگ گوگل:** Tags ← New ← Tag Configuration ← «Google Tag» ← Tag ID: `G-QKEX48M80L` ← Triggering:
   «Initialization - All Pages» ← نام: `Google tag - G-QKEX48M80L` ← Save.
5. **تگ‌های رویداد GA4:** برای هر تگ: Tags ← New ← «Google Analytics: GA4 Event» ← Measurement ID: `G-QKEX48M80L` ←
   Event Name: `<نام یا {{Event}}>` ← برای رویدادهای فروشگاهی: More Settings ← Ecommerce ← تیک «Send Ecommerce data»،
   Data source: Data Layer ← برای بقیه: Event Parameters ← Add parameter: `<نام پارامتر>` = `{{DLV - <نام>}}` ←
   Triggering: `CE - <نام>` ← نام: `GA4 - Event - <نام>` ← Save.
6. **پیش‌نمایش:** دکمهٔ Preview ← نشانی `https://hutana.ir` ← در سایت کار هر رویداد را انجام دهید (باز کردن محصول، افزودن
   به سبد، فیلتر و …) ← در Tag Assistant ببینید هر تگ یک بار «Fired» شده و پارامترها درست‌اند. در GA4 ← Admin ← DebugView
   هم رویدادها دیده شوند.
7. **انتشار:** Submit ← Version name مثل «GA4 events v1» ← توضیح کوتاه ← Publish.
8. **پس از انتشار:** به Claude بگویید «منتشر شد» تا با `gtm_get_container` و `ga4_realtime` بررسی کند که رویدادها
   می‌رسند. سپس در GA4 ← Admin ← Events رویدادهای کلیدی را درست کنید (purchase و generate_lead کلیدی؛ close_convert_lead
   و qualify_lead از کلیدی خارج).

End with a short table of every element (kind, name, settings) so the user can tick them off.

## Tag Manager API bodies (reference only: the skill no longer stages changes)

- Google tag: `{"type": "googtag", "parameter": [{"type": "template", "key": "tagId", "value": "G-QKEX48M80L"}]}`,
  `firing_triggers: ["Initialization - All Pages"]`.
- GA4 event tag (e-commerce): `{"type": "gaawe", "parameter": [{"type": "template", "key": "eventName", "value": "{{Event}}"},
  {"type": "template", "key": "measurementIdOverride", "value": "G-QKEX48M80L"}, {"type": "boolean", "key": "sendEcommerceData",
  "value": "true"}, {"type": "template", "key": "getEcommerceDataFrom", "value": "dataLayer"}]}`.
- GA4 event parameters: add `{"type": "list", "key": "eventSettingsTable", "list": [{"type": "map", "map": [{"type":
  "template", "key": "parameter", "value": "method"}, {"type": "template", "key": "parameterValue", "value": "{{DLV - method}}"}]}]}`.
- Custom Event trigger: `{"type": "customEvent", "customEventFilter": [{"type": "equals" (or "matchRegex"), "parameter":
  [{"type": "template", "key": "arg0", "value": "{{_event}}"}, {"type": "template", "key": "arg1", "value": "add_to_cart"}]}]}`.
- Data Layer variable: `{"type": "v", "parameter": [{"type": "integer", "key": "dataLayerVersion", "value": "2"}, {"type":
  "boolean", "key": "setDefaultValue", "value": "false"}, {"type": "template", "key": "name", "value": "item_list_id"}]}`.
- Built-in variable: `{"type": "event"}` (kind `built_in_variable`).
