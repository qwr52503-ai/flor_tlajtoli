<?php

namespace App\Models;

use CodeIgniter\Model;

class LeccionModel extends Model
{
    protected $table            = 'lecciones';
    protected $primaryKey       = 'id_leccion';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'unidad_id',
        'titulo',
        'contenido_teorico',
        'orden',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'unidad_id'         => 'required|is_natural_no_zero|is_not_unique[unidades.id_unidad]',
        'titulo'            => 'required|min_length[2]|max_length[150]',
        'contenido_teorico' => 'permit_empty',
        'orden'             => 'required|is_natural_no_zero',
    ];

    protected $validationMessages = [
        'unidad_id' => [
            'required'           => 'Debes asignar la lección a una unidad existente.',
            'is_natural_no_zero' => 'El identificador de la unidad debe ser un número entero positivo.',
            'is_not_unique'      => 'La unidad seleccionada no existe. Elige una unidad válida.',
        ],
        'titulo' => [
            'required'   => 'El título de la lección es obligatorio.',
            'min_length' => 'El título de la lección debe tener al menos 2 caracteres.',
            'max_length' => 'El título de la lección no puede superar los 150 caracteres.',
        ],
        'orden' => [
            'required'           => 'El orden de la lección es obligatorio.',
            'is_natural_no_zero' => 'El orden debe ser un número entero mayor a 0.',
        ],
    ];

    protected $skipValidation = false;

    /**
     * Obtiene una lección junto con su vocabulario asociado.
     */
    public function obtenerConVocabulario(int $idLeccion): ?array
    {
        $leccion = $this->find($idLeccion);
        if (! $leccion) {
            return null;
        }

        $vocabModel             = new VocabularioModel();
        $leccion['vocabulario'] = $vocabModel->obtenerPorLeccion($idLeccion);

        return $leccion;
    }
}
