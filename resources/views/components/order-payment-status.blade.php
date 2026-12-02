@props(['payment'])

@switch($payment?->status)
    @case('paid')
        <x-status-badge variant="success">Sudah dibayar</x-status-badge>
        @break
    @case('pending')
        <x-status-badge variant="warning">Belum dibayar{{ $payment->method === 'cash' ? ' · Tunai' : '' }}</x-status-badge>
        @break
    @default
        <x-status-badge>Status pembayaran belum tersedia</x-status-badge>
@endswitch
