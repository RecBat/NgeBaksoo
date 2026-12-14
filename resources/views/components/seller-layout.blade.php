@props(['title', 'inlineErrors' => []])

<x-layout :title="$title" :home="route('admin.dashboard')" :inline-errors="$inlineErrors">
    <x-slot:navigation>
        <nav class="site-nav seller-nav" aria-label="Navigasi penjual">
            <a class="text-link" href="{{ route('admin.dashboard') }}">Panel penjual</a>
            <a class="text-link" href="{{ route('queue.board') }}" target="_blank" rel="noopener">Layar antrian</a>
            @auth('web')
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <x-button variant="secondary" type="submit">Keluar</x-button>
                </form>
            @endauth
        </nav>
    </x-slot:navigation>

    {{ $slot }}
</x-layout>
