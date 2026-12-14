@props(['title', 'cartCount' => 0, 'home' => null, 'showStatus' => true, 'inlineErrors' => []])

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · NgeBaksoo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#utama">Lewati ke konten</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="wordmark" href="{{ $home ?? route('menu') }}">Nge<span>Baksoo</span><span aria-hidden="true">.</span></a>

            @isset($navigation)
                {{ $navigation }}
            @else
                <nav class="site-nav" aria-label="Navigasi utama">
                    <a class="site-nav__menu" href="{{ route('menu') }}" @if (request()->routeIs('menu')) aria-current="page" @endif>Menu</a>
                    <a class="site-nav__link" href="{{ route('queue.board') }}" @if (request()->routeIs('queue.board')) aria-current="page" @endif>Antrian</a>
                    <x-button variant="secondary" :href="route('cart.show')" :aria-current="request()->routeIs('cart.show') ? 'page' : null">
                        Keranjang <span class="cart-count" data-cart-count aria-label="{{ $cartCount }} item">{{ $cartCount }}</span>
                    </x-button>
                </nav>
            @endisset
        </div>
    </header>

    <main id="utama" tabindex="-1" class="container site-main">
        @if ($showStatus && session('status'))
            <x-notice variant="success">{{ session('status') }}</x-notice>
        @endif

        @php($remainingErrors = collect($errors->getMessages())->except($inlineErrors)->flatten())

        @if ($remainingErrors->isNotEmpty())
            <x-notice variant="error">
                <p><strong>Periksa kembali pilihanmu</strong></p>
                <ul>
                    @foreach ($remainingErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-notice>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
