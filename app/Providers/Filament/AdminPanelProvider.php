<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Modules\Identity\Filament\Auth\EditAdminProfile;
use App\Modules\Identity\Http\Middleware\LogOutIdleAdmins;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Filament\Resources\Orders\OrderResource;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\Modules;
use App\Modules\Shared\Support\SiteIcon;
use App\Modules\Shared\Support\Toman;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Carbon;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Admin display rules (roadmap B12): Jalali dates in Tehran time, money in toman (stored as rial).
     */
    public function boot(): void
    {
        FilamentTimezone::set((string) config('app.display_timezone'));

        // ->jalaliDate()/->jalaliDateTime() (ariaieboy/filament-jalali) don't mark columns as date-time, so Filament
        // would format them in app.timezone (UTC). Every text column and entry shows times in Tehran time instead.
        TextColumn::configureUsing(fn (TextColumn $column): TextColumn => $column->timezone(FilamentTimezone::get()));
        TextEntry::configureUsing(fn (TextEntry $entry): TextEntry => $entry->timezone(FilamentTimezone::get()));

        // jalali() is a macro registered by ariaieboy/filament-jalali, which PHPStan cannot see.
        DatePicker::configureUsing(fn (DatePicker $picker) => $picker->jalali()); // @phpstan-ignore method.notFound
        DateTimePicker::configureUsing(fn (DateTimePicker $picker) => $picker->jalali()); // @phpstan-ignore method.notFound

        // Every image upload offers crop, rotate and flip before saving (owner, 2026-11-27), including images added in
        // the rich editors. Spreadsheet uploads switch it off.
        FileUpload::configureUsing(fn (FileUpload $upload): FileUpload => $upload->imageEditor());

        $this->registerTomanMacros();
        $this->registerJalaliMacros();
    }

    /**
     * ->jalaliDate() and ->jalaliDateTime() on columns and entries write dates the way every page does (owner,
     * 2026-12-13): «بیست‌وهشتم آبان ۱۴۰۵، ۱۳:۴۸» instead of ariaieboy/filament-jalali's "1405/08/28 13:48:02".
     */
    private function registerJalaliMacros(): void
    {
        $display = fn (string $format): \Closure => fn (mixed $state): ?string => blank($state) ? null : JalaliDate::display(Carbon::parse($state), $format);

        TextColumn::macro('jalaliDate', function (?string $format = null) use ($display): TextColumn {
            /** @var TextColumn $this */ // @phpstan-ignore varTag.nativeType
            return $this->formatStateUsing($display($format ?? JalaliDate::DATE));
        });
        TextColumn::macro('jalaliDateTime', function (?string $format = null) use ($display): TextColumn {
            /** @var TextColumn $this */ // @phpstan-ignore varTag.nativeType
            return $this->formatStateUsing($display($format ?? JalaliDate::DATE_TIME));
        });
        TextEntry::macro('jalaliDate', function (?string $format = null) use ($display): TextEntry {
            /** @var TextEntry $this */ // @phpstan-ignore varTag.nativeType
            return $this->formatStateUsing($display($format ?? JalaliDate::DATE));
        });
        TextEntry::macro('jalaliDateTime', function (?string $format = null) use ($display): TextEntry {
            /** @var TextEntry $this */ // @phpstan-ignore varTag.nativeType
            return $this->formatStateUsing($display($format ?? JalaliDate::DATE_TIME));
        });
    }

    /**
     * ->toman() on table columns, infolist entries and inputs. The database value is always rial.
     */
    private function registerTomanMacros(): void
    {
        TextColumn::macro('toman', function (): TextColumn {
            // Macros run bound to the component; PHPStan only sees the provider as $this.
            /** @var TextColumn $this */ // @phpstan-ignore varTag.nativeType
            return $this->formatStateUsing(fn (int|float|string|null $state): string => Toman::format($state))->alignEnd();
        });

        TextEntry::macro('toman', function (): TextEntry {
            // Macros run bound to the component; PHPStan only sees the provider as $this.
            /** @var TextEntry $this */ // @phpstan-ignore varTag.nativeType
            return $this->formatStateUsing(fn (int|float|string|null $state): string => Toman::format($state));
        });

        // Admins type toman with thousands separators (485,000); the rial value (4850000) is saved.
        TextInput::macro('toman', function (): TextInput {
            // Macros run bound to the component; PHPStan only sees the provider as $this.
            /** @var TextInput $this */ // @phpstan-ignore varTag.nativeType
            return $this
                ->mask(RawJs::make("\$money(\$input, '.', ',', 0)"))
                ->stripCharacters([',', '٬'])
                ->numeric()
                ->minValue(0)
                ->suffix(Toman::UNIT)
                ->formatStateUsing(fn (int|float|string|null $state): ?int => blank($state) ? null : Toman::fromRial($state))
                ->dehydrateStateUsing(fn (int|float|string|null $state): ?int => Toman::rialFromInput($state));
        });
    }

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configurePanel($panel);

        // Each module registers its own admin resources, pages and widgets (roadmap C3 rule 3).
        foreach (Modules::names() as $module) {
            $panel
                ->discoverResources(in: app_path("Modules/{$module}/Filament/Resources"), for: "App\\Modules\\{$module}\\Filament\\Resources")
                ->discoverPages(in: app_path("Modules/{$module}/Filament/Pages"), for: "App\\Modules\\{$module}\\Filament\\Pages")
                ->discoverWidgets(in: app_path("Modules/{$module}/Filament/Widgets"), for: "App\\Modules\\{$module}\\Filament\\Widgets")
                ->discoverClusters(in: app_path("Modules/{$module}/Filament/Clusters"), for: "App\\Modules\\{$module}\\Filament\\Clusters");
        }

        // Roles and permissions (roadmap S04). Registered after module discovery so Shield sees the Identity
        // module's RoleResource (Persian role names) and does not add its own.
        return $panel->plugins([
            FilamentShieldPlugin::make()
                ->navigationGroup('سیستم'),
        ]);
    }

    private function configurePanel(Panel $panel): Panel
    {
        $panel = $panel
            ->default()
            ->id('admin')
            // Its own subdomain when ADMIN_DOMAIN is set (admin.hutana.ir, owner 2026-11-17), else /admin.
            ->domain(config('app.admin_domain'))
            ->path(config('app.admin_domain') === null ? 'admin' : '')
            ->authGuard('admin')
            ->login()
            ->profile(EditAdminProfile::class)
            ->spa()
            // Staff alerts under the bell, e.g. low SMS credit (S37).
            ->databaseNotifications()
            ->brandName((string) config('app.display_name'))
            // The logo on the sign-in screen and in the sidebar (owner, 2026-11-30): teal and ink, white in dark mode.
            ->brandLogo(asset('brand/hutana-horizontal.svg'))
            ->darkModeBrandLogo(asset('brand/hutana-horizontal-reversed.svg'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset(ltrim(SiteIcon::url('favicon.svg'), '/')))
            ->font('Vazirmatn')
            ->colors([
                'primary' => Color::hex('#0B6B63'),
                'danger' => Color::Red,
                'warning' => Color::hex('#F59E0B'),
                'success' => Color::hex('#16A34A'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            // Sidebar groups in roadmap B6 order; a group appears once it has a page.
            // «فروش» carries a red count of paid orders (owner, 2026-12-22), so every group is registered by name.
            ->navigationGroups(collect(['کاتالوگ', 'قیمت‌گذاری', 'فروش', 'پرداخت‌ها', 'ارسال', 'محتوا', 'بازاریابی', 'مشتریان', 'تنظیمات', 'سیستم'])
                ->mapWithKeys(fn (string $group): array => [$group => NavigationGroup::make($group)])
                ->put('فروش', NavigationGroup::make(fn (): string|Htmlable => OrderResource::salesGroupLabel()))
                ->all())
            // Each group's sub-groups (AdminNavigation): headers without a page of their own, each showing its pages.
            ->navigationItems([
                ...AdminNavigation::headers(),
                NavigationItem::make('صف‌ها (Horizon)')
                    ->url('/horizon', shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedQueueList)
                    ->group('سیستم')
                    ->sort(91)
                    ->visible(function (): bool {
                        $admin = Filament::auth()->user();

                        return $admin instanceof AdminUser && $admin->canViewHorizon();
                    }),
            ])

            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                LogOutIdleAdmins::class,
            ], isPersistent: true);

        // Staff only, with a mandatory authenticator app (TOTP) and recovery codes (roadmap D16); a local machine may
        // turn it off with ADMIN_MFA=false (owner, 2026-12-18), never another environment.
        if (! app()->isLocal() || config('auth.admin_mfa')) {
            $panel->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: true);
        }

        return $panel;
    }
}
