<?php

declare(strict_types=1);

use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Support\ServedRelease;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Laravel\Mcp\Server\Contracts\Transport;

/**
 * A deploy root laid out as production's: releases/{sha} and current pointing at the live one.
 *
 * @return array{root: string, old: string, new: string}
 */
function deployRoot(): array
{
    $root = sys_get_temp_dir().'/hutana-deploy-'.uniqid();
    File::ensureDirectoryExists("{$root}/releases/old111");
    File::ensureDirectoryExists("{$root}/releases/new222");

    return ['root' => $root, 'old' => "{$root}/releases/old111", 'new' => "{$root}/releases/new222"];
}

function pointCurrentAt(string $root, string $release): void
{
    File::delete("{$root}/current");
    symlink($release, "{$root}/current");
}

afterEach(function (): void {
    foreach (glob(sys_get_temp_dir().'/hutana-deploy-*') ?: [] as $root) {
        File::delete("{$root}/current");
        File::deleteDirectory($root);
    }
});

it('treats the release current points at as live', function (): void {
    $deploy = deployRoot();
    pointCurrentAt($deploy['root'], $deploy['old']);

    expect(ServedRelease::supersededBy($deploy['old']))->toBeNull();
});

it('reports the live release once a deploy moves current away', function (): void {
    $deploy = deployRoot();
    pointCurrentAt($deploy['root'], $deploy['new']);

    expect(ServedRelease::supersededBy($deploy['old']))->toBe(realpath($deploy['new']));
});

it('never treats a checkout outside the releases layout as superseded', function (): void {
    expect(ServedRelease::supersededBy(base_path()))->toBeNull();
});

it('answers a request from a superseded release with a reconnect error instead of running the tool', function (): void {
    $deploy = deployRoot();
    pointCurrentAt($deploy['root'], $deploy['new']);
    $originalBasePath = base_path();
    $transport = new class implements Transport
    {
        /** @var list<string> */
        public array $sent = [];

        public function onReceive(Closure $handler): void {}

        public function send(string $message): void
        {
            $this->sent[] = $message;
        }

        public function run(): void {}

        public function stream(Closure $stream): void
        {
            $stream();
        }
    };

    app()->setBasePath($deploy['old']);

    try {
        (new HutanaSeoServer($transport))->handle(json_encode([
            'jsonrpc' => '2.0', 'id' => 7, 'method' => 'tools/call', 'params' => ['name' => 'seo-list-entities'],
        ]));
        (new HutanaSeoServer($transport))->handle(json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']));
    } finally {
        app()->setBasePath($originalBasePath);
    }

    expect($transport->sent)->toHaveCount(1);
    $response = json_decode($transport->sent[0], true);
    expect($response['id'])->toBe(7)
        ->and($response['error']['message'])->toContain('old111', 'new222', 'Reconnect');
});

it('ends the stdio process after answering from a superseded release, so the client sees the server stop', function (): void {
    $deploy = deployRoot();
    pointCurrentAt($deploy['root'], $deploy['new']);
    $script = $deploy['root'].'/serve.php';
    $request = json_encode(['jsonrpc' => '2.0', 'id' => 9, 'method' => 'tools/call', 'params' => ['name' => 'seo-list-entities']]);
    File::put($script, '<?php
        require '.var_export(base_path('vendor/autoload.php'), true).';
        $app = require '.var_export(base_path('bootstrap/app.php'), true).';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $app->setBasePath('.var_export($deploy['old'], true).');
        (new App\Modules\Seo\Mcp\HutanaSeoServer(new Laravel\Mcp\Server\Transport\StdioTransport))->handle('.var_export($request, true).');
        echo "still running";
    ');

    $result = Process::run([PHP_BINARY, $script]);

    expect($result->exitCode())->toBe(0)
        ->and($result->output())->toContain('"id":9', 'old111', 'new222')
        ->not->toContain('still running');
});
