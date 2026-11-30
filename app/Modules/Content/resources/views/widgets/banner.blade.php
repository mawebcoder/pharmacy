{{-- Single banner widget (owner, 2026-11-30): its one banner, without the slider's arrows. --}}
<section aria-label="{{ $widget->getTitleFa() ?? 'بنر' }}">
    @include('content::widgets.heading', ['title' => $widget->getTitleFa(), 'href' => null])
    <x-content::banners :banners="$items->take(1)" :priority="$first" />
</section>
