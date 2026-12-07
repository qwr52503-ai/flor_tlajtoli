<?php

namespace App\Controllers;

use App\Models\PerfilModel;
use App\Models\RachaModel;
use App\Models\UsuarioModel;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function login(): string|RedirectResponse
    {
        if (session()->get('isLoggedIn')) {
            return $this->redirigirSegunRol();
        }

        return view('auth/login', [
            'modo' => 'login',
        ]);
    }

    public function register(): string|RedirectResponse
    {
        if (session()->get('isLoggedIn')) {
            return $this->redirigirSegunRol();
        }

        return view('auth/login', [
            'modo' => 'register',
        ]);
    }

    public function attemptLogin(): RedirectResponse
    {
        $reglas = [
            'correo'     => 'required|valid_email|max_length[150]',
            'contrasena' => 'required|min_length[6]|max_length[255]',
        ];

        $mensajes = [
            'correo' => [
                'required'    => 'El correo electrónico es obligatorio. Ingresa el correo con el que te registraste.',
                'valid_email' => 'El formato del correo electrónico no es válido. Ejemplo: usuario@correo.com.',
                'max_length'  => 'El correo electrónico no puede superar los 150 caracteres.',
            ],
            'contrasena' => [
                'required'   => 'La contraseña es obligatoria. Ingresa tu contraseña para continuar.',
                'min_length' => 'La contraseña debe tener al menos 6 caracteres.',
                'max_length' => 'La contraseña excede la longitud máxima permitida.',
            ],
        ];

        if (! $this->validate($reglas, $mensajes)) {
            return redirect()
                ->to(site_url('login'))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $correo     = strtolower(trim((string) $this->request->getPost('correo')));
        $contrasena = (string) $this->request->getPost('contrasena');

        $usuarioModel = new UsuarioModel();
        $usuario      = $usuarioModel->buscarPorCorreo($correo);

        if (! $usuario || ! password_verify($contrasena, $usuario['contrasena'])) {
            return redirect()
                ->to(site_url('login'))
                ->withInput()
                ->with('error', 'El correo electrónico o la contraseña son incorrectos. Verifica tus datos e inténtalo nuevamente.');
        }

        $this->iniciarSesionUsuario($usuario);

        return $this->redirigirSegunRol();
    }

    public function attemptRegister(): RedirectResponse
    {
        $nombre     = trim((string) $this->request->getPost('nombre'));
        $correo     = strtolower(trim((string) $this->request->getPost('correo')));
        $contrasena = (string) $this->request->getPost('contrasena');
        $confirmar  = (string) $this->request->getPost('contrasena_confirm');

        $reglas = [
            'nombre'             => 'required|min_length[2]|max_length[100]',
            'correo'             => 'required|valid_email|max_length[150]|is_unique[usuarios.correo]',
            'contrasena'         => 'required|min_length[6]|max_length[255]',
            'contrasena_confirm' => 'required|matches[contrasena]',
        ];

        $mensajes = [
            'nombre' => [
                'required'   => 'El nombre es obligatorio. Ingresa tu nombre completo o un alias.',
                'min_length' => 'El nombre debe tener al menos 2 caracteres.',
                'max_length' => 'El nombre no puede exceder los 100 caracteres.',
            ],
            'correo' => [
                'required'    => 'El correo electrónico es obligatorio.',
                'valid_email' => 'Ingresa un correo electrónico válido (ejemplo: nombre@dominio.com).',
                'max_length'  => 'El correo electrónico no puede exceder los 150 caracteres.',
                'is_unique'   => 'Este correo electrónico ya está registrado. Inicia sesión o utiliza otro correo.',
            ],
            'contrasena' => [
                'required'   => 'Debes establecer una contraseña.',
                'min_length' => 'La contraseña debe tener al menos 6 caracteres.',
                'max_length' => 'La contraseña no puede superar los 255 caracteres.',
            ],
            'contrasena_confirm' => [
                'required' => 'Confirma tu contraseña para continuar.',
                'matches'  => 'Las contraseñas no coinciden. Vuelve a escribir ambas contraseñas iguales.',
            ],
        ];

        if (! $this->validateData([
            'nombre'             => $nombre,
            'correo'             => $correo,
            'contrasena'         => $contrasena,
            'contrasena_confirm' => $confirmar,
        ], $reglas, $mensajes)) {
            return redirect()
                ->to(site_url('registro'))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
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
            return redirect()
                ->to(site_url('registro'))
                ->withInput()
                ->with('error', 'No se pudo completar el registro. Inténtalo de nuevo más tarde.');
        }

        $this->iniciarSesionUsuario([
            'id_usuario' => (int) $idUsuario,
            'nombre'     => $nombre,
            'correo'     => $correo,
            'rol'        => 'usuario',
        ]);

        return redirect()
            ->to(site_url('/'))
            ->with('success', 'Cuenta creada correctamente. ¡Bienvenido a Tlajtoli!');
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()
            ->to(site_url('login'))
            ->with('success', 'Has cerrado sesión correctamente.');
    }

    private function iniciarSesionUsuario(array $usuario): void
    {
        $session = session();
        $session->regenerate(true);
        $session->set([
            'isLoggedIn' => true,
            'uid'        => (int) $usuario['id_usuario'],
            'nombre'     => $usuario['nombre'],
            'correo'     => $usuario['correo'] ?? '',
            'rol'        => $usuario['rol'],
        ]);
    }

    private function redirigirSegunRol(): RedirectResponse
    {
        if (session()->get('rol') === 'admin') {
            return redirect()->to(site_url('admin'));
        }

        return redirect()->to(site_url('/'));
    }
}
