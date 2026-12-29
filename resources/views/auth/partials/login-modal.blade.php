<div class="modal-login-form">
    @if ($errors->any() && old('name') === null)
        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login.store') }}">@csrf
        <label class="form-label" for="login-email">Email address</label>
        <div class="input-icon-wrap">
            <i class="bi bi-envelope"></i>
            <input id="login-email" class="form-control" type="email" name="email" value="{{ old('name') === null ? old('email') : '' }}" placeholder="you@example.com" autocomplete="email" required autofocus>
        </div>
        <label class="form-label mt-3" for="login-password">Password</label>
        <x-password-input name="password" id="login-password" icon="bi-lock" placeholder="Enter your password" autocomplete="current-password"/>
        <label class="remember-row">
            <input type="checkbox" name="remember" value="1"><span>Keep me signed in</span>
        </label>
        <button class="btn btn-salon w-100 auth-submit" type="submit">Sign in <i class="bi bi-arrow-right"></i></button>
    </form>
    <p class="auth-switch">New to Precy's? <a href="#" data-bs-toggle="modal" data-bs-target="#registerModal">Create a customer account</a></p>
</div>