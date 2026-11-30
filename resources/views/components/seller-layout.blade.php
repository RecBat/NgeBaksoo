@props(['title', 'inlineErrors' => []])

<x-layout :title="$title" :home="route('admin.dashboard')" :inline-errors="$inlineErrors">
    <x-slot:navigation>
        <nav class="site-nav seller-nav" aria-label="Navigasi penjual">
            <a class="text-link" href="{{ route('admin.dashboard') }}">Panel penjual</a>
            @auth('web')
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <x-button variant="secondary" type="submit">Keluar</x-button>
                </form>
            @endauth
        </nav>
    </x-slot:navigation>

    {{ $slot }}
</x-layout>
