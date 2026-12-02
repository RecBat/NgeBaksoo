@props(['amount'])

<span {{ $attributes->class('price') }}>Rp{{ number_format($amount, 0, ',', '.') }}</span>
