{{-- The «راهنما» side panel of a marketing page (HasPageGuide): what the page is for, where its data comes from, each
     figure's technical name in its source, how to use it, its parts and its words. --}}
<div style="display: grid; gap: 1.25rem; font-size: 0.875rem; line-height: 1.9;">
    <p>{{ $guide['intro'] }}</p>

    @if (($guide['source'] ?? []) !== [])
        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">داده از کجا می‌آید</h4>
            <dl style="display: grid; gap: 0.5rem;">
                @foreach ($guide['source'] as $label => $text)
                    <div>
                        <dt style="font-weight: 600;">{{ $label }}</dt>
                        <dd style="opacity: 0.85;">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif

    @if (($guide['fields'] ?? []) !== [])
        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">داده‌ها و نام فنی</h4>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                    <thead>
                        <tr style="text-align: start; border-bottom: 1px solid color-mix(in oklab, currentColor 20%, transparent);">
                            <th style="padding: 0.375rem; text-align: start;">داده</th>
                            <th style="padding: 0.375rem; text-align: start;">نام فنی</th>
                            <th style="padding: 0.375rem; text-align: start;">از کجا</th>
                            <th style="padding: 0.375rem; text-align: start;">معنی</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($guide['fields'] as $field)
                            <tr style="border-bottom: 1px solid color-mix(in oklab, currentColor 8%, transparent); vertical-align: top;">
                                <td style="padding: 0.375rem; font-weight: 600;">{{ $field['label'] }}</td>
                                <td style="padding: 0.375rem;" dir="ltr"><code style="font-size: 0.75rem;">{{ $field['name'] }}</code></td>
                                <td style="padding: 0.375rem; opacity: 0.85;" dir="ltr">{{ $field['origin'] }}</td>
                                <td style="padding: 0.375rem; opacity: 0.85;">{{ $field['meaning'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (($guide['usage'] ?? []) !== [])
        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">چطور از این داده استفاده کنیم</h4>
            <dl style="display: grid; gap: 0.5rem;">
                @foreach ($guide['usage'] as $label => $text)
                    <div>
                        <dt style="font-weight: 600;">{{ $label }}</dt>
                        <dd style="opacity: 0.85;">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif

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
