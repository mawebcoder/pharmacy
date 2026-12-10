<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Exceptions\SeoProposalRefused;

/**
 * A Google service account for the SEO MCP server's read-only Google tools (Search Console, GA4): read from its JSON
 * key (a file path or the JSON itself), it signs the JWT that Google's token endpoint trades for an access token. The
 * key never leaves this class.
 */
final readonly class GoogleServiceAccount
{
    public const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function __construct(public string $clientEmail, private string $privateKey, private string $setting) {}

    /**
     * @param  string  $setting  the env variable it came from, named in errors
     *
     * @throws SeoProposalRefused
     */
    public static function from(string $credentials, string $setting, string $notConnected): self
    {
        $credentials = trim($credentials);

        if ($credentials === '') {
            throw new SeoProposalRefused('phase_not_enabled', $notConnected);
        }

        $json = str_starts_with($credentials, '{') ? $credentials : (is_readable($credentials) ? (string) file_get_contents($credentials) : '');
        $account = json_decode($json, true);

        if (! is_array($account) || ! is_string($account['client_email'] ?? null) || ! is_string($account['private_key'] ?? null)) {
            throw new SeoProposalRefused('phase_not_enabled', "{$setting} is not a readable service account JSON key.");
        }

        return new self($account['client_email'], $account['private_key'], $setting);
    }

    /**
     * The signed JWT asking for one scope for an hour.
     *
     * @throws SeoProposalRefused
     */
    public function assertion(string $scope, int $now): string
    {
        $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $input = $encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode((string) json_encode([
            'iss' => $this->clientEmail,
            'scope' => $scope,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $privateKey = openssl_pkey_get_private($this->privateKey);

        if ($privateKey === false || ! openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new SeoProposalRefused('phase_not_enabled', "The private key in {$this->setting} cannot sign.");
        }

        return $input.'.'.$encode($signature);
    }
}
