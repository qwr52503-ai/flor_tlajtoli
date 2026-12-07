<?php

namespace App\Models;

use CodeIgniter\Model;

class ProgresoUsuarioModel extends Model
{
    protected $table            = 'progreso_usuario';
    protected $primaryKey       = 'id_progreso';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'leccion_id',
        'estado',
        'porcentaje',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'usuario_id' => 'required|is_natural_no_zero|is_not_unique[usuarios.id_usuario]',
        'leccion_id' => 'required|is_natural_no_zero|is_not_unique[lecciones.id_leccion]',
        'estado'     => 'required|in_list[pendiente,en_progreso,completada]',
        'porcentaje' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
    ];

    protected $validationMessages = [
        'usuario_id' => [
            'required'           => 'El identificador del usuario es obligatorio para guardar el progreso.',
            'is_natural_no_zero' => 'El identificador del usuario debe ser un número entero positivo.',
            'is_not_unique'      => 'El usuario indicado no existe en el sistema.',
        ],
        'leccion_id' => [
            'required'           => 'El identificador de la lección es obligatorio.',
            'is_natural_no_zero' => 'El identificador de la lección debe ser un número entero positivo.',
            'is_not_unique'      => 'La lección indicada no existe en el curso.',
        ],
        'estado' => [
            'required' => 'El estado del progreso es obligatorio.',
            'in_list'  => 'El estado no es válido. Usa "pendiente", "en_progreso" o "completada".',
        ],
        'porcentaje' => [
            'required'              => 'El porcentaje de avance es obligatorio.',
            'decimal'               => 'El porcentaje debe ser un valor numérico válido (ejemplo: 85.50).',
            'greater_than_equal_to' => 'El porcentaje no puede ser menor que 0.',
            'less_than_equal_to'    => 'El porcentaje no puede superar 100.',
        ],
    ];

    protected $skipValidation = false;

    public function obtenerPorUsuarioYLeccion(int $usuarioId, int $leccionId): ?array
    {
        return $this->where('usuario_id', $usuarioId)
            ->where('leccion_id', $leccionId)
            ->first();
    }

    public function contarCompletadas(int $usuarioId): int
    {
        return $this->where('usuario_id', $usuarioId)
            ->where('estado', 'completada')
            ->countAllResults();
    }
}
