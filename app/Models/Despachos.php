<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class Despachos extends Model
{
    use HasFactory;

    protected $table = 'inventario_solicituds';

    // Personalizar los nombres de las columnas de marca de tiempo
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'tipo',
        'codigo',
        'id_material',
        'id_user',
        'id_user_despacho',
        'id_proyecto',
        'cantidad',
        'valor_unidad',
        'valor_inventario',
        'cobro',
        'id_solicitud',
        'id_ref_devolucion'
    ];

    protected $appends = ['spanEstado', 'isCobro'];

    protected $casts = [
        'tipo' => 'integer',
    ];

    public static function generarCodigoUnico()
    {
        do {
            $codigo = strtoupper(Str::random(10)); // GUID de 10 caracteres
        } while (self::where('codigo', $codigo)->exists());

        return $codigo;
    }

    public function getSpanEstadoAttribute()
    {
        return '<span class="'.(self::$classTipo[(int)$this->tipo] ?? 'default-class').'">'
        . (self::$tipo[(int)$this->tipo] ?? 'Desconocido') . '</span>';
    }

    public function getIsCobroAttribute()
    {
        return ($this->cobro==1)?'<span class="span-green">SI</span>':'<span class="span-red">NO</span>';
    }

    public static $tipo = [
        1 => 'Despachado',
        2 => 'Devolucion'
    ];

    public static $classTipo = [
        1 => 'span-green',
        2 => 'span-red'
    ];

    // Relación con el modelo InventarioMaterial
    public function material()
    {
        return $this->belongsTo(InventarioMaterial::class, 'id_material');
    }

    public function ref_devolucion()
    {
        return $this->belongsTo(self::class, 'id_ref_devolucion');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function user_despacho()
    {
        return $this->belongsTo(User::class, 'id_user_despacho');
    }

    // Relación con el modelo Proyecto
    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'id_proyecto');
    }

    public function despachos(int $id, $codigo = null, $cobro = null)
    {

        $rawDate = config('database.default') === 'sqlite'
        ? "strftime('%Y-%m-%d', createdAt)"
        : "DATE_FORMAT(createdAt, '%Y-%m-%d')";

        $lista =  self::with(['user', 'user_despacho'])
                        ->where('id_proyecto', $id)
                        ->when($codigo, function ($query, $codigo) {
                            return $query->where('codigo', $codigo);
                        })
                        ->select('tipo', 'codigo', DB::raw("{$rawDate} as formattedDate"), 'id_user', 'id_user_despacho')
                        ->distinct()
                        ->get()
                        ->map(function ($item) {
                            return [
                                'tipo' => $item->tipo, // <-- AGREGADO
                                'codigo' => $item->codigo,
                                'createdAt' => $item->formattedDate,
                                'spanEstado' => $item->spanEstado,
                                'nombre_completo' => $item->user->nombre_completo,
                                'user_despacha' => $item->user_despacho?->nombre_completo
                            ];
                        })
                        ->toArray();

        $items = self::with(['material' => function($query) {
                            $query->select('id', 'nombre_material', 'tipo');
                        }])
                        ->with(['ref_devolucion' => function($query) {
                            $query->select('id', 'codigo');
                        }])
                        ->where('id_proyecto', $id)
                        ->when($codigo, function ($query, $codigo) {
                            return $query->where('codigo', $codigo);
                        })
                        ->select('id', 'id_ref_devolucion', 'codigo', 'tipo', 'id_material', 'cantidad', 'valor_unidad', 'cobro') // <-- AGREGADO 'tipo'
                        ->get()
                        ->map(function ($item) {
                            return [
                                'tipo' => $item->tipo, // <-- AGREGADO
                                'codigo' => $item->codigo,
                                'id_material' => $item->id_material,
                                'cantidad' => $item->cantidad,
                                'valor_unidad' => ($item->cobro==1)?$item->valor_unidad:0,
                                'isCobro' => $item->isCobro,
                                'nombre_material' => $item->material->nombre_material ?? null,
                                'spanTipo' => $item->material->spanTipo ?? null,
                                'tipo_material' => $item->material?->tipo,
                                'nombre_tipo' => $item->material?->tipo !== null
                                    ? $item->material->tipoMaterial
                                    : 'Sin tipo',
                                'ref_devolucion' => $item?->ref_devolucion?->codigo ?? '--'
                            ];
                        })
                        ->toArray();

        $data = [];
        foreach ($lista as $val1) {
            $despacho = [];
            foreach ($items as $val2) {
                // CAMBIO CLAVE: Validar código Y tipo para que no se mezclen
                if($val1['codigo'] == $val2['codigo'] && $val1['tipo'] == $val2['tipo']){
                    $despacho[] = $val2;
                }
            }
            $val1['items'] = $despacho;
            $data[] = $val1;
        }
        return $data;
    }

}
