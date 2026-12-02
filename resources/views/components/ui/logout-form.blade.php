{{-- Signing out asks first, in the site's confirmation dialog (owner, 2026-12-02); the slot is the «خروج» button.
     Used by the header's account menu and the account sidebar and tabs. --}}
<form
    method="POST"
    action="{{ route('logout') }}"
    x-data
    x-on:submit.prevent="$store.confirm.ask({ title: 'خروج از حساب', message: 'از حساب کاربری خود خارج می‌شوید؟', confirm: 'خروج', icon: 'logout' }).then((ok) => ok && $el.submit())"
    {{ $attributes }}
>
    @csrf
    {{ $slot }}
</form>
