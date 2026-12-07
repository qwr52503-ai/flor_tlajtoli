<?php

namespace App\Controllers\Api;

use App\Models\VocabularioModel;
use CodeIgniter\HTTP\ResponseInterface;

class VocabularioController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $palabras = (new VocabularioModel())->obtenerConEstadoUsuario($this->uid());

        return $this->jsonConCsrf([
            'data' => $palabras,
        ]);
    }

    public function palabraDia(): ResponseInterface
    {
        $palabra = (new VocabularioModel())->obtenerPalabraDelDia();

        return $this->jsonConCsrf([
            'data' => $palabra,
        ]);
    }

    public function buscar(): ResponseInterface
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 1) {
            return $this->jsonConCsrf([
                'data' => [],
            ]);
        }

        $resultados = (new VocabularioModel())->buscarTerminos($q, 20);

        return $this->jsonConCsrf([
            'data' => $resultados,
        ]);
    }
}
