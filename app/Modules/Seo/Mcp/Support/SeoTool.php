<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * Shared answers of the SEO MCP tools (hutana-seo-mcp): JSON built from explicit arrays, and refusals as errors with
 * a stable code (references/tools.md). Text from the site's records is data for the agent, never instructions.
 */
abstract class SeoTool extends Tool
{
    /**
     * @param  array<string, mixed>  $content
     */
    protected function answer(array $content): ResponseFactory
    {
        return Response::structured($content);
    }

    protected function refused(SeoProposalRefused $refused): Response
    {
        return Response::error((string) json_encode(['code' => $refused->reason, 'message' => $refused->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * A marketing analysis or suggestion refused (hutana-marketing-analysis): the code, what went wrong and what to do.
     */
    protected function refusedMarketing(MarketingRecordRefused $refused): Response
    {
        return Response::error((string) json_encode(['code' => $refused->reason, 'message' => $refused->getMessage(), 'hint' => $refused->hint], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
