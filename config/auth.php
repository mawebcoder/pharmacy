<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Identity\Models\Customer;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        // Staff in the Filament admin panel (roadmap D16), never shared with customers.
        'admin' => [
            'driver' => 'session',
            'provider' => 'admin_users',
        ],
        // Storefront customers, signed in with a one-time SMS code (roadmap D16, S19); Sanctum uses this guard.
        'customer' => [
            'driver' => 'session',
            'provider' => 'customers',
            'remember' => 60 * 24 * 30,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        'customers' => [
            'driver' => 'eloquent',
            'model' => Customer::class,
        ],

        'admin_users' => [
            'driver' => 'eloquent',
            'model' => AdminUser::class,
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Customer sign-in codes (S19)
    |--------------------------------------------------------------------------
    |
    | On the local environment only, the bypass code signs in any number that has just requested a code, so
    | developers need no SMS. It never works outside APP_ENV=local, whatever the flag says.
    |
    | The fixed code works in every environment, but only for the one mobile number set beside it (the owner's,
    | 2026-11-27), only after that number requested a code, within the usual 5 tries, and 5 digits like a sent code;
    | each use is logged. It is never shown on the sign-in page. Empty: off.
    |
    */

    'otp' => [
        'bypass' => [
            'enabled' => (bool) env('OTP_BYPASS_ENABLED', true),
            'code' => (string) env('OTP_BYPASS_CODE', '11111'),
        ],
        'fixed' => [
            'mobile' => (string) env('OTP_FIXED_MOBILE', ''),
            'code' => (string) env('OTP_FIXED_CODE', ''),
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

    /*
    |--------------------------------------------------------------------------
    | Admin Idle Timeout
    |--------------------------------------------------------------------------
    |
    | Admins are signed out of the panel after this many minutes without a
    | request (roadmap D16).
    |
    */

    'admin_idle_timeout' => (int) env('ADMIN_IDLE_TIMEOUT_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Admin Two-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | The panel asks every admin for an authenticator app code (TOTP, roadmap
    | D16). ADMIN_MFA=false turns that off on a local machine only (owner,
    | 2026-12-18); every other environment ignores it and keeps TOTP.
    |
    */

    'admin_mfa' => (bool) env('ADMIN_MFA', true),

    /*
    |--------------------------------------------------------------------------
    | Super Admin
    |--------------------------------------------------------------------------
    |
    | The first admin (admin_users), created by php artisan db:seed (or
    | --class="App\Modules\Identity\Database\Seeders\SuperAdminSeeder"). Override the defaults in
    | .env; in production the default password is refused. The password is
    | only used when the account is created; later runs never overwrite it.
    |
    */

    'superadmin' => [
        'name' => env('SUPERADMIN_NAME', 'مدیر سیستم'),
        'email' => env('SUPERADMIN_EMAIL', 'admin@pharmacy.test'),
        'password' => env('SUPERADMIN_PASSWORD', 'password'),
    ],

];
