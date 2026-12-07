<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Verifica que el usuario tenga una sesión activa y, si se especifica un rol
     * (por ejemplo, 'auth:admin'), valida que cuente con permisos suficientes.
     *
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $isApi   = $this->esPeticionApi($request);

        if (! $session->get('isLoggedIn') || empty($session->get('uid'))) {
            if ($isApi) {
                return service('response')
                    ->setStatusCode(ResponseInterface::HTTP_UNAUTHORIZED)
                    ->setJSON([
                        'error' => 'No autenticado. Inicia sesión para acceder a este recurso.',
                    ]);
            }

            return redirect()
                ->to(site_url('login'))
                ->with('error', 'Debes iniciar sesión para acceder a esta sección.');
        }

        if (! empty($arguments) && in_array('admin', $arguments, true)) {
            if ($session->get('rol') !== 'admin') {
                if ($isApi) {
                    return service('response')
                        ->setStatusCode(ResponseInterface::HTTP_FORBIDDEN)
                        ->setJSON([
                            'error' => 'Acceso denegado. Esta operación es exclusiva para administradores.',
                        ]);
                }

                return redirect()
                    ->to(site_url('/'))
                    ->with('error', 'No tienes permisos de administrador para acceder a esa sección.');
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function esPeticionApi(RequestInterface $request): bool
    {
        if ($request instanceof IncomingRequest && $request->isAJAX()) {
            return true;
        }

        $path = trim($request->getUri()->getPath(), '/');

        return $path === 'api'
            || str_starts_with($path, 'api/')
            || str_contains($path, '/api/');
    }
}
