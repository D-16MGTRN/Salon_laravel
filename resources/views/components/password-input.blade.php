@props([
    'name' => 'password',
    'id' => null,
    'icon' => null,
    'placeholder' => null,
    'autocomplete' => 'current-password',
    'invalid' => false,
])
<div class="password-wrap{{ filled($icon) ? ' input-icon-wrap' : '' }}">
    @if (filled($icon))
        <i class="bi {{ $icon }}"></i>
    @endif
    <input {{ $attributes->merge(['class' => 'form-control'.($invalid ? ' is-invalid' : '')]) }} id="{{ $id ?? $name }}" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" @if (filled($placeholder))placeholder="{{ $placeholder }}"@endif data-password-input>
    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
        <i class="bi bi-eye" aria-hidden="true"></i>
    </button>
</div>
<script>
    if (!window.__salonPasswordToggleReady) {
        window.__salonPasswordToggleReady = true;
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-password-toggle]');
            if (!button) { return; }
            var input = button.closest('.password-wrap').querySelector('[data-password-input]');
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    }
</script>
