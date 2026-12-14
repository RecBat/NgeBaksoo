@php
    $reviewItems = $order->status === 'done'
        ? $order->details->filter(fn ($item) => $item->menu !== null)->unique('menu_id')
        : collect();
    $reviewsByMenu = $order->reviews->keyBy('menu_id');
    $reviewableItems = $reviewItems->whereNotIn('menu_id', $reviewedMenuIds);
    $submittedMenuId = old('menu_id');
    $activeReviewId = $errors->any() && is_scalar($submittedMenuId) && ctype_digit((string) $submittedMenuId)
        && $reviewableItems->contains('menu_id', (int) $submittedMenuId)
        ? (int) $submittedMenuId
        : null;
@endphp

<x-layout title="Status pesanan" :cart-count="$cartCount"
    :inline-errors="$activeReviewId !== null ? ['menu_id', 'rating', 'comment'] : []">
    <div class="order-page">
        <header class="order-page__heading">
            <p class="section-caption">Pesanan {{ $order->order_code }}</p>
            <h1>Status pesanan</h1>
            <p class="section-caption">
                {{ \App\Models\Order::TYPE_LABELS[$order->type] ?? 'Jenis pesanan belum tersedia' }}
                · <x-order-time :value="$order->created_at" />
            </p>
            @if ($order->type === 'delivery' && $order->address)
                <p class="section-caption"><strong>Diantar ke</strong> {{ $order->address }}</p>
            @endif
            <p class="section-caption">Simpan halaman ini untuk melihat perkembangan pesananmu.</p>
        </header>

        @if ($queue)
            <x-queue-card :queue="$queue" :status="$order->status" :url="route('order.status', $order, false)" />
        @endif

        <div class="cart-layout">
            <section class="panel order-summary" aria-labelledby="order-status-title">
                <h2 id="order-status-title">{{ $statuses[$order->status] ?? 'Status belum tersedia' }}</h2>
                <x-order-progress :statuses="$statuses" :current="$order->status" />
                @if ($order->payment?->status === 'paid')
                    <p class="section-caption">Pembayaran diterima.</p>
                @elseif ($order->payment?->status === 'pending')
                    <p class="section-caption">Menunggu pembayaran{{ $order->payment->method === 'cash' ? ' di tempat' : '' }}.</p>
                @endif
                @if ($order->status !== 'cancelled')
                    <div class="order-stamps">
                        <h3>Kartu stempel</h3>
                        <x-stamp-card :stamps="$stamps" :target="$targetStamps" />
                        <p class="section-caption">
                            @if ($order->status === 'done')
                                Pesanan ini sudah menambah 1 stempel. Stempelmu sekarang {{ $stamps }} dari {{ $targetStamps }}.
                            @else
                                Selesaikan pesanan ini untuk mendapat 1 stempel. Stempelmu saat ini {{ $stamps }} dari {{ $targetStamps }}.
                            @endif
                            @if ($stamps >= $targetStamps)
                                Hadiah siap dipakai di pesanan berikutnya.
                            @endif
                        </p>
                        @if ($order->used_reward)
                            <p class="section-caption">Pesanan ini memakai hadiah stempel.</p>
                        @endif
                    </div>
                @endif
                @if ($reviewableItems->isNotEmpty())
                    <x-button href="#ulasan-pesanan">Beri ulasan</x-button>
                @endif
            </section>

            <section class="panel order-summary" aria-labelledby="placed-order-summary">
                <h2 id="placed-order-summary">Ringkasan pesanan</h2>
                <ul class="order-lines">
                    @foreach ($order->details as $detail)
                        <x-order-line :name="$detail->menu?->name ?? 'Menu'" :quantity="$detail->qty"
                            :amount="$detail->price * $detail->qty" :choices="$detail->orderCustomizations->pluck('name')->all()" />
                    @endforeach
                </ul>

                @if ($order->type === 'delivery')
                    <p class="section-caption">Total sudah termasuk ongkos kirim.</p>
                @endif

                <p class="order-paid-total"><strong>Total pesanan</strong> <x-price :amount="$order->total" /></p>
                <x-button variant="secondary" :href="route('menu').'#daftar-menu'">Kembali ke menu</x-button>
            </section>
        </div>

        @if ($reviewItems->isNotEmpty())
            @include('order.reviews')
        @endif
    </div>
</x-layout>