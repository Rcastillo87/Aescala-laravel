@extends('layouts.app')
@section('content')
    <div class="mx-2">

        {{-- ================================================== --}}
        {{-- CABECERA DEL PROYECTO --}}
        {{-- ================================================== --}}
        <div class="flex-1 min-w-0">
            <div class="py-1 mb-1 border-b border-gray-100 flex items-center justify-between">
                <div class="">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Proyecto</span>
                    <h3 class="text-base sm:text-lg font-bold text-gray-800 leading-tight">
                        {{ $proyecto->nombre_proyecto }}
                    </h3>
                </div>

                <div class="">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Estado</span>
                    <div class="flex flex-wrap items-center">
                        {!! $proyecto->span_estado !!}
                    </div>
                </div>
            </div>

            @php
                $infoItems = [
                    [
                        'label' => 'Ubicación',
                        'value' => $departamentos[intval($proyecto['departamento'])]['departamento'] . ' – ' .
                                   $departamentos[intval($proyecto['departamento'])]['ciudades'][$proyecto['ciudad']] . ' – ' .
                                   ($proyecto->ubicacion !== null ? ($ubicacion[$proyecto->ubicacion] ?? 'N/A') : 'N/A'),
                    ],
                    ['label' => 'Dirección', 'value' => $proyecto->direccion, 'truncate' => true],
                    ['label' => 'Contacto Cliente', 'value' => $proyecto->nombre_cliente],
                    ['label' => 'Teléfono', 'value' => $proyecto->telefono_cliente, 'mono' => true],
                ];

                if ($proyecto->user) {
                    $infoItems[] = ['label' => 'Residente', 'value' => $proyecto->user?->nombre_completo];
                }
                if ($proyecto->userOB) {
                    $infoItems[] = ['label' => 'Cont. Obra Blanca', 'value' => $proyecto->userOB['nombre_completo']];
                }
                if ($proyecto->user_carpinteria) {
                    $infoItems[] = ['label' => 'Cont. Carpintería', 'value' => $proyecto->user_carpinteria];
                }
                if ($proyecto->userDiseno) {
                    $infoItems[] = ['label' => 'Diseñador', 'value' => $proyecto->userDiseno['nombre_completo']];
                }
                if ($proyecto->fec_fin_real) {
                    $infoItems[] = ['label' => 'Fecha de Entrega', 'value' => explode(' ', $proyecto->fec_fin_real)[0], 'bold' => true];
                }
                if ($proyecto->paz_salvo == 1) {
                    $infoItems[] = ['label' => 'Paz & salvo', 'value' => $proyecto->apaz, 'raw' => true, 'bold' => true];
                }
                $infoItems[] = ['label' => 'Area Privada', 'value' => $proyecto->area_privada . ' mt²', 'bold' => true];
            @endphp

            <div class="grid grid-cols-1 xs:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-x-4 gap-y-3">
                @foreach ($infoItems as $item)
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mb-0.5">
                            {{ $item['label'] }}
                        </p>
                        <p class="text-sm text-gray-700 leading-snug
                            {{ ($item['truncate'] ?? false) ? 'truncate' : '' }}
                            {{ ($item['bold'] ?? false) ? 'font-medium' : '' }}
                            {{ ($item['mono'] ?? false) ? 'font-mono' : '' }}">
                            @if($item['raw'] ?? false)
                                {!! $item['value'] !!}
                            @else
                                {{ $item['value'] }}
                            @endif
                        </p>
                    </div>
                @endforeach

                @if($proyecto->observacion)
                    <div class="min-w-0 xs:col-span-2 md:col-span-3 xl:col-span-4">
                        <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mb-0.5">Observación</p>
                        <p class="text-sm text-gray-600 leading-snug italic">{{ $proyecto->observacion }}</p>
                    </div>
                @endif
            </div>
        </div>

        <hr class="my-4 border-gray-200">

        {{-- ================================================== --}}
        {{-- CONFIGURACIÓN DEL PROYECTO (VALORES) --}}
        {{-- ================================================== --}}
        <div class="bg-white border-2 border-[#242e68] rounded-2xl p-4 shadow-sm w-full">
            <div class="flex items-center gap-2 mb-4 w-full">
                <h2 class="text-xl font-bold text-[#242e68]">
                    Configuración del Proyecto
                </h2>
                <button type="button"
                    data-tooltip-target="tooltip-config-general"
                    class="text-gray-400 hover:text-gray-600">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M18 10A8 8 0 11 2 10a8 8 0 0116 0zM9 8a1 1 0 112 0v5a1 1 0 11-2 0V8zm1-4a1 1 0 100 2 1 1 0 000-2z"
                            clip-rule="evenodd"/>
                    </svg>
                </button>
                <div id="tooltip-config-general"
                    role="tooltip"
                    class="absolute z-10 invisible inline-block w-72 px-3 py-2 text-sm text-white bg-gray-900 rounded-lg shadow-xs opacity-0 tooltip">
                    Estos valores se usan para calcular automáticamente el costo del proyecto según su área.
                    Se sugieren según el área registrada, pero puedes aceptarlos o eliminarlos cuando quieras.
                </div>
            </div>

            @php
            $compactConfigs = [
                2 => ['label' => 'Presupuesto Enchape Por Area', 'suggested' => optional($dataValorAreaEnchape)->valor_intervalo ?? 0],
                4 => ['label' => 'Obra blanca', 'suggested' => 0],
                5 => ['label' => 'Carpintería', 'suggested' => 0],
                6 => ['label' => 'Excedente Enchap', 'suggested' => 0],
            ];

            $tipo5Count   = $entregableTipo5 ? count($entregableTipo5->items ?? []) : 0;
            $tipo5SumaPct = $entregableTipo5
                ? collect($entregableTipo5->items ?? [])->where('en_pesos', 0)->sum('porcentage')
                : 0;
            $tipo5SumaPct = rtrim(rtrim(number_format($tipo5SumaPct, 2, '.', ''), '0'), '.');
            $sugeridosCount = $dataConfigPorcentajes ? $dataConfigPorcentajes->count() : 0;
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 w-full mb-4 items-start">
                {{-- Tipo 1: Presupuesto Por Proyecto --}}
                <div class="config-block bg-white border border-gray-200 rounded-xl px-3 py-2 shadow-sm"
                    data-tipo="1"
                    data-id-proyecto="{{ $proyecto->id }}"
                    data-kind="simple">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-[#242e68] text-xs">
                            Presupuesto Por Proyecto:
                        </span>
                        <span class="bg-blue-50 text-blue-700 text-[9px] font-medium px-2 py-0.2 rounded-full">
                            Tipo 1
                        </span>
                    </div>

                    <p class="text-[10px] text-gray-500 mb-1">
                        Costo por m² calculado según el área privada del proyecto ({{ $areaProyecto ?? $proyecto->area_privada }} m²).
                    </p>

                    <div class="state-saved {{ $configProyecto->has(1) ? '' : 'hidden' }}">
                        <div class="bg-green-50 border border-green-200 rounded-lg px-2.5 py-1.5 flex items-center justify-between">
                            <span class="saved-value text-xs font-bold text-green-800">
                                {{ $configProyecto->has(1) ? '$ ' . number_format($configProyecto[1]->valor, 0, ',', '.') : '' }}
                            </span>
                            <div class="flex items-center gap-1">
                                @if($configProyecto->has(1) && $entregableTipo5)
                                    <a href="{{ route('planilla.pdfConfigPlanilla', [1, $proyecto->id]) }}"
                                        target="_blank"
                                        id="btn-pdf-tipo-1"
                                        class="btn-pdf-config inline-flex items-center justify-center w-6 h-6 rounded-lg bg-red-600 text-white hover:bg-red-700 transition-colors shadow-sm"
                                        title="Ver PDF">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 9h1.5a1.5 1.5 0 010 3H9V9zm0 6h1.5a1.5 1.5 0 000-3H9v3zm5-3h2m-2 3h1.5a1.5 1.5 0 000-3H14v3z"/>
                                        </svg>
                                    </a>
                                @endif
                                @can('planilla.deleteConfigPlantilla')
                                    <button type="button"
                                        class="btn-delete-config text-red-600 hover:bg-red-100 p-1 rounded text-xs"
                                        data-tipo="1"
                                        title="Eliminar">
                                        🗑️
                                    </button>
                                @endcan
                            </div>
                        </div>
                    </div>

                    <div class="state-suggested {{ $configProyecto->has(1) ? 'hidden' : '' }}">
                        @can('planilla.saveConfigPlantilla')
                            @if($dataValorArea)
                                <div class="flex gap-1.5">
                                    <div class="w-full">
                                        <input type="number" min="0" step="1" class="moneda-cop suggested-value-input w-full border border-gray-300 rounded-lg px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-[#242e68]" value="{{ $dataValorArea->valor_intervalo }}" placeholder="Editable">
                                        <p class="text-[10px] text-gray-500 mt-1">Rango: {{ $dataValorArea->area_min }} m² - {{ $dataValorArea->area_max }} m² (año {{ $dataValorArea->año }})</p>
                                    </div>
                                    <button type="button" class="btn-accept-config bg-[#242e68] hover:bg-[#1a2150] text-white px-2.5 py-1 rounded-lg text-[11px] font-medium shrink-0 self-start" data-tipo="1" title="Guardar">💾 Guardar</button>
                                </div>
                            @else
                                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-center"><span class="text-sm text-gray-500">No hay valor configurado para esta área.</span></div>
                            @endif
                        @else
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-center"><span class="text-sm text-gray-500">Pendiente de configuración por el administrador.</span></div>
                        @endcan
                    </div>
                </div>

                {{-- Bloque Porcentajes del Proyecto Planilla Base --}}
                <div class="bg-white border border-gray-200 rounded-xl px-3 py-2 shadow-sm">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-[#242e68] text-xs">📊 Porcentajes del Proyecto Planilla Base</span>
                        <span class="bg-green-50 text-green-700 text-[9px] font-medium px-2 py-0.2 rounded-full">Tipo 5</span>
                    </div>

                    @if($entregableTipo5)
                        <div class="bg-green-50 border border-green-200 rounded-lg px-2.5 py-1.5 flex items-center justify-between">
                            <span class="text-xs text-green-800 font-semibold">Aceptado · {{ $tipo5SumaPct }}% ({{ $tipo5Count }} {{ $tipo5Count === 1 ? 'concepto' : 'conceptos' }})</span>
                            <div class="flex items-center gap-1">
                                @if($configProyecto->has(1))
                                    <button type="button" class="px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded text-[11px] font-medium" x-on:click="$dispatch('open-modal', 'modalPorcentajesTipo5-modal')" x-data="">Ver</button>
                                @endif
                                @can('planilla.deleteConfigPlantilla')
                                    <button type="button" class="btn-delete-config text-red-600 hover:bg-red-100 p-1 rounded text-xs" data-tipo="3" title="Eliminar">🗑️</button>
                                @endcan
                            </div>
                        </div>
                    @else
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg px-2.5 py-1.5 flex items-center justify-between">
                            <span class="text-xs text-yellow-800 font-semibold">Sin aceptar · {{ $sugeridosCount }} {{ $sugeridosCount === 1 ? 'concepto sugerido' : 'conceptos sugeridos' }}</span>
                            @can('planilla.saveConfigPlantilla')
                                @if($sugeridosCount > 0)
                                    <button type="button" class="px-2 py-1 bg-[#242e68] hover:bg-[#1a2150] text-white rounded text-[11px] font-medium" x-on:click="$dispatch('open-modal', 'modalPorcentajesTipo5-modal')" x-data="">Ver / Gestionar</button>
                                @endif
                            @endcan
                        </div>
                    @endif
                </div>

                {{-- Tipos 2, 4, 5, 6 --}}
                @foreach ($compactConfigs as $tipo => $cfg)
                    <div class="config-block bg-white border border-gray-200 rounded-xl px-3 py-2 shadow-sm" data-tipo="{{ $tipo }}" data-kind="simple">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-[#242e68] text-xs">{{ $cfg['label'] }}:</span>
                            <span class="bg-blue-50 text-blue-700 text-[9px] font-medium px-2 py-0.2 rounded-full">Tipo {{ $tipo }}</span>
                        </div>
                        
                        @if(isset($configProyecto[$tipo]))
                            <div class="state-saved">
                                <div class="bg-green-50 border border-green-200 rounded-lg px-2.5 py-1.5 flex items-center justify-between">
                                    <span class="saved-value text-xs font-bold text-green-800">
                                        $ {{ number_format($configProyecto[$tipo]->valor, 0, ',', '.') }}
                                    </span>
                                    @can('planilla.deleteConfigPlantilla')
                                        <button type="button"
                                            class="btn-delete-config text-red-600 hover:bg-red-100 p-1 rounded text-xs"
                                            data-tipo="{{ $tipo }}"
                                            title="Eliminar">🗑️</button>
                                    @endcan
                                </div>
                            </div>
                        @else
                            <div class="state-suggested">
                                @can('planilla.saveConfigPlantilla')
                                    <div class="flex gap-1.5">
                                        <div class="w-full">
                                            <input type="number"
                                                step="any"
                                                class="moneda-cop suggested-value-input w-full border border-gray-300 rounded-lg px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-[#242e68]"
                                                value="{{ $tipo == 4 ? ($valorObraBlancaSugerido ?? 0) : $cfg['suggested'] }}"
                                                placeholder="Editable">
                                        </div>
                                        <button type="button"
                                            class="btn-accept-config bg-[#242e68] hover:bg-[#1a2150] text-white px-2.5 py-1 rounded-lg text-[11px] font-medium shrink-0"
                                            data-tipo="{{ $tipo }}"
                                            title="Guardar">💾 Guardar</button>
                                    </div>
                                @endcan
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="flex items-center justify-between px-3 py-2 bg-gray-50/80 rounded-lg border border-gray-100">
                    <span class="font-bold text-[#242e68] text-xs">P. to Carpin:</span>
                    <span class="font-semibold text-gray-700 text-xs">$ 0</span>
                </div>

                <div class="flex items-center justify-between px-3 py-2 bg-gray-50/80 rounded-lg border border-gray-100">
                    <span class="font-bold text-[#242e68] text-xs">Adicionales:</span>
                    <span class="font-semibold text-gray-700 text-xs">$ {{ number_format($valOtrosis, 0, ',', '.') }}</span>
                </div>
            </div>

            <form id="formAcceptConfig" action="{{ route('planilla.saveConfigPlantilla') }}" method="POST" class="hidden">
                @csrf
                <input type="hidden" name="id_proyecto" value="{{ $proyecto->id }}">
                <input type="hidden" name="tipo" id="accept-tipo">
                <input type="hidden" name="valor_config" id="accept-valor">
                <input type="hidden" name="conceptos" id="accept-conceptos">
                <button type="submit"></button>
            </form>

            <form id="formDeleteConfig" action="#" data-base-url="{{ url('/planilla/deleteConfigPlantilla/' . $proyecto->id) }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
                <button type="submit"></button>
            </form>

            {{-- OTROSÍS DEL PROYECTO --}}
            @if($otroSi->isNotEmpty())
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="mb-3">
                        <h2 class="text-lg font-bold text-[#242e68]">
                            Otrosís del Proyecto
                        </h2>
                        <p class="text-xs text-gray-500">
                            Documentos y valores adicionales del proyecto.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($otroSi as $dato)
                            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-sm font-bold text-gray-800">
                                        Otrosí N° {{ $dato->numero }}
                                    </span>
                                    <span class="text-[10px] font-medium text-green-700 bg-green-50 px-2 py-1 rounded-full">
                                        Registrado
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-[10px] text-gray-500 uppercase font-semibold">
                                            Valor
                                        </p>
                                        <p class="text-sm font-bold text-gray-800">
                                            $ {{ number_format($dato->total_deve, 0, '.', ',') }}
                                        </p>
                                    </div>

                                    <a href="{{ route('otro_si.otroSiPdf', $dato->id) }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 px-3 py-2 text-xs font-medium text-white bg-[#242e68] hover:bg-[#1a2150] rounded-lg">
                                        📄 Ver PDF
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>

        <hr class="my-4 border-gray-200">

        {{-- ================================================== --}}
        {{-- ENTREGABLES (Botón arriba) y COBROS (Tabla abajo) --}}
        {{-- ================================================== --}}
        
        @can('planilla.savePlantilla')
            <div class="flex items-center gap-3 w-full mb-3">
                <x-secondary-button class="flex items-center gap-2 px-4 py-2 cursor-pointer" id="btn-open-modal" x-on:click="$dispatch('open-modal', 'modalPlanillaEntregable-modal')" x-data="">
                    <b>+</b>
                    <span>Agregar Entregable</span>
                </x-secondary-button>
            </div>
        @endcan

        <form id="savePlantilla" action="{{ route('planilla.savePlantilla') }}" method="POST" class="hidden">
            <input type="hidden" name="id_proyecto" value="{{ $proyecto->id }}">
            <div id="area-div"></div>
        </form>

        <hr class="my-4 border-gray-200">

        {{-- Tabla de Cobros Unificada --}}
        @include('planilla.cobros')

    {{-- MODAL: Porcentajes del Proyecto Planilla Base --}}
    <x-modal name="modalPorcentajesTipo5-modal" maxWidth="2xl" :closeOnOutsideClick="false" :closeOnEscape="true">
        <div class="p-6 space-y-4">
            <div class="border-b pb-2">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Porcentajes del Proyecto Planilla Base</h2>
                <p class="text-xs text-gray-500 mt-1">Porcentajes aplicados sobre el proyecto (administración, imprevistos, utilidad, etc.).</p>
            </div>

            @if($entregableTipo5)
                @if($configProyecto->has(1))
                    @php
                        $totalDesglose = 0;
                        $totalPorcentaje = 0;
                    @endphp
                    <div class="bg-green-50/60 border border-green-200 rounded-lg p-3">
                        <span class="text-xs text-green-700 font-medium block mb-2">Desglose por porcentajes</span>
                        <div class="grid grid-cols-[minmax(0,1fr)_55px_95px] sm:grid-cols-[minmax(0,1fr)_70px_110px] md:grid-cols-[minmax(0,1fr)_80px_120px] gap-2 text-xs font-semibold text-gray-600 border-b border-green-200 pb-2 mb-1">
                            <span>Concepto</span><span class="text-right">%</span><span class="text-right">Valor</span>
                        </div>
                        <ul class="space-y-1 mb-2">
                            @foreach($entregableTipo5->items as $item)
                                @php
                                    $porcentajeItem = (float) ($item['porcentage'] ?? 0);
                                    $montoItem = $configProyecto[1]->valor * ($porcentajeItem / 100);
                                    $enPesos = $item['en_pesos'] ?? 0;
                                    $totalDesglose += ($enPesos == 1) ? $porcentajeItem : $montoItem;
                                    $totalPorcentaje += ($enPesos == 1) ? 0 : $porcentajeItem;
                                @endphp
                                <li class="grid grid-cols-[minmax(0,1fr)_55px_95px] sm:grid-cols-[minmax(0,1fr)_70px_110px] md:grid-cols-[minmax(0,1fr)_80px_120px] gap-2 text-sm items-start">
                                    <span class="text-gray-700 min-w-0 break-words">
                                        {{ $item['concepto'] ?? '' }}
                                        @if((int)($item['es_contratista'] ?? 0) === 1)
                                            <span class="ml-1 inline-flex items-center gap-0.5 rounded-full bg-emerald-600 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white align-middle">
                                                <svg class="h-2 w-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                Pago Fijo
                                            </span>
                                        @endif
                                    </span>
                                    <span class="text-right text-gray-700 whitespace-nowrap">{{ ($enPesos == 0) ? $porcentajeItem . '%' : '-' }}</span>
                                    <span class="text-right font-semibold text-green-800 whitespace-nowrap">$ {{ number_format((($enPesos == 0) ? $montoItem : $porcentajeItem), 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="grid grid-cols-[minmax(0,1fr)_55px_95px] sm:grid-cols-[minmax(0,1fr)_70px_110px] md:grid-cols-[minmax(0,1fr)_80px_120px] gap-2 text-sm font-bold border-t border-green-200 pt-2">
                            <span class="text-gray-800">Total</span>
                            <span class="text-right text-gray-800 whitespace-nowrap">{{ $totalPorcentaje }}%</span>
                            <span class="text-right text-green-800 whitespace-nowrap">$ {{ number_format($totalDesglose, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @else
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-center">
                        <span class="text-sm text-gray-500">Acepta el Presupuesto Por Proyecto (Tipo 1) para ver el desglose con valores.</span>
                    </div>
                @endif
            @else
                <div class="config-block" data-tipo="3" data-id-proyecto="{{ $proyecto->id }}" data-kind="multi">
                    @if($dataConfigPorcentajes && $dataConfigPorcentajes->count())
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                            <span class="text-xs text-yellow-700 font-medium block mb-2">Porcentajes sugeridos ({{ $dataConfigPorcentajes->first()->año }})</span>
                            <ul class="suggested-list space-y-1 mb-3">
                                @foreach($dataConfigPorcentajes as $c)
                                    <li class="suggested-item flex items-center justify-between gap-2 text-sm" data-concepto="{{ $c->concepto }}">
                                        <span class="text-gray-700 flex-1">{{ $c->concepto }}</span>
                                        <div class="flex items-center gap-1">
                                            <input type="number" min="0" step="0.01" class="suggested-porcentage-input w-16 text-right border border-yellow-300 rounded px-1 py-0.5 font-semibold text-yellow-800 bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400" value="{{ $c->porcentage }}">
                                            @if ($c->en_pesos == 0) <span class="text-gray-500">%</span> @else <span class="text-gray-500">$</span> @endif
                                        </div>
                                        <input type="hidden" class="suggested-en-pesos" value="{{ $c->en_pesos }}">
                                        <label class="suggested-contratista-label inline-flex items-center cursor-pointer select-none" title="Si se activa, el valor queda aprobado automáticamente y nadie puede manipularlo.">
                                            <input type="checkbox" class="suggested-contratista-input peer sr-only">
                                            <span class="inline-flex items-center gap-1 rounded-full border border-gray-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-gray-600 transition-all hover:border-emerald-600 hover:text-emerald-700 peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500 peer-focus-visible:ring-offset-1">
                                                <svg class="h-2.5 w-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>Pago Fijo</span>
                                            </span>
                                        </label>
                                        <button type="button" class="remove-suggested-item text-red-500 hover:text-red-700 px-1" title="Eliminar">✕</button>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="flex justify-between text-sm font-bold border-t border-yellow-300 pt-2 mb-3">
                                <span class="text-gray-800">Total</span>
                                <span class="suggested-total text-yellow-800">{{ $dataConfigPorcentajes->where('en_pesos', 0)->sum('porcentage') }}%</span>
                            </div>
                            @can('planilla.saveConfigPlantilla')
                                <button type="button" class="btn-accept-config w-full bg-[#242e68] hover:bg-[#1a2150] text-white text-sm font-medium rounded-lg px-3 py-2" data-tipo="3">Aceptar configuración</button>
                            @endcan
                        </div>
                    @else
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-center">
                            <span class="text-sm text-gray-500">No hay porcentajes configurados.</span>
                        </div>
                    @endif
                </div>
            @endif

            <div class="flex justify-end pt-4 border-t">
                <button type="button" x-on:click="$dispatch('close-modal', 'modalPorcentajesTipo5-modal')" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded text-sm font-medium">Cerrar</button>
            </div>
        </div>
    </x-modal>

    @include('planilla.modalPlanillaEntregable')

@endsection

@section('scripts')
    <script>
        const unidades = @json($unidades);
        const entregablesFromDB = @json($planillaEntregables);
        const puedeEditarEntregables = @json(auth()->user()->can('planilla.savePlantilla'));
        window.hayCobros = @json($cobros['hay']);
    </script>
    <script src="{{ asset('js/planilla/create.js') }}?v={{ filemtime(public_path('js/planilla/create.js')) }}"></script>
    <script src="{{ asset('js/planilla/cobros.js') }}?v={{ filemtime(public_path('js/planilla/cobros.js')) }}"></script>
@endsection