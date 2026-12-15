@props(['line'])

<article class="panel cart-line" data-cart-line aria-labelledby="cart-item-{{ $line['index'] }}">
    <div class="cart-line__heading">
        <div>
            <h3 id="cart-item-{{ $line['index'] }}">{{ $line['menu']->name }}</h3>
            <p><x-price :amount="$line['unitPrice']" /> / item</p>
            <p class="section-caption">Stok tersisa {{ $line['stock'] }}</p>
        </div>
        <x-price :amount="$line['subtotal']" class="cart-line__total" data-cart-line-total />
    </div>

    @if ($line['choices']->isNotEmpty() || $line['note'])
        <div class="cart-line__details">
            @if ($line['choices']->isNotEmpty())
                <p>{{ $line['choices']->pluck('name')->implode(' · ') }}</p>
            @endif
            @if ($line['note'])
                <p><strong>Catatan</strong> {{ $line['note'] }}</p>
            @endif
        </div>
    @endif

    <div class="cart-line__actions">
        <form method="post" action="{{ route('cart.update', $line['index']) }}" class="cart-line__update" data-cart-quantity data-saved-quantity="{{ $line['qty'] }}">
            @csrf
            @method('PATCH')
            <x-quantity :id="'cart-qty-'.$line['index']" :value="$line['qty']" :max="$line['maxQty']" />
            <x-button type="submit" variant="secondary" :aria-label="'Perbarui jumlah '.$line['menu']->name">Perbarui</x-button>
        </form>

        <form method="post" action="{{ route('cart.remove', $line['index']) }}">
            @csrf
            @method('DELETE')
            <x-button type="submit" variant="quiet" :aria-label="'Hapus '.$line['menu']->name.' dari keranjang'">Hapus</x-button>
        </form>
    </div>
    @if ($line['qty'] > $line['maxQty'])
        <p class="cart-line__feedback" role="alert">Jumlah melebihi stok. Kurangi menjadi maksimal {{ $line['maxQty'] }}.</p>
    @endif
    <p class="cart-line__feedback" data-quantity-feedback role="status">@if (session('updated_cart_line') === $line['index']) Jumlah diperbarui. @endif</p>
</article>
