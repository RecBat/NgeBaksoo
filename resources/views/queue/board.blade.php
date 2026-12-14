<x-layout title="Layar antrian" :show-status="false">
    <x-slot:navigation>
        <nav class="site-nav" aria-label="Navigasi utama">
            <a class="site-nav__menu" href="{{ route('menu') }}">Menu</a>
            <a class="site-nav__link" href="{{ route('queue.board') }}" aria-current="page">Antrian</a>
        </nav>
    </x-slot:navigation>

    @include('queue.content')
</x-layout>