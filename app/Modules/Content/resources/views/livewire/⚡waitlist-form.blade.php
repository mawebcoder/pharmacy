<?php

use App\Modules\Content\Actions\JoinWaitlist;
use App\Modules\Content\Data\WaitlistEntryData;
use App\Modules\Content\Enums\WaitlistSource;
use App\Modules\Content\Exceptions\WaitlistRefused;
use App\Modules\Content\Http\Requests\JoinWaitlistRequest;
use App\Modules\Content\Models\WaitlistEntry;
use App\Modules\Identity\Queries\CustomerContact;
use App\Modules\Shared\Livewire\Concerns\ChecksRecaptcha;
use App\Modules\Shared\Livewire\Concerns\ThrottlesForms;
use App\Modules\Shared\Support\Recaptcha;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The waiting-list form before launch (owner, 2026-12-12): name and mobile only, on the cart where «ادامه خرید» would
 * be and on /waitlist. It passes the form throttle and reCAPTCHA first; a signed-in customer's name and mobile are
 * filled in. Joining again with the same mobile only updates the name (JoinWaitlist).
 */
new class extends Component
{
    use ChecksRecaptcha;
    use ThrottlesForms;

    #[Locked]
    public string $source = 'page';

    /** @var array<string, string> */
    public array $form = [
        WaitlistEntry::COLUMN_NAME => '',
        WaitlistEntry::COLUMN_MOBILE => '',
    ];

    public bool $joined = false;

    public function mount(CustomerContact $contacts, string $source = 'page'): void
    {
        $this->source = WaitlistSource::tryFrom($source)?->value ?? WaitlistSource::Page->value;
        $customerId = auth('customer')->id();
        $contact = $customerId === null ? null : $contacts->for((int) $customerId);

        if ($contact !== null) {
            $this->form[WaitlistEntry::COLUMN_NAME] = $contact['name'] ?? '';
            $this->form[WaitlistEntry::COLUMN_MOBILE] = $contact['mobile'];
        }
    }

    public function join(JoinWaitlist $joinWaitlist): void
    {
        $errorField = 'form.'.WaitlistEntry::COLUMN_MOBILE;

        if (! $this->passesFormThrottle('waitlist', $errorField)) {
            return;
        }

        $rules = [];

        foreach (JoinWaitlistRequest::baseRules() as $field => $fieldRules) {
            $rules['form.'.$field] = $fieldRules;
        }

        $attributes = [];

        foreach (JoinWaitlistRequest::fieldLabels() as $field => $label) {
            $attributes['form.'.$field] = $label;
        }

        $validated = $this->validate($rules, attributes: $attributes)['form'];

        if (! $this->passesRecaptcha(Recaptcha::ACTION_WAITLIST, $errorField)) {
            return;
        }

        $customerId = auth('customer')->id();

        try {
            $_ = $joinWaitlist(WaitlistEntryData::fromArray($validated, WaitlistSource::from($this->source), $customerId === null ? null : (int) $customerId, request()->ip()));
        } catch (WaitlistRefused $refused) {
            $this->addError($errorField, $refused->getMessage());

            return;
        }

        $this->joined = true;
    }
};
?>

@php
    $inputClass = fn (string $key): string => 'h-11 w-full rounded-card border bg-card px-3 text-sm text-ink-900 focus:outline-2 focus:outline-primary-700 '.($errors->has('form.'.$key) ? 'border-danger-600' : 'border-line-300');
    $fields = [
        [WaitlistEntry::COLUMN_NAME, 'نام و نام خانوادگی', ['autocomplete' => 'name', 'maxlength' => 80]],
        [WaitlistEntry::COLUMN_MOBILE, 'شماره موبایل', ['type' => 'tel', 'inputmode' => 'tel', 'dir' => 'ltr', 'autocomplete' => 'tel', 'maxlength' => 20, 'placeholder' => '09123456789']],
    ];
    $id = 'waitlist-'.$source;
@endphp

<div class="rounded-card border border-primary-200 bg-primary-50 p-4" aria-labelledby="{{ $id }}-title">
    @if ($joined)
        <div class="text-center" role="status">
            <x-heroicon-s-check-circle class="mx-auto size-10 text-success-600" />
            <p id="{{ $id }}-title" class="mt-2 font-bold text-ink-900">در لیست انتظار ثبت شدید</p>
            <p class="mt-1 text-sm leading-7 text-ink-500">همین که فروش شروع شود، به شماره {{ \App\Modules\Shared\Support\PersianDigits::toPersian($form[WaitlistEntry::COLUMN_MOBILE]) }} پیامک می‌دهیم.</p>
        </div>
    @else
        <p id="{{ $id }}-title" class="font-bold text-ink-900">فروش آنلاین هوتانا به‌زودی شروع می‌شود</p>
        <p class="mt-1 text-sm leading-7 text-ink-500">نام و شمارهٔ موبایلتان را بگذارید تا روز شروع فروش با پیامک خبرتان کنیم.</p>
        <form x-data="{ checking: false }" x-init="$recaptcha.load()" x-on:submit.prevent="if (checking) return; checking = true; $wire.recaptchaToken = await $recaptcha('waitlist'); checking = false; $wire.join()" class="mt-3 space-y-3" novalidate>
            @foreach ($fields as [$key, $label, $attributes])
                <div class="space-y-1.5">
                    <label for="{{ $id }}-{{ $key }}" class="block text-sm font-medium text-ink-900">{{ $label }}</label>
                    <input id="{{ $id }}-{{ $key }}" wire:model="form.{{ $key }}" {{ new \Illuminate\View\ComponentAttributeBag($attributes) }} class="{{ $inputClass($key) }}" @error('form.'.$key) aria-invalid="true" aria-describedby="{{ $id }}-{{ $key }}-error" @enderror>
                    @error('form.'.$key) <p id="{{ $id }}-{{ $key }}-error" class="text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <button type="submit" wire:loading.attr="disabled" wire:target="join" x-bind:disabled="checking" data-own-loading class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-card bg-primary-700 font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 disabled:opacity-60">
                <x-heroicon-s-arrow-path class="size-4 animate-spin" wire:loading wire:target="join" />
                <x-heroicon-s-arrow-path class="size-4 animate-spin" x-show="checking" x-cloak />
                خبرم کن
            </button>

            <x-ui.recaptcha-notice />
        </form>
    @endif
</div>
