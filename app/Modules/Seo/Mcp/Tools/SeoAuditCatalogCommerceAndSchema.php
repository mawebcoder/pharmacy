<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\BrandEntityChecks;
use App\Modules\Seo\Mcp\Support\EntityFacts;
use App\Modules\Seo\Mcp\Support\SeoIssue;
use App\Modules\Seo\Mcp\Support\SeoPageChecks;
use App\Modules\Seo\Mcp\Support\SeoRecordChecks;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_audit_catalog_commerce_and_schema')]
#[Description('Checks catalog completeness and structured data. scope products|categories|subcategories|brands|tags|static runs the record checks for that type (missing product text, thin listings, shared descriptions, brand mismatches, variants without ProductGroup); with validate_jsonld it renders up to 20 of the given ids (or the first 10) and validates Product/Offer, BreadcrumbList, OnlineStore and WebSite JSON-LD against Google\'s required and recommended properties. scope sitewide checks the home page\'s OnlineStore and WebSite markup, that the store name, phone, email and address read the same in that markup, on /contact and in the footer, and which trust pages (about, terms, privacy, returns, shipping, payment methods, licences) are unpublished. Product pages are also checked for an Offer price and availability that match what the page shows, variants without ProductGroup markup, and ratings without visible reviews. Reviews and Article markup are skipped: Hutana has none.')]
#[IsReadOnly]
final class SeoAuditCatalogCommerceAndSchema extends SeoTool
{
    private const array SCOPES = [
        'products' => SeoEntityType::Product,
        'categories' => SeoEntityType::Category,
        'subcategories' => SeoEntityType::Subcategory,
        'brands' => SeoEntityType::Brand,
        'tags' => SeoEntityType::Tag,
        'static' => SeoEntityType::Page,
    ];

    private const array CONTENT_CODES = ['arabic_characters', 'name_en_missing', 'thin_listing', 'product_text_missing', 'description_shared', 'name_brand_mismatch', 'variants_without_group', 'ymyl_claim_in_text', 'english_name_mismatch', 'noindex_empty'];

    public function handle(Request $request, AppPageRenderer $renderer, BrandEntityChecks $brand): Response|ResponseFactory
    {
        $input = $request->validate([
            'scope' => ['required', 'string', 'in:sitewide,'.implode(',', array_keys(self::SCOPES))],
            'ids' => ['sometimes', 'array', 'max:20'],
            'ids.*' => ['integer'],
            'validate_jsonld' => ['sometimes', 'boolean'],
        ]);
        $issues = [];

        try {
            if ($input['scope'] === 'sitewide') {
                $home = $renderer->render('/');

                return $this->answer(['json_ld_types' => $home->jsonLdTypes, 'issues' => SeoIssue::sorted([...SeoPageChecks::structuredData($home, ['path' => '/']), ...$brand->run()])]);
            }

            $type = self::SCOPES[$input['scope']];
            $issues = array_values(array_filter(SeoRecordChecks::run([$type]), fn (array $issue): bool => in_array($issue['code'], self::CONTENT_CODES, true)));

            if ($input['validate_jsonld'] ?? true) {
                $records = EntityFacts::query($type)->when(isset($input['ids']), fn ($query) => $query->whereKey($input['ids']))->orderBy('id')->get()
                    ->filter(fn (Model $record): bool => EntityFacts::isPublic($record))->take(isset($input['ids']) ? 20 : 10);

                foreach ($records as $record) {
                    $page = $renderer->render($type->url($record));
                    $issues = [...$issues, ...SeoPageChecks::structuredData($page, ['path' => $page->path])];
                }
            }
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['issues' => SeoIssue::sorted($issues)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'scope' => $schema->string()->enum(['sitewide', ...array_keys(self::SCOPES)])->required(),
            'ids' => $schema->array()->max(20)->items($schema->integer())->description('Records whose pages to validate.'),
            'validate_jsonld' => $schema->boolean()->description('Render pages and validate JSON-LD (default true).'),
        ];
    }
}
