# Documentación Técnica – Tlajtoli (CodeIgniter 4 + Vue.js 3 + MySQL)

**Tlajtoli** es una plataforma web para el aprendizaje interactivo de la lengua náhuatl. El sistema fue migrado desde una aplicación en PHP procedimental hacia una arquitectura moderna basada en **CodeIgniter 4 (MVC)** en el backend, **MySQL/MariaDB** como motor de base de datos y **Vue.js 3 + Bootstrap 5** en el frontend con comunicación asíncrona vía **Fetch API y JSON**.

---

## 1. Aplicación del patrón MVC en CodeIgniter 4

El proyecto separa estrictamente la lógica de negocio, el acceso a datos, el control de flujo y la presentación en capas independientes:

### Modelos (`app/Models/`)
Cada una de las **16 tablas** de la base de datos `tlajtoli` cuenta con su propio modelo extendiendo de `CodeIgniter\Model`, definiendo `$table`, `$primaryKey`, `$allowedFields`, reglas de validación (`$validationRules`) y mensajes personalizados en español (`$validationMessages`):

- **Usuarios y perfiles:** `UsuarioModel` (con cifrado automático de contraseñas y `buscarPorCorreo()`), `PerfilModel`.
- **Estructura académica y vocabulario:** `NivelModel` (`obtenerCursoConProgreso()`), `UnidadModel`, `LeccionModel` (`obtenerConVocabulario()`), `VocabularioModel` (`obtenerPorLeccion()`, `obtenerConEstadoUsuario()`, `obtenerPalabraDelDia()`, `buscarTerminos()`), `LeccionVocabularioModel` (`contarPalabrasAprendidas()`).
- **Progreso y gamificación:** `ProgresoUsuarioModel`, `PuntosExperienciaModel`, `RachaModel` (`obtenerEstadoRacha()`, `registrarActividad()`), `InsigniaModel`, `UsuarioInsigniaModel` (`obtenerPorUsuario()`, `otorgarPorNombre()`).
- **Esquema complementario:** `EvaluacionModel`, `PreguntaModel`, `RespuestaUsuarioModel`, `NotificacionModel`.

### Controladores (`app/Controllers/` y `app/Controllers/Api/`)
Se dividen según su responsabilidad:

- **Controladores de vistas y documentos:**
  - `AuthController`: renderiza las vistas de inicio de sesión/registro y procesa sesiones web.
  - `Home`: entrega la vista principal del estudiante (`app/Views/curso/index.php`).
  - `Admin`: entrega el panel administrativo (`app/Views/admin/index.php`).
  - `ReportesController`: genera descargas en **PDF** (`dompdf/dompdf`) y **Excel `.xlsx`** (`phpoffice/phpspreadsheet`) de vocabulario y usuarios.
- **Controladores de API JSON (`App\Controllers\Api`):**
  - `BaseApiController`: centraliza la lectura de cuerpos JSON/POST y la emisión de respuestas JSON con rotación automática del token CSRF (`csrf_token`, `csrf_hash` y cabecera `X-CSRF-TOKEN`).
  - `Api\AuthController`: sesión y autenticación JSON (`/api/auth/*`).
  - `Api\AdminController`: CRUD genérico sobre catálogos permitidos (`/api/admin/(:segment)`) y carga segura de imágenes (`/api/admin/upload`).
  - `Api\DashboardController`: estadísticas agregadas y series para gráficas (`/api/admin/dashboard`).
  - `Api\CursoController`, `Api\LeccionController`, `Api\ProgresoController`, `Api\VocabularioController`: soporte completo del flujo de aprendizaje del estudiante.

### Vistas (`app/Views/`) y Rutas (`app/Config/Routes.php`)
- `app/Views/layouts/main.php` define la plantilla maestra (Bootstrap 5, Bootstrap Icons, SweetAlert2, Vue.js 3, barra de navegación y metadatos CSRF).
- `app/Views/auth/login.php`, `app/Views/admin/index.php` y `app/Views/curso/index.php` concentran la presentación HTML sin mezclar consultas SQL.
- `app/Views/reportes/vocabulario_pdf.php` y `app/Views/reportes/usuarios_pdf.php` estructuran las plantillas HTML para Dompdf.
- `app/Config/Routes.php` separa de forma explícita las rutas públicas, las rutas privadas de vistas/reportes y las rutas de API bajo el prefijo `/api`.

### Beneficios en lectura y mantenimiento
Esta separación permite ubicar cualquier regla de negocio o consulta en su Modelo correspondiente sin revisar vistas HTML, reutilizar los mismos Modelos desde controladores web, API JSON y generadores de reportes, y extender nuevas funcionalidades (como evaluaciones o notificaciones) sin alterar el código existente.

---

## 2. Seguridad en CodeIgniter 4

El sistema aprovecha las protecciones nativas del framework combinadas con controles específicos para los roles de `tlajtoli`:

1. **Cifrado de contraseñas:** todas las contraseñas se almacenan con `password_hash($contrasena, PASSWORD_DEFAULT)` (algoritmo bcrypt/argon2 de PHP) y se verifican exclusivamente con `password_verify()`. En listados y reportes de usuarios (`AdminController::index('usuarios')` y `ReportesController`), la columna `contrasena` nunca se selecciona ni se expone.
2. **Manejo seguro de sesiones (`session()`):** al iniciar sesión o registrarse se invoca `session()->regenerate(true)` para prevenir fijación de sesión; al salir se ejecuta `session()->destroy()`.
3. **Control de acceso y roles (`app/Filters/AuthFilter.php`):** registrado como alias `auth` en `app/Config/Filters.php`. Protege todas las vistas privadas y endpoints `/api/...`:
   - Sin sesión activa: redirige a `/login` en vistas web o responde `401 Unauthorized` en JSON para peticiones `/api/...` o AJAX.
   - Con argumento `auth:admin`: restringe `/admin`, `/admin/reportes/*` y `/api/admin/*` exclusivamente a usuarios con `rol === 'admin'`, devolviendo `403 Forbidden` en JSON o redirigiendo a `/` con aviso flash en vistas.
4. **Protección CSRF global (`app/Config/Filters.php` y `app/Config/Security.php`):**
   - El filtro `csrf` está activo globalmente en `$globals['before']` junto con `invalidchars`, y `secureheaders` en `$globals['after']`.
   - Está habilitada la aleatorización del token (`$tokenRandomize = true`) y su regeneración por solicitud (`$regenerate = true`).
   - Los formularios HTML usan `csrf_field()`, mientras que las peticiones AJAX envían `X-CSRF-TOKEN` y reciben el nuevo hash en cada respuesta JSON para mantenerse sincronizadas sin recargar la página.
5. **Prevención de inyección SQL (SQLi):** todas las consultas se realizan mediante los Modelos y el Query Builder de CodeIgniter 4 (o consultas preparadas con marcadores `?` en `RachaModel` y `UsuarioInsigniaModel`), sin concatenar entradas del usuario en sentencias SQL.
6. **Prevención de XSS:** todas las variables dinámicas impresas en vistas PHP y plantillas PDF pasan por `esc()`. En el frontend Vue.js 3, la interpolación `{{ ... }}` escapa HTML automáticamente.
7. **Validación de archivos subidos:** `Api\AdminController::upload()` valida tipo MIME real (`jpg`, `jpeg`, `png`, `webp`, `gif`), verifica que sea una imagen válida (`is_image`) y limita el tamaño máximo a 3 MB, renombrando el archivo con `getRandomName()`.

---

## 3. Validación de datos (Cliente + Servidor) y retroalimentación al usuario

`tlajtoli` implementa **doble capa de validación** para garantizar buena experiencia de uso e integridad de los datos:

### Validación en el cliente (Vue.js 3)
- En el componente reutilizable `CrudFormModal` (`public/assets/js/admin-app.js`), antes de emitir el evento `submit` se ejecuta `validarCliente()`, verificando campos obligatorios, formato de correo electrónico, enteros positivos (`orden`, `numero_orden`), longitudes mínimas y máximas, y obligatoriedad de contraseña solo al crear un usuario nuevo.
- Si existen errores, se detiene el envío, se resalta cada campo con la clase `is-invalid` de Bootstrap 5, se muestra el mensaje específico debajo del campo (`invalid-feedback`) y se despliega una advertencia clara con **SweetAlert2**.

### Validación en el servidor (Modelos y Controladores CI4)
- Aunque un cliente omita o manipule la validación del navegador, los Modelos de CodeIgniter 4 ejecutan `$validationRules` (incluyendo `is_unique`, `is_not_unique` para llaves foráneas, `valid_email`, `in_list`, `is_natural_no_zero`, `min_length`, `max_length`) y devuelven `$validationMessages` redactados en español explicando cómo corregir cada campo.
- En la API JSON, los errores de validación responden con código HTTP `422 Unprocessable Entity` y un objeto `errors` indexado por nombre de campo; `CrudFormModal` combina `serverErrors` con `clientErrors` para mostrarlos directamente debajo de cada entrada inválida, acompañado de una alerta de SweetAlert2.
- En el formulario web de `/login` y `/registro`, `AuthController` valida en el servidor y devuelve los mensajes mediante `withInput()` y `flashdata('errors')`, conservando los valores ingresados de forma segura con `esc(old(...))`.

---

## 4. Integración de Vue.js 3 y CodeIgniter 4 mediante Fetch API y JSON

La comunicación entre el frontend y el backend está encapsulada en `public/assets/js/api.js` (`ApiClient`):

- Lee `<meta name="csrf-token">`, `<meta name="csrf-header">` y `<meta name="app-base-url">` generados por CodeIgniter 4 en `layouts/main.php`.
- Envía automáticamente `X-CSRF-TOKEN`, `X-Requested-With: XMLHttpRequest` y `Accept: application/json` en cada solicitud `GET`, `POST`, `PUT`, `DELETE` o `FormData`.
- Al recibir cualquier respuesta del servidor, actualiza automáticamente `<meta name="csrf-token">` y los inputs ocultos CSRF con el nuevo token regenerado por CodeIgniter 4.

Esta arquitectura resuelve directamente los tres ejes funcionales de `tlajtoli` sin recargar la página:

1. **Administración de contenido (`/admin` – `public/assets/js/admin-app.js`):**
   - Componentes reutilizables de Vue.js 3 (`AdminDashboard`, `CrudTable`, `CrudFormModal`) comunicados mediante `props` y `emits`, usando `v-model`, `v-for`, `v-if` y `@submit.prevent`.
   - Integración de **DataTables + Bootstrap 5** en español para búsqueda instantánea, ordenamiento y paginación; la tabla se destruye y reinicializa limpiamente en `nextTick` tras cada cambio de pestaña o mutación CRUD.
   - Confirmaciones de eliminación y notificaciones tipo *toast* con **SweetAlert2**.
2. **Aprendizaje interactivo (`/` – `public/assets/js/curso-app.js`):**
   - Componentes `StatsSummary` y `LessonQuiz` conectados a `/api/stats`, `/api/curso`, `/api/vocabulario/*` y `/api/lecciones/*`.
   - Buscador en tiempo real náhuatl/español, palabra del día, glosario, teoría por lección y quiz interactivo que actualiza XP, rachas e insignias vía `POST /api/lecciones/{id}/completar`.
3. **Analítica y reportes (`/api/admin/dashboard` y `/admin/reportes/*`):**
   - `AdminDashboard` consume `/api/admin/dashboard` y renderiza 3 gráficas interactivas con **Chart.js** (vocabulario por categoría, XP por usuario y lecciones completadas).
   - Accesos directos para descargar reportes actualizados en **PDF (Dompdf)** y **Excel `.xlsx` (PhpSpreadsheet)**.

---

## 5. Instalación y ejecución local

### Requisitos
- PHP `8.2+` con extensiones `mysqli`, `intl`, `mbstring`, `xml`, `zip` (y `gd` recomendada si se desea incrustar imágenes en PDF/Excel).
- Composer `2.x`.
- MySQL / MariaDB (XAMPP configurado en `127.0.0.1`, puerto `3307`).

### Pasos de configuración
1. **Importar la base de datos:**
   - Crea la base de datos `tlajtoli` en phpMyAdmin o MySQL e importa `_proyecto_viejo/database/tlajtoli.sql`.
2. **Verificar variables de entorno en `.env`:**
   ```ini
   database.default.hostname = 127.0.0.1
   database.default.database = tlajtoli
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   database.default.charset = utf8mb4
   database.default.DBCollat = utf8mb4_unicode_ci
   database.default.port = 3307
   ```
3. **Instalar dependencias de Composer (si no existe `vendor/`):**
   ```powershell
   composer install
   ```
4. **Verificar conexión a la base de datos y rutas:**
   ```powershell
   php spark db:table --show
   php spark routes
   ```
5. **Iniciar el servidor de desarrollo:**
   ```powershell
   php spark serve
   ```
6. **Acceder al sistema:**
   - Inicio de sesión / Registro: `http://localhost:8080/login`
   - Vista del estudiante: `http://localhost:8080/`
   - Panel de administración (Dashboard, CRUD DataTables y Reportes PDF/Excel): `http://localhost:8080/admin`
   - Cuentas de ejemplo incluidas en el volcado SQL:
     - **Administrador:** `admin@tlajtoli.mx`
     - **Estudiante:** `floryaneth@gmail.com`
