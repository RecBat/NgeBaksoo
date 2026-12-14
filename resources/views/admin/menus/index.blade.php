<x-seller-layout title="Kelola menu">
    <header class="seller-heading">
        <div>
            <p class="section-caption">Katalog</p>
            <h1>Menu</h1>
        </div>
        <x-button :href="route('admin.menus.create')">Tambah menu +</x-button>
    </header>

    <form class="search-form seller-search" method="get" action="{{ route('admin.menus.index') }}" role="search">
        <label class="sr-only" for="menu-search">Cari menu</label>
        <input class="field" id="menu-search" name="q" type="search" placeholder="Cari nama menu" value="{{ $search }}">
        @if ($categoryId)
            <input type="hidden" name="category" value="{{ $categoryId }}">
        @endif
        <x-button type="submit" variant="secondary">Cari</x-button>
    </form>

    <nav class="filter-nav" aria-label="Filter kategori">
        <a href="{{ route('admin.menus.index', array_filter(['q' => $search])) }}" @if (! $categoryId) aria-current="page" @endif>Semua</a>
        @foreach ($categories as $category)
            <a href="{{ route('admin.menus.index', array_filter(['q' => $search, 'category' => $category->id])) }}"
                @if ((int) $categoryId === $category->id) aria-current="page" @endif>{{ $category->name }}</a>
        @endforeach
    </nav>

    @if ($menus->isEmpty())
        <x-empty-state title="Menu tidak ditemukan">
            <p>Coba kata kunci atau kategori lain.</p>
            <x-button variant="secondary" :href="route('admin.menus.index')">Reset filter</x-button>
        </x-empty-state>
    @else
        <div class="panel seller-table-wrap">
            <table class="seller-table">
                <thead>
                    <tr>
                        <th scope="col">Menu</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Stok</th>
                        <th scope="col"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($menus as $menu)
                        <tr>
                            <th scope="row">
                                {{ $menu->name }}
                                @if ($menu->stock <= 0)
                                    <x-status-badge>Habis</x-status-badge>
                                @elseif ($menu->stock <= 5)
                                    <x-status-badge variant="warning">Stok tipis</x-status-badge>
                                @endif
                            </th>
                            <td>{{ $menu->category?->name }}</td>
                            <td><x-price :amount="$menu->price" /></td>
                            <td>
                                <form class="seller-stock-form" method="post" action="{{ route('admin.menus.stock', $menu) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label class="sr-only" for="stock-{{ $menu->id }}">Stok {{ $menu->name }}</label>
                                    <input class="field" id="stock-{{ $menu->id }}" name="stock" type="number" min="0" step="1" inputmode="numeric" value="{{ $menu->stock }}" required>
                                    <x-button type="submit" variant="secondary">Simpan</x-button>
                                </form>
                            </td>
                            <td class="seller-row-actions">
                                <a class="text-link" href="{{ route('admin.menus.edit', $menu) }}">Ubah</a>
                                <form method="post" action="{{ route('admin.menus.destroy', $menu) }}"
                                    onsubmit="return confirm(@js('Hapus '.$menu->name.'?'))">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="quiet">Hapus</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-seller-pagination :paginator="$menus" />
    @endif
</x-seller-layout>