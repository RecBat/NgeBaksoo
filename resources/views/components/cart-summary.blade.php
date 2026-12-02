@props(['subtotal', 'discount', 'promo' => null, 'issues' => []])

<aside class="panel cart-summary" aria-labelledby="cart-summary-title">
    <h2 id="cart-summary-title">Ringkasan keranjang</h2>

    <form method="post" action="{{ route('cart.promo') }}" class="promo-form">
        @csrf
        <label for="promo-code">Kode promo</label>
        <div class="promo-form__controls">
            <input class="field" id="promo-code" name="code" type="text" value="{{ is_string(old('code')) ? old('code') : '' }}"
                autocomplete="off" autocapitalize="characters" required
                @error('code') aria-invalid="true" aria-describedby="promo-code-error" @enderror>
            <x-button type="submit" variant="secondary">Pakai</x-button>
        </div>
        <x-field-error name="code" id="promo-code-error" />

    </form>

    <div data-cart-summary>@include('cart.summary-values', compact('subtotal', 'discount', 'promo'))</div>
    <x-button :href="route('checkout.show')" data-cart-checkout :hidden="! empty($issues)">Lanjut ke pembayaran</x-button>
</aside>
