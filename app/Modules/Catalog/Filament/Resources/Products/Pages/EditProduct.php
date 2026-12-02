<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Resources\Products\Pages;

use App\Modules\Catalog\Actions\SetStockHold;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\Data\ProductData;
use App\Modules\Catalog\Exceptions\AttributeChangeRefused;
use App\Modules\Catalog\Exceptions\ProductChangeRefused;
use App\Modules\Catalog\Filament\Resources\Products\ProductResource;
use App\Modules\Catalog\Filament\Resources\Products\Schemas\ProductForm;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

final class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // «ناموجود (دستی)» for every SKU of the product at once (owner, 2026-12-02).
            Action::make('holdOutOfStock')
                ->label('ناموجود کردن محصول')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('warning')
                ->visible(fn (Product $record): bool => (auth('admin')->user()?->can('update', $record) ?? false) && $record->variants()->where(ProductVariant::COLUMN_IS_HELD_OUT_OF_STOCK, false)->exists())
                ->requiresConfirmation()
                ->modalDescription('همه تنوع‌های این محصول تا وقتی «بازگرداندن موجودی» را بزنید ناموجود می‌مانند، حتی اگر تأمین‌کننده موجودی داشته باشد.')
                ->action(function (Product $record, SetStockHold $hold): void {
                    $hold(self::variantIds($record), true, (int) auth('admin')->id());
                    Notification::make()->success()->title('محصول ناموجود شد.')->send();
                }),
            Action::make('releaseStock')
                ->label('بازگرداندن موجودی')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('success')
                ->visible(fn (Product $record): bool => (auth('admin')->user()?->can('update', $record) ?? false) && $record->variants()->where(ProductVariant::COLUMN_IS_HELD_OUT_OF_STOCK, true)->exists())
                ->action(function (Product $record, SetStockHold $hold): void {
                    $hold(self::variantIds($record), false, (int) auth('admin')->id());
                    Notification::make()->success()->title('موجودی دوباره از تأمین‌کنندگان خوانده می‌شود.')->send();
                }),
            ProductResource::deleteAction(),
            ProductResource::restoreAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Product $record */
        $record = $this->getRecord();
        $data['subcategory_ids'] = $record->subcategories()->pluck('subcategories.id')->all();
        $data['attribute_values'] = ProductForm::attributeState($record);
        $data['tag_ids'] = $record->tags()->pluck('tags.id')->all();

        return $data;
    }

    /**
     * Photos are saved before the product, so uploading the first photo and activating work in one save. When the
     * product change is refused, the photos are kept (the save is halted without rolling back) and nothing else
     * changes.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Product $record */
        $this->form->model($record)->saveRelationships();

        try {
            return app(UpdateProduct::class)($record->refresh(), ProductData::fromArray(ProductForm::withAttributeValueIds($data)));
        } catch (ProductChangeRefused|AttributeChangeRefused $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();

            throw new Halt($refused->getMessage(), $refused->getCode(), $refused);
        }
    }

    /**
     * @return list<int>
     */
    private static function variantIds(Product $product): array
    {
        return array_values(array_map(intval(...), $product->variants()->pluck(ProductVariant::COLUMN_ID)->all()));
    }
}
