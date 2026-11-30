@props(['variant' => 'success'])

<div role="{{ $variant === 'error' ? 'alert' : 'status' }}" {{ $attributes->class(['notice', 'notice--'.$variant]) }}>
    {{ $slot }}
</div>
