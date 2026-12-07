<?php

namespace App\Models;

use CodeIgniter\Model;

class EvaluacionModel extends Model
{
    protected $table            = 'evaluaciones';
    protected $primaryKey       = 'id_evaluacion';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'leccion_id',
        'titulo_evaluacion',
        'puntaje_maximo',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'leccion_id'        => 'required|is_natural_no_zero|is_not_unique[lecciones.id_leccion]',
        'titulo_evaluacion' => 'required|min_length[2]|max_length[150]',
        'puntaje_maximo'    => 'required|is_natural_no_zero',
    ];

    protected $validationMessages = [
        'leccion_id' => [
            'required'           => 'Debes asociar la evaluación a una lección.',
            'is_natural_no_zero' => 'El identificador de la lección debe ser un número entero positivo.',
            'is_not_unique'      => 'La lección seleccionada no existe. Elige una lección válida.',
        ],
        'titulo_evaluacion' => [
            'required'   => 'El título de la evaluación es obligatorio.',
            'min_length' => 'El título de la evaluación debe tener al menos 2 caracteres.',
            'max_length' => 'El título de la evaluación no puede superar los 150 caracteres.',
        ],
        'puntaje_maximo' => [
            'required'           => 'El puntaje máximo es obligatorio.',
            'is_natural_no_zero' => 'El puntaje máximo debe ser un número entero mayor a 0.',
        ],
    ];

    protected $skipValidation = false;
}
