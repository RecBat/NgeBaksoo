@php
    $rewardAmount = (int) collect($lines)->min('unitPrice');

    // Sama dengan Cart::discount(): promo gratis ongkir hanya berlaku kalau pesanan diantar.
    $deliveryDiscount = $discount;
    if ($promo && $promo->type === 'free_shipping' && $subtotal >= $promo->min_spend) {
        $deliveryDiscount = $deliveryFee;
    }
@endphp

<x-layout title="Pembayaran" :cart-count="$cartCount" :inline-errors="['cust_name', 'cust_phone', 'type', 'address']">
    <div class="order-page">
        <header class="order-page__heading">
            <a class="text-link" href="{{ route('cart.show') }}">← Kembali ke keranjang</a>
            <h1>Pembayaran</h1>
        </header>

        <div class="cart-layout">
            <form method="post" action="{{ route('checkout.store') }}" id="checkout-form" class="panel order-form">
                @csrf
                <input type="hidden" name="method" value="cash">

                <h2>Detail pesanan</h2>

                <div class="form-field">
                    <label for="checkout-name">Nama</label>
                    <input class="field" id="checkout-name" name="cust_name" autocomplete="name" maxlength="255" required
                        value="{{ is_string(old('cust_name')) ? old('cust_name') : '' }}"
                        @error('cust_name') aria-invalid="true" aria-describedby="checkout-name-error" @enderror>
                    <x-field-error name="cust_name" id="checkout-name-error" />
                </div>

                <div class="form-field">
                    <label for="checkout-phone">Nomor telepon</label>
                    <input class="field" id="checkout-phone" name="cust_phone" type="tel" autocomplete="tel" maxlength="20" required
                        value="{{ is_string(old('cust_phone')) ? old('cust_phone') : '' }}"
                        @error('cust_phone') aria-invalid="true" aria-describedby="checkout-phone-error" @enderror>
                    <x-field-error name="cust_phone" id="checkout-phone-error" />
                </div>

                <section class="loyalty" data-loyalty data-url="{{ route('loyalty.show') }}"
                    data-target="{{ \App\Services\LoyaltyService::TARGET }}" aria-labelledby="loyalty-title">
                    <h3 id="loyalty-title">Kartu stempel</h3>
                    <p class="section-caption">Dapat 1 stempel setiap pesanan selesai. Kumpulkan {{ \App\Services\LoyaltyService::TARGET }} stempel untuk item termurah gratis.</p>
                    <x-stamp-card :stamps="0" :target="\App\Services\LoyaltyService::TARGET" />
                    <p class="section-caption" data-loyalty-status role="status" aria-live="polite">Masukkan nomor telepon untuk melihat stempelmu.</p>
                    <label class="choice" data-loyalty-reward hidden>
                        <input type="checkbox" name="used_reward" value="1" @checked(old('used_reward'))>
                        <span>Pakai hadiah stempel: item termurah gratis (−<x-price :amount="$rewardAmount" />)</span>
                    </label>
                </section>

                <fieldset class="option-group" @error('type') aria-describedby="checkout-type-error" @enderror>
                    <legend>Cara menerima pesanan</legend>
                    <label class="choice">
                        <input type="radio" name="type" value="pickup" @checked(old('type') === 'pickup') required>
                        <span>Ambil sendiri</span>
                    </label>
                    <label class="choice">
                        <input type="radio" name="type" value="dine_in" @checked(old('type') === 'dine_in') required>
                        <span>Makan di tempat</span>
                    </label>
                    <label class="choice">
                        <input type="radio" name="type" value="delivery" @checked(old('type') === 'delivery') required>
                        <span>Antar ke alamatku</span>
                        <span class="choice__price">+<x-price :amount="$deliveryFee" /></span>
                    </label>
                    <x-field-error name="type" id="checkout-type-error" />
                </fieldset>

                <div class="form-field" data-delivery-address @if (old('type') !== 'delivery') hidden @endif>
                    <label for="checkout-address">Alamat pengantaran</label>
                    <textarea class="field" id="checkout-address" name="address" rows="3" maxlength="500" autocomplete="street-address"
                        @if (old('type') === 'delivery') required @endif
                        @error('address') aria-invalid="true" aria-describedby="checkout-address-error" @enderror>{{ is_string(old('address')) ? old('address') : '' }}</textarea>
                    <x-field-error name="address" id="checkout-address-error" />
                </div>

                <div>
                    <p><strong>Bayar di tempat</strong></p>
                    <p class="section-caption">Pembayaran tunai dilakukan saat pengambilan, makan di tempat, atau saat pesanan tiba di alamatmu.</p>
                </div>

            </form>

            <aside class="panel order-summary" aria-labelledby="checkout-summary">
                <h2 id="checkout-summary">Ringkasan pesanan</h2>

                <ul class="order-lines">
                    @foreach ($lines as $line)
                        <x-order-line :name="$line['menu']->name" :quantity="$line['qty']" :amount="$line['subtotal']"
                            :choices="$line['choices']->pluck('name')->all()" :note="$line['note']" />
                    @endforeach
                </ul>

                <x-order-totals :subtotal="$subtotal" :discount="$discount" :reward="$rewardAmount" :fee="$deliveryFee" :delivery-discount="$deliveryDiscount" label="Total pembayaran" />
                <x-button type="submit" form="checkout-form">Buat pesanan</x-button>
            </aside>
        </div>
    </div>
</x-layout>