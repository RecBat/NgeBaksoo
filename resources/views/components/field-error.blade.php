@props(['name', 'id'])

@error($name)
    <p id="{{ $id }}" class="field-error" role="alert">{{ $message }}</p>
@enderror
