@props(['name', 'quantity', 'amount', 'choices' => [], 'note' => null])

<li class="order-line">
    <div>
        <p><strong>{{ $quantity }} × {{ $name }}</strong></p>
        @if (count($choices))
            <p class="section-caption">{{ implode(' · ', (array) $choices) }}</p>
        @endif
        @if ($note)
            <p class="section-caption"><strong>Catatan</strong> {{ $note }}</p>
        @endif
    </div>

    <x-price :amount="$amount" />
</li>
