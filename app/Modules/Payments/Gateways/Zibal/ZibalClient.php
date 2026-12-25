<?php

declare(strict_types=1);

namespace App\Modules\Payments\Gateways\Zibal;

use App\Modules\Payments\Exceptions\ZibalRequestFailed;
use App\Modules\System\Support\IntegrationHttp;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

/**
 * Zibal's payment API in lazy mode (help.zibal.ir/ipg, owner 2026-12-18): request, the start page, inquiry and verify,
 * in rial. In lazy mode Zibal holds the money until we verify and returns it to the card when we do not within
 * 20 minutes, so a payment we will not accept (wrong amount, order no longer payable) is simply never verified.
 * Every call goes through IntegrationHttp, logged with the merchant and card hidden; inquiry and verify are retried
 * on a dropped connection or a 5xx, the request is not.
 *
 * Refunds go through Zibal's platform API (help.zibal.ir/platform, owner 2026-12-25), with a bearer token and the
 * connected corporate banking account: only for a payment that was verified and must not be kept.
 */
final readonly class ZibalClient
{
    /**
     * The test merchant Zibal answers for without a gateway or real money.
     */
    public const string TEST_MERCHANT = 'zibal';

    /**
     * What a refund is recorded with when Zibal gives no refund id: the bank reversed it, or it was asked for before.
     */
    public const string REVERSED = 'reversed';

    public const string REFUND_REQUESTED = 'requested';

    /**
     * The platform API's «result» for success, and the refund codes that say the refund is already on its way.
     */
    private const int PLATFORM_SUCCESS = 1;

    private const int REFUND_IN_PROGRESS = 3;

    private const int REFUND_DONE = 4;

    /**
     * @param  array{merchant: ?string, base_url: string, timeout_seconds: int, production: bool, api_base_url?: string, api_token?: ?string, refund_account_id?: ?string}  $settings
     */
    public function __construct(private array $settings) {}

    public function isTest(): bool
    {
        return $this->settings['merchant'] === self::TEST_MERCHANT;
    }

    /**
     * Opens a lazy payment: Zibal's trackId and the start page to send the customer to.
     *
     * @return array{track_id: string, url: string}
     *
     * @throws ZibalRequestFailed
     */
    public function request(int $amount, string $callbackUrl, string $description, ?string $invoiceNumber, ?string $mobile): array
    {
        $body = $this->post('request/lazy', 'request', [
            'merchant' => $this->merchant(),
            'amount' => $amount,
            'callbackUrl' => $callbackUrl,
            'description' => mb_substr($description, 0, 255),
            'orderId' => $invoiceNumber,
            'mobile' => $mobile,
        ], retry: false);

        $trackId = (string) ($body['trackId'] ?? '');

        if ($trackId === '') {
            throw ZibalRequestFailed::refused(ZibalResult::TrackIdInvalid->value);
        }

        return ['track_id' => $trackId, 'url' => $this->startUrl($trackId)];
    }

    public function startUrl(string $trackId): string
    {
        return rtrim($this->settings['base_url'], '/').'/start/'.$trackId;
    }

    /**
     * What Zibal knows about a payment, at any stage. A lazy payment stays at status −1 until we verify it, even once
     * the customer has paid; «pspStatus» true (psp_paid) is what says the bank took the money.
     *
     * @return array{status: int, psp_paid: bool, amount: int, order_id: string|null, ref_number: string|null, card_number: string|null, wage: int|null}
     *
     * @throws ZibalRequestFailed
     */
    public function inquiry(string $trackId): array
    {
        return $this->payment($this->post('v1/inquiry', 'inquiry', ['merchant' => $this->merchant(), 'trackId' => (int) $trackId]));
    }

    /**
     * Confirms a lazy payment, which takes the money Zibal holds. Result 100 (verified now) comes with the payment;
     * 201 (verified before) has no defined fields, so the caller asks inquiry for them.
     *
     * @return array{result: int, status: int, psp_paid: bool, amount: int, order_id: string|null, ref_number: string|null, card_number: string|null, wage: int|null}
     *
     * @throws ZibalRequestFailed for any other result
     */
    public function verify(string $trackId): array
    {
        $body = $this->post('verify', 'verify', ['merchant' => $this->merchant(), 'trackId' => (int) $trackId], accept: [ZibalResult::AlreadyVerified->value]);

        return ['result' => (int) $body['result'], ...$this->payment($body)];
    }

    /**
     * Sends a verified payment's whole amount back to the card it came from (POST /v1/account/refund, owner
     * 2026-12-25). tryReverse: the bank reverses it when it still can (about an hour, some banks only), else Zibal
     * refunds it from the corporate banking account. Zibal refuses a second refund of the same payment, so asking
     * again after a lost answer is safe: «in progress» (3) and «already refunded» (4) count as sent. Not retried
     * here; the caller asks again later.
     *
     * @return string Zibal's refund id, or «reversed» when the bank reversed the payment
     *
     * @throws ZibalRequestFailed
     */
    public function refund(string $trackId, string $description): string
    {
        $token = (string) ($this->settings['api_token'] ?? '');
        $accountId = (string) ($this->settings['refund_account_id'] ?? '');

        if ($token === '' || $accountId === '') {
            throw ZibalRequestFailed::refundNotConfigured();
        }

        try {
            /** @var Response $response */
            $response = IntegrationHttp::for('zibal', 'refund', redact: ['accountId'])
                ->timeout($this->settings['timeout_seconds'])
                ->acceptJson()
                ->asJson()
                ->withToken($token)
                ->post(rtrim((string) ($this->settings['api_base_url'] ?? ''), '/').'/v1/account/refund', [
                    'accountId' => $accountId,
                    'trackId' => (int) $trackId,
                    'tryReverse' => true,
                    'description' => $description,
                ]);
        } catch (ConnectionException $failed) {
            throw ZibalRequestFailed::unreachable($failed);
        }

        $body = $response->json();

        if (! is_array($body) || ! is_numeric($body['result'] ?? null)) {
            throw ZibalRequestFailed::unreachable($response->toException());
        }

        $result = (int) $body['result'];

        if ($response->successful() && $result === self::PLATFORM_SUCCESS) {
            $data = is_array($body['data'] ?? null) ? $body['data'] : [];

            return isset($data['refundId']) ? (string) $data['refundId'] : (($data['reversed'] ?? false) === true ? self::REVERSED : self::REFUND_REQUESTED);
        }

        if (in_array($result, [self::REFUND_IN_PROGRESS, self::REFUND_DONE], true)) {
            return self::REFUND_REQUESTED;
        }

        throw ZibalRequestFailed::refundRefused($result, isset($body['message']) ? (string) $body['message'] : null);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{status: int, psp_paid: bool, amount: int, order_id: string|null, ref_number: string|null, card_number: string|null, wage: int|null}
     */
    private function payment(array $body): array
    {
        return [
            'status' => is_numeric($body['status'] ?? null) ? (int) $body['status'] : ZibalStatus::Waiting->value,
            'psp_paid' => ($body['pspStatus'] ?? false) === true,
            'amount' => (int) ($body['amount'] ?? 0),
            'order_id' => isset($body['orderId']) ? (string) $body['orderId'] : null,
            'ref_number' => isset($body['refNumber']) ? (string) $body['refNumber'] : null,
            'card_number' => isset($body['cardNumber']) ? (string) $body['cardNumber'] : null,
            'wage' => isset($body['wage']) && is_numeric($body['wage']) ? (int) $body['wage'] : null,
        ];
    }

    /**
     * Posts to Zibal and returns its answer when «result» is 100 (or one of $accept).
     *
     * @param  array<string, mixed>  $payload
     * @param  list<int>  $accept
     * @return array<string, mixed>
     *
     * @throws ZibalRequestFailed
     */
    private function post(string $path, string $operation, array $payload, bool $retry = true, array $accept = []): array
    {
        $http = IntegrationHttp::for('zibal', $operation)
            ->timeout($this->settings['timeout_seconds'])
            ->acceptJson()
            ->asJson();

        if ($retry) {
            $http = $http->retry(3, 300, fn (\Throwable $failed): bool => $failed instanceof ConnectionException || ($failed instanceof RequestException && $failed->response->serverError()), throw: false);
        }

        try {
            /** @var Response $response */
            $response = $http->post(rtrim($this->settings['base_url'], '/').'/'.$path, array_filter($payload, fn (mixed $value): bool => $value !== null && $value !== ''));
        } catch (ConnectionException $failed) {
            throw ZibalRequestFailed::unreachable($failed);
        }

        $body = $response->json();

        if (! is_array($body) || ! is_numeric($body['result'] ?? null)) {
            throw ZibalRequestFailed::unreachable($response->toException());
        }

        $result = (int) $body['result'];

        if ($result !== ZibalResult::Success->value && ! in_array($result, $accept, true)) {
            throw ZibalRequestFailed::refused($result);
        }

        return $body;
    }

    /**
     * @throws ZibalRequestFailed
     */
    private function merchant(): string
    {
        $merchant = (string) $this->settings['merchant'];

        if ($merchant === '') {
            throw ZibalRequestFailed::notConfigured();
        }

        if ($merchant === self::TEST_MERCHANT && $this->settings['production']) {
            throw ZibalRequestFailed::testMerchantInProduction();
        }

        return $merchant;
    }
}
