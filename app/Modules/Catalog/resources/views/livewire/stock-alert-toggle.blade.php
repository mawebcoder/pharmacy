{{-- Seeds and keeps the Alpine «stockAlerts» store in step (owner, 2026-12-02): see App\Modules\Catalog\Livewire\StockAlertToggle. --}}
<div
    hidden
    x-data
    x-init="$store.stockAlerts.ids = @js($productIds)"
    x-on:stock-alert-updated.window="$store.stockAlerts.set($event.detail.productId, $event.detail.waiting)"
></div>
