<?php

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\PlanillaEntregables;
use App\Models\Otrosi;
use App\Models\ConfigPorcentajes;
use App\Models\ValorArea;
use App\Models\ValorAreaEnchape;
use App\Models\PlanillaValorProyecto;

use App\Http\Requests\SavePlantillaRequest;
use App\Http\Requests\SaveConfigPlantillaRequest;
use App\Http\Requests\SaveCobrosPlanillaRequest;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class PlanillaController extends Controller
{
    public function index($id)
    {
        Gate::authorize('planilla.index');
        $proyecto = Proyecto::findOrFail($id);
        $this->autorizarProyecto($proyecto);

        $departamentos = json_decode(file_get_contents(storage_path('json/jsonCityColombia.json')), true);
        $ubicacion = Proyecto::$ubicacion;

        $planillasDb = PlanillaEntregables::where('id_proyecto', $id)->get();

        $planillaEntregables = $planillasDb->whereIn('tipo', [1, 2, 3, 4])->map(function ($row) {
            return [
                'id_area'  => (int) $row->tipo,
                'areaText' => PlanillaEntregables::$txTipo[$row->tipo] ?? '',
                'items'    => collect($row->items ?? [])->map(function ($item) {
                    return [
                        'id'              => $item['id'] ?? null,
                        'material'        => $item['descripccion'] ?? '',
                        'cantidad'        => (float) ($item['cantidad'] ?? 0),
                        'valor_unitario'  => (int) ($item['valor_uni'] ?? 0),
                        'unidad'          => (int) ($item['unidad'] ?? 1),
                        'porcentage'      => (int) ($item['porcentage'] ?? 0),
                    ];
                })->values()->toArray(),
            ];
        })->values()->toArray();

        $entregableTipo5 = $planillasDb->where('tipo', 5)->first();
        $otroSi = $proyecto->otro_si()->where('estado', 1)->get();
        $valOtrosis = $proyecto->TotalOtroSi ?? 0;

        $tipos = collect(PlanillaEntregables::$txTipo)->except(5)->toArray();
        $unidades = Otrosi::$unidades;
        $areaProyecto = $proyecto->area_privada;

        $añoMax = ConfigPorcentajes::max('año');
        $dataConfigPorcentajes = ConfigPorcentajes::where('año', $añoMax)->get();

        $dataValorArea = ValorArea::where('area_min', '<=', $areaProyecto)->where('area_max', '>=', $areaProyecto)->latest('año')->first();
        $dataValorAreaEnchape = ValorAreaEnchape::where('area_min', '<=', $areaProyecto)->where('area_max', '>=', $areaProyecto)->latest('año')->first();

        $valoresProyecto = PlanillaValorProyecto::where('id_proyecto', $id)->get()->keyBy('tipo');
        $configProyecto = $valoresProyecto;

        $valorObraBlancaSugerido = null;
        if (!$configProyecto->has(4)) {
            $valorObraBlancaSugerido = $proyecto->entreProyecto()
                ->where('id_entregable', 1)
                ->selectRaw('COALESCE(SUM(valor_total * cantidad), 0) as total')
                ->value('total');
        }

        $cobros = $this->armarCobros($valoresProyecto->get(1), $planillasDb);

        $title = 'Planilla del Proyecto';

        return view('planilla.planillaProyecto',
            compact(
                'proyecto', 'departamentos', 'ubicacion', 'title',
                'planillaEntregables', 'otroSi', 'tipos', 'unidades',
                'configProyecto', 'dataValorArea', 'dataValorAreaEnchape',
                'dataConfigPorcentajes', 'valOtrosis', 'cobros',
                'valoresProyecto', 'entregableTipo5', 'valorObraBlancaSugerido'
            )
        );
    }

    public function savePlantilla(SavePlantillaRequest $request)
    {
        Gate::authorize('planilla.savePlantilla');
        $data = $request->validated();

        DB::beginTransaction();
        try {
            $userId     = Auth::id();
            $idProyecto = $data['id_proyecto'];

            $itemsPorTipo = [];
            if (!empty($data['entregables'])) {
                foreach ($data['entregables'] as $entregable) {
                    $tipo = (int) $entregable['id_area'];
                    $itemsPorTipo[$tipo][] = [
                        'unidad'       => (int) $entregable['unidad'],
                        'cantidad'     => (float) $entregable['cantidad'],
                        'valor_uni'    => (int) $entregable['valor_unitario'],
                        'descripccion' => $entregable['material'],
                        'porcentage'   => (int) ($entregable['porcentage'] ?? 0),
                    ];
                }
            }

            PlanillaEntregables::where('id_proyecto', $idProyecto)
                ->whereIn('tipo', [1, 2, 3, 4])
                ->whereNotIn('tipo', array_keys($itemsPorTipo) ?: [0])
                ->delete();

            foreach ($itemsPorTipo as $tipo => $items) {
                PlanillaEntregables::updateOrCreate(
                    ['id_proyecto' => $idProyecto, 'tipo' => $tipo],
                    ['id_user' => $userId, 'items' => $items]
                );
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Entregables guardados.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function saveConfigPlantilla(SaveConfigPlantillaRequest $request)
    {
        Gate::authorize('planilla.saveConfigPlantilla');
        $data = $request->validated();

        DB::beginTransaction();
        try {
            $userId = Auth::id();

            if ((int) $data['tipo'] === 3) {
                $cfg1 = PlanillaValorProyecto::where('id_proyecto', $data['id_proyecto'])->where('tipo', 1)->first();
                $valorBase = $cfg1 ? (float) $cfg1->valor : 0;

                $items = collect($data['conceptos'])->map(function ($c) use ($userId) {
                    $esContratista = !empty($c['es_contratista']) ? 1 : 0;

                    $item = [
                        'concepto'       => $c['concepto'],
                        'porcentage'     => $c['porcentage'],
                        'en_pesos'       => $c['en_pesos'],
                        'es_contratista' => $esContratista,
                    ];

                    if ($esContratista) {
                        $item['forma_pago']     = 100;
                        $item['forma_pago_por'] = $userId;
                    }

                    return $item;
                })->values()->toArray();

                PlanillaEntregables::updateOrCreate(
                    ['id_proyecto' => $data['id_proyecto'], 'tipo' => 5],
                    ['id_user' => $userId, 'items' => $items]
                );
            } else {
                PlanillaValorProyecto::updateOrCreate(
                    ['id_proyecto' => $data['id_proyecto'], 'tipo' => $data['tipo']],
                    ['id_user' => $userId, 'valor' => (int) $data['valor_config']]
                );
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Configuración guardada.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function deleteConfigPlantilla($idProyecto, $tipo)
    {
        Gate::authorize('planilla.deleteConfigPlantilla');

        DB::beginTransaction();
        try {
            if ((int) $tipo === 3) {
                PlanillaEntregables::where('id_proyecto', $idProyecto)->where('tipo', 5)->delete();
            } else {
                PlanillaValorProyecto::where('id_proyecto', $idProyecto)->where('tipo', $tipo)->delete();
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Configuración eliminada.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function saveCobros(SaveCobrosPlanillaRequest $request)
    {
        Gate::authorize('planilla.saveCobros');
        $data = $request->validated();

        $proyecto = Proyecto::findOrFail($data['id_proyecto']);
        $this->autorizarProyecto($proyecto);

        $user   = Auth::user();
        $userId = (int) $user->id;
        $puede  = $this->permisosCobroPorRol($user);
        $ahora  = now()->toDateTimeString();

        DB::beginTransaction();
        try {
            $cfg1 = PlanillaValorProyecto::where('id_proyecto', $proyecto->id)->where('tipo', 1)->lockForUpdate()->first();
            $valorBase = $cfg1 ? (float) $cfg1->valor : 0;

            foreach ($data['cobros'] as $tipoFila => $itemsCobros) {
                if (in_array((int)$tipoFila, [1, 4], true)) {
                    continue;
                }

                $planilla = PlanillaEntregables::where('id_proyecto', $proyecto->id)->where('tipo', $tipoFila)->lockForUpdate()->first();
                if (!$planilla) continue;

                $itemsGuardados = $planilla->items;
                $esTipo5 = ((int)$tipoFila === 5);

                foreach ($itemsCobros as $idx => $in) {
                    $idx = (int) $idx;
                    if (!isset($itemsGuardados[$idx])) continue;

                    $itemBase = $itemsGuardados[$idx];

                    if ($esTipo5 && (int)($itemBase['es_contratista'] ?? 0) === 1) {
                        continue;
                    }

                    $nombreItem = $esTipo5 ? ($itemBase['concepto'] ?? ($idx + 1)) : ($itemBase['descripccion'] ?? ($idx + 1));
                    $etq = 'Ítem "' . $nombreItem . '"';

                    $c = PlanillaEntregables::normalizarCobro($itemBase);

                    $revierte = array_key_exists('confirmacion', $in) && $in['confirmacion'] !== null
                        && (int) $in['confirmacion'] === 0 && $c['confirmacion'] > 0;

                    if ($revierte) {
                        $this->aplicarConfirmacion($c, $in, $etq, $puede['aprob'], $userId, $ahora);
                        $this->aplicarFormaPago($c, $in, $etq, $puede['valor'], $userId);
                    } else {
                        $this->aplicarFormaPago($c, $in, $etq, $puede['valor'], $userId);
                        $this->aplicarConfirmacion($c, $in, $etq, $puede['aprob'], $userId, $ahora);
                    }
                    $this->aplicarFecha1($c, $in, $etq, $puede['fecha'], $userId);
                    $this->aplicarFecha2($c, $in, $etq, $puede['fecha'], $userId);

                    $itemsGuardados[$idx] = array_merge($itemsGuardados[$idx], $c);
                }
                $planilla->items = array_values($itemsGuardados);
                $planilla->save();
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Cobros guardados.']);
        } catch (\DomainException $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function aplicarFormaPago(array &$c, array $in, string $etq, bool $rolPuede, int $userId): void
    {
        if (!array_key_exists('forma_pago', $in)) return;

        $nuevo = (int) $in['forma_pago'];
        if (!in_array($nuevo, [0, 50, 100], true)) {
            throw new \DomainException("$etq: forma de pago inválida.");
        }
        if ($nuevo === $c['forma_pago']) return;

        if (!$rolPuede || $c['confirmacion'] > 0 || $c['fecha_pago_1'] || $c['fecha_pago_2']) {
            throw new \DomainException("$etq: la forma de pago ya no se puede modificar. Recargue la página.");
        }

        $c['forma_pago']     = $nuevo;
        $c['forma_pago_por'] = $userId;
    }

    private function aplicarConfirmacion(array &$c, array $in, string $etq, bool $rolPuede, int $userId, string $ahora): void
    {
        if (!array_key_exists('confirmacion', $in) || $in['confirmacion'] === null) return;

        $nuevo = (int) $in['confirmacion'];
        if (!in_array($nuevo, [0, 50, 100], true)) {
            throw new \DomainException("$etq: confirmación inválida.");
        }
        if ($nuevo === $c['confirmacion']) return;

        if (!$rolPuede || $c['fecha_pago_1'] || $c['fecha_pago_2']) {
            throw new \DomainException("$etq: la confirmación ya no se puede modificar. Recargue la página.");
        }
        if ($nuevo > 0 && $c['forma_pago'] === 0) {
            throw new \DomainException("$etq: aún no hay forma de pago sugerida.");
        }
        if ($c['forma_pago'] === 50 && $nuevo === 100) {
            throw new \DomainException("$etq: si el contratista sugirió 50%, no se puede confirmar 100%.");
        }

        $c['confirmacion']     = $nuevo;
        $c['confirmacion_por'] = $userId;
        $c['confirmacion_at']  = $ahora;
    }

    private function aplicarFecha1(array &$c, array $in, string $etq, bool $rolPuede, int $userId): void
    {
        if (!array_key_exists('fecha_pago_1', $in)) return;

        $nueva = !empty($in['fecha_pago_1']) ? $in['fecha_pago_1'] : null;
        if ($nueva === $c['fecha_pago_1']) return;

        if (!$rolPuede) throw new \DomainException("$etq: la fecha de pago no se puede modificar.");
        if ($nueva !== null && $c['confirmacion'] <= 0) {
            throw new \DomainException("$etq: la fecha requiere confirmación previa.");
        }

        $c['fecha_pago_1']     = $nueva;
        $c['fecha_pago_1_por'] = $nueva !== null ? $userId : $c['fecha_pago_1_por'];
    }

    private function aplicarFecha2(array &$c, array $in, string $etq, bool $rolPuede, int $userId): void
    {
        if (!array_key_exists('fecha_pago_2', $in)) return;

        $nueva = !empty($in['fecha_pago_2']) ? $in['fecha_pago_2'] : null;

        // Si no es 50%, fecha_2 no aplica -> cleanup silencioso
        if ($c['confirmacion'] !== 50) {
            if ($c['fecha_pago_2'] !== null) {
                $c['fecha_pago_2'] = null;
            }
            return;
        }

        if ($nueva === $c['fecha_pago_2']) return;

        if (!$rolPuede) throw new \DomainException("$etq: la fecha de pago no se puede modificar.");

        $c['fecha_pago_2']     = $nueva;
        $c['fecha_pago_2_por'] = $nueva !== null ? $userId : $c['fecha_pago_2_por'];
    }

    private function permisosCobroPorRol($user): array
    {
        return [
            'valor' => (bool) ($user->isAdmin || $user->isContratista),
            'aprob' => (bool) ($user->isAdmin || $user->isColab),
            'fecha' => (bool) $user->isAdmin,
        ];
    }

    private function autorizarProyecto(Proyecto $proyecto): void
    {
        $user = Auth::user();
        if ($user->isAdmin) return;

        $permitido = ($user->isColab && (int) $proyecto->id_user === (int) $user->id)
            || ($user->isContratista && (int) $proyecto->id_user_obra_blanca === (int) $user->id);

        abort_unless($permitido, 403, 'No tiene acceso a este proyecto.');
    }

    private function armarCobros($valorProyecto, $planillasDb): array
    {
        $resultado = [
            'activo'       => true,
            'hay'          => false,
            'puedeGuardar' => false,
            'entregables'  => [],
            'tipo5'        => [],
            'totales' => ['cobrado' => 0, 'aprobado' => 0, 'pagado' => 0, 'por_pagar' => 0, 'n_aprobados' => 0, 'total_inicial' => 0],
        ];

        $puede     = $this->permisosCobroPorRol(Auth::user());
        $valorBase = $valorProyecto ? (float) $valorProyecto->valor : 0;

        foreach ($planillasDb as $planilla) {
            $tipo = $planilla->tipo;
            $esTipo5 = ($tipo == 5);
            $bloqueadoGrupo = false;

            foreach ($planilla->items as $item) {
                $c = PlanillaEntregables::normalizarCobro($item);
                if ($c['forma_pago'] > 0 || $c['confirmacion'] > 0 || $c['fecha_pago_1'] || $c['fecha_pago_2']) {
                    $bloqueadoGrupo = true;
                    break;
                }
            }

            foreach ($planilla->items as $idx => $item) {
                $tope = $esTipo5 ? PlanillaEntregables::montoItem($item, $valorBase) : (int)round(($item['cantidad'] ?? 0) * ($item['valor_uni'] ?? 0));
                $resultado['totales']['total_inicial'] += $tope;
                $c = PlanillaEntregables::normalizarCobro($item);

                $esSinAprobacion = in_array((int)$tipo, [1, 4], true);
                $esContratista   = $esTipo5 && (int)($item['es_contratista'] ?? 0) === 1;

                if ($esSinAprobacion) {
                    $c['forma_pago'] = 100; $c['confirmacion'] = 0;
                    $c['fecha_pago_1'] = null; $c['fecha_pago_2'] = null;
                    $bloqueado = true; $tieneValor = $tope > 0;
                    $canForma = $canConfirm = $canFecha1 = $canFecha2 = false;
                    $aprobado = $tope; $estado = 'pagado';
                    if ($tope > 0) {
                        $resultado['hay'] = true;
                        $resultado['totales']['cobrado']     += $tope;
                        $resultado['totales']['n_aprobados'] += 1;
                        $resultado['totales']['aprobado']    += $tope;
                        $resultado['totales']['pagado']      += $tope;
                    }
                } elseif ($esContratista) {
                    $c['forma_pago'] = 100; $c['confirmacion'] = 0;
                    $c['fecha_pago_1'] = null; $c['fecha_pago_2'] = null;
                    $bloqueado = true; $tieneValor = $tope > 0;
                    $canForma = $canConfirm = $canFecha1 = $canFecha2 = false;
                    $aprobado = $tope; $estado = 'pagado';
                    if ($tope > 0) {
                        $resultado['hay'] = true;
                        $resultado['totales']['cobrado']     += $tope;
                        $resultado['totales']['n_aprobados'] += 1;
                        $resultado['totales']['aprobado']    += $tope;
                        $resultado['totales']['pagado']      += $tope;
                    }
                } else {
                    $forma = $c['forma_pago'];
                    $conf  = $c['confirmacion'];

                    $canForma   = $puede['valor'] && $conf === 0 && !$c['fecha_pago_1'] && !$c['fecha_pago_2'];
                    $canConfirm = $puede['aprob'] && $forma > 0 && $conf === 0 && !$c['fecha_pago_1'] && !$c['fecha_pago_2'];
                    $canFecha1  = $puede['fecha'] && $conf > 0;
                    $canFecha2  = $puede['fecha'] && $conf === 50;

                    if ($forma == 0) {
                        $estado = 'pendiente'; $bloqueado = false; $aprobado = 0; $tieneValor = false;
                    } elseif ($conf == 0) {
                        $estado = 'cobrado'; $bloqueado = false; $aprobado = 0; $tieneValor = true;
                        $resultado['hay'] = true;
                        $resultado['totales']['cobrado'] += $tope;
                    } else {
                        $aprobado = $tope; $tieneValor = true;
                        $resultado['hay'] = true;
                        $resultado['totales']['cobrado']     += $tope;
                        $resultado['totales']['n_aprobados'] += 1;
                        $resultado['totales']['aprobado']    += $tope;

                        if ($conf === 100) {
                            if ($c['fecha_pago_1']) {
                                $resultado['totales']['pagado'] += $tope; $estado = 'pagado'; $bloqueado = true;
                            } else {
                                $resultado['totales']['por_pagar'] += $tope; $estado = 'aprobado'; $bloqueado = false;
                            }
                        } else {
                            $cuota1 = (int) round($tope / 2);
                            $cuota2 = $tope - $cuota1;
                            if ($c['fecha_pago_1']) $resultado['totales']['pagado'] += $cuota1;
                            else $resultado['totales']['por_pagar'] += $cuota1;
                            if ($c['fecha_pago_2']) $resultado['totales']['pagado'] += $cuota2;
                            else $resultado['totales']['por_pagar'] += $cuota2;
                            $estado = ($c['fecha_pago_1'] && $c['fecha_pago_2']) ? 'pagado' : 'aprobado';
                            $bloqueado = ($estado === 'pagado');
                        }
                    }
                    if ($canForma || $canConfirm || $canFecha1 || $canFecha2) $resultado['puedeGuardar'] = true;
                }

                $datosItem = [
                    'tipo'           => $tipo,
                    'idx'            => $idx,
                    'concepto'       => $esTipo5 ? ($item['concepto'] ?? 'Sin concepto') : ($item['descripccion'] ?? ''),
                    'en_pesos'       => $esTipo5 && (int)($item['en_pesos'] ?? 0) === 1,
                    'cantidad'       => $esTipo5 ? 0 : (float)($item['cantidad'] ?? 0),
                    'unidad'         => $esTipo5 ? 0 : (int)($item['unidad'] ?? 1),
                    'valor_uni'      => $esTipo5 ? 0 : (int)($item['valor_uni'] ?? 0),
                    'porcentage'     => (float)($item['porcentage'] ?? 0),
                    'tope'           => $tope,
                    'forma_pago'     => $c['forma_pago'],
                    'confirmacion'   => $c['confirmacion'],
                    'fecha_pago_1'   => $c['fecha_pago_1'],
                    'fecha_pago_2'   => $c['fecha_pago_2'],
                    'valor_aprobado' => $aprobado,
                    'estado'         => $estado,
                    'canForma'       => $canForma,
                    'canConfirm'     => $canConfirm,
                    'canFecha1'      => $canFecha1,
                    'canFecha2'      => $canFecha2,
                    'puedeEditar'    => !$bloqueadoGrupo,
                ];

                if ($esTipo5) $resultado['tipo5'][] = $datosItem;
                else $resultado['entregables'][$tipo][] = $datosItem;
            }
        }
        return $resultado;
    }

    public function pdfContratistas($idProyecto)
    {
        Gate::authorize('planilla.pdfConfigPlanilla');

        $proyecto = Proyecto::findOrFail($idProyecto);
        $valoresProyecto = PlanillaValorProyecto::where('id_proyecto', $idProyecto)->get()->keyBy('tipo');

        $valorBase = 0;
        if (isset($valoresProyecto[1])) $valorBase = (float) $valoresProyecto[1]->valor;

        // Planilla Base (tipo 5)
        $entregableTipo5 = PlanillaEntregables::where('id_proyecto', $idProyecto)->where('tipo', 5)->first();
        $porcentajes = [];
        $totalDesglose = 0;
        if ($entregableTipo5) {
            foreach ($entregableTipo5->items ?? [] as $item) {
                $porcentaje = (float) ($item['porcentage'] ?? 0);
                $montoCalculado = ((int) ($item['en_pesos'] ?? 0) === 0) ? $valorBase * ($porcentaje / 100) : $porcentaje;
                $porcentajes[] = [
                    'concepto'   => $item['concepto'] ?? 'Sin concepto',
                    'porcentaje' => $porcentaje,
                    'monto'      => $montoCalculado,
                    'en_pesos'   => $item['en_pesos'] ?? 0,
                ];
                $totalDesglose += $montoCalculado;
            }
        }

        // Adicionales de Obra (tipo 2)
        $dataTipo2 = PlanillaEntregables::where('id_proyecto', $idProyecto)->where('tipo', 2)->first();
        $adicionales = [];
        $valorTotal = 0;
        if ($dataTipo2) {
            foreach ($dataTipo2->items ?? [] as $item) {
                $val = (int) ($item['valor_uni'] ?? 0) * (float) ($item['cantidad'] ?? 0);
                $adicionales[] = [
                    'descripcion'    => $item['descripccion'] ?? '',
                    'cantidad'       => $item['cantidad'] ?? 0,
                    'valor_unitario' => (int) ($item['valor_uni'] ?? 0),
                    'valor_total'    => $val,
                    'unidad'         => $item['unidad'] ?? 1,
                ];
                $valorTotal += $val;
            }
        }

        $unidades = Otrosi::$unidades;

        $pdf = Pdf::loadView('planilla.pdfContratistas',
            compact('proyecto', 'valorBase', 'porcentajes', 'totalDesglose', 'adicionales', 'valorTotal', 'unidades'));

        return $pdf->stream('reporte-contratistas-' . $proyecto->id . '.pdf');
    }

    public function pdfCarpinteria($idProyecto)
    {
        Gate::authorize('planilla.pdfConfigPlanilla');

        $proyecto = Proyecto::findOrFail($idProyecto);
        $valoresProyecto = PlanillaValorProyecto::where('id_proyecto', $idProyecto)->get()->keyBy('tipo');

        $valorBase = 0;
        if (isset($valoresProyecto[1])) $valorBase = (float) $valoresProyecto[1]->valor;

        // Adicionales de Carpintería (tipo 3)
        $dataTipo3 = PlanillaEntregables::where('id_proyecto', $idProyecto)->where('tipo', 3)->first();
        $adicionales = [];
        $valorTotal = 0;
        if ($dataTipo3) {
            foreach ($dataTipo3->items ?? [] as $item) {
                $val = (int) ($item['valor_uni'] ?? 0) * (float) ($item['cantidad'] ?? 0);
                $adicionales[] = [
                    'descripcion'    => $item['descripccion'] ?? '',
                    'cantidad'       => $item['cantidad'] ?? 0,
                    'valor_unitario' => (int) ($item['valor_uni'] ?? 0),
                    'porcentage'     => (int) ($item['porcentage'] ?? 0),
                    'valor_total'    => $val,
                    'unidad'         => $item['unidad'] ?? 1,
                ];
                $valorTotal += $val;
            }
        }

        $unidades = Otrosi::$unidades;

        $pdf = Pdf::loadView('planilla.pdfCarpinteria',
            compact('proyecto', 'valorBase', 'adicionales', 'valorTotal', 'unidades'));

        return $pdf->stream('reporte-carpinteria-' . $proyecto->id . '.pdf');
    }

}