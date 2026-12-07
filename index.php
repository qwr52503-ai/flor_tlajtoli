<?php

/**
 * Punto de entrada raíz para despliegue en servidores compartidos (como Hostinger)
 * donde el DocumentRoot apunta a la raíz del proyecto (public_html/) en lugar de public/.
 * Delega la ejecución al front controller oficial sin alterar la estructura de CodeIgniter 4.
 */
require __DIR__ . '/public/index.php';
