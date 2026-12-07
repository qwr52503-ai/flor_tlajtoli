<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\PerfilModel;
use App\Models\RachaModel;
use App\Models\UsuarioModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseController
{
    public function me(): ResponseInterface
    {
        $uid = session()->get('uid');
        if (! session()->get('isLoggedIn') || empty($uid)) {
            return $this->jsonConCsrf([
                'user' => null,
            ]);
        }

        $usuario = (new UsuarioModel())
            ->select('id_usuario, nombre, correo, rol')
            ->find((int) $uid);

        if (! $usuario) {
            session()->destroy();

            return $this->jsonConCsrf([
                'user' => null,
            ]);
        }

        return $this->jsonConCsrf([
            'user' => [
                'id'     => (int) $usuario['id_usuario'],
                'nombre' => $usuario['nombre'],
                'correo' => $usuario['correo'],
                'rol'    => $usuario['rol'],
            ],
        ]);
    }

    public function login(): ResponseInterface
    {
        $datos = $this->obtenerDatosEntrada();

        $correo     = strtolower(trim((string) ($datos['correo'] ?? '')));
        $contrasena = (string) ($datos['contrasena'] ?? '');

        $reglas = [
            'correo'     => 'required|valid_email|max_length[150]',
            'contrasena' => 'required|min_length[6]|max_length[255]',
        ];

        $mensajes = [
            'correo' => [
                'required'    => 'El correo electrónico es obligatorio.',
                'valid_email' => 'El formato del correo electrónico no es válido (ejemplo: usuario@dominio.com).',
                'max_length'  => 'El correo electrónico no puede superar los 150 caracteres.',
            ],
            'contrasena' => [
                'required'   => 'La contraseña es obligatoria.',
                'min_length' => 'La contraseña debe tener al menos 6 caracteres.',
                'max_length' => 'La contraseña excede la longitud máxima permitida.',
            ],
        ];

        if (! $this->validateData([
            'correo'     => $correo,
            'contrasena' => $contrasena,
        ], $reglas, $mensajes)) {
            return $this->jsonConCsrf([
                'error'  => 'Revisa los campos del formulario de inicio de sesión.',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        $usuario = (new UsuarioModel())->buscarPorCorreo($correo);

        if (! $usuario || ! password_verify($contrasena, $usuario['contrasena'])) {
            return $this->jsonConCsrf([
                'error' => 'Correo electrónico o contraseña incorrectos.',
            ], ResponseInterface::HTTP_UNAUTHORIZED);
        }

        $session = session();
        $session->regenerate(true);
        $session->set([
            'isLoggedIn' => true,
            'uid'        => (int) $usuario['id_usuario'],
            'nombre'     => $usuario['nombre'],
            'correo'     => $usuario['correo'],
            'rol'        => $usuario['rol'],
        ]);

        return $this->jsonConCsrf([
            'user' => [
                'id'     => (int) $usuario['id_usuario'],
                'nombre' => $usuario['nombre'],
                'correo' => $usuario['correo'],
                'rol'    => $usuario['rol'],
            ],
        ]);
    }

    public function register(): ResponseInterface
    {
        $datos = $this->obtenerDatosEntrada();

        $nombre     = trim((string) ($datos['nombre'] ?? ''));
        $correo     = strtolower(trim((string) ($datos['correo'] ?? '')));
        $contrasena = (string) ($datos['contrasena'] ?? '');

        $reglas = [
            'nombre'     => 'required|min_length[2]|max_length[100]',
            'correo'     => 'required|valid_email|max_length[150]|is_unique[usuarios.correo]',
            'contrasena' => 'required|min_length[6]|max_length[255]',
        ];

        $mensajes = [
            'nombre' => [
                'required'   => 'El nombre es obligatorio.',
                'min_length' => 'El nombre debe tener al menos 2 caracteres.',
                'max_length' => 'El nombre no puede superar los 100 caracteres.',
            ],
            'correo' => [
                'required'    => 'El correo electrónico es obligatorio.',
                'valid_email' => 'El formato del correo electrónico no es válido.',
                'max_length'  => 'El correo electrónico no puede superar los 150 caracteres.',
                'is_unique'   => 'Este correo electrónico ya está registrado.',
            ],
            'contrasena' => [
                'required'   => 'La contraseña es obligatoria.',
                'min_length' => 'La contraseña debe tener al menos 6 caracteres.',
                'max_length' => 'La contraseña no puede superar los 255 caracteres.',
            ],
        ];

        if (! $this->validateData([
            'nombre'     => $nombre,
            'correo'     => $correo,
            'contrasena' => $contrasena,
        ], $reglas, $mensajes)) {
            return $this->jsonConCsrf([
                'error'  => 'No se pudo completar el registro. Corrige los campos marcados.',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        $db           = db_connect();
        $usuarioModel = new UsuarioModel();
        $perfilModel  = new PerfilModel();
        $rachaModel   = new RachaModel();

        $db->transStart();

        $idUsuario = $usuarioModel->insert([
            'nombre'     => $nombre,
            'correo'     => $correo,
            'contrasena' => password_hash($contrasena, PASSWORD_DEFAULT),
            'rol'        => 'usuario',
        ], true);

        if ($idUsuario) {
            $perfilModel->insert(['usuario_id' => $idUsuario]);
            $rachaModel->insert(['usuario_id' => $idUsuario]);
        }

        $db->transComplete();

        if (! $idUsuario || ! $db->transStatus()) {
            return $this->jsonConCsrf([
                'error' => 'Ocurrió un error al registrar la cuenta. Inténtalo de nuevo.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $session = session();
        $session->regenerate(true);
        $session->set([
            'isLoggedIn' => true,
            'uid'        => (int) $idUsuario,
            'nombre'     => $nombre,
            'correo'     => $correo,
            'rol'        => 'usuario',
        ]);

        return $this->jsonConCsrf([
            'user' => [
                'id'     => (int) $idUsuario,
                'nombre' => $nombre,
                'correo' => $correo,
                'rol'    => 'usuario',
            ],
        ], ResponseInterface::HTTP_CREATED);
    }

    public function logout(): ResponseInterface
    {
        session()->destroy();

        return $this->jsonConCsrf([
            'ok' => true,
        ]);
    }

    private function obtenerDatosEntrada(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        return $this->request->getPost() ?? [];
    }

    private function jsonConCsrf(array $payload, int $status = ResponseInterface::HTTP_OK): ResponseInterface
    {
        $payload['csrf_token'] = csrf_token();
        $payload['csrf_hash']  = csrf_hash();

        return $this->response
            ->setStatusCode($status)
            ->setHeader(csrf_header(), csrf_hash())
            ->setJSON($payload);
    }
}
