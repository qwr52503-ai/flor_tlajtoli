<?php

namespace App\Controllers\Api;

use App\Models\LeccionModel;
use App\Models\NivelModel;
use App\Models\VocabularioModel;
use CodeIgniter\HTTP\ResponseInterface;

class LeccionController extends BaseApiController
{
    public function show(int $id): ResponseInterface
    {
        $leccion = (new LeccionModel())->obtenerConVocabulario($id);
        if (! $leccion) {
            return $this->jsonConCsrf([
                'error' => 'La lección solicitada no fue encontrada.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if (! (new NivelModel())->esLeccionDesbloqueada($this->uid(), $id)) {
            return $this->jsonConCsrf([
                'error'     => 'Completa todas las lecciones del nivel anterior para desbloquear este nivel.',
                'bloqueada' => true,
            ], ResponseInterface::HTTP_FORBIDDEN);
        }

        return $this->jsonConCsrf([
            'data' => $leccion,
        ]);
    }

    public function quiz(int $id): ResponseInterface
    {
        $leccion = (new LeccionModel())->find($id);
        if (! $leccion) {
            return $this->jsonConCsrf([
                'error' => 'La lección solicitada no fue encontrada.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if (! (new NivelModel())->esLeccionDesbloqueada($this->uid(), $id)) {
            return $this->jsonConCsrf([
                'error'     => 'Completa todas las lecciones del nivel anterior para desbloquear este nivel.',
                'bloqueada' => true,
            ], ResponseInterface::HTTP_FORBIDDEN);
        }

        $vocabModel = new VocabularioModel();
        $palabras   = $vocabModel->obtenerPorLeccion($id);
        if ($palabras === []) {
            return $this->jsonConCsrf([
                'error' => 'Esta lección aún no tiene vocabulario asignado para practicar.',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $todas = array_values(array_unique(array_column(
            $vocabModel->select('traduccion_espanol')->findAll(),
            'traduccion_espanol'
        )));

        shuffle($palabras);
        $preguntas = [];

        foreach ($palabras as $palabra) {
            $distractores = array_values(array_diff($todas, [$palabra['traduccion_espanol']]));
            shuffle($distractores);

            $opciones = array_merge(array_slice($distractores, 0, 3), [$palabra['traduccion_espanol']]);
            shuffle($opciones);

            $preguntas[] = [
                'pregunta' => $palabra['termino_nahuatl'],
                'imagen'   => $palabra['imgreferencia'],
                'opciones' => $opciones,
                'correcta' => $palabra['traduccion_espanol'],
            ];
        }

        return $this->jsonConCsrf([
            'data' => $preguntas,
        ]);
    }
}
