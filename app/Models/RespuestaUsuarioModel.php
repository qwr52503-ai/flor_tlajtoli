<?php

namespace App\Models;

use CodeIgniter\Model;

class RespuestaUsuarioModel extends Model
{
    protected $table            = 'respuestas_usuario';
    protected $primaryKey       = 'id_respuesta_usr';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'pregunta_id',
        'respuesta_dada',
        'es_correcta',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'usuario_id'     => 'required|is_natural_no_zero|is_not_unique[usuarios.id_usuario]',
        'pregunta_id'    => 'required|is_natural_no_zero|is_not_unique[preguntas.id_pregunta]',
        'respuesta_dada' => 'required',
        'es_correcta'    => 'required|in_list[0,1]',
    ];

    protected $validationMessages = [
        'usuario_id' => [
            'required'           => 'El identificador del usuario es obligatorio.',
            'is_natural_no_zero' => 'El identificador del usuario debe ser un número entero positivo.',
            'is_not_unique'      => 'El usuario indicado no existe en el sistema.',
        ],
        'pregunta_id' => [
            'required'           => 'El identificador de la pregunta es obligatorio.',
            'is_natural_no_zero' => 'El identificador de la pregunta debe ser un número entero positivo.',
            'is_not_unique'      => 'La pregunta indicada no existe.',
        ],
        'respuesta_dada' => [
            'required' => 'Debes enviar la respuesta del usuario; este campo no puede estar vacío.',
        ],
        'es_correcta' => [
            'required' => 'Debes indicar si la respuesta es correcta o incorrecta.',
            'in_list'  => 'El indicador de acierto debe ser 0 (incorrecta) o 1 (correcta).',
        ],
    ];

    protected $skipValidation = false;
}
