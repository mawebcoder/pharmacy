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

#[Name('speed_lab_test')]
#[Description('A Lighthouse lab test of one hutana.ir page through PageSpeed Insights (read-only, cached for hours; a fresh test takes up to a minute): its performance score 0–100, lab LCP, TBT, CLS, FCP and Speed Index, and the biggest opportunities and diagnostics (unused JavaScript, render-blocking resources, image sizes, server response) with their estimated savings, plus the page\'s field category when Google has one. Mobile (default) or desktop. Use it to find what slows a page and which file to fix. Answers phase_not_enabled until PAGESPEED_API_KEY is set.')]
#[IsReadOnly]
final class SpeedLabTest extends SeoTool
{
    public function handle(Request $request, PageSpeed $speed): Response|ResponseFactory
    {
        $input = $request->validate([
            'path' => ['required', 'string', 'max:500', 'starts_with:/'],
            'strategy' => ['sometimes', 'string', 'in:mobile,desktop'],
        ]);

        try {
            return $this->answer($speed->lab($input['path'], $input['strategy'] ?? 'mobile'));
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'path' => $schema->string()->description('A site path such as / or /products/x.')->required(),
            'strategy' => $schema->string()->enum(['mobile', 'desktop'])->description('Default mobile.'),
        ];
    }
}
