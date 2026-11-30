<x-seller-layout title="Antrean pesanan">
    <header class="seller-heading order-page__heading">
        <div>
            <h1>Antrean pesanan</h1>
            <p class="section-caption">Kelola persiapan dan lihat pembayaran pesanan.</p>
        </div>
        <x-button variant="secondary" :href="route('admin.dashboard', ['filter' => $filter, 'page' => $orders->currentPage()])">
            Muat ulang
        </x-button>
    </header>

    <nav class="filter-nav" aria-label="Filter pesanan">
        @foreach ($filters as $key => $label)
            <a href="{{ route('admin.dashboard', ['filter' => $key]) }}"
                @if ($filter === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <x-empty-state title="Belum ada pesanan di sini">
            <p>Pesanan yang cocok akan muncul di antrean ini.</p>
        </x-empty-state>
    @else
        <ul class="seller-queue" aria-label="Pesanan">
            @foreach ($orders as $order)
                <li class="panel seller-queue__item">
                    <div>
                        <h2 class="seller-queue__code">{{ $order->order_code }}</h2>
                        <p class="section-caption">
                            {{ \App\Models\Order::TYPE_LABELS[$order->type] ?? 'Jenis belum tersedia' }}
                            · {{ $order->details_count }} baris menu
                            · <x-order-time :value="$order->created_at" />
                        </p>
                    </div>
                    <div class="seller-statuses">
                        <x-status-badge :variant="$order->status === 'ready' ? 'success' : ($order->status === 'new' ? 'warning' : 'neutral')">
                            {{ \App\Models\Order::STATUS_LABELS[$order->status] ?? 'Status belum tersedia' }}
                        </x-status-badge>
                        <x-order-payment-status :payment="$order->payment" />
                    </div>
                    <x-price :amount="$order->total" class="seller-queue__total" />
                    <x-button variant="secondary" :href="route('admin.orders.show', ['order' => $order->id])"
                        :aria-label="'Lihat pesanan '.$order->order_code">Lihat pesanan</x-button>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($orders->previousPageUrl() || $orders->nextPageUrl())
        <nav class="seller-pagination" aria-label="Halaman pesanan">
            @if ($orders->previousPageUrl())
                <x-button variant="secondary" :href="$orders->previousPageUrl()">← Sebelumnya</x-button>
            @endif
            @if ($orders->nextPageUrl())
                <x-button variant="secondary" :href="$orders->nextPageUrl()">Berikutnya →</x-button>
            @endif
        </nav>
    @endif
</x-seller-layout>
