<?php

namespace App\Models;

use CodeIgniter\Model;

class RachaModel extends Model
{
    protected $table            = 'rachas';
    protected $primaryKey       = 'id_racha';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'dias_consecutivos',
        'mejor_racha',
        'ultima_conexion',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'id_racha'          => 'permit_empty|is_natural_no_zero',
        'usuario_id'        => 'required|is_natural_no_zero|is_not_unique[usuarios.id_usuario]|is_unique[rachas.usuario_id,id_racha,{id_racha}]',
        'dias_consecutivos' => 'permit_empty|is_natural',
        'mejor_racha'       => 'permit_empty|is_natural',
    ];

    protected $validationMessages = [
        'usuario_id' => [
            'required'           => 'El identificador del usuario es obligatorio para registrar la racha.',
            'is_natural_no_zero' => 'El identificador del usuario debe ser un número entero positivo.',
            'is_not_unique'      => 'El usuario indicado no existe en el sistema.',
            'is_unique'          => 'Este usuario ya cuenta con un registro de racha activo.',
        ],
        'dias_consecutivos' => [
            'is_natural' => 'Los días consecutivos deben ser un número entero igual o mayor a 0.',
        ],
        'mejor_racha' => [
            'is_natural' => 'La mejor racha debe ser un número entero igual o mayor a 0.',
        ],
    ];

    protected $skipValidation = false;

    public function obtenerEstadoRacha(int $usuarioId): array
    {
        $row = $this->db->query(
            'SELECT IF(DATEDIFF(CURDATE(), DATE(ultima_conexion)) > 1, 0, dias_consecutivos) AS dias,
                    mejor_racha AS mejor,
                    (DATEDIFF(CURDATE(), DATE(ultima_conexion)) = 0 AND dias_consecutivos > 0) AS hoy
             FROM rachas
             WHERE usuario_id = ?',
            [$usuarioId]
        )->getRowArray();

        if (! $row) {
            return ['dias' => 0, 'mejor' => 0, 'hoy' => false];
        }

        return [
            'dias'  => (int) $row['dias'],
            'mejor' => (int) $row['mejor'],
            'hoy'   => (bool) $row['hoy'],
        ];
    }

    public function registrarActividad(int $usuarioId): void
    {
        $row = $this->db->query(
            'SELECT dias_consecutivos AS d, DATEDIFF(CURDATE(), DATE(ultima_conexion)) AS x
             FROM rachas
             WHERE usuario_id = ?',
            [$usuarioId]
        )->getRowArray();

        if (! $row) {
            $this->insert([
                'usuario_id'        => $usuarioId,
                'dias_consecutivos' => 1,
                'mejor_racha'       => 1,
            ]);

            return;
        }

        $dias = (int) $row['d'];
        $diff = (int) $row['x'];

        if ($dias === 0 || $diff > 1) {
            $dias = 1;
        } elseif ($diff === 1) {
            $dias++;
        } else {
            return;
        }

        $this->db->query(
            'UPDATE rachas SET dias_consecutivos = ?, mejor_racha = GREATEST(mejor_racha, ?) WHERE usuario_id = ?',
            [$dias, $dias, $usuarioId]
        );
    }
}
