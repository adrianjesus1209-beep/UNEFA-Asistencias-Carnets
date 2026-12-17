{{-- Sección Mi Carnet Digital del Director Institucional (credential.view_own) --}}
@include('partials.dashboard.coord-responsive-styles')

@include('partials.dashboard.page-header', [
    'titulo' => 'Mi Carnet Digital',
    'descripcionHtml' => 'Credencial oficial de Dirección Institucional con código QR dinámico firmado (<span class="font-mono">HMAC-SHA256</span>).',
    'fecha' => 'Vigencia ' . ($titular['vigencia'] ?? '31/12/2026'),
])

<div class="coord-two-col coord-two-col-carnet">
    {{-- Plantilla Oficial Carnet --}}
    <section aria-label="Credencial oficial de dirección" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div role="tablist" aria-label="Lado del carnet" id="cardSideTablist" class="grid grid-cols-2 bg-bg-tertiary border-b border-border-primary">
            <button
                type="button"
                id="tabAnverso"
                role="tab"
                aria-selected="true"
                tabindex="0"
                class="tab-btn min-h-[2.75rem] py-3.5 px-4 text-sm font-extrabold text-text-muted cursor-pointer border-r border-border-primary"
            >
                Anverso (Frente)
            </button>
            <button
                type="button"
                id="tabReverso"
                role="tab"
                aria-selected="false"
                tabindex="-1"
                class="tab-btn min-h-[2.75rem] py-3.5 px-4 text-sm font-extrabold text-text-muted cursor-pointer"
            >
                Reverso (Validez)
            </button>
        </div>

        <div class="coord-panel-body p-4 sm:p-6 bg-bg-secondary/60 flex items-center justify-center">
            <div id="panelAnverso" role="tabpanel" aria-labelledby="tabAnverso" class="w-full flex justify-center">
                @include('partials.dashboard.carnet-card', [
                    'modo' => 'anverso',
                    'titular' => $titular,
                    'franjaContenedorClase' => 'bg-unefa-navy',
                    'franjaTextoClase' => 'text-unefa-gold',
                    'franjaTexto' => 'Autoridad Institucional · Dirección UNEFA',
                    'campoPrincipalEtiqueta' => 'Cargo:',
                    'campoPrincipalValor' => $titular['cargo'] ?? 'Director Institucional',
                ])
            </div>

            <div id="panelReverso" role="tabpanel" aria-labelledby="tabReverso" hidden class="hidden w-full max-w-[34rem] bg-white border-2 border-unefa-navy rounded-xl overflow-hidden shadow-md">
                <div class="bg-unefa-navy text-white px-5 py-3 border-b-4 border-unefa-gold flex flex-wrap justify-between gap-2 text-xs font-extrabold">
                    <span class="text-unefa-gold uppercase">Acreditación de Dirección Institucional</span>
                    <span class="font-mono">{{ $titular['serial'] ?? 'UNEFA-2026-DIR-000012' }}</span>
                </div>
                <div class="p-5 sm:p-6 text-xs text-text-secondary leading-relaxed space-y-3">
                    <p class="font-semibold text-unefa-navy">Esta credencial acredita al portador como Director Institucional de la UNEFA, autorizado para la supervisión académica y designación de coordinadores de carrera.</p>
                    <p>Credencial institucional vigente hasta el <strong>{{ $titular['vigencia'] ?? '31/12/2026' }}</strong>.</p>
                    <div class="pt-4 mt-2 border-t border-border-primary flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <div class="w-40 border-b border-unefa-navy mb-1"></div>
                            <span class="text-[0.68rem] font-bold uppercase text-text-muted">Rectorado UNEFA</span>
                        </div>
                        <span class="font-mono text-[0.68rem] text-text-muted">{{ $titular['nucleo'] ?? 'Sede Central UNEFA' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Columna Derecha: QR de Identificación --}}
    <section aria-labelledby="dirQrTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl p-5 sm:p-6 shadow-panel">
        <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
            <div>
                <h2 id="dirQrTitle" class="text-base font-extrabold text-unefa-navy">Código QR Dinámico de Identificación</h2>
                <p class="text-xs text-text-muted mt-0.5">Rotación automática cada 60 segundos (TTL 90 s)</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-[0.7rem] font-extrabold shrink-0">● ACTIVO</span>
        </div>

        <div class="coord-panel-body flex flex-col justify-between gap-4">
            <div class="flex flex-col items-center p-4 rounded-lg bg-bg-secondary border border-border-primary">
                <div class="p-2 bg-white rounded-lg border-2 border-unefa-navy max-w-full">
                    @include('partials.dashboard.qr-svg', ['id' => 'cardDynamicQrSvg', 'tamano' => 186])
                </div>
                <div class="w-full mt-4">
                    <div class="flex justify-between text-xs font-bold mb-1.5">
                        <span>Rotación en <span id="cardQrSeconds" class="font-mono">60s</span></span>
                        <span class="font-mono text-text-muted">TTL 90s</span>
                    </div>
                    <div class="w-full h-2 bg-bg-tertiary rounded-full overflow-hidden">
                        <div id="cardQrProgress" class="h-full bg-unefa-gold transition-all duration-1000" style="width: 100%;"></div>
                    </div>
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-2 text-xs">
                <div class="coord-kv-row px-3 py-2 rounded-lg bg-bg-secondary border border-border-primary">
                    <dt class="font-bold text-text-muted">Titular</dt>
                    <dd class="font-extrabold text-unefa-navy">{{ $titular['nombreCorto'] ?? 'Gral. Rafael Mendoza' }}</dd>
                </div>
                <div class="coord-kv-row px-3 py-2 rounded-lg bg-bg-secondary border border-border-primary">
                    <dt class="font-bold text-text-muted">Serial institucional</dt>
                    <dd class="font-mono font-bold text-unefa-blue">{{ $titular['serial'] ?? 'UNEFA-2026-DIR-000012' }}</dd>
                </div>
            </dl>
        </div>
    </section>
</div>
