{{-- Páginas de una lista de administración --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-center gap-3" aria-label="Páginas">
        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage()) class="boton-metal">← Anterior</button>
        <span class="text-sm font-bold text-gray-200">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages()) class="boton-metal">Siguiente →</button>
    </nav>
@endif
