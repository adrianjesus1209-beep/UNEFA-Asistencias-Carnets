{{-- Sección Mi Carnet Digital del Coordinador Académico (credential.view_own) --}}
<div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-[1.75rem] font-black tracking-tight text-unefa-navy">Mi Carnet Digital</h1>
        <p class="text-sm text-text-muted mt-1">Credencial institucional de Coordinación Académica con QR dinámico firmado (<span class="font-mono">HMAC-SHA256</span>).</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-[7fr_5fr] gap-6 items-start">
    {{-- Plantilla Oficial Carnet --}}
    <section aria-label="Credencial oficial de coordinación" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div role="tablist" aria-label="Lado del carnet" id="cardSideTablist" class="grid grid-cols-2 bg-bg-tertiary border-b border-border-primary">
            <button
                type="button"
                id="tabAnverso"
                role="tab"
                aria-selected="true"
                tabindex="0"
                class="tab-btn py-3.5 px-4 text-sm font-extrabold text-text-muted cursor-pointer border-r border-border-primary"
            >
                Anverso (Frente)
            </button>
            <button
                type="button"
                id="tabReverso"
                role="tab"
                aria-selected="false"
                tabindex="-1"
                class="tab-btn py-3.5 px-4 text-sm font-extrabold text-text-muted cursor-pointer"
            >
                Reverso (Validez)
            </button>
        </div>

        <div class="p-6 sm:p-8 bg-bg-secondary/60 flex items-center justify-center">
            <div id="panelAnverso" role="tabpanel" aria-labelledby="tabAnverso" class="w-full flex justify-center">
                @include('partials.dashboard.carnet-card', [
                    'modo' => 'anverso',
                    'titular' => $titular,
                    'franjaContenedorClase' => 'bg-unefa-navy',
                    'franjaTextoClase' => 'text-unefa-gold',
                    'franjaTexto' => 'Autoridad Académica · Coordinación de Carrera',
                    'campoPrincipalEtiqueta' => 'Cargo:',
                    'campoPrincipalValor' => $titular['cargo'] ?? 'Coordinador Académico',
                ])
            </div>

            <div id="panelReverso" role="tabpanel" aria-labelledby="tabReverso" hidden class="w-full max-w-[34rem] bg-white border-2 border-unefa-navy rounded-xl overflow-hidden shadow-md">
                <div class="bg-unefa-navy text-white px-5 py-3 border-b-4 border-unefa-gold flex justify-between text-xs font-extrabold">
                    <span class="text-unefa-gold uppercase">Acreditación de Coordinación Académica</span>
                    <span class="font-mono">{{ $titular['serial'] ?? 'COORD-SIS-2026' }}</span>
                </div>
                <div class="p-6 text-xs text-text-secondary leading-relaxed space-y-3">
                    <p class="font-semibold text-unefa-navy">Esta credencial acredita al portador como Coordinador Académico activo de la UNEFA, autorizado para la gestión académica, validación de recaudos y emisión de credenciales.</p>
                    <p>Credencial vigente hasta el <strong>{{ $titular['vigencia'] ?? '31/12/2026' }}</strong>.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Columna Derecha: QR Dinámico --}}
    <section aria-labelledby="coordQrTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl p-5 sm:p-6 shadow-panel">
        <div class="flex items-start justify-between gap-2 mb-4">
            <div>
                <h2 id="coordQrTitle" class="text-base font-extrabold text-unefa-navy">Código QR Dinámico de Identificación</h2>
                <p class="text-xs text-text-muted mt-0.5">Rotación automática cada 60 segundos (TTL 90 s)</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-[0.7rem] font-extrabold">● HMAC-SHA256</span>
        </div>
        <div class="flex flex-col items-center p-4 rounded-lg bg-bg-secondary border border-border-primary">
            <div class="p-2 bg-white rounded-lg border-2 border-unefa-navy">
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
    </section>
</div>
