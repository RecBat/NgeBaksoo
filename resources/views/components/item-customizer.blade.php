@props(['menu', 'available', 'filters' => []])

@php
    $selected = (array) old('choices', []);
    $quantity = old('qty', 1);
    $note = old('note', '');
    $optionalGroups = $menu->optionGroups->where('is_required', false);
@endphp

<form method="post" action="{{ route('cart.add', $filters) }}" class="panel customizer-form"
    data-item-customizer data-base-price="{{ $menu->price }}">
    @csrf
    <input type="hidden" name="menu_id" value="{{ $menu->id }}">
    <input type="hidden" name="return_to_menu" value="1">

    <x-field-error name="choices" id="item-choices-error" />
    @foreach ($menu->optionGroups->where('is_required', true) as $group)
        <x-option-group :group="$group" :selected="$selected" />
    @endforeach

    @if ($optionalGroups->isNotEmpty())
        <details class="form-disclosure" @if ($selected) open @endif>
            <summary>Tambahkan pilihan opsional</summary>
            @foreach ($optionalGroups as $group)
                <x-option-group :group="$group" :selected="$selected" />
            @endforeach
        </details>
    @endif

    <details class="form-disclosure" @if ((is_string($note) && $note !== '') || $errors->has('note')) open @endif>
        <summary>Tambahkan catatan</summary>
        <div class="form-field">
            <label for="item-note">Catatan <span>Opsional</span></label>
            <textarea class="field" id="item-note" name="note" rows="2" maxlength="255"
                @error('note') aria-invalid="true" aria-describedby="item-note-error" @enderror>{{ is_string($note) ? $note : '' }}</textarea>
            <x-field-error name="note" id="item-note-error" />
        </div>
    </details>

    <div>
        <x-quantity id="item-qty" :max="$available" :value="is_scalar($quantity) ? $quantity : 1"
            :invalid="$errors->has('qty')" error-id="item-qty-error" />
        <x-field-error name="qty" id="item-qty-error" />
    </div>

    <div class="customizer-action">
        <p class="field-error" data-item-submit-error role="alert" tabindex="-1" hidden></p>
        <div data-item-base>
            <p class="section-caption">Harga dasar per item</p>
            <x-price :amount="$menu->price" />
        </div>
        <div data-item-estimate hidden>
            <p class="section-caption">Perkiraan total</p>
            <output data-item-total><x-price :amount="$menu->price" /></output>
        </div>
        <x-button type="submit">Tambah ke Keranjang</x-button>
    </div>
</form>
