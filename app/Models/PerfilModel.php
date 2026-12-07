<?php

namespace App\Models;

use CodeIgniter\Model;

class PerfilModel extends Model
{
    protected $table            = 'perfiles';
    protected $primaryKey       = 'id_perfil';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'foto_perfil',
        'biografia',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'usuario_id'  => 'required|is_natural_no_zero|is_not_unique[usuarios.id_usuario]',
        'foto_perfil' => 'permit_empty|max_length[255]',
        'biografia'   => 'permit_empty|max_length[1000]',
    ];

    protected $validationMessages = [
        'usuario_id' => [
            'required'           => 'El identificador del usuario es obligatorio para asociar el perfil.',
            'is_natural_no_zero' => 'El identificador del usuario debe ser un número entero positivo.',
            'is_not_unique'      => 'El usuario indicado no existe. Verifica que la cuenta haya sido creada previamente.',
        ],
        'foto_perfil' => [
            'max_length' => 'La ruta de la foto de perfil excede los 255 caracteres. Usa un nombre de archivo más corto.',
        ],
        'biografia' => [
            'max_length' => 'La biografía es demasiado extensa. Redúcela a un máximo de 1000 caracteres.',
        ],
    ];

    protected $skipValidation = false;

    public function obtenerPorUsuario(int $usuarioId): ?array
    {
        return $this->where('usuario_id', $usuarioId)->first();
    }
}
