<?php

declare(strict_types=1);

use App\Modules\Media\Jobs\MeasureObjectStorage;
use App\Modules\Notifications\Jobs\SendSmsJob;
use App\Modules\Orders\Jobs\CheckOrderReturns;
use App\Modules\Orders\Jobs\MarkDeliveredOrders;
use App\Modules\Seo\Jobs\BuildAnalyticsSnapshot;

/**
 * The Horizon supervisor that takes a queue.
 *
 * @return array{connection: string, queue: list<string>, maxProcesses: int, timeout: int}
 */
function supervisorTaking(string $queue): array
{
    $supervisors = array_filter(config('horizon.defaults'), fn (array $supervisor): bool => in_array($queue, $supervisor['queue'], true));

    expect($supervisors)->toHaveCount(1);

    return array_values($supervisors)[0];
}

it('never lets Redis hand a running job to a second worker', function (): void {
    foreach (config('horizon.defaults') as $name => $supervisor) {
        expect($supervisor['timeout'])->toBeLessThan(config("queue.connections.{$supervisor['connection']}.retry_after"), $name);
    }
});

it('runs a long job on a worker that lets it finish', function (object $instance, string $queue): void {
    $supervisor = supervisorTaking($queue);

    expect($instance->queue)->toBe($queue)
        ->and($instance->timeout)->toBeLessThanOrEqual($supervisor['timeout'])
        ->and($instance->timeout)->toBeLessThan(config("queue.connections.{$supervisor['connection']}.retry_after"));
})->with([
    [fn (): MarkDeliveredOrders => new MarkDeliveredOrders, 'maintenance'],
    [fn (): CheckOrderReturns => new CheckOrderReturns, 'maintenance'],
    [fn (): MeasureObjectStorage => new MeasureObjectStorage, 'maintenance'],
    [fn (): BuildAnalyticsSnapshot => new BuildAnalyticsSnapshot(1), 'reports'],
]);

it('takes sign-in codes first, on the worker of short jobs', function (): void {
    $supervisor = supervisorTaking(SendSmsJob::QUEUE);

    expect($supervisor['queue'][0])->toBe(SendSmsJob::QUEUE)
        ->and($supervisor)->toBe(supervisorTaking('default'));
});

it('keeps the short jobs off the worker that takes slow ones', function (): void {
    $short = supervisorTaking('default');

    expect($short)->not->toBe(supervisorTaking('media'))
        ->and($short)->not->toBe(supervisorTaking('exports'))
        ->and($short)->not->toBe(supervisorTaking('maintenance'));
});

it('takes price and search updates one at a time, in order', function (string $queue): void {
    expect(supervisorTaking($queue)['maxProcesses'])->toBe(1);
})->with(['pricing', 'search']);
