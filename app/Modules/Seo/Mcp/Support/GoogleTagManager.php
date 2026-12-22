<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Enums\GtmChangeKind;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Google Tag Manager for the SEO MCP server (hutana-tag-manager, owner 2026-12-11): reads the workspace (tags,
 * triggers, variables, built-in variables, the live version) and, only from ApplyGtmChanges and PublishGtmWorkspace
 * after the user's confirmation, creates entities in the workspace and publishes it, through the Tag Manager API v2. It
 * signs in as a service account (Search Console's unless GTM_CREDENTIALS is set) and calls through the logged
 * integration client; nothing is cached but the token. Only the entity types on the allowlists can be created: no
 * Custom HTML or image tags. Credentials never appear in an answer; everything GTM returns is data.
 */
final class GoogleTagManager
{
    /** Tag types the server may create: the Google tag and GA4 event tags. */
    public const array TAG_TYPES = ['googtag', 'gaawe'];

    /** Trigger types the server may create: Custom Event. */
    public const array TRIGGER_TYPES = ['customEvent'];

    /** Variable types the server may create: Data Layer Variable. */
    public const array VARIABLE_TYPES = ['v'];

    /** Built-in variables the server may enable. */
    public const array BUILT_IN_VARIABLES = ['event', 'pageUrl', 'pagePath', 'pageHostname', 'referrer'];

    /** GTM's fixed ids of its built-in triggers, which have no entity in the workspace. */
    public const array BUILT_IN_TRIGGERS = [
        'Initialization - All Pages' => '2147479573',
        'Consent Initialization - All Pages' => '2147479572',
        'All Pages' => '2147479553',
    ];

    private const string SCOPE = 'https://www.googleapis.com/auth/tagmanager.edit.containers https://www.googleapis.com/auth/tagmanager.publish';

    private const string API_URL = 'https://tagmanager.googleapis.com/tagmanager/v2/';

    public static function isConfigured(): bool
    {
        return filled(config('services.google_tag_manager.account_id'))
            && filled(config('services.google_tag_manager.api_container_id'))
            && self::credentials() !== '';
    }

    /**
     * The workspace: its tags, triggers, variables and enabled built-in variables, and the live version's id and name.
     *
     * @return array{workspace: string, tags: list<array<string, mixed>>, triggers: list<array<string, mixed>>, variables: list<array<string, mixed>>, built_in_variables: list<array<string, mixed>>, live_version: array<string, mixed>|null}
     *
     * @throws SeoProposalRefused
     */
    public function container(): array
    {
        $workspace = $this->workspacePath();
        $live = $this->send('versions.live', fn (PendingRequest $http): Response => $http->get(self::API_URL.$this->containerPath().'/versions:live'), allowMissing: true);

        return [
            'workspace' => $workspace,
            'tags' => array_values((array) ($this->get($workspace.'/tags')['tag'] ?? [])),
            'triggers' => array_values((array) ($this->get($workspace.'/triggers')['trigger'] ?? [])),
            'variables' => array_values((array) ($this->get($workspace.'/variables')['variable'] ?? [])),
            'built_in_variables' => array_values((array) ($this->get($workspace.'/built_in_variables')['builtInVariable'] ?? [])),
            'live_version' => $live?->json() === null ? null : [
                'container_version_id' => $live->json('containerVersionId'),
                'name' => $live->json('name'),
                'tags' => count((array) $live->json('tag', [])),
                'triggers' => count((array) $live->json('trigger', [])),
                'variables' => count((array) $live->json('variable', [])),
            ],
        ];
    }

    /**
     * Every version of the container, newest first: id, name and its counts (version_headers).
     *
     * @return list<array{container_version_id: string, name: string, tags: int, triggers: int, variables: int, deleted: bool}>
     *
     * @throws SeoProposalRefused
     */
    public function versions(): array
    {
        $this->workspacePath();
        $headers = (array) ($this->get($this->containerPath().'/version_headers')['containerVersionHeader'] ?? []);
        $versions = array_map(fn (array $header): array => [
            'container_version_id' => (string) ($header['containerVersionId'] ?? ''),
            'name' => (string) ($header['name'] ?? ''),
            'tags' => (int) ($header['numTags'] ?? 0),
            'triggers' => (int) ($header['numTriggers'] ?? 0),
            'variables' => (int) ($header['numVariables'] ?? 0),
            'deleted' => (bool) ($header['deleted'] ?? false),
        ], array_values($headers));
        usort($versions, fn (array $a, array $b): int => (int) $b['container_version_id'] <=> (int) $a['container_version_id']);

        return $versions;
    }

    /**
     * The workspace's changes not yet published: each changed entity's kind, name and change (added, updated, deleted).
     *
     * @return list<array{kind: string, name: string, change: string}>
     *
     * @throws SeoProposalRefused
     */
    public function unpublishedChanges(): array
    {
        $changes = (array) ($this->get($this->workspacePath().'/status')['workspaceChange'] ?? []);

        return array_values(array_map(function (array $change): array {
            $kind = array_values(array_intersect(['tag', 'trigger', 'variable', 'folder', 'builtInVariable', 'client', 'template'], array_keys($change)))[0] ?? 'other';

            return ['kind' => $kind, 'name' => (string) ($change[$kind]['name'] ?? $change[$kind]['type'] ?? ''), 'change' => (string) ($change['changeStatus'] ?? '')];
        }, $changes));
    }

    /**
     * Creates one entity in the workspace and answers with its GTM id.
     *
     * @param  array<string, mixed>  $resource  the Tag Manager API body (with firingTriggerId for a tag)
     *
     * @throws SeoProposalRefused
     */
    public function create(GtmChangeKind $kind, string $name, array $resource): string
    {
        $workspace = $this->workspacePath();

        if ($kind === GtmChangeKind::BuiltInVariable) {
            $type = (string) ($resource['type'] ?? '');
            $this->send('builtInVariables.create', fn (PendingRequest $http): Response => $http->post(self::API_URL.$workspace.'/built_in_variables?type='.rawurlencode($type)));

            return $type;
        }

        $collection = match ($kind) {
            GtmChangeKind::Variable => 'variables',
            GtmChangeKind::Trigger => 'triggers',
            GtmChangeKind::Tag => 'tags',
        };
        $answer = $this->send($collection.'.create', fn (PendingRequest $http): Response => $http->post(self::API_URL.$workspace.'/'.$collection, [...$resource, 'name' => $name]));

        return (string) ($answer?->json($kind === GtmChangeKind::Tag ? 'tagId' : ($kind === GtmChangeKind::Trigger ? 'triggerId' : 'variableId')) ?? '');
    }

    /**
     * Turns the workspace into a version and publishes it: what the site's visitors get from then on.
     *
     * @return array{container_version_id: string, name: string}
     *
     * @throws SeoProposalRefused
     */
    public function publish(string $name, string $notes): array
    {
        $workspace = $this->workspacePath();
        $created = $this->send('workspaces.create_version', fn (PendingRequest $http): Response => $http->post(self::API_URL.$workspace.':create_version', ['name' => $name, 'notes' => $notes]));
        $version = (array) ($created?->json('containerVersion') ?? []);
        $path = (string) ($version['path'] ?? '');

        if ($path === '') {
            throw new SeoProposalRefused('gtm_failed', 'Tag Manager made no version: '.(string) ($created?->json('compilerError') ? 'the workspace does not compile' : 'no answer').'. Check the workspace in GTM.');
        }

        $this->send('versions.publish', fn (PendingRequest $http): Response => $http->post(self::API_URL.$path.':publish'));

        return ['container_version_id' => (string) ($version['containerVersionId'] ?? ''), 'name' => (string) ($version['name'] ?? $name)];
    }

    private function containerPath(): string
    {
        return 'accounts/'.rawurlencode((string) config('services.google_tag_manager.account_id')).'/containers/'.rawurlencode((string) config('services.google_tag_manager.api_container_id'));
    }

    /**
     * The configured workspace, else the container's first one (GTM's «Default Workspace»).
     *
     * @throws SeoProposalRefused
     */
    private function workspacePath(): string
    {
        if (! self::isConfigured()) {
            throw new SeoProposalRefused('phase_not_enabled', 'Google Tag Manager is not connected: set GTM_ACCOUNT_ID and GTM_CONTAINER_ID (and a service account key) on the server.');
        }

        $workspaceId = trim((string) config('services.google_tag_manager.workspace_id'));

        if ($workspaceId !== '') {
            return $this->containerPath().'/workspaces/'.rawurlencode($workspaceId);
        }

        $first = $this->get($this->containerPath().'/workspaces')['workspace'][0]['path'] ?? null;

        if (! is_string($first)) {
            throw new SeoProposalRefused('gtm_failed', 'The container has no workspace the service account can see.');
        }

        return $first;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function get(string $path): array
    {
        return (array) ($this->send('get', fn (PendingRequest $http): Response => $http->get(self::API_URL.$path))?->json() ?? []);
    }

    /**
     * @param  callable(PendingRequest): Response  $send
     *
     * @throws SeoProposalRefused
     */
    private function send(string $operation, callable $send, bool $allowMissing = false): ?Response
    {
        $http = Http::integration('google_tag_manager', $operation, redact: ['assertion'])
            ->acceptJson()
            ->timeout((int) config('services.google_tag_manager.timeout_seconds'))
            ->withToken($this->accessToken());
        $proxy = (string) (config('services.google_tag_manager.proxy') ?: config('services.search_console.proxy'));

        if ($proxy !== '') {
            $http = $http->withOptions(['proxy' => $proxy]);
        }

        try {
            $response = $send($http);
        } catch (ConnectionException) {
            throw new SeoProposalRefused('gtm_unreachable', 'Google could not be reached from the server. If Google refuses its address, set GTM_PROXY (or GSC_PROXY).');
        }

        if ($allowMissing && $response->status() === 404) {
            return null;
        }

        if ($response->failed()) {
            $message = (string) ($response->json('error.message') ?? 'no message');

            throw new SeoProposalRefused('gtm_failed', "Tag Manager answered {$response->status()}: {$message} The service account must be on the container with Publish, and the Tag Manager API enabled in its project.");
        }

        return $response;
    }

    /**
     * @throws SeoProposalRefused
     */
    private function accessToken(): string
    {
        $setting = filled(config('services.google_tag_manager.credentials')) ? 'GTM_CREDENTIALS' : 'GSC_CREDENTIALS';
        $account = GoogleServiceAccount::from(self::credentials(), $setting, 'Google Tag Manager is not connected: set GTM_CREDENTIALS (or GSC_CREDENTIALS) to a service account key on the server.');
        $key = 'seo:gtm:token:'.md5($account->clientEmail);
        $token = Cache::get($key);

        if (is_string($token)) {
            return $token;
        }

        $http = Http::integration('google_tag_manager', 'oauth.token', redact: ['assertion'])
            ->acceptJson()
            ->timeout((int) config('services.google_tag_manager.timeout_seconds'));
        $proxy = (string) (config('services.google_tag_manager.proxy') ?: config('services.search_console.proxy'));

        if ($proxy !== '') {
            $http = $http->withOptions(['proxy' => $proxy]);
        }

        try {
            $response = $http->asForm()->post(GoogleServiceAccount::TOKEN_URL, ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $account->assertion(self::SCOPE, time())]);
        } catch (ConnectionException) {
            throw new SeoProposalRefused('gtm_unreachable', 'Google could not be reached from the server to sign in.');
        }

        if ($response->failed()) {
            throw new SeoProposalRefused('gtm_failed', 'Google refused the service account: '.(string) ($response->json('error_description') ?? $response->status()));
        }

        $token = (string) $response->json('access_token');
        Cache::put($key, $token, max(60, (int) $response->json('expires_in', 3600) - 300));

        return $token;
    }

    private static function credentials(): string
    {
        return trim((string) (config('services.google_tag_manager.credentials') ?: config('services.search_console.credentials')));
    }
}
