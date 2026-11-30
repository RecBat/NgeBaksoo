@if ($issues)
    <x-notice variant="warning">
        <p><strong>Periksa stok sebelum melanjutkan</strong></p>
        <ul>
            @foreach ($issues as $issue)
                <li>{{ $issue }}</li>
            @endforeach
        </ul>
    </x-notice>
@endif
