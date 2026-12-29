<x-guest-layout>
    <h1 class="gp-auth-title" style="text-align:center;">Verify your email</h1>
    <p class="gp-auth-subtitle" style="text-align:center;">
        Thanks for signing up! Before getting started, please verify your email address by clicking the link we just emailed to you. If you didn't receive it, we will gladly send another.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="gp-alert gp-alert-success">
            <i class="fas fa-check-circle" style="margin-top:2px;"></i>
            <span>A new verification link has been sent to the email address you provided during registration.</span>
        </div>
    @endif

    <div style="display:flex;flex-direction:column;gap:12px;margin-top:20px;">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="gp-btn gp-btn-outline gp-btn-block">
                Log out
            </button>
        </form>
    </div>
</x-guest-layout>
