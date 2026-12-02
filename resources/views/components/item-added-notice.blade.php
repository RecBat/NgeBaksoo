@props(['message' => null, 'dismissible' => false])

<x-notice {{ $attributes }}>
    <p data-item-added-message>{{ $message }}</p>
    <div class="item-added-notice__actions">
        <a class="text-link" href="{{ route('cart.show') }}">Lihat Keranjang</a>
        @if ($dismissible)
            <button type="button" data-dismiss-item-feedback>Tutup</button>
        @endif
    </div>
</x-notice>
