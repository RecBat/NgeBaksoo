<header class="item-page__heading">
    <p class="section-caption">{{ $menu->category->name }}</p>
    <{{ $heading }} id="item-title" tabindex="-1">{{ $menu->name }}</{{ $heading }}>
    @if ($menu->description)
        <p>{{ $menu->description }}</p>
    @endif
</header>

@if ($available > 0)
    <x-item-customizer :menu="$menu" :available="$available" :filters="$filters" />
@else
    <x-empty-state :title="$menu->stock > 0 ? 'Stok tersedia sudah di keranjang' : 'Menu ini sedang habis'">
        <x-button variant="secondary" :href="route('cart.show')">Lihat Keranjang</x-button>
    </x-empty-state>
@endif
