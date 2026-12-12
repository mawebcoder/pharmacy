<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('marketing_list_admins')]
#[Description('Read-only. The active admins a marketing suggestion can be assigned to: id, name and roles only (no email or mobile). Show them to the user and let the user pick; then marketing_assign_suggestions.')]
#[IsReadOnly]
final class MarketingListAdmins extends SeoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $admins = AdminUser::query()
            ->with('roles')
            ->where(AdminUser::COLUMN_IS_ACTIVE, true)
            ->orderBy(AdminUser::COLUMN_NAME)
            ->get();

        return $this->answer([
            'admins' => $admins->map(fn (AdminUser $admin): array => [
                'admin_id' => $admin->getKey(),
                'name' => $admin->getName(),
                'roles' => $admin->getRoleNames()->values()->all(),
            ])->values()->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
