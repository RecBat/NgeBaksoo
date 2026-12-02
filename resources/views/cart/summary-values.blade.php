@if ($promo)
    <p class="cart-summary__promo" @if (session('promo_applied')) role="status" @endif>
        Promo <strong>{{ $promo->code }}</strong>
        @if ($promo->type === 'free_shipping')
            berlaku untuk ongkos kirim.
        @elseif ($discount > 0)
            terpasang.
        @else
            belum mencapai minimum belanja.
        @endif
    </p>
@endif

<x-order-totals :subtotal="$subtotal" :discount="$discount" label="Total keranjang" />
