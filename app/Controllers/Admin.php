<?php

namespace App\Controllers;

class Admin extends BaseController
{
    public function index(): string
    {
        return view('admin/index', [
            'titulo' => 'Panel de Administración – Tlajtoli',
            'usuario' => [
                'id'     => (int) session()->get('uid'),
                'nombre' => (string) session()->get('nombre'),
                'correo' => (string) session()->get('correo'),
                'rol'    => (string) session()->get('rol'),
            ],
        ]);
    }
}
