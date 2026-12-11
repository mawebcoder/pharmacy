<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\GtmChangeProposals\Pages;

use App\Modules\Seo\Actions\PublishGtmWorkspace;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Resources\GtmChangeProposals\GtmChangeProposalResource;
use App\Modules\Seo\Support\MarketingDataSources;
use App\Modules\Seo\Support\MarketingGuide;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

final class ManageGtmChangeProposals extends ManageRecords
{
    use HasPageGuide;

    protected static string $resource = GtmChangeProposalResource::class;

    /**
     * @return array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        return [...MarketingGuide::gtmChanges(), ...MarketingDataSources::gtmChanges()];
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->guideAction(),
            Action::make('publish')
                ->label('انتشار در GTM')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->visible(fn (): bool => GtmChangeProposalResource::mayReview())
                ->requiresConfirmation()
                ->modalDescription('فضای کاری GTM یک نسخه می‌شود و برای همهٔ بازدیدکننده‌های هوتانا منتشر می‌شود. پیش از این، آن را در Preview بررسی کنید.')
                ->schema([
                    TextInput::make('version_name')->label('نام نسخه')->required()->maxLength(100)->default('GA4 events'),
                    TextInput::make('notes')->label('یادداشت')->required()->maxLength(1000),
                ])
                ->action(function (array $data, PublishGtmWorkspace $publish): void {
                    try {
                        $version = $publish($data['version_name'], $data['notes'], auth('admin')->user());
                    } catch (MarketingRecordRefused|SeoProposalRefused $refused) {
                        Notification::make()->title('منتشر نشد')->body($refused->getMessage())->danger()->send();

                        return;
                    }

                    Notification::make()->title('منتشر شد: نسخهٔ '.$version['container_version_id'])->success()->send();
                }),
            ...parent::getHeaderActions(),
        ];
    }
}
