@props(['specialties', 'selected' => []])
<fieldset class="specialty-picker">
    <legend class="form-label">Specialties</legend>
    <small>Customers can only book this person for services that match.</small>
    <div class="specialty-options">
        @foreach ($specialties as $specialty)
            <label><input type="checkbox" name="specialties[]" value="{{ $specialty->id }}" @checked(in_array($specialty->id, array_map('intval', $selected), true))> {{ $specialty->role_name }}</label>
        @endforeach
    </div>
</fieldset>
