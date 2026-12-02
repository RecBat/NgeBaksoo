<x-layout title="Menu" :cart-count="$cartCount" :show-status="! $menus->contains('id', session('added_menu_id'))">
    <section class="menu-hero" aria-labelledby="menu-hero-title">
        <div class="menu-hero__copy">
            <h1 id="menu-hero-title">Bakso hangat,<br>sesuai seleramu.</h1>
            <p>Pilih bakso, atur level pedas, dan tambah topping favoritmu.</p>
            <x-button href="#daftar-menu">Jelajahi menu <span aria-hidden="true">↓</span></x-button>
        </div>
        <div class="menu-hero__media">
            <img class="menu-hero__image" src="{{ asset('assets/bakso-hero.webp') }}" alt="" fetchpriority="high">
        </div>
    </section>

    <section id="daftar-menu" class="menu-section" aria-labelledby="menu-title">
        <div class="section-header">
            <div>
                <h2 id="menu-title">Menu NgeBaksoo</h2>
                <p class="section-caption">{{ $menus->count() }} pilihan menu</p>
            </div>

            <form method="get" action="{{ route('menu') }}#daftar-menu" class="search-form" role="search">
                @if ($categoryId !== null)
                    <input type="hidden" name="category" value="{{ $categoryId }}">
                @endif
                <label class="sr-only" for="menu-search">Cari menu</label>
                <input class="field" id="menu-search" name="q" type="search" value="{{ $search }}" placeholder="Cari menu">
                <x-button type="submit" variant="secondary">Cari</x-button>
            </form>
        </div>

        <nav class="filter-nav" aria-label="Kategori menu">
            <a href="{{ route('menu', ['q' => $search === '' ? null : $search]) }}#daftar-menu"
                @if ($categoryId === null) aria-current="true" @endif>Semua</a>
            @foreach ($categories as $category)
                <a href="{{ route('menu', ['category' => $category->id, 'q' => $search === '' ? null : $search]) }}#daftar-menu"
                    @if ($categoryId === $category->id) aria-current="true" @endif>{{ $category->name }}</a>
            @endforeach
        </nav>

        @if ($search !== '')
            <div class="search-context">
                <p>Pencarian <strong>{{ $search }}</strong></p>
                <a class="text-link" href="{{ route('menu', ['category' => $categoryId]) }}#daftar-menu">Hapus pencarian</a>
            </div>
        @endif

        @if ($menus->isEmpty())
            <x-empty-state title="Menu tidak ditemukan">
                <p>Coba kata kunci atau kategori yang lain.</p>
                <x-button variant="secondary" :href="route('menu').'#daftar-menu'">Lihat semua menu</x-button>
            </x-empty-state>
        @else
            <div class="menu-grid">
                @foreach ($menus as $menu)
                    <x-menu-card :menu="$menu" :in-cart="$cartCounts->get($menu->id, 0)" :filters="$filters" />
                @endforeach
            </div>
        @endif
    </section>

    <x-dialog label="Tambah pesanan" data-item-dialog />
    <x-item-added-notice class="menu-add-feedback" data-item-feedback dismissible hidden />
</x-layout>
