@props(['queue', 'status' => null, 'url' => null])

@php
    $messages = [
        'ready' => match ($queue['type']) {
            'pickup' => 'Pesananmu sudah siap. Silakan ambil di kasir dan tunjukkan nomor ini.',
            'delivery' => 'Pesananmu sudah siap dan akan segera diantar.',
            default => 'Pesananmu sudah siap disajikan.',
        },
        'done' => 'Pesanan selesai. Terima kasih!',
        'cancelled' => 'Pesanan dibatalkan, nomor antrian ini tidak berlaku lagi.',
    ];
@endphp

<section class="panel queue-card queue-card--{{ $queue['type'] }}" aria-labelledby="queue-card-title"
    data-queue data-url="{{ $url }}" data-status="{{ $status }}">
    <p id="queue-card-title" class="section-caption">Nomor antrian {{ strtolower($queue['type_label']) }}</p>
    <p class="queue-card__number">
        <span class="sr-only">Nomor antrianmu </span>{{ $queue['label'] }}
    </p>

    @if ($queue['state'] === 'waiting')
        <p class="queue-card__meta" aria-live="polite">
            Antrian di depanmu <strong data-queue-ahead>{{ $queue['ahead'] }}</strong>
            · Estimasi <strong data-queue-eta>{{ $queue['eta_minutes'] }}</strong> menit
        </p>
        <p class="queue-card__meta">
            Sedang dibuat <strong data-queue-now>{{ $queue['now_serving'] ?? '-' }}</strong>
        </p>
    @else
        <p class="queue-card__meta queue-card__meta--{{ $queue['state'] }}">
            {{ $messages[$queue['state']] ?? '' }}
        </p>
    @endif

    @if (in_array($queue['state'], ['waiting', 'ready'], true))
        <p class="queue-card__meta"><a class="text-link" href="{{ route('queue.board') }}">Lihat layar antrian</a></p>
    @endif
</section>
