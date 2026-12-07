<?php

namespace App\Controllers\Api;

use App\Models\LeccionModel;
use App\Models\NivelModel;
use App\Models\ProgresoUsuarioModel;
use App\Models\PuntosExperienciaModel;
use App\Models\UnidadModel;
use App\Models\UsuarioModel;
use App\Models\VocabularioModel;
use CodeIgniter\HTTP\ResponseInterface;

class DashboardController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $db = db_connect();

        $xpRow = (new PuntosExperienciaModel())
            ->selectSum('cantidad', 'total')
            ->first();

        $totales = [
            'usuarios'            => (new UsuarioModel())->countAll(),
            'vocabulario'         => (new VocabularioModel())->countAll(),
            'lecciones'           => (new LeccionModel())->countAll(),
            'niveles'             => (new NivelModel())->countAll(),
            'unidades'            => (new UnidadModel())->countAll(),
            'progreso_completado' => (new ProgresoUsuarioModel())->where('estado', 'completada')->countAllResults(),
            'xp_total'            => (int) ($xpRow['total'] ?? 0),
        ];

        // Gráfica 1: Distribución de vocabulario por categoría gramatical
        $vocabCategoria = $db->table('vocabulario')
            ->select("COALESCE(NULLIF(TRIM(categoria_gramatical), ''), 'Sin categoría') AS etiqueta, COUNT(*) AS total")
            ->groupBy("COALESCE(NULLIF(TRIM(categoria_gramatical), ''), 'Sin categoría')", false)
            ->orderBy('total', 'DESC')
            ->get()
            ->getResultArray();

        // Gráfica 2: Puntos XP acumulados por usuario (Top 10)
        $xpPorUsuario = $db->table('usuarios u')
            ->select('u.nombre AS etiqueta, COALESCE(SUM(px.cantidad), 0) AS total')
            ->join('puntos_experiencia px', 'px.usuario_id = u.id_usuario', 'left')
            ->groupBy('u.id_usuario, u.nombre')
            ->orderBy('total', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        // Gráfica 3: Lecciones completadas por lección
        $progresoPorLeccion = $db->table('lecciones l')
            ->select("l.titulo AS etiqueta, COUNT(p.id_progreso) AS total")
            ->join('progreso_usuario p', "p.leccion_id = l.id_leccion AND p.estado = 'completada'", 'left')
            ->groupBy('l.id_leccion, l.titulo')
            ->orderBy('l.id_leccion', 'ASC')
            ->get()
            ->getResultArray();

        $formatearSerie = static fn (array $rows): array => [
            'labels' => array_map(static fn (array $r): string => (string) $r['etiqueta'], $rows),
            'values' => array_map(static fn (array $r): int => (int) $r['total'], $rows),
        ];

        return $this->jsonConCsrf([
            'data' => [
                'totales'  => $totales,
                'graficas' => [
                    'vocabulario_por_categoria' => $formatearSerie($vocabCategoria),
                    'xp_por_usuario'            => $formatearSerie($xpPorUsuario),
                    'progreso_por_leccion'      => $formatearSerie($progresoPorLeccion),
                ],
            ],
        ]);
    }
}
