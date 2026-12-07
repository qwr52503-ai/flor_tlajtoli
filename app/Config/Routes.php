<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

/*
 * --------------------------------------------------------------------
 * Rutas Públicas de Autenticación (Vistas HTML)
 * --------------------------------------------------------------------
 */
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('registro', 'AuthController::register');
$routes->post('registro', 'AuthController::attemptRegister');

/*
 * --------------------------------------------------------------------
 * Rutas Privadas de Vistas y Reportes (Protegidas con AuthFilter)
 * --------------------------------------------------------------------
 */
$routes->get('/', 'Home::index', ['filter' => 'auth']);
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->group('admin', ['filter' => 'auth:admin'], static function (RouteCollection $routes) {
    $routes->get('/', 'Admin::index');
    $routes->get('reportes/vocabulario/pdf', 'ReportesController::vocabularioPdf');
    $routes->get('reportes/vocabulario/excel', 'ReportesController::vocabularioExcel');
    $routes->get('reportes/usuarios/pdf', 'ReportesController::usuariosPdf');
    $routes->get('reportes/usuarios/excel', 'ReportesController::usuariosExcel');
});

/*
 * --------------------------------------------------------------------
 * Rutas de API (Respuestas JSON bajo prefijo /api)
 * --------------------------------------------------------------------
 */
$routes->group('api', ['namespace' => 'App\Controllers\Api'], static function (RouteCollection $routes) {
    // Autenticación pública de la API
    $routes->group('auth', static function (RouteCollection $routes) {
        $routes->get('me', 'AuthController::me');
        $routes->post('register', 'AuthController::register');
        $routes->post('login', 'AuthController::login');
        $routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);
    });

    // Endpoints privados para usuarios autenticados
    $routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
        $routes->get('stats', 'ProgresoController::stats');
        $routes->get('curso', 'CursoController::index');
        $routes->get('lecciones/(:num)', 'LeccionController::show/$1');
        $routes->get('lecciones/(:num)/quiz', 'LeccionController::quiz/$1');
        $routes->post('lecciones/(:num)/completar', 'ProgresoController::completar/$1');

        // Vocabulario y buscador
        $routes->get('vocabulario', 'VocabularioController::index');
        $routes->get('vocabulario/palabra-dia', 'VocabularioController::palabraDia');
        $routes->get('vocabulario/buscar', 'VocabularioController::buscar');
    });

    // Endpoints privados exclusivos para administradores
    $routes->group('admin', ['filter' => 'auth:admin'], static function (RouteCollection $routes) {
        $routes->get('dashboard', 'DashboardController::index');
        $routes->post('upload', 'AdminController::upload');
        $routes->get('(:segment)', 'AdminController::index/$1');
        $routes->post('(:segment)', 'AdminController::create/$1');
        $routes->put('(:segment)/(:num)', 'AdminController::update/$1/$2');
        $routes->delete('(:segment)/(:num)', 'AdminController::delete/$1/$2');
    });
});
