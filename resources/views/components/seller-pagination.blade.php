@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="seller-pagination" aria-label="Halaman">
        @if ($paginator->previousPageUrl())
            <x-button variant="secondary" :href="$paginator->previousPageUrl()">← Sebelumnya</x-button>
        @endif

        <span class="section-caption">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

        @if ($paginator->nextPageUrl())
            <x-button variant="secondary" :href="$paginator->nextPageUrl()">Berikutnya →</x-button>
        @endif
    </nav>
@endif