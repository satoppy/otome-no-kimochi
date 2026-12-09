<label class="om-admin-field om-management-{{ $key }}">
    <span>{{ $label }}</span>
    <input type="{{ $type ?? 'text' }}" name="row[{{ $key }}]" value="{{ $row[$key] }}"
        aria-label="No {{ $id }} の{{ $label }}"
        @if (isset($maxLength)) maxlength="{{ $maxLength }}" @endif
        @if (($type ?? 'text') === 'datetime-local') min="1000-01-01T00:00" max="9999-12-31T00:00" title="日本時間。空欄は下書き、未来の日時は予約公開になります。" @endif
        aria-invalid="{{ isset($errors[$id.'-'.$key]) ? 'true' : 'false' }}" @if (isset($errors[$id.'-'.$key])) aria-describedby="management-errors" @endif>
</label>
