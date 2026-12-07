<?php

namespace App\Models;

use CodeIgniter\Model;

class LeccionVocabularioModel extends Model
{
    protected $table            = 'leccion_vocabulario';
    protected $primaryKey       = 'id_leccion_vocabulario';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'leccion_id',
        'vocabulario_id',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'leccion_id'     => 'required|is_natural_no_zero|is_not_unique[lecciones.id_leccion]',
        'vocabulario_id' => 'required|is_natural_no_zero|is_not_unique[vocabulario.id_vocabulario]',
    ];

    protected $validationMessages = [
        'leccion_id' => [
            'required'           => 'Debes seleccionar una lección para asociar el vocabulario.',
            'is_natural_no_zero' => 'El identificador de la lección debe ser un número entero positivo.',
            'is_not_unique'      => 'La lección indicada no existe. Selecciona una lección válida.',
        ],
        'vocabulario_id' => [
            'required'           => 'Debes seleccionar una palabra del vocabulario.',
            'is_natural_no_zero' => 'El identificador del vocabulario debe ser un número entero positivo.',
            'is_not_unique'      => 'La palabra seleccionada no existe en el catálogo de vocabulario.',
        ],
    ];

    protected $skipValidation = false;

    public function contarPalabrasAprendidas(int $usuarioId): int
    {
        $row = $this->db->table('leccion_vocabulario lv')
            ->select('COUNT(DISTINCT lv.vocabulario_id) AS total')
            ->join('progreso_usuario p', "p.leccion_id = lv.leccion_id AND p.usuario_id = " . (int) $usuarioId . " AND p.estado = 'completada'")
            ->get()
            ->getRowArray();

        return (int) ($row['total'] ?? 0);
    }
}
