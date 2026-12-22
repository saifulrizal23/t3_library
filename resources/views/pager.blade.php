@if ($items->hasPages())
    <nav class="pager" aria-label="Halaman">
        <span>@if ($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif</span>
        <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
        <span>@if ($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</span>
    </nav>
@endif
