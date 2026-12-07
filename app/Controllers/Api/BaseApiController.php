<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

abstract class BaseApiController extends BaseController
{
    protected function uid(): int
    {
        return (int) session()->get('uid');
    }

    protected function obtenerDatosEntrada(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        if (! empty($post)) {
            return $post;
        }

        $raw = $this->request->getRawInput();

        return is_array($raw) ? $raw : [];
    }

    protected function jsonConCsrf(array $payload, int $status = ResponseInterface::HTTP_OK): ResponseInterface
    {
        $hash                  = csrf_hash();
        $payload['csrf_token'] = csrf_token();
        $payload['csrf_hash']  = $hash;

        return $this->response
            ->setStatusCode($status)
            ->setHeader(csrf_header(), $hash)
            ->setJSON($payload);
    }
}
