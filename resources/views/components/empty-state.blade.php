@props(['title'])

<div {{ $attributes->class('empty-state') }}>
    <h2>{{ $title }}</h2>
    {{ $slot }}
</div>
