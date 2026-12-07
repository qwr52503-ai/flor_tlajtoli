<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificacionModel extends Model
{
    protected $table            = 'notificaciones';
    protected $primaryKey       = 'id_notificacion';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'mensaje',
        'leida',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'usuario_id' => 'required|is_natural_no_zero|is_not_unique[usuarios.id_usuario]',
        'mensaje'    => 'required|min_length[2]|max_length[1000]',
        'leida'      => 'permit_empty|in_list[0,1]',
    ];

    protected $validationMessages = [
        'usuario_id' => [
            'required'           => 'El identificador del usuario destinatario es obligatorio.',
            'is_natural_no_zero' => 'El identificador del usuario debe ser un número entero positivo.',
            'is_not_unique'      => 'El usuario destinatario no existe en el sistema.',
        ],
        'mensaje' => [
            'required'   => 'El mensaje de la notificación es obligatorio.',
            'min_length' => 'El mensaje es demasiado corto. Debe tener al menos 2 caracteres.',
            'max_length' => 'El mensaje excede el límite permitido de 1000 caracteres.',
        ],
        'leida' => [
            'in_list' => 'El estado de lectura debe ser 0 (no leída) o 1 (leída).',
        ],
    ];

    protected $skipValidation = false;
}
