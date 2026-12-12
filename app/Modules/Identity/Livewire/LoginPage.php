<?php

declare(strict_types=1);

namespace App\Modules\Identity\Livewire;

use App\Modules\Content\Queries\PageLinks;
use App\Modules\Identity\Actions\SendOtp;
use App\Modules\Identity\Actions\UpdateCustomerName;
use App\Modules\Identity\Actions\VerifyOtp;
use App\Modules\Identity\Exceptions\OtpRefused;
use App\Modules\Identity\Models\Customer;
use App\Modules\Identity\Models\OtpCode;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Livewire\Concerns\ChecksRecaptcha;
use App\Modules\Shared\Livewire\Concerns\SendsAnalyticsEvents;
use App\Modules\Shared\Livewire\Concerns\ThrottlesForms;
use App\Modules\Shared\Rules\IranianMobile;
use App\Modules\Shared\Support\IranMobile;
use App\Modules\Shared\Support\Recaptcha;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Sign in or sign up with a one-time SMS code (roadmap B9.10, D13.1): mobile → 5-digit code → (first sign-in only)
 * an optional name. Afterwards the customer returns to the page they came from, or the home page. A reload during the
 * code step stays on it while the code is valid (SESSION_PENDING). Sending and resending the code pass reCAPTCHA first
 * (owner, 2026-11-30), since each sends a paid SMS. Every step shares one bucket of 10 submits a minute (ThrottlesForms).
 * Before launch, while checkout is closed, it shows the waiting list instead (owner, 2026-12-12).
 */
final class LoginPage extends Component
{
    use ChecksRecaptcha;
    use SendsAnalyticsEvents;
    use ThrottlesForms;

    public const string STEP_MOBILE = 'mobile';

    public const string STEP_CODE = 'code';

    public const string STEP_NAME = 'name';

    /**
     * The code step while its code is valid (owner, 2026-11-30): ['mobile' => «09…», 'until' => unix time], so a
     * reload stays on the code step with the same countdown and sends no new SMS.
     */
    public const string SESSION_PENDING = 'login.pending_code';

    #[Locked]
    public string $step = self::STEP_MOBILE;

    public string $mobile = '';

    #[Locked]
    public string $verifiedMobile = '';

    public string $code = '';

    /** Unix time when «ارسال مجدد» is allowed again. */
    #[Locked]
    public int $resendAvailableAt = 0;

    /** A message from the server shown above the code boxes (e.g. «the code sent earlier is still valid»). */
    #[Locked]
    public ?string $notice = null;

    public string $firstName = '';

    public string $lastName = '';

    public function mount(): void
    {
        if ($this->closedBeforeLaunch()) {
            return;
        }

        $previous = url()->previous();

        if (! session()->has('url.intended') && Str::startsWith($previous, url('/')) && ! Str::startsWith($previous, route('login'))) {
            session()->put('url.intended', $previous);
        }

        $this->restorePendingCode();
    }

    /**
     * Back on the code step after a reload, while the code sent earlier is still valid.
     */
    private function restorePendingCode(): void
    {
        /** @var array{mobile?: string, until?: int}|null $pending */
        $pending = session(self::SESSION_PENDING);

        if (! is_array($pending) || ! isset($pending['mobile'], $pending['until']) || $pending['until'] <= now()->getTimestamp()) {
            session()->forget(self::SESSION_PENDING);

            return;
        }

        $this->verifiedMobile = $pending['mobile'];
        $this->mobile = $pending['mobile'];
        $this->step = self::STEP_CODE;
        $this->resendAvailableAt = $pending['until'];
    }

    public function sendCode(SendOtp $sendOtp): void
    {
        if ($this->closedBeforeLaunch()) {
            return;
        }

        $this->resetErrorBag();

        if (! $this->passesFormThrottle('login', 'mobile')) {
            return;
        }

        $this->validate(['mobile' => ['required', new IranianMobile]], ['mobile.required' => 'شماره موبایل را وارد کنید.']);

        $this->notice = null;

        if (! $this->passesRecaptcha(Recaptcha::ACTION_LOGIN, 'mobile')) {
            return;
        }

        try {
            $this->verifiedMobile = $sendOtp($this->mobile, request()->ip());
        } catch (OtpRefused $refused) {
            if ($refused->liveCodeSeconds === null) {
                $this->addError('mobile', $refused->getMessage());

                return;
            }

            // No new SMS: the customer enters the code they already have.
            $this->verifiedMobile = (string) IranMobile::normalize($this->mobile);
            $this->notice = $refused->getMessage();
            $this->showCodeStep($refused->liveCodeSeconds);

            return;
        }

        $this->showCodeStep(SendOtp::CODE_TTL_SECONDS);
    }

    public function resend(SendOtp $sendOtp): void
    {
        if ($this->closedBeforeLaunch()) {
            return;
        }

        $this->resetErrorBag();

        if (! $this->passesFormThrottle('login', 'code')) {
            return;
        }

        $this->notice = null;

        if (! $this->passesRecaptcha(Recaptcha::ACTION_LOGIN, 'code')) {
            return;
        }

        try {
            $this->verifiedMobile = $sendOtp($this->verifiedMobile, request()->ip());
        } catch (OtpRefused $refused) {
            if ($refused->liveCodeSeconds === null) {
                $this->addError('code', $refused->getMessage());

                return;
            }

            $this->notice = $refused->getMessage();
            $this->showCodeStep($refused->liveCodeSeconds);
            $this->dispatch('otp-resent');

            return;
        }

        $this->showCodeStep(SendOtp::CODE_TTL_SECONDS);
        $this->dispatch('otp-resent');
    }

    private function showCodeStep(int $validForSeconds): void
    {
        $this->code = '';
        $this->step = self::STEP_CODE;
        $this->resendAvailableAt = now()->addSeconds($validForSeconds)->getTimestamp();
        session()->put(self::SESSION_PENDING, ['mobile' => $this->verifiedMobile, 'until' => $this->resendAvailableAt]);
    }

    public function editMobile(): void
    {
        $this->resetErrorBag();
        $this->notice = null;
        $this->code = '';
        $this->step = self::STEP_MOBILE;
        session()->forget(self::SESSION_PENDING);
    }

    public function verify(VerifyOtp $verifyOtp): void
    {
        $this->resetErrorBag();

        if (! $this->passesFormThrottle('login', 'code')) {
            $this->code = '';
            $this->dispatch('otp-rejected');

            return;
        }

        try {
            $customer = $verifyOtp($this->verifiedMobile, $this->code);
        } catch (OtpRefused $refused) {
            $this->code = '';
            $this->addError('code', $refused->getMessage());
            $this->dispatch('otp-rejected');

            return;
        }

        session()->forget(self::SESSION_PENDING);
        session()->regenerate();
        // GA4 (owner, 2026-12-11): sign_up for a customer without a name yet (new), login otherwise; never the mobile.
        $this->sendAnalyticsEvent($customer->getFirstName() === null ? 'sign_up' : 'login', ['method' => 'sms']);

        if ($customer->getFirstName() === null) {
            $this->step = self::STEP_NAME;

            return;
        }

        $this->finish();
    }

    public function saveName(UpdateCustomerName $updateName): void
    {
        if (! $this->passesFormThrottle('login', 'firstName')) {
            return;
        }

        $this->validate([
            'firstName' => ['required', 'string', 'max:60'],
            'lastName' => ['required', 'string', 'max:60'],
        ], attributes: ['firstName' => 'نام', 'lastName' => 'نام خانوادگی']);

        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            $updateName($customer, $this->firstName, $this->lastName);
        }

        $this->finish();
    }

    public function finish(): void
    {
        $this->redirectIntended(default: route('home'));
    }

    /**
     * Before launch, while checkout is closed (payments.checkout_enabled, owner 2026-12-12), sign-in leads to the
     * waiting list and sends no SMS code.
     */
    private function closedBeforeLaunch(): bool
    {
        if (config('payments.checkout_enabled')) {
            return false;
        }

        $this->redirectRoute('waitlist', navigate: true);

        return true;
    }

    public function render(): View
    {
        $settings = app(StoreSettings::class);
        $pages = app(PageLinks::class);

        return view('identity::livewire.login-page', [
            'bypassCode' => OtpCode::bypassCode(),
            'termsUrl' => $pages->urlOfPicked($settings->pageId(StoreSettings::TERMS_PAGE_ID), 'terms'),
            'privacyUrl' => $pages->urlOfPicked($settings->pageId(StoreSettings::PRIVACY_PAGE_ID), 'privacy'),
        ])->title('ورود یا ثبت‌نام');
    }
}
