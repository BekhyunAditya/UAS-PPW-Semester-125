@if($paginator->hasPages())
<div class="pager">
    @if($paginator->onFirstPage())
    <span class="sq" style="opacity:.4"><svg class="i">
            <use href="#i-l" />
        </svg></span>
    @else
    <a class="sq" href="{{ $paginator->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="i">
            <use href="#i-l" />
        </svg></a>
    @endif

    @for($page = 1; $page <= $paginator->lastPage(); $page++)
        <a class="{{ $page === $paginator->currentPage() ? 'cur' : '' }}"
            href="{{ $paginator->url($page) }}">{{ $page }}</a>
        @endfor

        @if($paginator->hasMorePages())
        <a class="sq" href="{{ $paginator->nextPageUrl() }}" aria-label="Berikutnya"><svg class="i">
                <use href="#i-r" />
            </svg></a>
        @else
        <span class="sq" style="opacity:.4"><svg class="i">
                <use href="#i-r" />
            </svg></span>
        @endif
</div>
@endif