<?php

declare(strict_types=1);

use App\Modules\Content\Enums\ContactSubject;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Identity\Livewire\Account\Profile;
use App\Modules\Identity\Livewire\LoginPage;
use App\Modules\Identity\Models\Customer;
use App\Modules\Notifications\Jobs\SendSmsJob;
use App\Modules\Orders\Livewire\TrackOrder;
use App\Modules\Shared\Http\Middleware\ThrottleWithTokenBucket;
use App\Modules\Shared\Support\TokenBucket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

use function Pest\Livewire\livewire;

/*
| Token-bucket rate limits (owner, 2026-11-30): a burst up to the bucket size, then one request per refill step; one
| bucket per visitor (customer, admin or IP) and limit; Livewire's endpoint, the routes and the storefront forms.
*/

it('lets a burst through, refuses the next with the wait, then refills evenly', function (): void {
    $buckets = app(TokenBucket::class);

    foreach (range(1, 10) as $_) {
        expect($buckets->take('test:burst', 10, 60))->toBeNull();
    }

    expect($buckets->take('test:burst', 10, 60))->toBe(6);

    $this->travel(6)->seconds();
    expect($buckets->take('test:burst', 10, 60))->toBeNull()
        ->and($buckets->take('test:burst', 10, 60))->toBe(6);

    $this->travel(10)->minutes();
    foreach (range(1, 10) as $_) {
        expect($buckets->take('test:burst', 10, 60))->toBeNull();
    }
});

it('keeps the bucket atomically in Redis on production\'s cache store', function (): void {
    config(['cache.default' => 'redis']);
    $key = 'test:redis:'.bin2hex(random_bytes(6));
    $buckets = app(TokenBucket::class);

    try {
        expect($buckets->take($key, 2, 60))->toBeNull()
            ->and($buckets->take($key, 2, 60))->toBeNull()
            ->and($buckets->take($key, 2, 60))->toBe(30);
    } finally {
        Redis::connection('cache')->del(config('cache.prefix').$key);
    }
});

it('gives each visitor their own bucket: the signed-in customer, else the IP', function (): void {
    config(['rate-limits.limits.forms' => ['tokens' => 1, 'seconds' => 60]]);
    $buckets = app(TokenBucket::class);
    $fromIp = fn (string $ip): Request => Request::create('/', server: ['REMOTE_ADDR' => $ip]);

    expect($buckets->hit('forms', $fromIp('10.0.0.1')))->toBeNull()
        ->and($buckets->hit('forms', $fromIp('10.0.0.1')))->not->toBeNull()
        ->and($buckets->hit('forms', $fromIp('10.0.0.2')))->toBeNull()
        ->and($buckets->hit('forms', $fromIp('10.0.0.1'), 'contact'))->toBeNull();

    $this->actingAs(Customer::factory()->create(), 'customer');
    expect($buckets->hit('forms', $fromIp('10.0.0.1')))->toBeNull();
});

it('answers 429 in Persian with Retry-After once a route\'s bucket is empty', function (): void {
    config(['rate-limits.limits.sitemaps' => ['tokens' => 2, 'seconds' => 60]]);

    $this->get('/robots.txt')->assertOk();
    $this->get('/robots.txt')->assertOk();
    $this->get('/robots.txt')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After', '30')
        ->assertSee('کمی آهسته‌تر')
        ->assertSee('۳۰ ثانیه دیگر دوباره امتحان کنید');

    $this->getJson('/robots.txt')->assertTooManyRequests();
});

it('puts a token bucket on Livewire\'s endpoint, after the session, and on every other public route', function (): void {
    $middleware = fn (string $name): array => Route::getRoutes()->getByName($name)->gatherMiddleware();

    expect($middleware('livewire.update'))->toContain('bucket:livewire')
        ->and(array_search('web', $middleware('livewire.update'), true))->toBeLessThan(array_search('bucket:livewire', $middleware('livewire.update'), true));

    foreach (['search.open' => 'search', 'cart.quantities' => 'cart', 'payments.callback' => 'payment', 'orders.pay' => 'payment', 'shipping.tipax.callback' => 'webhooks', 'logout' => 'account', 'account.orders.invoice' => 'account', 'orders.invoice.print' => 'account', 'seo.sitemap' => 'sitemaps', 'seo.robots' => 'sitemaps'] as $route => $limit) {
        expect($middleware($route))->toContain('bucket:'.$limit);
    }

    expect(app('router')->getMiddleware()['bucket'])->toBe(ThrottleWithTokenBucket::class);
});

it('allows 10 sign-in steps a minute, then refuses without sending an SMS', function (): void {
    Queue::fake();

    $page = livewire(LoginPage::class)->set('mobile', '09123456789')->call('sendCode')->assertSet('step', LoginPage::STEP_CODE);

    foreach (range(1, 9) as $_) {
        $page->set('code', '00000')->call('verify');
    }

    $page->call('editMobile')->set('mobile', '09351234567')->call('sendCode')
        ->assertHasErrors(['mobile'])
        ->assertSee('درخواست‌های شما زیاد بود')
        ->assertSet('step', LoginPage::STEP_MOBILE);

    Queue::assertPushed(SendSmsJob::class, 1);
});

it('refuses the contact, tracking and profile forms past their bucket', function (): void {
    config(['rate-limits.limits.forms' => ['tokens' => 1, 'seconds' => 60]]);
    $contact = [
        ContactMessage::COLUMN_NAME => 'سارا محمدی',
        ContactMessage::COLUMN_MOBILE => '09123456789',
        ContactMessage::COLUMN_EMAIL => '',
        ContactMessage::COLUMN_SUBJECT => ContactSubject::Order->value,
        ContactMessage::COLUMN_BODY => 'سفارش من هنوز ارسال نشده است.',
    ];

    livewire('content::contact-page')->set('form', $contact)->call('send')->assertSet('sent', true)
        ->call('writeAnother')->call('send')->assertHasErrors(['form.'.ContactMessage::COLUMN_BODY]);
    expect(ContactMessage::query()->count())->toBe(1);

    livewire(TrackOrder::class)->set('number', 'PH-1')->set('mobile', '09123456789')->call('track')->assertHasErrors(['number'])
        ->call('track')->assertHasErrors(['number'])->assertSee('درخواست‌های شما زیاد بود');

    $this->actingAs(Customer::factory()->create(), 'customer');
    livewire(Profile::class)->call('save');
    expect(app(TokenBucket::class)->hit('forms', request(), 'profile'))->not->toBeNull();
});

it('shows Persian pages for 405 and 502', function (): void {
    $this->get('/logout')->assertMethodNotAllowed()->assertSee('این درخواست پذیرفته نشد');

    expect(view('errors.502')->render())->toContain('ارتباط موقتاً برقرار نشد')
        ->and(view('errors.503')->render())->toContain('در حال به‌روزرسانی هستیم');
});
