@props(['menu', 'inCart' => 0, 'filters' => []])

@php($available = max(0, $menu->stock - $inCart))

<article class="panel menu-card {{ $menu->stock <= 0 ? 'menu-card--soldout' : '' }}" id="menu-{{ $menu->id }}" tabindex="-1" aria-labelledby="menu-name-{{ $menu->id }}">
    @if ((int) session('added_menu_id') === $menu->id)
        <x-item-added-notice class="menu-card__notice" :message="session('status')" />
    @endif
        
    @if ($menu->image)
        <img class="menu-card__image" src="{{ asset('storage/'.$menu->image) }}"
            alt="Foto {{ $menu->name }}" loading="lazy" width="320" height="240">
    @endif

    <div class="menu-card__body">
        <div class="menu-card__meta">
            <span>{{ $menu->category->name }}</span>
            @if ($menu->stock <= 0)
                <x-status-badge>Habis</x-status-badge>
            @elseif ($menu->stock <= 5)
                <x-status-badge variant="warning">Sisa {{ $menu->stock }}</x-status-badge>
            @else
                <span class="menu-card__stock">Stok {{ $menu->stock }}</span>
            @endif
        </div>

        <h3 id="menu-name-{{ $menu->id }}">{{ $menu->name }}</h3>
        @if ($menu->description)
            <p>{{ $menu->description }}</p>
        @endif
        <x-price :amount="$menu->price" class="menu-card__price" />
    </div>

    @if ($available > 0)
        <div class="menu-card__actions" data-item-action>
            <x-button :href="route('menu.show', ['menu' => $menu, ...$filters])"
                :aria-label="'Tambah pesanan untuk '.$menu->name" data-open-item>
                Tambah pesanan <span aria-hidden="true">+</span>
            </x-button>
        </div>
    @endif
    @if ($menu->stock > 0)
        <p class="menu-card__unavailable" data-item-unavailable @if ($available > 0) hidden @endif>
            Stok yang tersedia sudah di keranjang.
        </p>
    @endif
</article>
