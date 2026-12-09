@if($paginator->hasPages())
<nav class="pagination no-print" aria-label="{{ $label ?? 'Halaman hasil' }}">
    @unless($paginator->onFirstPage()) <a class="button secondary" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a> @endunless
    <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages()) <a class="button secondary" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a> @endif
</nav>
@endif
