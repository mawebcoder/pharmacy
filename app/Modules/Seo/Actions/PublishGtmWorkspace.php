<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleTagManager;

/**
 * Publishes the Google Tag Manager workspace (gtm_publish, or «انتشار در GTM» in the panel): makes a version of it and
 * publishes that version, so every visitor gets it. A separate confirmation from applying changes: through the MCP
 * server only after the user's yes in chat to publishing, in the panel only for an admin with Approve:GtmChangeProposal.
 * The call is kept in the integration log («گزارش سرویس‌های بیرونی»).
 */
final readonly class PublishGtmWorkspace
{
    public function __construct(private GoogleTagManager $tagManager) {}

    /**
     * @return array{container_version_id: string, name: string}
     *
     * @throws MarketingRecordRefused
     * @throws SeoProposalRefused
     */
    public function __invoke(string $versionName, string $notes, ?AdminUser $admin = null, bool $userConfirmed = false): array
    {
        if ($admin !== null && ! $admin->can(ChangeGtmChangeStatus::PERMISSION)) {
            throw MarketingRecordRefused::notAuthorized(ChangeGtmChangeStatus::PERMISSION);
        }

        if ($admin === null && ! $userConfirmed) {
            throw MarketingRecordRefused::confirmationRequired('published');
        }

        return $this->tagManager->publish(trim($versionName), trim($notes));
    }
}
