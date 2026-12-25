<?php

declare(strict_types=1);

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Actions\HandlePaymentCallback;
use App\Modules\Payments\Actions\OpenPaymentLink;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\PaymentRequestData;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Enums\PaymentKind;
use App\Modules\Payments\Events\DifferencePaymentSucceeded;
use App\Modules\Payments\Events\PaymentSucceeded;
use App\Modules\Payments\Exceptions\GatewayUnavailable;
use App\Modules\Payments\Gateways\Zibal\ZibalGateway;
use App\Modules\Payments\Jobs\ExpireStalePayments;
use App\Modules\Payments\Jobs\ReconcileZibalPayments;
use App\Modules\Payments\Models\Payment;
use App\Modules\System\Models\IntegrationLog;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

/*
| Zibal in lazy mode (owner, 2026-12-18): request, the customer's return, the webhook, inquiry before verify with the
| amount and invoice checks, idempotency and reconciliation, all against Http::fake (answers shaped as in Zibal's docs).
*/

const ZIBAL_MERCHANT = 'zibal';

const ZIBAL_INVOICE = '140509-000007-ABC123';

beforeEach(function (): void {
    config([
        'payments.gateway' => 'zibal',
        'payments.zibal.merchant' => ZIBAL_MERCHANT,
        'payments.zibal.base_url' => 'https://gateway.zibal.test',
        'payments.zibal.callback_url' => 'https://hutana.test/payment/callback',
        'payments.zibal.refund_enabled' => true,
        'payments.zibal.api_base_url' => 'https://api.zibal.test',
        'payments.zibal.api_token' => 'zibal-api-token',
        'payments.zibal.refund_account_id' => 'corporate-account-1',
    ]);
});

/**
 * Zibal's inquiry answer for a payment of 2,300,000 rial with ZIBAL_INVOICE, overridden by $fields.
 *
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function zibalInquiry(int $status, array $fields = []): array
{
    return [
        'result' => 100, 'message' => 'success', 'status' => $status, 'amount' => 2_300_000, 'orderId' => ZIBAL_INVOICE,
        'refNumber' => $status === 1 ? 8_246_301 : null, 'cardNumber' => '62741****44', 'wage' => 2300, ...$fields,
    ];
}

/**
 * @return array<string, mixed>
 */
function zibalVerified(int $result = 100): array
{
    return ['result' => $result, 'message' => 'success', 'status' => 1, 'amount' => 2_300_000, 'orderId' => ZIBAL_INVOICE, 'refNumber' => 8_246_301, 'cardNumber' => '62741****44', 'paidAt' => '2026-12-18T10:00:00.000000'];
}

function pendingZibalPayment(string $trackId, int $amount = 2_300_000): Payment
{
    $order = Order::factory()->create([Order::COLUMN_TOTAL => $amount]);
    $payment = (new Payment)
        ->setOrderId($order->getId())
        ->setGateway('zibal')
        ->setAmount($amount)
        ->setAuthority($trackId)
        ->setInvoiceNumber($trackId === '3002' ? '140509-000008-WAIT01' : ($trackId === '3003' ? '140509-000009-FAIL01' : ZIBAL_INVOICE))
        ->setUrl('https://gateway.zibal.test/start/'.$trackId)
        ->setStatus(PaymentAttemptStatus::Pending)
        ->setExpiresAt(now()->addMinutes((int) config('payments.pending_expiry_minutes')));
    $payment->save();

    return $payment;
}

describe('opening a payment', function (): void {
    it('opens a lazy payment in rial with the callback and an invoice number, and sends the customer to the start page', function (): void {
        Http::fake(['gateway.zibal.test/request/lazy' => Http::response(['trackId' => 15966442233311, 'result' => 100, 'message' => 'success'])]);
        $order = Order::factory()->create([Order::COLUMN_TOTAL => 2_300_000]);

        $url = app(OpenPaymentLink::class)(new PaymentRequestData($order->getId(), 2_300_000, 'سفارش 140509-000007', '09123456789', now()->addMinutes(30), orderNumber: '140509-000007'));

        $payment = Payment::query()->where(Payment::COLUMN_ORDER_ID, $order->getId())->sole();
        expect($url)->toBe('https://gateway.zibal.test/start/15966442233311')
            ->and($payment->getAuthority())->toBe('15966442233311')
            ->and($payment->getInvoiceNumber())->toMatch('/^140509-000007-[A-Z0-9]{6}$/');
        Http::assertSent(fn (Request $request): bool => $request['merchant'] === ZIBAL_MERCHANT
            && $request['amount'] === 2_300_000
            && $request['callbackUrl'] === 'https://hutana.test/payment/callback'
            && $request['orderId'] === $payment->getInvoiceNumber()
            && $request['mobile'] === '09123456789');
    });

    it('says the gateway is unavailable, with Zibal\'s reason, when the request is refused', function (): void {
        Http::fake(['gateway.zibal.test/*' => Http::response(['result' => 106, 'message' => 'callbackUrl is invalid'])]);

        expect(fn () => app(PaymentGateway::class)->request(new PaymentRequestData(7, 2_300_000, 'سفارش', '', now()->addMinutes(30))))
            ->toThrow(GatewayUnavailable::class, 'آدرس بازگشت با دامنه ثبت‌شده در زیبال یکی نیست.');
    });

    it('refuses Zibal\'s test merchant in production without asking Zibal', function (): void {
        Http::fake();
        app()->detectEnvironment(fn (): string => 'production');

        expect(fn () => app(PaymentGateway::class)->request(new PaymentRequestData(7, 2_300_000, 'سفارش', '', now()->addMinutes(30))))
            ->toThrow(GatewayUnavailable::class, 'کد پذیرنده آزمایشی زیبال');
        Http::assertNothingSent();
    });

    it('logs the call without the merchant', function (): void {
        config(['payments.zibal.merchant' => 'real-merchant-0123456789']);
        Http::fake(['gateway.zibal.test/*' => Http::response(['trackId' => 1, 'result' => 100, 'message' => 'success'])]);

        app(PaymentGateway::class)->request(new PaymentRequestData(7, 2_300_000, 'سفارش', '', now()->addMinutes(30)));

        $log = IntegrationLog::query()->where(IntegrationLog::COLUMN_SERVICE, 'zibal')->sole();
        expect($log->getOperation())->toBe('request')
            ->and(json_encode($log->getRequest()))->not->toContain('real-merchant-0123456789');
    });
});

describe('the customer coming back', function (): void {
    it('verifies a payment Zibal reports paid with the same amount and invoice, and keeps its reference, card and fee', function (): void {
        Event::fake([PaymentSucceeded::class]);
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2)),
            'gateway.zibal.test/verify' => Http::response(zibalVerified()),
        ]);
        $payment = pendingZibalPayment('1001');

        $this->get('/payment/callback?trackId=1001&success=1&status=2&orderId='.ZIBAL_INVOICE)
            ->assertRedirect(route('checkout.result', $payment->getOrderId()));

        expect($payment->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Paid)
            ->getRefId()->toBe('8246301')
            ->getCardPan()->toBe('62741****44')
            ->getFee()->toBe(2300);
        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/verify') && $request['trackId'] === 1001 && $request['merchant'] === ZIBAL_MERCHANT);
    });

    it('verifies a lazy payment Zibal still reports waiting once the bank has taken the money', function (): void {
        Event::fake([PaymentSucceeded::class]);
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(-1, ['refNumber' => '225458978582', 'pspStatus' => true])),
            'gateway.zibal.test/verify' => Http::response(zibalVerified()),
        ]);
        $payment = pendingZibalPayment('1010');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '1010']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid);
        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    });

    it('sends the customer Zibal posts back to the order\'s result page', function (): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2)),
            'gateway.zibal.test/verify' => Http::response(zibalVerified()),
        ]);
        $payment = pendingZibalPayment('1011');

        $this->post('/payment/callback', ['trackId' => '1011', 'success' => '1', 'orderId' => ZIBAL_INVOICE])
            ->assertRedirect(route('checkout.result', $payment->getOrderId()));

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid);
    });

    it('sets no session cookie on the callback, so the customer\'s login survives Zibal\'s cross-site post', function (): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2)),
            'gateway.zibal.test/verify' => Http::response(zibalVerified()),
        ]);
        pendingZibalPayment('1012');

        $this->post('/payment/callback', ['trackId' => '1012', 'success' => '1', 'orderId' => ZIBAL_INVOICE])
            ->assertCookieMissing(config('session.cookie'));
    });

    it('asks Zibal instead of trusting the callback\'s success and status', function (): void {
        Event::fake([PaymentSucceeded::class]);
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(3))]);
        $payment = pendingZibalPayment('1002');

        $this->get('/payment/callback?trackId=1002&success=1&status=1');

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Failed)
            ->and($payment->getFailureReason())->toBe('پرداخت لغو شد یا ناموفق بود.');
        Event::assertNotDispatched(PaymentSucceeded::class);
    });

    it('never verifies a payment whose amount or invoice number differs, so Zibal returns the money', function (array $fields, string $reason): void {
        Event::fake([PaymentSucceeded::class]);
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2, $fields))]);
        $payment = pendingZibalPayment('1003');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '1003']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Failed)
            ->and($payment->getFailureReason())->toBe($reason);
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/verify'));
        Event::assertNotDispatched(PaymentSucceeded::class);
    })->with([
        'another amount' => [['amount' => 1_000], ZibalGateway::AMOUNT_MISMATCH],
        'another invoice' => [['orderId' => '140509-000099-ZZZZZZ'], ZibalGateway::INVOICE_MISMATCH],
    ]);

    it('marks a payment Zibal already verified paid without verifying again', function (): void {
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(1))]);
        $payment = pendingZibalPayment('1004');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '1004']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid)
            ->and($payment->getRefId())->toBe('8246301');
        Http::assertSentCount(1);
    });

    it('takes verify\'s «already verified» as paid, with the reference from inquiry', function (): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2, ['refNumber' => 777])),
            'gateway.zibal.test/verify' => Http::response(['result' => 201, 'message' => 'already verified']),
        ]);
        $payment = pendingZibalPayment('1005');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '1005']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid)
            ->and($payment->getRefId())->toBe('777');
    });

    it('fails the payment with Zibal\'s reason when verify says it was not paid', function (): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2)),
            'gateway.zibal.test/verify' => Http::response(['result' => 202, 'message' => 'not paid']),
        ]);
        $payment = pendingZibalPayment('1006');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '1006']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Failed)
            ->and($payment->getFailureReason())->toBe('پرداخت انجام نشد یا ناموفق بود.');
    });

    it('leaves the payment pending while it is unpaid, Zibal cannot be reached or refuses our merchant', function (mixed $answer, int $httpStatus): void {
        Http::fake(['gateway.zibal.test/*' => Http::response($answer, $httpStatus)]);
        $payment = pendingZibalPayment('1007');

        $orderId = app(HandlePaymentCallback::class)(['trackId' => '1007']);

        expect($orderId)->toBe($payment->getOrderId())
            ->and($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Pending);
    })->with([
        'still waiting' => [zibalInquiry(-1), 200],
        'down' => ['Bad Gateway', 502],
        'server IP not registered' => [['result' => 115, 'message' => 'ip'], 200],
    ]);

    it('expires a payment that comes back after its window without verifying it, so Zibal returns the money', function (): void {
        Event::fake([PaymentSucceeded::class]);
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2))]);
        $payment = pendingZibalPayment('1008');
        $this->travel((int) config('payments.pending_expiry_minutes') + 1)->minutes();

        $_ = app(HandlePaymentCallback::class)(['trackId' => '1008']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Expired)
            ->and($payment->getGatewayRefundId())->toBeNull();
        Http::assertSentCount(1); // inquiry only: no verify, no refund
        Event::assertNotDispatched(PaymentSucceeded::class);
    });
});

describe('the lazy webhook', function (): void {
    it('settles the payment from Zibal\'s JSON post, without a CSRF token, and answers with its status', function (): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2)),
            'gateway.zibal.test/verify' => Http::response(zibalVerified()),
        ]);
        $payment = pendingZibalPayment('2001');

        $this->postJson('/payment/callback', ['success' => '1', 'trackId' => '2001', 'orderId' => ZIBAL_INVOICE, 'status' => null, 'cardNumber' => '62741****44', 'hashedCardNumber' => 'AB'])
            ->assertOk()
            ->assertExactJson(['status' => 'paid']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid);
    });

    it('answers 404 for a trackId that is not ours', function (): void {
        Http::fake();

        $this->postJson('/payment/callback', ['trackId' => '999999'])->assertNotFound();

        Http::assertNothingSent();
    });

    it('settles a payment once when the webhook and the customer\'s return both arrive', function (): void {
        Event::fake([PaymentSucceeded::class]);
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2)),
            'gateway.zibal.test/verify' => Http::response(zibalVerified()),
        ]);
        $payment = pendingZibalPayment('2002');

        $this->postJson('/payment/callback', ['trackId' => '2002'])->assertOk();
        $this->get('/payment/callback?trackId=2002&success=1&status=2');

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid);
        Http::assertSentCount(2); // one inquiry and one verify
        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    });
});

describe('reconciliation', function (): void {
    it('asks Zibal about every pending Zibal payment and marks the paid ones paid', function (): void {
        Event::fake([PaymentSucceeded::class]);
        $paid = pendingZibalPayment('3001');
        $waiting = pendingZibalPayment('3002');
        $failed = pendingZibalPayment('3003');
        $failed->setStatus(PaymentAttemptStatus::Failed)->save();
        Http::fake(fn (Request $request) => match (true) {
            str_ends_with($request->url(), '/verify') => Http::response(zibalVerified()),
            $request['trackId'] === 3001 => Http::response(zibalInquiry(2)),
            default => Http::response(zibalInquiry(-1, ['orderId' => '140509-000008-WAIT01'])),
        });

        (new ReconcileZibalPayments)->handle(app(HandlePaymentCallback::class));

        expect($paid->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid)
            ->and($waiting->refresh()->getStatus())->toBe(PaymentAttemptStatus::Pending)
            ->and($failed->refresh()->getStatus())->toBe(PaymentAttemptStatus::Failed);
        Http::assertSentCount(3); // two inquiries and one verify
        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    });

    it('does nothing when another gateway is in use', function (): void {
        config(['payments.gateway' => 'fake']);
        pendingZibalPayment('3004');
        Http::fake();

        (new ReconcileZibalPayments)->handle(app(HandlePaymentCallback::class));

        Http::assertNothingSent();
    });
});

describe('giving money back by itself', function (): void {
    it('never verifies a second payment of an order already paid, so Zibal returns it, and tells the customer', function (): void {
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2))]);
        $second = secondZibalPayment('4001');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4001']);

        expect($second->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Failed)
            ->getFailureReason()->toBe(HandlePaymentCallback::ALREADY_PAID)
            ->getGatewayRefundId()->toBeNull();
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/verify') || str_contains($request->url(), 'refund'));
    });

    it('refunds through Zibal a second payment Zibal already verified', function (): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(1)),
            'api.zibal.test/v1/account/refund' => Http::response(['status' => true, 'result' => 1, 'message' => 'موفق', 'data' => ['refundId' => '188420']]),
        ]);
        $second = secondZibalPayment('4002');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4002']);

        expect($second->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Failed)
            ->getFailureReason()->toBe(HandlePaymentCallback::ALREADY_PAID)
            ->getGatewayRefundId()->toBe('188420')
            ->and(Payment::query()->where(Payment::COLUMN_STATUS, PaymentAttemptStatus::Paid)->count())->toBe(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.zibal.test/v1/account/refund'
            && $request->hasHeader('Authorization', 'Bearer zibal-api-token')
            && $request['accountId'] === 'corporate-account-1'
            && $request['trackId'] === 4002
            && $request['tryReverse'] === true
            && ! isset($request['amount']));
    });

    it('closes a verified second payment without refunding it while automatic refunds are off', function (): void {
        config(['payments.zibal.refund_enabled' => false]);
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(1))]);
        $second = secondZibalPayment('4009');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4009']);

        expect($second->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Failed)
            ->getGatewayRefundId()->toBeNull();
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'refund'));
    });

    it('refunds through Zibal a payment it verified that came back after its window', function (): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(1)),
            'api.zibal.test/v1/account/refund' => Http::response(['status' => true, 'result' => 1, 'message' => 'موفق', 'data' => ['reversed' => true]]),
        ]);
        $payment = pendingZibalPayment('4003');
        $this->travel((int) config('payments.pending_expiry_minutes') + 1)->minutes();

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4003']);

        expect($payment->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Expired)
            ->getGatewayRefundId()->toBe('reversed');
    });

    it('takes Zibal\'s «already refunded» or «in progress» as sent, so asking again never refunds twice', function (int $code): void {
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(1)),
            'api.zibal.test/v1/account/refund' => Http::response(['result' => $code, 'message' => 'refund exists'], 400),
        ]);
        $second = secondZibalPayment('4004');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4004']);

        expect($second->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Failed)
            ->getGatewayRefundId()->toBe('requested');
    })->with(['in progress' => 3, 'already refunded' => 4]);

    it('keeps a verified second payment pending for the next reconciliation when the refund cannot be sent now', function (array $settings, mixed $answer, int $httpStatus): void {
        config($settings);
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(1)),
            'api.zibal.test/*' => Http::response($answer, $httpStatus),
        ]);
        $second = secondZibalPayment('4005');

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4005']);

        expect($second->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Pending)
            ->getGatewayRefundId()->toBeNull();
    })->with([
        'not configured' => [['payments.zibal.api_token' => null], [], 200],
        'not enough balance' => [[], ['result' => 9, 'message' => 'balance'], 400],
        'down' => [[], 'Bad Gateway', 502],
    ]);

    it('never verifies a second payment of a difference the order no longer owes', function (): void {
        Event::fake([DifferencePaymentSucceeded::class]);
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2))]);
        $payment = pendingZibalPayment('4006');
        Order::query()->whereKey($payment->getOrderId())->update([Order::COLUMN_DIFFERENCE_DUE => 0]);
        $payment->setKind(PaymentKind::Difference)->save();

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4006']);

        expect($payment->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Failed)
            ->getFailureReason()->toBe(HandlePaymentCallback::DIFFERENCE_ALREADY_PAID);
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/verify'));
        Event::assertNotDispatched(DifferencePaymentSucceeded::class);
    });

    it('verifies a difference payment while the order still owes it', function (): void {
        Event::fake([DifferencePaymentSucceeded::class]);
        Http::fake([
            'gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(2)),
            'gateway.zibal.test/verify' => Http::response(zibalVerified()),
        ]);
        $payment = pendingZibalPayment('4007');
        Order::query()->whereKey($payment->getOrderId())->update([Order::COLUMN_DIFFERENCE_DUE => 2_300_000]);
        $payment->setKind(PaymentKind::Difference)->save();

        $_ = app(HandlePaymentCallback::class)(['trackId' => '4007']);

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Paid);
        Event::assertDispatchedTimes(DifferencePaymentSucceeded::class, 1);
    });

    it('leaves expiring Zibal\'s payments to reconciliation, which asks Zibal first', function (): void {
        Http::fake(['gateway.zibal.test/v1/inquiry' => Http::response(zibalInquiry(1))]);
        Http::fake(['api.zibal.test/v1/account/refund' => Http::response(['status' => true, 'result' => 1, 'message' => 'موفق', 'data' => ['refundId' => '9']])]);
        $payment = pendingZibalPayment('4008');
        $this->travel((int) config('payments.pending_expiry_minutes') + 1)->minutes();

        (new ExpireStalePayments)->handle();

        expect($payment->refresh()->getStatus())->toBe(PaymentAttemptStatus::Pending);

        (new ReconcileZibalPayments)->handle(app(HandlePaymentCallback::class));

        expect($payment->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Expired)
            ->getGatewayRefundId()->toBe('9');
    });
});

/**
 * A pending Zibal payment of an order another order payment has already paid, as from a second tab.
 */
function secondZibalPayment(string $trackId): Payment
{
    $second = pendingZibalPayment($trackId);
    $first = $second->replicate()->setAuthority('paid-'.$trackId)->setInvoiceNumber(null)->setStatus(PaymentAttemptStatus::Paid);
    $first->save();

    return $second;
}
