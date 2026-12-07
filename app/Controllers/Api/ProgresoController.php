<?php

namespace App\Controllers\Api;

use App\Models\LeccionModel;
use App\Models\LeccionVocabularioModel;
use App\Models\NivelModel;
use App\Models\ProgresoUsuarioModel;
use App\Models\PuntosExperienciaModel;
use App\Models\RachaModel;
use App\Models\UsuarioInsigniaModel;
use App\Models\VocabularioModel;
use CodeIgniter\HTTP\ResponseInterface;

class ProgresoController extends BaseApiController
{
    public function stats(): ResponseInterface
    {
        $stats = $this->calcularEstadisticas($this->uid());

        return $this->jsonConCsrf([
            'data' => $stats,
        ]);
    }

    public function completar(int $id): ResponseInterface
    {
        $leccion = (new LeccionModel())->find($id);
        if (! $leccion) {
            return $this->jsonConCsrf([
                'error' => 'La lección indicada no existe.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if (! (new NivelModel())->esLeccionDesbloqueada($this->uid(), $id)) {
            return $this->jsonConCsrf([
                'error'     => 'Completa todas las lecciones del nivel anterior para desbloquear este nivel.',
                'bloqueada' => true,
            ], ResponseInterface::HTTP_FORBIDDEN);
        }

        $datos = $this->obtenerDatosEntrada();

        $reglas = [
            'aciertos' => 'required|is_natural',
            'total'    => 'required|is_natural_no_zero',
        ];

        $mensajes = [
            'aciertos' => [
                'required'   => 'Debes enviar el número de aciertos obtenidos.',
                'is_natural' => 'El número de aciertos debe ser un entero igual o mayor a 0.',
            ],
            'total' => [
                'required'           => 'Debes enviar el total de preguntas respondidas.',
                'is_natural_no_zero' => 'El total de preguntas debe ser un número entero mayor a 0.',
            ],
        ];

        if (! $this->validateData($datos, $reglas, $mensajes)) {
            return $this->jsonConCsrf([
                'error'  => 'Los resultados de la práctica no son válidos.',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        $uid      = $this->uid();
        $total    = (int) $datos['total'];
        $aciertos = min((int) $datos['aciertos'], $total);
        $pct      = round(($aciertos / $total) * 100, 2);

        $progresoModel = new ProgresoUsuarioModel();
        $previo        = $progresoModel->obtenerPorUsuarioYLeccion($uid, $id);
        $yaCompletada  = $previo !== null && $previo['estado'] === 'completada';
        $estado        = ($pct >= 60 || $yaCompletada) ? 'completada' : 'en_progreso';
        $porcentaje    = max($pct, (float) ($previo['porcentaje'] ?? 0));

        if ($previo) {
            $progresoModel->update((int) $previo['id_progreso'], [
                'usuario_id' => $uid,
                'leccion_id' => $id,
                'estado'     => $estado,
                'porcentaje' => $porcentaje,
            ]);
        } else {
            $progresoModel->insert([
                'usuario_id' => $uid,
                'leccion_id' => $id,
                'estado'     => $estado,
                'porcentaje' => $porcentaje,
            ]);
        }

        $xp = ($aciertos * 10) + (! $yaCompletada && $estado === 'completada' ? 20 : 0);
        (new PuntosExperienciaModel())->insert([
            'usuario_id' => $uid,
            'cantidad'   => $xp,
            'motivo'     => "Práctica de lección {$id}",
        ]);

        (new RachaModel())->registrarActividad($uid);

        $stats        = $this->calcularEstadisticas($uid);
        $insigniaUsr  = new UsuarioInsigniaModel();
        $nuevas       = [];
        $completadas  = $progresoModel->contarCompletadas($uid);

        if ($completadas >= 1) {
            $nuevas[] = $insigniaUsr->otorgarPorNombre($uid, 'Primer paso');
        }
        if ($stats['dias'] >= 3) {
            $nuevas[] = $insigniaUsr->otorgarPorNombre($uid, 'Constante');
        }
        if ($stats['palabras'] >= 10) {
            $nuevas[] = $insigniaUsr->otorgarPorNombre($uid, 'Tlajtolli');
        }

        return $this->jsonConCsrf([
            'data' => [
                'xp'        => $xp,
                'aprobado'  => $estado === 'completada',
                'porcentaje' => $porcentaje,
                'insignias' => array_values(array_filter($nuevas)),
            ],
            'message' => $estado === 'completada'
                ? "¡Lección completada! Ganaste {$xp} XP."
                : "Práctica registrada (+{$xp} XP). Necesitas al menos 60% para completar la lección.",
        ]);
    }

    private function calcularEstadisticas(int $usuarioId): array
    {
        $racha = (new RachaModel())->obtenerEstadoRacha($usuarioId);

        return [
            'dias'           => $racha['dias'],
            'mejor'          => $racha['mejor'],
            'hoy'            => $racha['hoy'],
            'xp'             => (new PuntosExperienciaModel())->obtenerTotalPorUsuario($usuarioId),
            'palabras'       => (new LeccionVocabularioModel())->contarPalabrasAprendidas($usuarioId),
            'total_palabras' => (new VocabularioModel())->countAll(),
            'insignias'      => (new UsuarioInsigniaModel())->obtenerPorUsuario($usuarioId),
        ];
    }
}
