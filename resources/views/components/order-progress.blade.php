@props(['statuses', 'current'])

<ol class="order-status-list" aria-label="Tahapan pesanan">
    @foreach ($statuses as $status => $label)
        <li @if ($status === $current) aria-current="step" @endif>{{ $label }}</li>
    @endforeach
</ol>
