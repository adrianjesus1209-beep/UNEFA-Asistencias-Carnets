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

    .coord-kpi-grid-4,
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
        align-items: start;
    }
    .coord-panel {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .coord-panel-body {
        flex: 0 1 auto;
    }

    .coord-period-form {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.625rem;
    }
    .coord-section-form,
    .unefa-modal-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.875rem;
    }
    .coord-form-actions {
        grid-column: 1 / -1;
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 0.625rem;
    }
    .coord-form-actions > button {
        width: 100%;
    }

    .coord-header-bar {
        display: flex;
        flex-direction: column;
        gap: 0.875rem;
    }
    .coord-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        width: 100%;
    }
    .coord-header-actions > button,
    .coord-header-actions > form,
    .coord-header-actions > form > button {
        width: 100%;
        min-height: 2.75rem;
    }

    .coord-kv-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        min-width: 0;
    }

    /* Paginación institucional uniforme */
    .coord-pagination-bar {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        justify-content: space-between;
        gap: 0.625rem;
    }
    .coord-pagination-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.375rem;
    }
    .coord-page-numbers {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.25rem;
    }
    .coord-page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 2.25rem;
        min-width: 2.25rem;
        padding: 0.35rem 0.7rem;
        border-radius: 0.5rem;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #06152a;
        font-size: 0.75rem;
        font-weight: 700;
        cursor: pointer;
        transition: background-color 140ms ease, color 140ms ease, border-color 140ms ease;
    }
    .coord-page-btn:hover:not(:disabled) {
        background-color: #e9eef6;
        border-color: #002855;
    }
    .coord-page-btn.is-active {
        background-color: #06152a;
        border-color: #06152a;
        color: #ffffff;
        font-weight: 800;
    }
    .coord-page-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    /* Tabs reutilizables y responsivos */
    .unefa-tablist {
        display: grid;
        grid-template-columns: 1fr;
        background-color: #f1f5f9;
        border-bottom: 1px solid #cbd5e1;
    }
    .unefa-tablist > .tab-btn {
        border-bottom: 1px solid #cbd5e1;
    }
    .unefa-tablist > .tab-btn:last-child {
        border-bottom: 0;
    }
    @media (min-width: 520px) {
        .unefa-tablist-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .unefa-tablist-2 > .tab-btn {
            border-bottom: 0;
            border-right: 1px solid #cbd5e1;
        }
        .unefa-tablist-2 > .tab-btn:last-child {
            border-right: 0;
        }
    }
    @media (min-width: 640px) {
        .unefa-tablist-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .unefa-tablist-3 > .tab-btn {
            border-bottom: 0;
            border-right: 1px solid #cbd5e1;
        }
        .unefa-tablist-3 > .tab-btn:last-child {
            border-right: 0;
        }
    }

    @media (min-width: 520px) {
        .coord-kpi-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .coord-period-form {
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
        }
        .coord-pagination-bar {
            flex-direction: row;
            align-items: center;
        }
        .coord-pagination-controls {
            justify-content: flex-end;
        }
    }

    @media (min-width: 560px) {
        .coord-nav-grid,
        .coord-nav-grid-2,
        .coord-nav-grid-5 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .coord-section-form,
        .unefa-modal-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .coord-form-actions > button {
            width: auto;
        }
        .coord-header-actions {
            width: auto;
        }
        .coord-header-actions > button,
        .coord-header-actions > form,
        .coord-header-actions > form > button {
            width: auto;
        }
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
    }

    @media (min-width: 1024px) {
        .coord-section-form {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        body.sidebar-collapsed .coord-two-col.coord-two-col-carnet {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            align-items: stretch;
        }
    }

    @media (min-width: 1140px) {
        .coord-two-col.coord-two-col-carnet {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            align-items: stretch;
        }
        .coord-two-col.coord-two-col-carnet > .coord-panel > .coord-panel-body,
        .coord-two-col.coord-two-col-carnet > [data-tabs].coord-panel > [role="tabpanel"]:not([hidden]) {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
        }
        .coord-two-col.coord-two-col-carnet > [data-tabs].coord-panel > [role="tabpanel"]:not([hidden]) > .coord-panel-body {
            flex: 1 1 auto;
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

    @container (width < 460px) {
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

        .coord-action-form button,
        .coord-cell-actions > button,
        .coord-cell-actions > a {
            width: 100%;
            min-height: 2.75rem;
            justify-content: center;
        }
    }
</style>
