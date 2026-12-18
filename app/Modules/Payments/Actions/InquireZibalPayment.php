<?php

declare(strict_types=1);

namespace App\Modules\Payments\Actions;

use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Exceptions\ZibalRequestFailed;
use App\Modules\Payments\Gateways\Zibal\ZibalGateway;
use App\Modules\Payments\Gateways\Zibal\ZibalStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shared\Support\Toman;

/**
 * «استعلام از زیبال» on the admin order page (owner, 2026-12-18): a pending payment is settled first, exactly as the
 * callback would settle it (RecheckPayment), then Zibal's own report on the payment is read for the admin: its status,
 * amount, invoice number, reference and card. Works on any Zibal payment, paid and failed ones too.
 */
final readonly class InquireZibalPayment
{
    public function __construct(
        private RecheckPayment $recheck,
        private ZibalGateway $gateway,
    ) {}

    public static function applies(Payment $payment): bool
    {
        return $payment->getGateway() === ZibalGateway::NAME;
    }

    /**
     * @return array{status: PaymentAttemptStatus, report: list<string>|null, error: string|null}
     */
    public function __invoke(Payment $payment): array
    {
        $status = $payment->getStatus() === PaymentAttemptStatus::Pending ? ($this->recheck)($payment) : $payment->getStatus();

        try {
            $inquiry = $this->gateway->inquire($payment);
        } catch (ZibalRequestFailed $failed) {
            return ['status' => $status, 'report' => null, 'error' => $failed->getMessage()];
        }

        return ['status' => $status, 'error' => null, 'report' => [
            'وضعیت در زیبال: '.ZibalStatus::messageFor($inquiry['status']),
            'مبلغ: '.Toman::format($inquiry['amount']),
            'شماره فاکتور: '.($inquiry['order_id'] ?? '—'),
            'کد پیگیری: '.($inquiry['ref_number'] ?? '—'),
            'کارت: '.($inquiry['card_number'] ?? '—'),
        ]];
    }
}
