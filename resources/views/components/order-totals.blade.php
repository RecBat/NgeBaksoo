@props(['subtotal', 'discount' => 0, 'label' => 'Total', 'reward' => null])

<dl class="order-totals">
    <div>
        <dt>Subtotal</dt>
        <dd><x-price :amount="$subtotal" /></dd>
    </div>
    @if ($discount > 0)
        <div>
            <dt>Diskon</dt>
            <dd>−<x-price :amount="$discount" /></dd>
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
        <dd><x-price :amount="$subtotal - $discount" data-order-total :data-base="$subtotal - $discount" :data-reward="$reward ?? 0" /></dd>
    </div>
</dl>