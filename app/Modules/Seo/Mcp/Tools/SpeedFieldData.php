<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\PageSpeed;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('speed_field_data')]
#[Description('Real Chrome users\' Core Web Vitals for hutana.ir from the Chrome UX Report (read-only, cached), the latest 28 days: LCP, INP, CLS, FCP and TTFB at the 75th percentile with Google\'s rating (good, needs_improvement, poor) and the share of good and poor visits, for the whole site (no path) or one page (a site path), on phones (default) or desktops. This is what Google ranks on. no_data means too few visits for that page: try the whole site. Answers phase_not_enabled until PAGESPEED_API_KEY is set.')]
#[IsReadOnly]
final class SpeedFieldData extends SeoTool
{
    public function handle(Request $request, PageSpeed $speed): Response|ResponseFactory
    {
        $input = $request->validate([
            'path' => ['sometimes', 'nullable', 'string', 'max:500', 'starts_with:/'],
            'form_factor' => ['sometimes', 'string', 'in:'.implode(',', PageSpeed::FORM_FACTORS)],
        ]);
        $path = $input['path'] ?? null;
        $formFactor = $input['form_factor'] ?? 'PHONE';

        try {
            $field = $speed->field($path, $formFactor);
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer([
            'address' => PageSpeed::address($path),
            'form_factor' => $formFactor,
            'has_data' => $field !== null,
            ...($field ?? ['note' => 'CrUX has too few Chrome visits for this address; try the whole site (no path), or speed_lab_test.']),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'path' => $schema->string()->description('A site path such as /products/x; leave out for the whole site.'),
            'form_factor' => $schema->string()->enum(PageSpeed::FORM_FACTORS)->description('Default PHONE.'),
        ];
    }
}
