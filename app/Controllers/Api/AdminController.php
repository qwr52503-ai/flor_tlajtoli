<?php

namespace App\Controllers\Api;

use App\Models\InsigniaModel;
use App\Models\LeccionModel;
use App\Models\LeccionVocabularioModel;
use App\Models\NivelModel;
use App\Models\PerfilModel;
use App\Models\RachaModel;
use App\Models\UnidadModel;
use App\Models\UsuarioModel;
use App\Models\VocabularioModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Model;
use Throwable;

class AdminController extends BaseApiController
{
    /**
     * Catálogos permitidos en el panel de administración.
     *
     * @var array<string, array{model: class-string<Model>, pk: string, fields: list<string>}>
     */
    private const CATALOGOS = [
        'vocabulario' => [
            'model'  => VocabularioModel::class,
            'pk'     => 'id_vocabulario',
            'fields' => ['termino_nahuatl', 'traduccion_espanol', 'categoria_gramatical', 'imgreferencia'],
        ],
        'niveles' => [
            'model'  => NivelModel::class,
            'pk'     => 'id_nivel',
            'fields' => ['nombre_nivel', 'orden', 'descripcion'],
        ],
        'unidades' => [
            'model'  => UnidadModel::class,
            'pk'     => 'id_unidad',
            'fields' => ['nivel_id', 'titulo_unidad', 'numero_orden'],
        ],
        'lecciones' => [
            'model'  => LeccionModel::class,
            'pk'     => 'id_leccion',
            'fields' => ['unidad_id', 'titulo', 'contenido_teorico', 'orden'],
        ],
        'leccion_vocabulario' => [
            'model'  => LeccionVocabularioModel::class,
            'pk'     => 'id_leccion_vocabulario',
            'fields' => ['leccion_id', 'vocabulario_id'],
        ],
        'insignias' => [
            'model'  => InsigniaModel::class,
            'pk'     => 'id_insignia',
            'fields' => ['nombre_insignia', 'descripcion', 'icono_url'],
        ],
        'usuarios' => [
            'model'  => UsuarioModel::class,
            'pk'     => 'id_usuario',
            'fields' => ['nombre', 'correo', 'contrasena', 'rol'],
        ],
    ];

    /**
     * Catálogos con reordenamiento automático (desplazamiento) en transacciones.
     *
     * @var array<string, array{orderCol: string, parentCol: ?string}>
     */
    private const ORDENABLES = [
        'niveles'   => ['orderCol' => 'orden', 'parentCol' => null],
        'unidades'  => ['orderCol' => 'numero_orden', 'parentCol' => 'nivel_id'],
        'lecciones' => ['orderCol' => 'orden', 'parentCol' => 'unidad_id'],
    ];

    public function index(string $tabla): ResponseInterface
    {
        $cfg = self::CATALOGOS[$tabla] ?? null;
        if (! $cfg) {
            return $this->jsonConCsrf([
                'error' => 'El catálogo solicitado no es válido.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $model = new $cfg['model']();

        if ($tabla === 'usuarios') {
            $rows = $model
                ->select('id_usuario, nombre, correo, rol, fecha_registro')
                ->orderBy($cfg['pk'], 'DESC')
                ->findAll();
        } elseif (isset(self::ORDENABLES[$tabla])) {
            $ordCfg = self::ORDENABLES[$tabla];
            if ($ordCfg['parentCol'] !== null) {
                $model->orderBy($ordCfg['parentCol'], 'ASC');
            }
            $rows = $model
                ->orderBy($ordCfg['orderCol'], 'ASC')
                ->orderBy($cfg['pk'], 'ASC')
                ->findAll();
        } else {
            $rows = $model->orderBy($cfg['pk'], 'DESC')->findAll();
        }

        return $this->jsonConCsrf([
            'data' => $rows,
        ]);
    }

    public function create(string $tabla): ResponseInterface
    {
        $cfg = self::CATALOGOS[$tabla] ?? null;
        if (! $cfg) {
            return $this->jsonConCsrf([
                'error' => 'El catálogo solicitado no es válido.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $entrada = $this->extraerCamposPermitidos($this->obtenerDatosEntrada(), $cfg['fields']);
        $model   = new $cfg['model']();

        if ($tabla === 'usuarios') {
            return $this->crearUsuario($model, $entrada);
        }

        if ($tabla === 'vocabulario') {
            $erroresDuplicado = $this->validarVocabularioDuplicado($entrada);
            if ($erroresDuplicado !== []) {
                return $this->jsonConCsrf([
                    'error'  => 'Ya existe un registro con el mismo término o traducción en el vocabulario.',
                    'errors' => $erroresDuplicado,
                ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if ($tabla === 'leccion_vocabulario' && ! empty($entrada['leccion_id']) && ! empty($entrada['vocabulario_id'])) {
            $duplicado = $model
                ->where('leccion_id', $entrada['leccion_id'])
                ->where('vocabulario_id', $entrada['vocabulario_id'])
                ->first();
            if ($duplicado) {
                return $this->jsonConCsrf([
                    'error'  => 'Esta palabra ya está asignada a la lección seleccionada.',
                    'errors' => [
                        'vocabulario_id' => 'La palabra ya pertenece a esta lección. Selecciona otra combinación.',
                    ],
                ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if (isset(self::ORDENABLES[$tabla])) {
            return $this->crearConReorden($tabla, $cfg['pk'], $model, $entrada);
        }

        try {
            $id = $model->insert($entrada, true);
        } catch (Throwable $e) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo guardar el registro en la base de datos. Verifica que los datos sean válidos.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (! $id) {
            return $this->jsonConCsrf([
                'error'  => 'Hay errores de validación en los datos enviados. Corrige los campos marcados.',
                'errors' => $model->errors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->jsonConCsrf([
            'ok'      => true,
            'id'      => (int) $id,
            'data'    => $model->find($id),
            'message' => 'Registro creado correctamente.',
        ], ResponseInterface::HTTP_CREATED);
    }

    public function update(string $tabla, int $id): ResponseInterface
    {
        $cfg = self::CATALOGOS[$tabla] ?? null;
        if (! $cfg) {
            return $this->jsonConCsrf([
                'error' => 'El catálogo solicitado no es válido.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $model     = new $cfg['model']();
        $existente = $model->find($id);
        if (! $existente) {
            return $this->jsonConCsrf([
                'error' => 'El registro que intentas editar no existe.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $entrada = $this->extraerCamposPermitidos($this->obtenerDatosEntrada(), $cfg['fields']);

        if ($tabla === 'usuarios') {
            return $this->actualizarUsuario($model, $id, $entrada);
        }

        if ($tabla === 'vocabulario') {
            $erroresDuplicado = $this->validarVocabularioDuplicado($entrada, $id);
            if ($erroresDuplicado !== []) {
                return $this->jsonConCsrf([
                    'error'  => 'Ya existe un registro con el mismo término o traducción en el vocabulario.',
                    'errors' => $erroresDuplicado,
                ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if ($tabla === 'leccion_vocabulario' && ! empty($entrada['leccion_id']) && ! empty($entrada['vocabulario_id'])) {
            $duplicado = $model
                ->where('leccion_id', $entrada['leccion_id'])
                ->where('vocabulario_id', $entrada['vocabulario_id'])
                ->where('id_leccion_vocabulario !=', $id)
                ->first();
            if ($duplicado) {
                return $this->jsonConCsrf([
                    'error'  => 'Esta palabra ya está asignada a la lección seleccionada.',
                    'errors' => [
                        'vocabulario_id' => 'La palabra ya pertenece a esta lección. Selecciona otra combinación.',
                    ],
                ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if (isset(self::ORDENABLES[$tabla])) {
            return $this->actualizarConReorden($tabla, $cfg['pk'], $model, $id, $existente, $entrada);
        }

        try {
            $ok = $model->update($id, $entrada);
        } catch (Throwable $e) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo actualizar el registro. Verifica las referencias e inténtalo nuevamente.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (! $ok) {
            return $this->jsonConCsrf([
                'error'  => 'Hay errores de validación en los datos enviados. Corrige los campos marcados.',
                'errors' => $model->errors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->jsonConCsrf([
            'ok'      => true,
            'data'    => $model->find($id),
            'message' => 'Registro actualizado correctamente.',
        ]);
    }

    public function delete(string $tabla, int $id): ResponseInterface
    {
        $cfg = self::CATALOGOS[$tabla] ?? null;
        if (! $cfg) {
            return $this->jsonConCsrf([
                'error' => 'El catálogo solicitado no es válido.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if ($tabla === 'usuarios' && $id === $this->uid()) {
            return $this->jsonConCsrf([
                'error' => 'No puedes eliminar tu propia cuenta de administrador mientras tienes sesión activa.',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $model     = new $cfg['model']();
        $existente = $model->find($id);
        if (! $existente) {
            return $this->jsonConCsrf([
                'error' => 'El registro que intentas eliminar no existe.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if (isset(self::ORDENABLES[$tabla])) {
            return $this->eliminarConReorden($tabla, $cfg['pk'], $model, $id, $existente);
        }

        try {
            $model->delete($id);
        } catch (Throwable $e) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo eliminar el registro por restricciones en la base de datos.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->jsonConCsrf([
            'ok'      => true,
            'id'      => $id,
            'message' => 'Registro eliminado correctamente.',
        ]);
    }

    public function upload(): ResponseInterface
    {
        $reglas = [
            'img' => [
                'label'  => 'Imagen de referencia',
                'rules'  => 'uploaded[img]|is_image[img]|mime_in[img,image/jpg,image/jpeg,image/png,image/webp,image/gif]|max_size[img,3072]',
                'errors' => [
                    'uploaded' => 'Selecciona una imagen antes de subirla.',
                    'is_image' => 'El archivo seleccionado no es una imagen válida.',
                    'mime_in'  => 'Formato no permitido. Usa JPG, PNG, WEBP o GIF.',
                    'max_size' => 'La imagen supera el tamaño máximo permitido de 3 MB.',
                ],
            ],
        ];

        if (! $this->validate($reglas)) {
            return $this->jsonConCsrf([
                'error'  => 'La imagen no cumple los requisitos permitidos.',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        $archivo = $this->request->getFile('img');
        if (! $archivo || ! $archivo->isValid() || $archivo->hasMoved()) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo procesar el archivo cargado.',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $destino = FCPATH . 'uploads';
        if (! is_dir($destino)) {
            mkdir($destino, 0755, true);
        }

        $nombreArchivo = $archivo->getRandomName();
        $archivo->move($destino, $nombreArchivo);

        return $this->jsonConCsrf([
            'ok'      => true,
            'ruta'    => 'uploads/' . $nombreArchivo,
            'message' => 'Imagen subida correctamente.',
        ], ResponseInterface::HTTP_CREATED);
    }

    private function crearUsuario(UsuarioModel $model, array $entrada): ResponseInterface
    {
        if (isset($entrada['correo']) && is_string($entrada['correo'])) {
            $entrada['correo'] = strtolower(trim($entrada['correo']));
        }
        if (empty($entrada['rol'])) {
            $entrada['rol'] = 'usuario';
        }

        $db = db_connect();
        $db->transStart();

        $id = $model->insert($entrada, true);
        if ($id) {
            (new PerfilModel())->insert(['usuario_id' => $id]);
            (new RachaModel())->insert(['usuario_id' => $id]);
        }

        $db->transComplete();

        if (! $id) {
            return $this->jsonConCsrf([
                'error'  => 'Revisa los datos del usuario antes de guardar.',
                'errors' => $model->errors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! $db->transStatus()) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo completar la creación del usuario.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $creado = $model
            ->select('id_usuario, nombre, correo, rol, fecha_registro')
            ->find($id);

        return $this->jsonConCsrf([
            'ok'      => true,
            'id'      => (int) $id,
            'data'    => $creado,
            'message' => 'Usuario creado correctamente.',
        ], ResponseInterface::HTTP_CREATED);
    }

    private function actualizarUsuario(UsuarioModel $model, int $id, array $entrada): ResponseInterface
    {
        if (isset($entrada['correo']) && is_string($entrada['correo'])) {
            $entrada['correo'] = strtolower(trim($entrada['correo']));
        }

        $entrada['id_usuario'] = $id;

        if (! isset($entrada['contrasena']) || $entrada['contrasena'] === null || $entrada['contrasena'] === '') {
            unset($entrada['contrasena']);
            $model->setValidationRule('contrasena', 'permit_empty|min_length[6]|max_length[255]');
        }

        if (! $model->update($id, $entrada)) {
            return $this->jsonConCsrf([
                'error'  => 'Revisa los datos del usuario antes de actualizar.',
                'errors' => $model->errors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        $actualizado = $model
            ->select('id_usuario, nombre, correo, rol, fecha_registro')
            ->find($id);

        return $this->jsonConCsrf([
            'ok'      => true,
            'data'    => $actualizado,
            'message' => 'Usuario actualizado correctamente.',
        ]);
    }

    /**
     * Valida que no exista otro registro de vocabulario con el mismo término en náhuatl o traducción al español.
     *
     * @return array<string, string>
     */
    private function validarVocabularioDuplicado(array $entrada, ?int $excluirId = null): array
    {
        $db      = db_connect();
        $errores = [];

        if (! empty($entrada['termino_nahuatl']) && is_string($entrada['termino_nahuatl'])) {
            $termino = mb_strtolower(trim($entrada['termino_nahuatl']), 'UTF-8');
            $builder = $db->table('vocabulario')
                ->select('id_vocabulario')
                ->where('LOWER(TRIM(termino_nahuatl))', $termino);

            if ($excluirId !== null) {
                $builder->where('id_vocabulario !=', $excluirId);
            }

            if ($builder->get()->getRowArray() !== null) {
                $errores['termino_nahuatl'] = 'Este término en náhuatl ya está registrado en el vocabulario.';
            }
        }

        if (! empty($entrada['traduccion_espanol']) && is_string($entrada['traduccion_espanol'])) {
            $traduccion = mb_strtolower(trim($entrada['traduccion_espanol']), 'UTF-8');
            $builder    = $db->table('vocabulario')
                ->select('id_vocabulario')
                ->where('LOWER(TRIM(traduccion_espanol))', $traduccion);

            if ($excluirId !== null) {
                $builder->where('id_vocabulario !=', $excluirId);
            }

            if ($builder->get()->getRowArray() !== null) {
                $errores['traduccion_espanol'] = 'Esta traducción al español ya está registrada en el vocabulario.';
            }
        }

        return $errores;
    }

    /**
     * Normaliza secuencialmente (1..N) el orden de un grupo y coloca un registro opcional en la posición deseada.
     */
    private function normalizarGrupo(
        $db,
        string $tabla,
        string $pk,
        string $orderCol,
        ?string $parentCol,
        ?int $parentId,
        ?int $idMovido = null,
        ?int $posicionDeseada = null
    ): void {
        $builder = $db->table($tabla)->select($pk);

        if ($parentCol !== null) {
            $builder->where($parentCol, $parentId);
        }
        if ($idMovido !== null) {
            $builder->where("{$pk} !=", $idMovido);
        }

        $filas = $builder
            ->orderBy($orderCol, 'ASC')
            ->orderBy($pk, 'ASC')
            ->get()
            ->getResultArray();

        $ids = array_map(static fn (array $r): int => (int) $r[$pk], $filas);

        if ($idMovido !== null) {
            $total       = count($ids) + 1;
            $posLimitada = max(1, min($total, $posicionDeseada ?? $total));
            array_splice($ids, $posLimitada - 1, 0, [$idMovido]);
        }

        foreach ($ids as $index => $rowId) {
            $db->table($tabla)
                ->set($orderCol, $index + 1)
                ->where($pk, $rowId)
                ->update();
        }
    }

    /**
     * Crea un registro en tablas ordenables y normaliza secuencialmente (1..N) su grupo.
     */
    private function crearConReorden(string $tabla, string $pk, Model $model, array $entrada): ResponseInterface
    {
        if (! $model->validate($entrada)) {
            return $this->jsonConCsrf([
                'error'  => 'Hay errores de validación en los datos enviados. Corrige los campos marcados.',
                'errors' => $model->errors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        $ordCfg        = self::ORDENABLES[$tabla];
        $orderCol      = $ordCfg['orderCol'];
        $parentCol     = $ordCfg['parentCol'];
        $ordenDeseado  = (int) $entrada[$orderCol];
        $parentId      = $parentCol !== null ? (int) $entrada[$parentCol] : null;

        $db = db_connect();

        try {
            $db->transStart();

            $id = $model->skipValidation(true)->insert($entrada, true);
            if ($id) {
                $this->normalizarGrupo($db, $tabla, $pk, $orderCol, $parentCol, $parentId, (int) $id, $ordenDeseado);
            }

            $db->transComplete();
        } catch (Throwable $e) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo guardar el registro en la base de datos. Verifica que los datos sean válidos.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (! $id || ! $db->transStatus()) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo completar el guardado y reordenamiento del registro.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->jsonConCsrf([
            'ok'      => true,
            'id'      => (int) $id,
            'data'    => $model->find($id),
            'message' => 'Registro creado correctamente.',
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Actualiza un registro en tablas ordenables y normaliza secuencialmente (1..N) el grupo (y el padre anterior si cambió).
     */
    private function actualizarConReorden(
        string $tabla,
        string $pk,
        Model $model,
        int $id,
        array $existente,
        array $entrada
    ): ResponseInterface {
        if (! $model->validate($entrada)) {
            return $this->jsonConCsrf([
                'error'  => 'Hay errores de validación en los datos enviados. Corrige los campos marcados.',
                'errors' => $model->errors(),
            ], ResponseInterface::HTTP_UNPROCESSABLE_ENTITY);
        }

        $ordCfg        = self::ORDENABLES[$tabla];
        $orderCol      = $ordCfg['orderCol'];
        $parentCol     = $ordCfg['parentCol'];
        $ordenAnterior = (int) $existente[$orderCol];
        $ordenDeseado  = (int) ($entrada[$orderCol] ?? $ordenAnterior);
        $padreAnterior = $parentCol !== null ? (int) $existente[$parentCol] : null;
        $padreNuevo    = $parentCol !== null ? (int) ($entrada[$parentCol] ?? $padreAnterior) : null;

        $db = db_connect();

        try {
            $db->transStart();

            $ok = $model->skipValidation(true)->update($id, $entrada);

            if ($ok) {
                if ($parentCol !== null && $padreNuevo !== $padreAnterior) {
                    $this->normalizarGrupo($db, $tabla, $pk, $orderCol, $parentCol, $padreAnterior);
                    $this->normalizarGrupo($db, $tabla, $pk, $orderCol, $parentCol, $padreNuevo, $id, $ordenDeseado);
                } else {
                    $this->normalizarGrupo($db, $tabla, $pk, $orderCol, $parentCol, $padreAnterior, $id, $ordenDeseado);
                }
            }

            $db->transComplete();
        } catch (Throwable $e) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo actualizar el registro. Verifica las referencias e inténtalo nuevamente.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (! $ok || ! $db->transStatus()) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo completar la actualización y reordenamiento del registro.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->jsonConCsrf([
            'ok'      => true,
            'data'    => $model->find($id),
            'message' => 'Registro actualizado correctamente.',
        ]);
    }

    /**
     * Elimina un registro en tablas ordenables y renumera los restantes del grupo como 1..N.
     */
    private function eliminarConReorden(string $tabla, string $pk, Model $model, int $id, array $existente): ResponseInterface
    {
        $ordCfg    = self::ORDENABLES[$tabla];
        $orderCol  = $ordCfg['orderCol'];
        $parentCol = $ordCfg['parentCol'];
        $parentId  = $parentCol !== null ? (int) $existente[$parentCol] : null;

        $db = db_connect();

        try {
            $db->transStart();

            $model->delete($id);
            $this->normalizarGrupo($db, $tabla, $pk, $orderCol, $parentCol, $parentId);

            $db->transComplete();
        } catch (Throwable $e) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo eliminar el registro por restricciones en la base de datos.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (! $db->transStatus()) {
            return $this->jsonConCsrf([
                'error' => 'No se pudo completar la eliminación y reordenamiento del grupo.',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->jsonConCsrf([
            'ok'      => true,
            'id'      => $id,
            'message' => 'Registro eliminado correctamente.',
        ]);
    }

    /**
     * Filtra solo los campos permitidos del catálogo y normaliza cadenas vacías a null.
     *
     * @param list<string> $fields
     */
    private function extraerCamposPermitidos(array $datos, array $fields): array
    {
        $fuente = isset($datos['data']) && is_array($datos['data']) ? $datos['data'] : $datos;
        $limpio = [];

        foreach ($fields as $campo) {
            if (! array_key_exists($campo, $fuente)) {
                continue;
            }
            $valor          = $fuente[$campo];
            $limpio[$campo] = is_string($valor) ? (trim($valor) === '' ? null : trim($valor)) : $valor;
        }

        return $limpio;
    }
}
