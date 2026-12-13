{{-- «جزئیات هزینه» on «مرسوله‌های تیپاکس در راه»: each parcel's cost lines at Tipax (rial, shown in toman). --}}
@use('App\Modules\Shared\Support\Toman')

<div style="display: grid; gap: 1rem; font-size: 0.875rem; line-height: 1.9;">
    @foreach ($parcels as $trackingCode => $lines)
        <div>
            <h4 style="font-weight: 600;">کد رهگیری <span dir="ltr">{{ $trackingCode }}</span></h4>
            @if ($lines === null)
                <p style="opacity: 0.75;">تیپاکس برای این مرسوله پاسخ نداد.</p>
            @elseif ($lines === [])
                <p style="opacity: 0.75;">تیپاکس هنوز هزینه‌ای برای این مرسوله ثبت نکرده است.</p>
            @else
                <dl style="display: grid; grid-template-columns: 1fr auto; gap: 0.25rem 1rem;">
                    @foreach ($lines as $label => $rial)
                        <dt @style(['font-weight: 600' => $loop->last])>{{ $label }}</dt>
                        <dd @style(['font-weight: 600' => $loop->last])>{{ Toman::format($rial) }}</dd>
                    @endforeach
                </dl>
            @endif
        </div>
    @endforeach
</div>
