<?php

namespace App\Models;

use CodeIgniter\Model;

class PuntosExperienciaModel extends Model
{
    protected $table            = 'puntos_experiencia';
    protected $primaryKey       = 'id_punto';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'cantidad',
        'motivo',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'usuario_id' => 'required|is_natural_no_zero|is_not_unique[usuarios.id_usuario]',
        'cantidad'   => 'required|integer|greater_than_equal_to[0]',
        'motivo'     => 'permit_empty|max_length[150]',
    ];

    protected $validationMessages = [
        'usuario_id' => [
            'required'           => 'El identificador del usuario es obligatorio para asignar puntos.',
            'is_natural_no_zero' => 'El identificador del usuario debe ser un número entero positivo.',
            'is_not_unique'      => 'El usuario indicado no existe en el sistema.',
        ],
        'cantidad' => [
            'required'              => 'La cantidad de puntos de experiencia es obligatoria.',
            'integer'               => 'La cantidad de puntos debe ser un número entero.',
            'greater_than_equal_to' => 'La cantidad de puntos no puede ser negativa. Ingresa 0 o un valor positivo.',
        ],
        'motivo' => [
            'max_length' => 'El motivo no puede superar los 150 caracteres.',
        ],
    ];

    protected $skipValidation = false;

    public function obtenerTotalPorUsuario(int $usuarioId): int
    {
        $row = $this->selectSum('cantidad', 'total')
            ->where('usuario_id', $usuarioId)
            ->first();

        return (int) ($row['total'] ?? 0);
    }
}
