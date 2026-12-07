<?php

namespace App\Models;

use CodeIgniter\Model;

class UsuarioModel extends Model
{
    protected $table            = 'usuarios';
    protected $primaryKey       = 'id_usuario';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nombre',
        'correo',
        'contrasena',
        'rol',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'id_usuario' => 'permit_empty|is_natural_no_zero',
        'nombre'     => 'required|min_length[2]|max_length[100]',
        'correo'     => 'required|valid_email|max_length[150]|is_unique[usuarios.correo,id_usuario,{id_usuario}]',
        'contrasena' => 'required|min_length[6]|max_length[255]',
        'rol'        => 'permit_empty|in_list[usuario,admin]',
    ];

    protected $validationMessages = [
        'nombre' => [
            'required'   => 'El nombre es obligatorio. Ingresa tu nombre completo o un alias.',
            'min_length' => 'El nombre es demasiado corto. Debe contener al menos 2 caracteres.',
            'max_length' => 'El nombre excede el límite permitido. Usa máximo 100 caracteres.',
        ],
        'correo' => [
            'required'    => 'El correo electrónico es obligatorio. Ingresa una dirección de correo.',
            'valid_email' => 'El formato del correo electrónico no es válido. Usa un formato como nombre@dominio.com.',
            'max_length'  => 'El correo electrónico es demasiado largo. Debe tener máximo 150 caracteres.',
            'is_unique'   => 'Este correo electrónico ya está registrado. Inicia sesión o utiliza otro correo.',
        ],
        'contrasena' => [
            'required'   => 'La contraseña es obligatoria. Ingresa una contraseña para continuar.',
            'min_length' => 'La contraseña es muy corta. Debe tener al menos 6 caracteres.',
            'max_length' => 'La contraseña excede el límite permitido de 255 caracteres.',
        ],
        'rol' => [
            'in_list' => 'El rol seleccionado no es válido. Solo se permiten los valores "usuario" o "admin".',
        ],
    ];

    protected $skipValidation = false;

    protected $beforeInsert = ['hashContrasena'];
    protected $beforeUpdate = ['hashContrasena'];

    protected function hashContrasena(array $data): array
    {
        if (isset($data['data']['contrasena']) && $data['data']['contrasena'] !== '') {
            $info = password_get_info($data['data']['contrasena']);
            if ($info['algo'] === null) {
                $data['data']['contrasena'] = password_hash($data['data']['contrasena'], PASSWORD_DEFAULT);
            }
        }

        return $data;
    }

    public function buscarPorCorreo(string $correo): ?array
    {
        return $this->where('correo', strtolower(trim($correo)))->first();
    }
}
