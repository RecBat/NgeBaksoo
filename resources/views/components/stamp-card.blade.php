@props(['stamps' => 0, 'target' => 10])

@php($filled = min((int) $stamps, (int) $target))

<div {{ $attributes->class('stamp-card') }} data-stamp-card role="img" aria-label="{{ $filled }} dari {{ $target }} stempel">
    @for ($i = 1; $i <= $target; $i++)
        <span class="stamp-card__slot" @if ($i <= $filled) data-filled @endif aria-hidden="true">{{ $i <= $filled ? '✓' : $i }}</span>
    @endfor
</div>