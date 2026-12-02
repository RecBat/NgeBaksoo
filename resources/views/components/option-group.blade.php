@props(['group', 'selected' => []])

<fieldset class="option-group">
    <legend>{{ $group->name }} <span>{{ $group->is_required ? 'Wajib' : 'Opsional' }}</span></legend>

    @foreach ($group->choices as $choice)
        @php($key = $group->is_multiple ? 'choice-'.$choice->id : 'group-'.$group->id)
        <label class="choice">
            <input type="{{ $group->is_multiple ? 'checkbox' : 'radio' }}" name="choices[{{ $key }}]"
                value="{{ $choice->id }}" data-extra-price="{{ $choice->extra_price }}"
                @checked(is_scalar($selected[$key] ?? null) && (string) $selected[$key] === (string) $choice->id)
                @required($group->is_required && ! $group->is_multiple)>
            <span>{{ $choice->name }}</span>
            @if ($choice->extra_price > 0)
                <span class="choice__price">+<x-price :amount="$choice->extra_price" /></span>
            @endif
        </label>
    @endforeach
</fieldset>
