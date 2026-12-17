{{-- Pie de paginación reutilizable para tablas del portal UNEFA --}}
@php
    $perPage = $perPage ?? 4;
    $ariaLabel = $ariaLabel ?? 'Paginación de tabla';
@endphp
<div
    data-table-pagination
    data-per-page="{{ $perPage }}"
    class="coord-pagination-bar px-4 py-3 bg-bg-secondary border-t border-border-primary text-xs"
    role="navigation"
    aria-label="{{ $ariaLabel }}"
>
    <span data-page-summary class="font-semibold text-text-muted">Mostrando registros</span>
    <div class="coord-pagination-controls">
        <button
            type="button"
            data-page-prev
            class="coord-page-btn"
            aria-label="Página anterior"
        >
            ← Anterior
        </button>
        <div data-page-numbers class="coord-page-numbers"></div>
        <button
            type="button"
            data-page-next
            class="coord-page-btn"
            aria-label="Página siguiente"
        >
            Siguiente →
        </button>
    </div>
</div>
