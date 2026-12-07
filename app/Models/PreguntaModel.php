<?php

namespace App\Models;

use CodeIgniter\Model;

class PreguntaModel extends Model
{
    protected $table            = 'preguntas';
    protected $primaryKey       = 'id_pregunta';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'evaluacion_id',
        'enunciado',
        'tipo_pregunta',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'evaluacion_id' => 'required|is_natural_no_zero|is_not_unique[evaluaciones.id_evaluacion]',
        'enunciado'     => 'required|min_length[3]',
        'tipo_pregunta' => 'required|max_length[50]',
    ];

    protected $validationMessages = [
        'evaluacion_id' => [
            'required'           => 'Debes indicar la evaluación a la que pertenece esta pregunta.',
            'is_natural_no_zero' => 'El identificador de la evaluación debe ser un número entero positivo.',
            'is_not_unique'      => 'La evaluación indicada no existe. Selecciona una evaluación válida.',
        ],
        'enunciado' => [
            'required'   => 'El enunciado de la pregunta es obligatorio.',
            'min_length' => 'El enunciado es muy corto. Escribe al menos 3 caracteres.',
        ],
        'tipo_pregunta' => [
            'required'   => 'El tipo de pregunta es obligatorio (por ejemplo: opcion_multiple, abierta).',
            'max_length' => 'El tipo de pregunta no puede exceder los 50 caracteres.',
        ],
    ];

    protected $skipValidation = false;
}
