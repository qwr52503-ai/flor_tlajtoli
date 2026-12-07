<?php

namespace App\Models;

use CodeIgniter\Model;

class InsigniaModel extends Model
{
    protected $table            = 'insignias';
    protected $primaryKey       = 'id_insignia';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nombre_insignia',
        'descripcion',
        'icono_url',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'nombre_insignia' => 'required|min_length[2]|max_length[100]',
        'descripcion'     => 'permit_empty|max_length[1000]',
        'icono_url'       => 'permit_empty|max_length[255]',
    ];

    protected $validationMessages = [
        'nombre_insignia' => [
            'required'   => 'El nombre de la insignia es obligatorio.',
            'min_length' => 'El nombre de la insignia debe tener al menos 2 caracteres.',
            'max_length' => 'El nombre de la insignia no puede exceder los 100 caracteres.',
        ],
        'descripcion' => [
            'max_length' => 'La descripción de la insignia no puede superar los 1000 caracteres.',
        ],
        'icono_url' => [
            'max_length' => 'La ruta del ícono no puede superar los 255 caracteres.',
        ],
    ];

    protected $skipValidation = false;
}
