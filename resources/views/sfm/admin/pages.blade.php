@if($list->hasPages())
<nav>
    @if($list->previousPageUrl())<a href="{{ $list->previousPageUrl() }}">Anterior</a>@endif
    <span>Página {{ $list->currentPage() }} de {{ $list->lastPage() }}</span>
    @if($list->nextPageUrl())<a href="{{ $list->nextPageUrl() }}">Siguiente</a>@endif
</nav>
@endif
