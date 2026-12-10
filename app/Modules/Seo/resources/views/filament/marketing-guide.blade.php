{{-- The «راهنما» side panel of a marketing page (HasPageGuide): what the page is for, its parts and its words. --}}
<div style="display: grid; gap: 1.25rem; font-size: 0.875rem; line-height: 1.9;">
    <p>{{ $guide['intro'] }}</p>

    @foreach ($guide['sections'] as $heading => $items)
        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">{{ $heading }}</h4>
            <dl style="display: grid; gap: 0.5rem;">
                @foreach ($items as $label => $text)
                    <div>
                        <dt style="font-weight: 600;">{{ $label }}</dt>
                        <dd style="opacity: 0.85;">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endforeach

    @if ($guide['terms'] !== [])
        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">واژه‌ها</h4>
            <dl style="display: grid; gap: 0.5rem;">
                @foreach ($guide['terms'] as $term => $text)
                    <div>
                        <dt style="font-weight: 600;">{{ $term }}</dt>
                        <dd style="opacity: 0.85;">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif
</div>
