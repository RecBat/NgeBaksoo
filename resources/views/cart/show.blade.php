<x-layout title="Keranjang" :cart-count="$cartCount" :show-status="! session('promo_applied')" :inline-errors="['code']">
    <div class="order-page" data-cart>
        <div class="order-page__heading">
            <a class="text-link" href="{{ route('menu').'#daftar-menu' }}">← Kembali ke menu</a>
            <h1>Keranjang</h1>
            <p class="section-caption"><span data-cart-count>{{ $cartCount }}</span> item dalam pesananmu</p>
        </div>

        @if (empty($lines))
            <x-empty-state title="Keranjang masih kosong">
                <p>Pilih menu favoritmu untuk memulai pesanan.</p>
                <x-button :href="route('menu').'#daftar-menu'">Lihat menu</x-button>
            </x-empty-state>
        @else
            <div data-cart-stock>@include('cart.stock-notice', ['issues' => $issues])</div>

            <div class="cart-layout">
                <section aria-labelledby="cart-lines-title">
                    <h2 id="cart-lines-title" class="sr-only">Isi keranjang</h2>
                    <ul class="cart-lines">
                        @foreach ($lines as $line)
                            <li><x-cart-line :line="$line" /></li>
                        @endforeach
                    </ul>
                </section>

                <x-cart-summary :subtotal="$subtotal" :discount="$discount" :promo="$promo" :issues="$issues" />
            </div>
        @endif
    </div>
</x-layout>
