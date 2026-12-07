<?php

namespace App\Models;

use CodeIgniter\Model;

class UnidadModel extends Model
{
    protected $table            = 'unidades';
    protected $primaryKey       = 'id_unidad';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nivel_id',
        'titulo_unidad',
        'numero_orden',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'nivel_id'      => 'required|is_natural_no_zero|is_not_unique[niveles.id_nivel]',
        'titulo_unidad' => 'required|min_length[2]|max_length[150]',
        'numero_orden'  => 'required|is_natural_no_zero',
    ];

    protected $validationMessages = [
        'nivel_id' => [
            'required'           => 'Debes seleccionar el nivel al que pertenece la unidad.',
            'is_natural_no_zero' => 'El identificador del nivel debe ser un número entero positivo.',
            'is_not_unique'      => 'El nivel seleccionado no existe. Selecciona un nivel válido.',
        ],
        'titulo_unidad' => [
            'required'   => 'El título de la unidad es obligatorio.',
            'min_length' => 'El título de la unidad debe tener al menos 2 caracteres.',
            'max_length' => 'El título de la unidad no puede exceder los 150 caracteres.',
        ],
        'numero_orden' => [
            'required'           => 'El número de orden de la unidad es obligatorio.',
            'is_natural_no_zero' => 'El número de orden debe ser un número entero mayor a 0.',
        ],
    ];

    protected $skipValidation = false;
}
