{{--
    The discount steps as chips; a second click on the picked one clears it (owner, 2026-11-15).
    Variables: $steps (list<int>), $idPrefix.
--}}
@use('App\Modules\Shared\Support\PersianDigits')

<div class="flex flex-wrap gap-2 pt-1">
    {{-- A radio alone cannot be unticked, hence the click handler. --}}
    @foreach ($steps as $step)
        <label class="cursor-pointer">
            <input type="radio" name="{{ $idPrefix }}-discount" value="{{ $step }}" wire:model.live="discount" x-on:click="if (Number($wire.discount) === {{ $step }}) { $event.preventDefault(); setTimeout(() => document.querySelectorAll('input[name$=-discount]').forEach((radio) => (radio.checked = false))); $wire.set('discount', null) }" class="peer sr-only">
            <span class="flex h-9 items-center rounded-full border border-line-200 px-3 text-sm text-ink-900 peer-checked:border-primary-700 peer-checked:bg-primary-700 peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-primary-700">
                {{ PersianDigits::toPersian($step) }}٪ و بیشتر
            </span>
        </label>
    @endforeach
</div>
