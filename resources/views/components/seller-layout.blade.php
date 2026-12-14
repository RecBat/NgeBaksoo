@props(['title', 'inlineErrors' => []])

<x-layout :title="$title" :home="route('admin.dashboard')" :inline-errors="$inlineErrors">
    <x-slot:navigation>
        <nav class="site-nav seller-nav" aria-label="Navigasi penjual">
            <a class="text-link" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Panel penjual</a>
            <a class="text-link" href="{{ route('admin.menus.index') }}" @if (request()->routeIs('admin.menus.*')) aria-current="page" @endif>Daftar menu</a>
            <a class="text-link" href="{{ route('admin.queue') }}" @if (request()->routeIs('admin.queue')) aria-current="page" @endif>Layar antrian</a>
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
