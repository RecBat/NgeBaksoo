@php
    $statusLabels = ['new' => 'Baru', 'processing' => 'Diproses', 'ready' => 'Siap', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $actionLabels = ['processing' => 'Proses', 'ready' => 'Tandai siap', 'done' => 'Selesaikan', 'cancelled' => 'Batalkan'];
    $types = \App\Models\Order::TYPE_LABELS;
@endphp

<x-seller-layout title="Pesanan">
    <header class="seller-heading">
        <div>
            <p class="section-caption">Kelola antrean</p>
            <h1>Pesanan</h1>
        </div>
    </header>

    <nav class="filter-nav" aria-label="Filter status">
        <a href="{{ route('admin.orders.index', array_filter(['type' => $type])) }}" @if (! $status) aria-current="page" @endif>Semua status</a>
        @foreach ($statuses as $key)
            <a href="{{ route('admin.orders.index', array_filter(['status' => $key, 'type' => $type])) }}" @if ($status === $key) aria-current="page" @endif>{{ $statusLabels[$key] }}</a>
        @endforeach
    </nav>

    <nav class="filter-nav" aria-label="Filter jenis pesanan">
        <a href="{{ route('admin.orders.index', array_filter(['status' => $status])) }}" @if (! $type) aria-current="page" @endif>Semua jenis</a>
        @foreach ($types as $key => $label)
            <a href="{{ route('admin.orders.index', array_filter(['status' => $status, 'type' => $key])) }}" @if ($type === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if (isset($types[$type]))
        <p class="section-caption">Menampilkan antrean {{ strtolower($types[$type]) }} hari ini, urut nomor antrean.</p>
    @endif

    @if ($orders->isEmpty())
        <x-empty-state title="Tidak ada pesanan">
            <p>Belum ada pesanan yang cocok dengan filter ini.</p>
            <x-button variant="secondary" :href="route('admin.orders.index')">Reset filter</x-button>
        </x-empty-state>
    @else
        <ul class="seller-queue">
            @foreach ($orders as $order)
                <li class="panel seller-queue__item">
                    <div>
                        <p class="seller-queue__code">
                            <strong>{{ $order->queue_label ?? $order->order_code }}</strong>
                        </p>
                        <p class="section-caption">{{ $order->order_code }} · {{ $order->cust_name }} · {{ $order->cust_phone }}</p>
                        <p class="section-caption">
                            {{ $types[$order->type] ?? $order->type }} · {{ $order->salesChannel?->name }} · <x-order-time :value="$order->created_at" />
                        </p>
                        @if ($order->type === 'delivery')
                            <p class="section-caption"><strong>Alamat</strong> {{ $order->address }}</p>
                        @endif
                        <div class="seller-cash-form">
                            <x-order-status :status="$order->status" />
                            <x-order-payment-status :payment="$order->payment" />
                        </div>
                    </div>

                    <ul class="order-lines">
                        @foreach ($order->details as $detail)
                            <x-order-line :name="$detail->menu?->name ?? 'Menu dihapus'" :quantity="$detail->qty"
                                :amount="$detail->price * $detail->qty"
                                :choices="$detail->orderCustomizations->pluck('name')->all()" :note="$detail->note" />
                        @endforeach
                    </ul>

                    <x-price class="seller-queue__total" :amount="$order->total" />

                    <div class="seller-statuses">
                        @forelse ($transitions[$order->status] ?? [] as $next)
                            <form method="post" action="{{ route('admin.orders.status', $order) }}"
                                @if ($next === 'cancelled') onsubmit="return confirm(@js('Batalkan pesanan '.$order->order_code.'? Stok akan dikembalikan.'))" @endif>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $next }}">
                                <x-button type="submit" :variant="$next === 'cancelled' ? 'quiet' : 'primary'">{{ $actionLabels[$next] }}</x-button>
                            </form>
                        @empty
                            <span class="section-caption">Tidak ada aksi</span>
                        @endforelse
                    </div>
                </li>
            @endforeach
        </ul>

        <x-seller-pagination :paginator="$orders" />
    @endif
</x-seller-layout>