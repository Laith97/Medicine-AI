<x-guest-layout>
    <h1 class="gp-auth-title" style="text-align:center;">Confirm your password</h1>
    <p class="gp-auth-subtitle" style="text-align:center;">
        This is a secure area of MedCura AI. Please confirm your password before continuing.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="gp-form-group">
            <label for="password" class="gp-label">Password</label>
            <input id="password"
                   class="gp-input @error('password') is-invalid @enderror"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   placeholder="Enter your password">
            @error('password')
                <span class="gp-error">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
            Confirm password
        </button>
    </form>
</x-guest-layout>
