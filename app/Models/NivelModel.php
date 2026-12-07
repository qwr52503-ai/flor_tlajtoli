<?php

namespace App\Models;

use CodeIgniter\Model;

class NivelModel extends Model
{
    protected $table            = 'niveles';
    protected $primaryKey       = 'id_nivel';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nombre_nivel',
        'orden',
        'descripcion',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'nombre_nivel' => 'required|min_length[2]|max_length[100]',
        'orden'        => 'required|is_natural_no_zero',
        'descripcion'  => 'permit_empty|max_length[1000]',
    ];

    protected $validationMessages = [
        'nombre_nivel' => [
            'required'   => 'El nombre del nivel es obligatorio. Por ejemplo: "Nivel 1".',
            'min_length' => 'El nombre del nivel debe tener al menos 2 caracteres.',
            'max_length' => 'El nombre del nivel no puede superar los 100 caracteres.',
        ],
        'orden' => [
            'required'           => 'El número de orden es obligatorio para ubicar el nivel en el curso.',
            'is_natural_no_zero' => 'El orden debe ser un número entero mayor a 0 (ejemplo: 1, 2, 3).',
        ],
        'descripcion' => [
            'max_length' => 'La descripción del nivel no puede exceder los 1000 caracteres.',
        ],
    ];

    protected $skipValidation = false;

    /**
     * Obtiene la jerarquía completa de niveles, unidades y lecciones con el progreso del usuario.
     */
    public function obtenerCursoConProgreso(int $usuarioId): array
    {
        $rows = $this->db->table('niveles n')
            ->select("n.id_nivel, n.nombre_nivel, un.id_unidad, un.titulo_unidad, l.id_leccion, l.titulo, COALESCE(p.estado, 'pendiente') AS estado, COALESCE(p.porcentaje, 0) AS porcentaje")
            ->join('unidades un', 'un.nivel_id = n.id_nivel', 'left')
            ->join('lecciones l', 'l.unidad_id = un.id_unidad', 'left')
            ->join('progreso_usuario p', 'p.leccion_id = l.id_leccion AND p.usuario_id = ' . (int) $usuarioId, 'left')
            ->orderBy('n.orden', 'ASC')
            ->orderBy('n.id_nivel', 'ASC')
            ->orderBy('un.numero_orden', 'ASC')
            ->orderBy('un.id_unidad', 'ASC')
            ->orderBy('l.orden', 'ASC')
            ->orderBy('l.id_leccion', 'ASC')
            ->get()
            ->getResultArray();

        $niveles = [];
        foreach ($rows as $r) {
            $idNivel = $r['id_nivel'];
            $niveles[$idNivel]['id_nivel']     = (int) $idNivel;
            $niveles[$idNivel]['nombre_nivel'] = $r['nombre_nivel'];

            if (empty($r['id_unidad'])) {
                continue;
            }

            $idUnidad = $r['id_unidad'];
            $niveles[$idNivel]['unidades'][$idUnidad]['id_unidad']     = (int) $idUnidad;
            $niveles[$idNivel]['unidades'][$idUnidad]['titulo_unidad'] = $r['titulo_unidad'];

            if (! empty($r['id_leccion'])) {
                $niveles[$idNivel]['unidades'][$idUnidad]['lecciones'][] = [
                    'id_leccion' => (int) $r['id_leccion'],
                    'titulo'     => $r['titulo'],
                    'estado'     => $r['estado'],
                    'porcentaje' => (float) $r['porcentaje'],
                ];
            }
        }

        $anteriorCompletado = true;
        $resultado          = [];

        foreach ($niveles as $nivel) {
            $desbloqueado         = $anteriorCompletado;
            $totalLeccionesNivel  = 0;
            $hechasLeccionesNivel = 0;

            $unidades = [];
            foreach ($nivel['unidades'] ?? [] as $unidad) {
                $lecciones = array_map(static function (array $l) use ($desbloqueado): array {
                    $l['bloqueada'] = ! $desbloqueado;

                    return $l;
                }, $unidad['lecciones'] ?? []);

                $unidad['lecciones'] = $lecciones;
                $unidad['total']     = count($lecciones);
                $unidad['hechas']    = count(array_filter(
                    $lecciones,
                    static fn (array $l): bool => $l['estado'] === 'completada'
                ));

                $totalLeccionesNivel  += $unidad['total'];
                $hechasLeccionesNivel += $unidad['hechas'];
                $unidades[]            = $unidad;
            }

            $completadoNivel = $totalLeccionesNivel === 0 || $hechasLeccionesNivel >= $totalLeccionesNivel;

            $nivel['unidades']              = $unidades;
            $nivel['total_lecciones']       = $totalLeccionesNivel;
            $nivel['lecciones_completadas'] = $hechasLeccionesNivel;
            $nivel['completado']            = $completadoNivel;
            $nivel['desbloqueado']          = $desbloqueado;

            $anteriorCompletado = $desbloqueado && $completadoNivel;
            $resultado[]        = $nivel;
        }

        return $resultado;
    }

    /**
     * Verifica si una lección pertenece a un nivel desbloqueado para el usuario actual.
     */
    public function esLeccionDesbloqueada(int $usuarioId, int $leccionId): bool
    {
        $curso = $this->obtenerCursoConProgreso($usuarioId);

        foreach ($curso as $nivel) {
            foreach ($nivel['unidades'] as $unidad) {
                foreach ($unidad['lecciones'] as $leccion) {
                    if ((int) $leccion['id_leccion'] === $leccionId) {
                        return (bool) $nivel['desbloqueado'];
                    }
                }
            }
        }

        return false;
    }
}
