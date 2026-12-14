@props(['subtotal', 'discount' => 0, 'label' => 'Total', 'reward' => null, 'fee' => null, 'deliveryDiscount' => null])

<dl class="order-totals">
    <div>
        <dt>Subtotal</dt>
        <dd><x-price :amount="$subtotal" /></dd>
    </div>
    @if ($fee !== null)
        <div data-fee-row hidden>
            <dt>Ongkos kirim</dt>
            <dd><x-price :amount="$fee" /></dd>
        </div>
    @endif
    @if ($discount > 0 || $deliveryDiscount > 0)
        <div data-discount-row @if ($discount <= 0) hidden @endif>
            <dt>Diskon</dt>
            <dd>−<x-price :amount="$discount" data-discount-value /></dd>
        </div>
    @endif
    @if ($reward !== null)
        <div data-reward-row hidden>
            <dt>Hadiah stempel</dt>
            <dd>−<x-price :amount="$reward" /></dd>
        </div>
    @endif
    <div class="order-totals__total">
        <dt>{{ $label }}</dt>
        <dd><x-price :amount="$subtotal - $discount" data-order-total
            :data-subtotal="$subtotal" :data-discount="$discount" :data-delivery-discount="$deliveryDiscount ?? $discount"
            :data-fee="$fee ?? 0" :data-reward="$reward ?? 0" /></dd>
    </div>
</dl>