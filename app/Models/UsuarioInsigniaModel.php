<?php

namespace App\Models;

use CodeIgniter\Model;

class UsuarioInsigniaModel extends Model
{
    protected $table            = 'usuario_insignias';
    protected $primaryKey       = 'id_usr_insignia';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'insignia_id',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'usuario_id'  => 'required|is_natural_no_zero|is_not_unique[usuarios.id_usuario]',
        'insignia_id' => 'required|is_natural_no_zero|is_not_unique[insignias.id_insignia]',
    ];

    protected $validationMessages = [
        'usuario_id' => [
            'required'           => 'El identificador del usuario es obligatorio para asignar una insignia.',
            'is_natural_no_zero' => 'El identificador del usuario debe ser un número entero positivo.',
            'is_not_unique'      => 'El usuario indicado no existe en el sistema.',
        ],
        'insignia_id' => [
            'required'           => 'Debes indicar la insignia que se asignará.',
            'is_natural_no_zero' => 'El identificador de la insignia debe ser un número entero positivo.',
            'is_not_unique'      => 'La insignia indicada no existe en el catálogo.',
        ],
    ];

    protected $skipValidation = false;

    public function obtenerPorUsuario(int $usuarioId): array
    {
        return $this->db->table('insignias i')
            ->select('i.nombre_insignia, i.descripcion, i.icono_url, ui.fecha_obtencion')
            ->join('usuario_insignias ui', 'ui.insignia_id = i.id_insignia')
            ->where('ui.usuario_id', $usuarioId)
            ->get()
            ->getResultArray();
    }

    public function otorgarPorNombre(int $usuarioId, string $nombreInsignia): ?string
    {
        $insignia = (new InsigniaModel())->where('nombre_insignia', $nombreInsignia)->first();
        if (! $insignia) {
            return null;
        }

        $this->db->query(
            'INSERT IGNORE INTO usuario_insignias (usuario_id, insignia_id) VALUES (?, ?)',
            [$usuarioId, (int) $insignia['id_insignia']]
        );

        return $this->db->affectedRows() > 0 ? $nombreInsignia : null;
    }
}
