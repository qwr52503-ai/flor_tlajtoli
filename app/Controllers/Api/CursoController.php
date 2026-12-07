<?php

namespace App\Controllers\Api;

use App\Models\NivelModel;
use CodeIgniter\HTTP\ResponseInterface;

class CursoController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $curso = (new NivelModel())->obtenerCursoConProgreso($this->uid());

        return $this->jsonConCsrf([
            'data' => $curso,
        ]);
    }
}
