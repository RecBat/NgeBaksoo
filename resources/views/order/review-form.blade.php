@php
    $ratingId = 'review-rating-'.$item->menu_id;
    $commentId = 'review-comment-'.$item->menu_id;
    $ratings = [5 => 'Sangat baik', 4 => 'Baik', 3 => 'Cukup', 2 => 'Kurang', 1 => 'Sangat kurang'];
    $oldRating = $restore ? old('rating') : null;
    $rating = is_scalar($oldRating) && isset($ratings[(string) $oldRating]) ? (string) $oldRating : null;
    $comment = $restore ? old('comment') : null;
    $ratingInvalid = $restore && $errors->has('rating');
    $commentInvalid = $restore && $errors->has('comment');
@endphp

<form class="review-form" method="post" action="{{ route('review.store', $order) }}" data-purchased-item-review>
    @csrf
    <input type="hidden" name="menu_id" value="{{ $item->menu_id }}">

    @if ($restore)
        <x-field-error name="menu_id" :id="'review-menu-'.$item->menu_id.'-error'" />
    @endif

    <div class="form-field">
        <label for="{{ $ratingId }}">Penilaian</label>
        <select class="field" id="{{ $ratingId }}" name="rating" required
            @if ($ratingInvalid) aria-invalid="true" aria-describedby="{{ $ratingId }}-error" autofocus @endif>
            <option value="" disabled @selected($rating === null)>Pilih nilai</option>
            @foreach ($ratings as $value => $label)
                <option value="{{ $value }}" @selected($rating === (string) $value)>
                    {{ $value }} · {{ $label }}
                </option>
            @endforeach
        </select>
        @if ($ratingInvalid)
            <x-field-error name="rating" :id="$ratingId.'-error'" />
        @endif
    </div>

    <div class="form-field">
        <label for="{{ $commentId }}">Komentar <span>Opsional</span></label>
        <textarea class="field" id="{{ $commentId }}" name="comment" rows="3" maxlength="500"
            @if ($commentInvalid) aria-invalid="true" aria-describedby="{{ $commentId }}-error" @endif
            @if ($commentInvalid && ! $ratingInvalid) autofocus @endif>{{ is_string($comment) ? $comment : '' }}</textarea>
        @if ($commentInvalid)
            <x-field-error name="comment" :id="$commentId.'-error'" />
        @endif
    </div>

    <x-button type="submit">Kirim ulasan</x-button>
</form>
