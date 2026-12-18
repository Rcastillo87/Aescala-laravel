<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanillaEntregables extends Model
{
    use HasFactory;

    protected $table = 'planilla_entregables';
    public $timestamps = true;

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'id_proyecto',
        'tipo',
        'items',
        'id_user',
    ];

    protected $casts = [
        'id_proyecto' => 'integer',
        'tipo'        => 'integer',
        'items'       => 'array',
        'id_user'     => 'integer',
    ];

    public static $ClassSpanTipo = [
        1 => 'span-blue',
        2 => 'span-red',
        3 => 'span-green',
        4 => 'span-orange',
        5 => 'span-purple',
    ];

    public static $txTipo = [
        1 => 'Adicionales contrato',
        2 => 'Adicionales obra',
        3 => 'Adicionales de carpintería',
        4 => 'Adicional mesones',
        5 => 'Porcentajes del Proyecto',
    ];

    public function getSpanTipoAttribute()
    {
        return '<span class="' . (self::$ClassSpanTipo[$this->tipo] ?? 'default-class') . '">'
            . (self::$txTipo[$this->tipo] ?? 'Desconocido') . '</span>';
    }

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'id_proyecto', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public static function montoItem(array $item, float $valorBase): int
    {
        $valor = (float) ($item['porcentage'] ?? 0);

        if ((int) ($item['en_pesos'] ?? 0) === 1) {
            return (int) round($valor);
        }

        return (int) round($valorBase * ($valor / 100));
    }

    public static function normalizarCobro(array $item): array
    {
        $forma = (int) ($item['forma_pago'] ?? 0);
        $conf  = (int) ($item['confirmacion'] ?? 0);

        return [
            'forma_pago'       => in_array($forma, [50, 100], true) ? $forma : 0,
            'forma_pago_por'   => $item['forma_pago_por'] ?? null,
            'confirmacion'     => in_array($conf, [50, 100], true) ? $conf : 0,
            'confirmacion_por' => $item['confirmacion_por'] ?? null,
            'confirmacion_at'  => $item['confirmacion_at'] ?? null,
            'fecha_pago_1'     => !empty($item['fecha_pago_1']) ? $item['fecha_pago_1'] : null,
            'fecha_pago_1_por' => $item['fecha_pago_1_por'] ?? null,
            'fecha_pago_2'     => !empty($item['fecha_pago_2']) ? $item['fecha_pago_2'] : null,
            'fecha_pago_2_por' => $item['fecha_pago_2_por'] ?? null,
        ];
    }

    public static function valorAprobado(?int $valorCobrar, int $aprobacion): int
    {
        if (!$valorCobrar || $aprobacion <= 0) {
            return 0;
        }
        return (int) round($valorCobrar * $aprobacion / 100);
    }
}