@php
    $next = \App\Models\Order::NEXT_STATUS[$order->status] ?? null;
    $actions = ['processing' => 'Mulai siapkan', 'ready' => 'Tandai siap', 'done' => 'Selesaikan pesanan'];
    $payment = $order->payment;
@endphp

<x-seller-layout :title="'Pesanan '.$order->order_code">
    <header class="order-page__heading">
        <a class="text-link" href="{{ route('admin.dashboard') }}">← Kembali ke antrean</a>
        <h1>{{ $order->order_code }}</h1>
        <p class="section-caption">
            {{ \App\Models\Order::TYPE_LABELS[$order->type] ?? 'Jenis belum tersedia' }}
            · <x-order-time :value="$order->created_at" />
        </p>
    </header>

    <div class="cart-layout">
        <section class="panel order-summary" aria-labelledby="seller-order-items">
            <h2 id="seller-order-items">Isi pesanan</h2>
            <p class="section-caption">Atas nama <strong>{{ $order->cust_name }}</strong></p>
            <ul class="order-lines">
                @foreach ($order->details as $detail)
                    <x-order-line :name="$detail->menu?->name ?? 'Menu'" :quantity="$detail->qty"
                        :amount="$detail->price * $detail->qty" :choices="$detail->orderCustomizations->pluck('name')->all()"
                        :note="$detail->note" />
                @endforeach
            </ul>
            <p class="order-paid-total"><strong>Total pesanan</strong> <x-price :amount="$order->total" /></p>

        </section>

        <div class="seller-order-actions">
            <section class="panel order-summary" aria-labelledby="seller-fulfillment">
                <div>
                    <h2 id="seller-fulfillment">Status pesanan</h2>
                </div>
                @if ($next)
                    @can('advance', $order)
                        <form method="post" action="{{ route('admin.orders.advance', ['order' => $order->id]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $next }}">
                            <x-button type="submit">{{ $actions[$next] }}</x-button>
                        </form>
                    @endcan
                @endif
                <x-order-progress :statuses="\App\Models\Order::STATUS_LABELS" :current="$order->status" />
            </section>

            <section class="panel order-summary" aria-labelledby="seller-payment">
                <h2 id="seller-payment">Pembayaran</h2>
                <div><x-order-payment-status :payment="$payment" /></div>
                @if ($payment?->method === 'cash' && $payment->status === 'pending')
                    @can('confirmCash', $order)
                        <details class="form-disclosure">
                            <summary>Konfirmasi uang diterima</summary>
                            <p class="section-caption">Catat setelah menerima <x-price :amount="$order->total" /> secara tunai.</p>
                            <form class="seller-cash-form" method="post" action="{{ route('admin.orders.confirm-cash', ['order' => $order->id]) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary">Catat pembayaran tunai</x-button>
                            </form>
                        </details>
                    @endcan
                @endif
            </section>
        </div>

        <section class="panel order-summary" aria-labelledby="seller-order-history">
            <h2 id="seller-order-history">Riwayat perubahan</h2>
            @forelse ($order->events as $event)
                <div class="seller-event">
                    <p><strong>{{ $event->kind === 'payment'
                        ? 'Pembayaran tunai dicatat'
                        : (\App\Models\Order::STATUS_LABELS[$event->to_state] ?? 'Status diperbarui') }}</strong></p>
                    <p class="section-caption">{{ $event->admin->name }} · <x-order-time :value="$event->created_at" /></p>
                </div>
            @empty
                <p class="section-caption">Belum ada perubahan dari penjual.</p>
            @endforelse
        </section>
    </div>
</x-seller-layout>
