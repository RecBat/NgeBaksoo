<x-layout :title="$menu->name" :cart-count="$cartCount" :inline-errors="['choices', 'note', 'qty']">
    <div class="item-page">
        <a class="text-link" href="{{ route('menu', $filters) }}#menu-{{ $menu->id }}">← Kembali ke menu</a>

        @include('menu.item-content', ['heading' => 'h1'])
    </div>
</x-layout>
