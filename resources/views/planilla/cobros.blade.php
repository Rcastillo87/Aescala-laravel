@if ($cobros['activo'])
    @php
        $fmt = fn ($n) => '$ ' . number_format($n, 0, ',', '.');
        $badges = [
            'pendiente' => ['Pendiente',   'bg-gray-100 text-gray-600'],
            'cobrado'   => ['Por aprobar', 'bg-blue-100 text-blue-800'],
            'aprobado'  => ['Aprobado',    'bg-amber-100 text-amber-800'],
            'pagado'    => ['Pagado',      'bg-green-100 text-green-800'],
        ];
        $cols = 'xl:grid-cols-[minmax(0,1fr)_110px_160px_200px_160px_100px]';
        $labelClase = 'xl:hidden block text-xs font-medium text-gray-500 mb-1';
        $t = $cobros['totales'];
    @endphp

    <div id="seccion-cobros" class="mt-4 w-full rounded-2xl border-2 border-[#242e68] bg-white p-3 shadow-sm sm:p-4 relative">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <h2 class="text-lg font-bold text-[#242e68] sm:text-xl">Cobros del Proyecto</h2>
            <div class="flex items-center gap-2">
                @if(!empty($cobros['tipo5']) || !empty($cobros['entregables'][2]))
                    <a href="{{ route('planilla.pdfContratistas', $proyecto->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-colors shadow-sm text-xs font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        PDF Contratistas
                    </a>
                @endif
                @if(!empty($cobros['entregables'][3]))
                    <a href="{{ route('planilla.pdfCarpinteria', $proyecto->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition-colors shadow-sm text-xs font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        PDF Carpintería
                    </a>
                @endif
            </div>
        </div>

        <form id="formSaveCobros" action="{{ route('planilla.saveCobros') }}" method="POST" class="w-full">
            @csrf
            <input type="hidden" name="id_proyecto" value="{{ $proyecto->id }}">

            <div class="hidden gap-3 border-b border-gray-200 px-3 pb-2 text-xs font-semibold text-gray-500 xl:grid {{ $cols }}">
                <span>Concepto</span>
                <span class="text-right">Valor del ítem</span>
                <span>Forma de pago</span>
                <span>Confirmación</span>
                <span>Fecha(s) de pago</span>
                <span class="text-center">Estado</span>
            </div>

            {{-- BLOQUE ENTREGABLES --}}
            @if(!empty($cobros['entregables']))
                @foreach ($cobros['entregables'] as $tipo => $items)
                    @php
                        $tipoNombre = \App\Models\PlanillaEntregables::$txTipo[$tipo] ?? 'Desconocido';
                        $puedeEditarGrupo = collect($items)->every('puedeEditar');
                    @endphp

                    <div class="mt-4 mb-2 flex items-center justify-between border-b pb-1">
                        <div class="text-sm font-bold text-[#242e68] uppercase tracking-wide">
                            {{ $tipoNombre }}
                        </div>
                        @if($puedeEditarGrupo && auth()->user()->can('planilla.savePlantilla'))
                            <div class="flex items-center gap-2">
                                <button type="button" class="edit-entregable text-blue-600 hover:bg-blue-100 p-1 rounded text-xs font-medium flex items-center gap-1" data-tipo="{{ $tipo }}" title="Editar este grupo">✏️ Editar</button>
                                <button type="button" class="delete-entregable text-red-600 hover:bg-red-100 p-1 rounded text-xs font-medium flex items-center gap-1" data-tipo="{{ $tipo }}" title="Eliminar este grupo">🗑️ Eliminar</button>
                            </div>
                        @endif
                    </div>

                    <ul class="grid grid-cols-1 gap-3 lg:grid-cols-2 xl:mt-0 xl:grid-cols-1 xl:gap-0">
                        @foreach ($items as $it)
                            @php
                                [$badgeTxt, $badgeClase] = $badges[$it['estado']];
                                if ($it['estado'] === 'aprobado') $badgeTxt .= ' ' . $it['confirmacion'] . '%';
                            @endphp
                            <li class="cobro-item relative grid grid-cols-2 items-start gap-3 rounded-xl border border-gray-200 bg-white p-3 {{ $cols }} xl:items-center xl:rounded-none xl:border-0 xl:border-b xl:px-3 xl:py-2" data-idx="{{ $it['idx'] }}" data-tipo="{{ $it['tipo'] }}">

                                <div class="col-span-2 min-w-0 xl:col-span-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="min-w-0 break-words text-sm font-semibold text-gray-800">{{ $it['concepto'] }}</p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                {{ $it['cantidad'] }} {{ $unidades[$it['unidad']] ?? 'Unid' }} x {{ $fmt($it['valor_uni']) }} c/u
                                            </p>
                                            @if($it['porcentage'] > 0)
                                                <p class="text-xs text-blue-600 font-semibold mt-0.5">Porcentaje: {{ $it['porcentage'] }}%</p>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0 xl:hidden">
                                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badgeClase }}">{{ $badgeTxt }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="min-w-0 xl:text-right">
                                    <span class="{{ $labelClase }}">Valor del ítem</span>
                                    <p class="whitespace-nowrap text-sm font-semibold text-gray-700">{{ $fmt($it['tope']) }}</p>
                                </div>

                                @if(in_array((int)$it['tipo'], [1, 4], true))
                                    <div class="min-w-0"></div>
                                    <div class="col-span-2 min-w-0 xl:col-span-1"></div>
                                    <div class="min-w-0"></div>
                                @else
                                    <div class="min-w-0">
                                        <label class="{{ $labelClase }}">Forma de pago</label>
                                        <div class="forma-pago-group inline-flex w-full overflow-hidden rounded-lg border border-gray-300 {{ $it['canForma'] ? '' : 'hidden' }}" role="radiogroup">
                                            @foreach ([0 => 'No', 100 => '100%', 50 => '50%'] as $valForma => $txtForma)
                                                <label class="relative border-l border-gray-200 first:border-l-0 flex-1 cursor-pointer">
                                                    <input type="radio" class="peer sr-only forma-pago-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][forma_pago]" value="{{ $valForma }}" @checked($it['forma_pago'] === $valForma)>
                                                    <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">{{ $txtForma }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <span class="forma-pago-label h-10 flex items-center px-2 text-sm font-semibold text-gray-800 bg-gray-50 border border-gray-300 rounded-lg {{ $it['canForma'] ? 'hidden' : '' }}">
                                            @if($it['forma_pago'] == 100) 100% · {{ $fmt($it['tope']) }}
                                            @elseif($it['forma_pago'] == 50) 50% · 2 cuotas
                                            @else No
                                            @endif
                                        </span>
                                        <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][forma_pago]" class="forma-pago-hidden" value="{{ $it['forma_pago'] }}" {{ $it['canForma'] ? 'disabled' : '' }}>
                                    </div>

                                    <div class="col-span-2 min-w-0 xl:col-span-1">
                                        <span class="{{ $labelClase }}">Confirmación</span>
                                        @if($it['forma_pago'] == 0)
                                            <span class="h-10 flex items-center px-2 text-xs text-gray-400 italic">—</span>
                                        @elseif($it['confirmacion'] == 0 && $it['estado'] === 'pagado')
                                            <span class="h-10 flex items-center px-2 text-sm font-semibold text-green-800 bg-green-50 border border-green-300 rounded-lg">Pagado directo</span>
                                        @elseif($it['confirmacion'] == 0)
                                            <div class="confirm-wrapper">
                                                @if($it['canConfirm'])
                                                    @if($it['forma_pago'] == 100)
                                                        <div class="confirm-group flex w-full overflow-hidden rounded-lg border border-gray-300" role="radiogroup">
                                                            <label class="relative border-l border-gray-200 first:border-l-0 flex-1 cursor-pointer">
                                                                <input type="radio" class="peer sr-only confirm-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="100">
                                                                <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Aceptar 100%</span>
                                                            </label>
                                                            <label class="relative border-l border-gray-200 flex-1 cursor-pointer">
                                                                <input type="radio" class="peer sr-only confirm-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="50">
                                                                <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Bajar a 50%</span>
                                                            </label>
                                                        </div>
                                                    @elseif($it['forma_pago'] == 50)
                                                        <div class="confirm-group flex w-full overflow-hidden rounded-lg border border-gray-300" role="radiogroup">
                                                            <label class="relative flex-1 cursor-pointer">
                                                                <input type="radio" class="peer sr-only confirm-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="50">
                                                                <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Aceptar 50%</span>
                                                            </label>
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="h-10 flex items-center px-2 text-sm font-semibold text-gray-800 bg-gray-50 border border-gray-300 rounded-lg">Sin confirmar</span>
                                                @endif
                                            </div>
                                            <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" class="confirm-hidden" value="{{ $it['confirmacion'] }}" {{ $it['canConfirm'] ? 'disabled' : '' }}>
                                        @else
                                            <span class="h-10 flex items-center px-2 text-sm font-semibold text-green-800 bg-green-50 border border-green-300 rounded-lg">
                                                Confirmado {{ $it['confirmacion'] }}%
                                            </span>
                                            <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="{{ $it['confirmacion'] }}">
                                        @endif
                                        @if($it['confirmacion'] > 0 || $it['estado'] === 'pagado')
                                            <p class="mt-0.5 text-xs text-green-700">
                                                @if($it['confirmacion'] == 50)
                                                    @php
                                                        $cuota1 = (int) round($it['tope'] / 2);
                                                        $cuota2 = $it['tope'] - $cuota1;
                                                    @endphp
                                                    @if($cuota1 === $cuota2)
                                                        A pagar: {{ $fmt($cuota1) }} x 2 cuotas
                                                    @else
                                                        A pagar: {{ $fmt($cuota1) }} + {{ $fmt($cuota2) }}
                                                    @endif
                                                @else
                                                    A pagar: {{ $fmt($it['tope']) }}
                                                @endif
                                            </p>
                                        @endif
                                    </div>

                                    <div class="min-w-0">
                                        <label class="{{ $labelClase }}">Fecha(s) de pago</label>
                                        @if($it['confirmacion'] == 50)
                                            <input type="date" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_1]" value="{{ $it['fecha_pago_1'] }}" @disabled(!$it['canFecha1']) class="h-10 w-full rounded-lg border border-gray-300 px-2 text-sm mb-1 disabled:bg-gray-100 disabled:text-gray-500" title="Cuota 1">
                                            <div class="fecha-2-wrap {{ $it['confirmacion'] == 50 ? '' : 'hidden' }}">
                                                <input type="date" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_2]" value="{{ $it['fecha_pago_2'] }}" @disabled(!$it['canFecha2']) class="fecha-2-input h-10 w-full rounded-lg border border-gray-300 px-2 text-sm disabled:bg-gray-100 disabled:text-gray-500" title="Cuota 2">
                                            </div>
                                        @else
                                            <input type="date" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_1]" value="{{ $it['fecha_pago_1'] }}" @disabled(!$it['canFecha1']) class="h-10 w-full rounded-lg border border-gray-300 px-2 text-sm disabled:bg-gray-100 disabled:text-gray-500">
                                            <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_2]" value="">
                                        @endif
                                    </div>
                                @endif

                                <div class="hidden justify-center xl:flex">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badgeClase }}">{{ $badgeTxt }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            @endif

            {{-- BLOQUE TIPO 5 --}}
            @if(!empty($cobros['tipo5']))
                <div class="mt-6 mb-2 text-sm font-bold text-[#242e68] uppercase tracking-wide border-b pb-1">
                    Planilla Base de Proyecto
                </div>
                <ul class="grid grid-cols-1 gap-3 lg:grid-cols-2 xl:mt-0 xl:grid-cols-1 xl:gap-0">
                    @foreach ($cobros['tipo5'] as $it)
                        @php
                            [$badgeTxt, $badgeClase] = $badges[$it['estado']];
                            if ($it['estado'] === 'aprobado') $badgeTxt .= ' ' . $it['confirmacion'] . '%';
                            $pctTxt = rtrim(rtrim(number_format($it['porcentage'], 2, '.', ''), '0'), '.');
                        @endphp
                        <li class="cobro-item grid grid-cols-2 items-start gap-3 rounded-xl border border-gray-200 bg-white p-3 {{ $cols }} xl:items-center xl:rounded-none xl:border-0 xl:border-b xl:px-3 xl:py-2" data-idx="{{ $it['idx'] }}" data-tipo="{{ $it['tipo'] }}">
                            <div class="col-span-2 min-w-0 xl:col-span-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="min-w-0 break-words text-sm font-semibold text-gray-800">{{ $it['concepto'] }}</p>
                                        <p class="text-xs text-gray-500">{{ $it['en_pesos'] ? 'Valor fijo' : $pctTxt . '% del presupuesto' }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium xl:hidden {{ $badgeClase }}">{{ $badgeTxt }}</span>
                                </div>
                            </div>
                            <div class="min-w-0 xl:text-right"><span class="{{ $labelClase }}">Valor del ítem</span><p class="whitespace-nowrap text-sm font-semibold text-gray-700">{{ $fmt($it['tope']) }}</p></div>

                            <div class="min-w-0">
                                <label class="{{ $labelClase }}">Forma de pago</label>
                                <div class="forma-pago-group inline-flex w-full overflow-hidden rounded-lg border border-gray-300 {{ $it['canForma'] ? '' : 'hidden' }}" role="radiogroup">
                                    @foreach ([0 => 'No', 100 => '100%', 50 => '50%'] as $valForma => $txtForma)
                                        <label class="relative border-l border-gray-200 first:border-l-0 flex-1 cursor-pointer">
                                            <input type="radio" class="peer sr-only forma-pago-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][forma_pago]" value="{{ $valForma }}" @checked($it['forma_pago'] === $valForma)>
                                            <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">{{ $txtForma }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <span class="forma-pago-label h-10 flex items-center px-2 text-sm font-semibold text-gray-800 bg-gray-50 border border-gray-300 rounded-lg {{ $it['canForma'] ? 'hidden' : '' }}">
                                    @if($it['forma_pago'] == 100) 100% · {{ $fmt($it['tope']) }}
                                    @elseif($it['forma_pago'] == 50) 50% · 2 cuotas
                                    @else No
                                    @endif
                                </span>
                                <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][forma_pago]" class="forma-pago-hidden" value="{{ $it['forma_pago'] }}" {{ $it['canForma'] ? 'disabled' : '' }}>
                            </div>

                            <div class="col-span-2 min-w-0 xl:col-span-1">
                                <span class="{{ $labelClase }}">Confirmación</span>
                                @if($it['forma_pago'] == 0)
                                    <span class="h-10 flex items-center px-2 text-xs text-gray-400 italic">—</span>
                                @elseif($it['confirmacion'] == 0 && $it['estado'] === 'pagado')
                                    <span class="h-10 flex items-center px-2 text-sm font-semibold text-green-800 bg-green-50 border border-green-300 rounded-lg">Pagado directo</span>
                                @elseif($it['confirmacion'] == 0)
                                    <div class="confirm-wrapper">
                                        @if($it['canConfirm'])
                                            @if($it['forma_pago'] == 100)
                                                <div class="confirm-group flex w-full overflow-hidden rounded-lg border border-gray-300" role="radiogroup">
                                                    <label class="relative border-l border-gray-200 first:border-l-0 flex-1 cursor-pointer">
                                                        <input type="radio" class="peer sr-only confirm-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="100">
                                                        <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Aceptar 100%</span>
                                                    </label>
                                                    <label class="relative border-l border-gray-200 flex-1 cursor-pointer">
                                                        <input type="radio" class="peer sr-only confirm-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="50">
                                                        <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Bajar a 50%</span>
                                                    </label>
                                                </div>
                                            @elseif($it['forma_pago'] == 50)
                                                <div class="confirm-group flex w-full overflow-hidden rounded-lg border border-gray-300" role="radiogroup">
                                                    <label class="relative flex-1 cursor-pointer">
                                                        <input type="radio" class="peer sr-only confirm-input" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="50">
                                                        <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Aceptar 50%</span>
                                                    </label>
                                                </div>
                                            @endif
                                        @else
                                            <span class="h-10 flex items-center px-2 text-sm font-semibold text-gray-800 bg-gray-50 border border-gray-300 rounded-lg">Sin confirmar</span>
                                        @endif
                                    </div>
                                    <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" class="confirm-hidden" value="{{ $it['confirmacion'] }}" {{ $it['canConfirm'] ? 'disabled' : '' }}>
                                @else
                                    <span class="h-10 flex items-center px-2 text-sm font-semibold text-green-800 bg-green-50 border border-green-300 rounded-lg">
                                        Confirmado {{ $it['confirmacion'] }}%
                                    </span>
                                    <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][confirmacion]" value="{{ $it['confirmacion'] }}">
                                @endif
                                @if($it['confirmacion'] > 0 || $it['estado'] === 'pagado')
                                    <p class="mt-0.5 text-xs text-green-700">
                                        @if($it['confirmacion'] == 50)
                                            @php
                                                $cuota1 = (int) round($it['tope'] / 2);
                                                $cuota2 = $it['tope'] - $cuota1;
                                            @endphp
                                            @if($cuota1 === $cuota2)
                                                A pagar: {{ $fmt($cuota1) }} x 2 cuotas
                                            @else
                                                A pagar: {{ $fmt($cuota1) }} + {{ $fmt($cuota2) }}
                                            @endif
                                        @else
                                            A pagar: {{ $fmt($it['tope']) }}
                                        @endif
                                    </p>
                                @endif
                            </div>

                            <div class="min-w-0">
                                <label class="{{ $labelClase }}">Fecha(s) de pago</label>
                                @if($it['confirmacion'] == 50)
                                    <input type="date" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_1]" value="{{ $it['fecha_pago_1'] }}" @disabled(!$it['canFecha1']) class="h-10 w-full rounded-lg border border-gray-300 px-2 text-sm mb-1 disabled:bg-gray-100 disabled:text-gray-500" title="Cuota 1">
                                    <div class="fecha-2-wrap {{ $it['confirmacion'] == 50 ? '' : 'hidden' }}">
                                        <input type="date" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_2]" value="{{ $it['fecha_pago_2'] }}" @disabled(!$it['canFecha2']) class="fecha-2-input h-10 w-full rounded-lg border border-gray-300 px-2 text-sm disabled:bg-gray-100 disabled:text-gray-500" title="Cuota 2">
                                    </div>
                                @else
                                    <input type="date" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_1]" value="{{ $it['fecha_pago_1'] }}" @disabled(!$it['canFecha1']) class="h-10 w-full rounded-lg border border-gray-300 px-2 text-sm disabled:bg-gray-100 disabled:text-gray-500">
                                    <input type="hidden" name="cobros[{{ $it['tipo'] }}][{{ $it['idx'] }}][fecha_pago_2]" value="">
                                @endif
                            </div>

                            <div class="hidden justify-center xl:flex"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badgeClase }}">{{ $badgeTxt }}</span></div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($cobros['puedeGuardar'])
                <div class="mt-4 flex justify-end">
                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-5 py-2.5 font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:w-auto">Guardar cobros</button>
                </div>
            @endif
        </form>

        {{-- CONSOLIDADO --}}
        @if ($t['n_aprobados'] > 0)
            <div class="mt-5 border-t border-gray-200 pt-4">
                <h3 class="mb-3 text-base font-bold text-[#242e68] sm:text-lg">Consolidado de pagos</h3>
                <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="min-w-0 rounded-xl border border-blue-200 bg-blue-50 p-3"><p class="text-xs font-medium text-blue-700">Total inicial</p><p class="truncate text-lg font-bold text-blue-900">{{ $fmt($t['total_inicial']) }}</p></div>
                    <div class="min-w-0 rounded-xl border border-green-200 bg-green-50 p-3"><p class="text-xs font-medium text-green-700">Total pagado</p><p class="truncate text-lg font-bold text-green-900">{{ $fmt($t['pagado']) }}</p></div>
                    <div class="min-w-0 rounded-xl border border-amber-200 bg-amber-50 p-3"><p class="text-xs font-medium text-amber-700">Diferencia</p><p class="truncate text-lg font-bold text-amber-900">{{ $fmt($t['total_inicial'] - $t['pagado']) }}</p></div>
                </div>
            </div>
        @endif
    </div>
@endif