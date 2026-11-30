<section id="ulasan-pesanan" class="panel order-summary order-reviews" aria-labelledby="ulasan-pesanan-title">
    <h2 id="ulasan-pesanan-title">Ulas menu pesanan</h2>

    @foreach ($reviewItems as $item)
        @php($review = $reviewsByMenu->get($item->menu_id))

        <div class="order-review">
            <h3>{{ $item->menu->name }}</h3>

            @if ($review)
                <p class="order-review__result">
                    <x-status-badge variant="success">Ulasan terkirim</x-status-badge>
                    <span>{{ $review->rating }} dari 5</span>
                </p>
            @else
                <details class="form-disclosure" @if ($activeReviewId === $item->menu_id) open @endif>
                    <summary>Tulis ulasan</summary>
                    @include('order.review-form', ['item' => $item, 'restore' => $activeReviewId === $item->menu_id])
                </details>
            @endif
        </div>
    @endforeach
</section>
