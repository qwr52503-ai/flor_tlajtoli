<?php

namespace App\Models;

use CodeIgniter\Model;

class VocabularioModel extends Model
{
    protected $table            = 'vocabulario';
    protected $primaryKey       = 'id_vocabulario';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'termino_nahuatl',
        'traduccion_espanol',
        'categoria_gramatical',
        'imgreferencia',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'termino_nahuatl'      => 'required|min_length[1]|max_length[100]',
        'traduccion_espanol'   => 'required|min_length[1]|max_length[100]',
        'categoria_gramatical' => 'permit_empty|max_length[50]',
        'imgreferencia'        => 'permit_empty|max_length[255]',
    ];

    protected $validationMessages = [
        'termino_nahuatl' => [
            'required'   => 'El término en náhuatl es obligatorio.',
            'min_length' => 'El término en náhuatl no puede estar vacío.',
            'max_length' => 'El término en náhuatl no debe superar los 100 caracteres.',
        ],
        'traduccion_espanol' => [
            'required'   => 'La traducción al español es obligatoria.',
            'min_length' => 'La traducción al español no puede estar vacía.',
            'max_length' => 'La traducción al español no debe superar los 100 caracteres.',
        ],
        'categoria_gramatical' => [
            'max_length' => 'La categoría gramatical no debe superar los 50 caracteres (ejemplo: sustantivo, verbo).',
        ],
        'imgreferencia' => [
            'max_length' => 'La ruta de la imagen de referencia no debe superar los 255 caracteres.',
        ],
    ];

    protected $skipValidation = false;

    public function obtenerPorLeccion(int $leccionId): array
    {
        return $this->select('vocabulario.*')
            ->join('leccion_vocabulario lv', 'lv.vocabulario_id = vocabulario.id_vocabulario')
            ->where('lv.leccion_id', $leccionId)
            ->findAll();
    }

    public function obtenerConEstadoUsuario(int $usuarioId): array
    {
        return $this->db->table('vocabulario v')
            ->select("v.*, MIN(un.titulo_unidad) AS lista, COALESCE(MAX(p.estado = 'completada'), 0) AS aprendida")
            ->join('leccion_vocabulario lv', 'lv.vocabulario_id = v.id_vocabulario', 'left')
            ->join('lecciones l', 'l.id_leccion = lv.leccion_id', 'left')
            ->join('unidades un', 'un.id_unidad = l.unidad_id', 'left')
            ->join('progreso_usuario p', 'p.leccion_id = l.id_leccion AND p.usuario_id = ' . (int) $usuarioId, 'left')
            ->groupBy('v.id_vocabulario')
            ->orderBy('lista', 'ASC')
            ->orderBy('v.termino_nahuatl', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function obtenerPalabraDelDia(): ?array
    {
        $total = $this->countAll();
        if ($total === 0) {
            return null;
        }

        $offset = ((int) date('z')) % $total;

        return $this->orderBy('id_vocabulario', 'ASC')
            ->findAll(1, $offset)[0] ?? null;
    }

    public function buscarTerminos(string $termino, int $limite = 20): array
    {
        return $this->groupStart()
            ->like('termino_nahuatl', $termino)
            ->orLike('traduccion_espanol', $termino)
            ->groupEnd()
            ->findAll($limite);
    }
}
