@php
    $editing = $menu->exists;
    $field = fn (string $name, $default = '') => old($name, $editing ? $menu->{$name} : $default);
    $selectedCategory = (string) $field('category_id');
@endphp

<x-seller-layout :title="$editing ? 'Ubah menu' : 'Tambah menu'">
    <header class="seller-heading">
        <div>
            <a class="text-link" href="{{ route('admin.menus.index') }}">← Kembali ke daftar menu</a>
            <h1>{{ $editing ? 'Ubah menu' : 'Tambah menu' }}</h1>
        </div>
    </header>

    <form class="panel order-form" method="post" enctype="multipart/form-data"
        action="{{ $editing ? route('admin.menus.update', $menu) : route('admin.menus.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="form-field">
            <label for="menu-category">Kategori</label>
            <select class="field" id="menu-category" name="category_id" required>
                <option value="" disabled @selected($selectedCategory === '')>Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="menu-name">Nama menu</label>
            <input class="field" id="menu-name" name="name" maxlength="255" required value="{{ $field('name') }}">
        </div>

        <div class="form-field">
            <label for="menu-description">Deskripsi <span>Opsional</span></label>
            <textarea class="field" id="menu-description" name="description" rows="3" maxlength="1000">{{ $field('description') }}</textarea>
        </div>

        <div class="seller-form-row">
            <div class="form-field">
                <label for="menu-price">Harga (Rp)</label>
                <input class="field" id="menu-price" name="price" type="number" min="0" step="1" inputmode="numeric" required value="{{ $field('price') }}">
            </div>
            <div class="form-field">
                <label for="menu-stock">Stok</label>
                <input class="field" id="menu-stock" name="stock" type="number" min="0" step="1" inputmode="numeric" required value="{{ $field('stock', 0) }}">
            </div>
        </div>

        <div class="form-field">
            <label for="menu-image">Foto <span>JPG, PNG, atau WebP · maks 2 MB</span></label>
            @if ($editing && $menu->image)
                <img class="seller-menu-image" src="{{ asset('storage/'.$menu->image) }}" alt="Foto {{ $menu->name }} saat ini" width="160" height="120">
            @endif
            <input class="field" id="menu-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
            @error('image')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="seller-statuses">
            <x-button type="submit">{{ $editing ? 'Simpan perubahan' : 'Tambah menu' }}</x-button>
            <x-button variant="secondary" :href="route('admin.menus.index')">Batal</x-button>
        </div>
    </form>

    @if ($editing)
        <section class="seller-options" aria-labelledby="options-title">
            <h2 id="options-title">Pilihan kustomisasi</h2>
            <p class="section-caption">Contoh: Level pedas, Tambahan topping. Grup wajib harus punya minimal 1 pilihan.</p>

            @foreach ($menu->optionGroups as $group)
                <div class="panel seller-card seller-group">
                    <form class="seller-inline-form" method="post" action="{{ route('admin.groups.update', $group) }}">
                        @csrf
                        @method('PATCH')
                        <div class="form-field">
                            <label for="group-name-{{ $group->id }}">Nama grup</label>
                            <input class="field" id="group-name-{{ $group->id }}" name="name" maxlength="100" required value="{{ $group->name }}">
                        </div>
                        <label class="choice">
                            <input type="checkbox" name="is_required" value="1" @checked($group->is_required)>
                            <span>Wajib dipilih</span>
                        </label>
                        <label class="choice">
                            <input type="checkbox" name="is_multiple" value="1" @checked($group->is_multiple)>
                            <span>Boleh pilih lebih dari satu</span>
                        </label>
                        <x-button type="submit" variant="secondary">Simpan grup</x-button>
                    </form>

                    <form method="post" action="{{ route('admin.groups.destroy', $group) }}"
                        onsubmit="return confirm(@js('Hapus grup '.$group->name.' beserta pilihannya?'))">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="quiet">Hapus grup</x-button>
                    </form>

                    <ul class="seller-plain-list">
                        @foreach ($group->choices as $choice)
                            <li class="seller-choice">
                                <form class="seller-inline-form" method="post" action="{{ route('admin.choices.update', $choice) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label class="sr-only" for="choice-name-{{ $choice->id }}">Nama pilihan</label>
                                    <input class="field" id="choice-name-{{ $choice->id }}" name="name" maxlength="100" required value="{{ $choice->name }}">
                                    <label class="sr-only" for="choice-price-{{ $choice->id }}">Harga tambahan</label>
                                    <input class="field" id="choice-price-{{ $choice->id }}" name="extra_price" type="number" min="0" step="1" inputmode="numeric" value="{{ $choice->extra_price }}">
                                    <x-button type="submit" variant="secondary">Simpan</x-button>
                                </form>
                                <form method="post" action="{{ route('admin.choices.destroy', $choice) }}"
                                    onsubmit="return confirm(@js('Hapus pilihan '.$choice->name.'?'))">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="quiet">Hapus</x-button>
                                </form>
                            </li>
                        @endforeach
                    </ul>

                    <form class="seller-inline-form" method="post" action="{{ route('admin.choices.store', $group) }}">
                        @csrf
                        <label class="sr-only" for="new-choice-name-{{ $group->id }}">Nama pilihan baru</label>
                        <input class="field" id="new-choice-name-{{ $group->id }}" name="name" maxlength="100" placeholder="Nama pilihan" required>
                        <label class="sr-only" for="new-choice-price-{{ $group->id }}">Harga tambahan</label>
                        <input class="field" id="new-choice-price-{{ $group->id }}" name="extra_price" type="number" min="0" step="1" inputmode="numeric" placeholder="Harga tambahan (Rp)">
                        <x-button type="submit">Tambah pilihan</x-button>
                    </form>
                </div>
            @endforeach

            <form class="panel seller-card seller-inline-form" method="post" action="{{ route('admin.groups.store', $menu) }}">
                @csrf
                <div class="form-field">
                    <label for="new-group-name">Grup pilihan baru</label>
                    <input class="field" id="new-group-name" name="name" maxlength="100" placeholder="Mis. Level pedas" required>
                </div>
                <label class="choice">
                    <input type="checkbox" name="is_multiple" value="1">
                    <span>Boleh pilih lebih dari satu</span>
                </label>
                <x-button type="submit">Tambah grup</x-button>
            </form>
        </section>

        <form class="seller-danger" method="post" action="{{ route('admin.menus.destroy', $menu) }}"
            onsubmit="return confirm(@js('Hapus '.$menu->name.'?'))">
            @csrf
            @method('DELETE')
            <x-button type="submit" variant="quiet">Hapus menu ini</x-button>
        </form>
    @endif
</x-seller-layout>