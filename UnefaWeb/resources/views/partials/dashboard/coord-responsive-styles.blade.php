@push('styles')
<style>
    /* Grids simétricos y responsivos para paneles de gestión */
    .coord-nav-grid,
    .coord-nav-grid-2,
    .coord-nav-grid-5 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
    .coord-nav-link {
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        min-height: 2.75rem;
        padding: 0.625rem 0.875rem;
    }

    .coord-kpi-grid-4 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
        align-items: stretch;
    }
    .coord-kpi-grid-3 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
        align-items: stretch;
    }
    .coord-kpi-grid-4 > *,
    .coord-kpi-grid-3 > * {
        height: 100%;
    }

    .coord-two-col {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem;
        align-items: stretch;
    }
    .coord-panel {
        display: flex;
        flex-direction: column;
        height: 100%;
        min-width: 0;
    }
    .coord-panel-body {
        flex: 1 1 auto;
    }

    .coord-period-form {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.625rem;
    }
    .coord-section-form {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.875rem;
    }
    .coord-form-actions {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
    }
    .coord-form-actions > button {
        width: 100%;
    }

    .coord-header-bar {
        display: flex;
        flex-direction: column;
        gap: 0.875rem;
    }
    .coord-header-bar form {
        width: 100%;
    }
    .coord-header-bar form button {
        width: 100%;
        min-height: 2.75rem;
    }

    @media (min-width: 520px) {
        .coord-kpi-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .coord-period-form {
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
        }
    }

    @media (min-width: 560px) {
        .coord-nav-grid,
        .coord-nav-grid-2,
        .coord-nav-grid-5 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .coord-section-form {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .coord-form-actions > button {
            width: auto;
        }
    }

    .coord-kv-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        min-width: 0;
    }

    @media (min-width: 768px) {
        .coord-kpi-grid-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .coord-header-bar {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
        .coord-header-bar form,
        .coord-header-bar form button {
            width: auto;
        }
    }

    @media (min-width: 1024px) {
        .coord-section-form {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        body.sidebar-collapsed .coord-two-col.coord-two-col-carnet {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
        }
    }

    @media (min-width: 1140px) {
        .coord-two-col.coord-two-col-carnet {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
        }
    }

    @media (min-width: 1200px) {
        .coord-nav-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .coord-nav-grid-5 {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }
        .coord-kpi-grid-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .coord-two-col:not(.coord-two-col-carnet) {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    /* Tablas responsivas basadas en container queries (@container) */
    .coord-table-wrap {
        container-type: inline-size;
        overflow-x: auto;
        max-inline-size: 100%;
    }
    .coord-table {
        width: 100%;
        border-collapse: collapse;
    }
    .coord-table thead th {
        position: sticky;
        inset-block-start: 0;
        z-index: 1;
    }

    @container (width < 640px) {
        .coord-table,
        .coord-table thead,
        .coord-table tbody,
        .coord-table tr,
        .coord-table th,
        .coord-table td {
            display: block;
            width: 100%;
        }

        .coord-table thead {
            display: none;
        }

        .coord-table tbody tr {
            padding: 0.875rem 1rem;
            border-bottom: 1px solid #cbd5e1;
        }

        .coord-table tbody tr:last-child {
            border-bottom: 0;
        }

        .coord-table tbody th {
            padding: 0 0 0.5rem 0;
            margin-bottom: 0.375rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        .coord-table tbody td {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.375rem 0;
            text-align: right;
        }

        .coord-table tbody td::before {
            content: attr(data-label);
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            text-align: left;
            flex-shrink: 0;
        }

        .coord-table tbody td.coord-cell-actions {
            flex-direction: column;
            align-items: stretch;
            text-align: left;
            padding-top: 0.625rem;
            margin-top: 0.375rem;
            border-top: 1px dashed #e2e8f0;
        }

        .coord-table tbody td.coord-cell-actions::before {
            margin-bottom: 0.25rem;
        }

        .coord-action-form {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
            width: 100%;
        }

        .coord-action-form input[type="text"] {
            grid-column: 1 / -1;
            width: 100% !important;
            min-height: 2.75rem;
        }

        .coord-action-form button {
            width: 100%;
            min-height: 2.75rem;
            justify-content: center;
        }
    }
</style>
@endpush
