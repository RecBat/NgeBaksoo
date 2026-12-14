<x-layout title="Layar antrian" :show-status="false">
    <x-slot:navigation>
        <nav class="site-nav" aria-label="Navigasi utama">
            <a class="site-nav__menu" href="{{ route('menu') }}">Menu</a>
            <a class="site-nav__link" href="{{ route('queue.board') }}" aria-current="page">Antrian</a>
        </nav>
    </x-slot:navigation>

    <div class="queue-board" data-queue-board data-url="{{ route('queue.board.data', [], false) }}">
        <header class="order-page__heading">
            <p class="section-caption">Diperbarui otomatis</p>
            <h1>Antrian pesanan</h1>
        </header>

        <div class="queue-board__grid">
            @foreach ($board as $column)
                <section class="panel queue-board__column queue-board__column--{{ $column['type'] }}"
                    data-board-column="{{ $column['type'] }}" aria-labelledby="board-title-{{ $column['type'] }}">
                    <h2 id="board-title-{{ $column['type'] }}">
                        <span class="queue-board__prefix" aria-hidden="true">{{ $column['prefix'] }}</span>
                        {{ $column['title'] }}
                    </h2>

                    <h3>Sedang dibuat</h3>
                    <ul class="queue-board__numbers" data-board-list="processing">
                        @forelse ($column['processing'] as $label)
                            <li>{{ $label }}</li>
                        @empty
                            <li class="queue-board__empty">Belum ada</li>
                        @endforelse
                    </ul>

                    <h3 data-board-ready-title>{{ $column['ready_label'] }}</h3>
                    <ul class="queue-board__numbers queue-board__numbers--ready" data-board-list="ready">
                        @forelse ($column['ready'] as $label)
                            <li>{{ $label }}</li>
                        @empty
                            <li class="queue-board__empty">Belum ada</li>
                        @endforelse
                    </ul>

                    <p class="section-caption">
                        Menunggu giliran: <strong data-board-waiting>{{ $column['waiting'] }}</strong>
                    </p>
                </section>
            @endforeach
        </div>
    </div>
</x-layout>
