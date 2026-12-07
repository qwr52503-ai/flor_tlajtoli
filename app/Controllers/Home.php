<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('curso/index', [
            'titulo' => 'Explorar curso – Tlajtoli',
            'usuario' => [
                'id'     => (int) session()->get('uid'),
                'nombre' => (string) session()->get('nombre'),
                'correo' => (string) session()->get('correo'),
                'rol'    => (string) session()->get('rol'),
            ],
        ]);
    }
}
