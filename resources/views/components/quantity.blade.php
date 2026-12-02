@props(['id', 'value' => 1, 'max' => null, 'invalid' => false, 'errorId' => null])

<div class="quantity" data-quantity>
    <label for="{{ $id }}">Jumlah</label>

    <div class="quantity__controls">
        <button type="button" class="quantity__step" data-quantity-step="-1" aria-label="Kurangi jumlah" hidden>−</button>
        <input class="field quantity__input" id="{{ $id }}" name="qty" type="number" inputmode="numeric"
            min="1" @if ($max !== null) max="{{ $max }}" @endif value="{{ $value }}" required
            @if ($invalid) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif>
        <button type="button" class="quantity__step" data-quantity-step="1" aria-label="Tambah jumlah" hidden>+</button>
    </div>
</div>
