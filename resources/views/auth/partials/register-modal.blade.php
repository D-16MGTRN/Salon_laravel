@php
    // Errors from a failed sign-in belong to the other dialog
    $failed = old('name') !== null;
@endphp
<div class="modal-register-form">
    <form method="POST" action="{{ route('register.store') }}" data-register-form>@csrf
        <label class="form-label" for="register-name">Full name</label>
        <input id="register-name" class="form-control @if ($failed && $errors->has('name')) is-invalid @endif" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
        @if ($failed)@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
        <div class="row g-3 mt-0">
            <div class="col-sm-7">
                <label class="form-label" for="register-email">Email address</label>
                <input id="register-email" class="form-control @if ($failed && $errors->has('email')) is-invalid @endif" type="email" name="email" value="{{ $failed ? old('email') : '' }}" autocomplete="email" required>
                @if ($failed)@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
            </div>
            <div class="col-sm-5">
                <label class="form-label" for="register-phone">Phone <span class="text-muted fw-normal">(optional)</span></label>
                <input id="register-phone" class="form-control @if ($failed && $errors->has('phone')) is-invalid @endif" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="30">
                @if ($failed)@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="register-password">Password</label>
                <x-password-input name="password" id="register-password" autocomplete="new-password" minlength="8" required :invalid="$failed && $errors->has('password')"/>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="register-password-confirmation">Confirm password</label>
                <x-password-input name="password_confirmation" id="register-password-confirmation" autocomplete="new-password" required :invalid="$failed && $errors->has('password')"/>
            </div>
        </div>
        <p class="password-hint @if ($failed && $errors->has('password')) is-error @endif" id="password-hint" aria-live="polite">{{ $failed && $errors->has('password') ? $errors->first('password') : 'Use at least 8 characters.' }}</p>
        <button class="btn btn-salon w-100 auth-submit" type="submit">Create account <i class="bi bi-arrow-right"></i></button>
    </form>
    <p class="auth-switch">Already have an account? <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal" data-bs-dismiss="modal">Sign in</a></p>
</div>
<script>
    // Say whether the passwords match while they are typed, before anything is sent
    (function () {
        const form = document.querySelector('[data-register-form]');
        const password = document.getElementById('register-password');
        const confirmation = document.getElementById('register-password-confirmation');
        const hint = document.getElementById('password-hint');

        form.addEventListener('input', (event) => {
            if (event.target !== password && event.target !== confirmation) { return; }
            const typed = confirmation.value !== '';
            const matches = password.value === confirmation.value;
            confirmation.setCustomValidity(matches ? '' : 'The two passwords do not match.');
            confirmation.classList.toggle('is-invalid', typed && ! matches);
            password.classList.remove('is-invalid');
            hint.classList.toggle('is-error', typed && ! matches);
            hint.classList.toggle('is-ok', typed && matches && password.value.length >= 8);
            hint.textContent = ! typed ? 'Use at least 8 characters.'
                : ! matches ? 'The two passwords do not match.'
                : password.value.length < 8 ? 'Use at least 8 characters.' : 'Passwords match.';
        });
    })();
</script>
