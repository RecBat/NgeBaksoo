@php
    $ranges = ['today' => 'Hari ini', '7d' => '7 hari', '30d' => '30 hari'];
    $average = $orderCount > 0 ? intdiv($revenue, $orderCount) : 0;
    $statusLabels = ['new' => 'Baru', 'processing' => 'Diproses', 'ready' => 'Siap', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];
@endphp

<x-seller-layout title="Dasbor penjual">
    <header class="seller-heading">
        <div>
            <p class="section-caption">Ringkasan penjualan</p>
            <h1>Dasbor</h1>
        </div>
        <x-button :href="route('admin.orders.index')">Lihat pesanan</x-button>
    </header>

    <nav class="filter-nav" aria-label="Rentang waktu">
        @foreach ($ranges as $key => $label)
            <a href="{{ route('admin.dashboard', ['range' => $key]) }}" @if ($range === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <section class="seller-stats" aria-label="Ringkasan">
        <div class="panel seller-stat">
            <p class="section-caption">Pendapatan</p>
            <p class="seller-stat__value"><x-price :amount="$revenue" /></p>
        </div>
        <div class="panel seller-stat">
            <p class="section-caption">Jumlah pesanan</p>
            <p class="seller-stat__value">{{ $orderCount }}</p>
        </div>
        <div class="panel seller-stat">
            <p class="section-caption">Rata-rata per pesanan</p>
            <p class="seller-stat__value"><x-price :amount="$average" /></p>
        </div>
    </section>

    <div class="seller-grid">
        <section class="panel seller-card" aria-labelledby="by-channel">
            <h2 id="by-channel">Per kanal penjualan</h2>
            <div class="seller-table-wrap">
                <table class="seller-table">
                    <thead><tr><th scope="col">Kanal</th><th scope="col">Pesanan</th><th scope="col">Pendapatan</th></tr></thead>
                    <tbody>
                        @foreach ($byChannel as $channel)
                            <tr>
                                <th scope="row">{{ $channel->name }}</th>
                                <td>{{ $channel->orders_count }}</td>
                                <td><x-price :amount="$channel->revenue" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel seller-card" aria-labelledby="by-status">
            <h2 id="by-status">Status pesanan</h2>
            <ul class="seller-plain-list">
                @foreach ($statusLabels as $key => $label)
                    <li><x-order-status :status="$key" /> <strong>{{ $statusCounts[$key] ?? 0 }}</strong></li>
                @endforeach
            </ul>
        </section>

        <section class="panel seller-card" aria-labelledby="top-menus">
            <h2 id="top-menus">Menu terlaris</h2>
            @forelse ($topMenus as $row)
                @if ($loop->first)<ol class="seller-plain-list">@endif
                <li>{{ $row->menu?->name ?? 'Menu dihapus' }} <strong>{{ $row->total_qty }}×</strong></li>
                @if ($loop->last)</ol>@endif
            @empty
                <p class="section-caption">Belum ada penjualan pada rentang ini.</p>
            @endforelse
        </section>

        <section class="panel seller-card" aria-labelledby="menu-stock">
            <h2 id="menu-stock">Stok produk</h2>
            @forelse ($stockMenus as $menu)
                @if ($loop->first)<ul class="seller-plain-list seller-stock-list" tabindex="0">@endif
                <li>
                    <a class="text-link" href="{{ route('admin.menus.edit', $menu) }}">{{ $menu->name }}</a>
                    @if ($menu->stock <= 0)
                        <x-status-badge>Habis</x-status-badge>
                    @elseif ($menu->stock <= $lowStockLimit)
                        <x-status-badge variant="warning">Sisa {{ $menu->stock }}</x-status-badge>
                    @else
                        <strong>{{ $menu->stock }}</strong>
                    @endif
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <p class="section-caption">Belum ada produk.</p>
            @endforelse
        </section>
    </div>

    <section class="seller-card-wide" aria-labelledby="recent-orders">
        <h2 id="recent-orders">Pesanan terbaru</h2>
        @if ($recentOrders->isEmpty())
            <x-empty-state title="Belum ada pesanan">
                <p>Pesanan baru akan muncul di sini.</p>
            </x-empty-state>
        @else
            <ul class="seller-queue">
                @foreach ($recentOrders as $order)
                    <li class="panel seller-queue__item">
                        <div>
                            <p class="seller-queue__code"><strong>{{ $order->queue_label ?? $order->order_code }}</strong></p>
                            @if ($order->queue_label)
                                <p class="section-caption">{{ $order->order_code }}</p>
                            @endif
                            <p class="section-caption">{{ $order->cust_name }} · <x-order-time :value="$order->created_at" /></p>
                        </div>
                        <div>
                            <p>{{ \App\Models\Order::TYPE_LABELS[$order->type] ?? $order->type }} · {{ $order->salesChannel?->name }}</p>
                            <x-order-payment-status :payment="$order->payment" />
                        </div>
                        <x-price class="seller-queue__total" :amount="$order->total" />
                        <div class="seller-statuses"><x-order-status :status="$order->status" /></div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-seller-layout>