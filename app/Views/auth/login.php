<?php
$modo    = ($modo ?? 'login') === 'register' ? 'register' : 'login';
$errors  = session()->getFlashdata('errors') ?? [];
$error   = session()->getFlashdata('error');
$success = session()->getFlashdata('success');
$action  = $modo === 'register' ? site_url('registro') : site_url('login');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <title><?= esc($modo === 'register' ? 'Crear cuenta' : 'Iniciar sesión') ?> – Tlajtoli</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= esc(base_url('assets/css/tlajtoli-theme.css')) ?>" rel="stylesheet">
</head>
<body class="auth-body">
<main class="card auth-card">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <h1 class="tl-brand display-5 mb-1">tlajtoli</h1>
            <p class="text-muted mb-0">Aprende náhuatl paso a paso</p>
        </div>

        <ul class="nav nav-pills nav-fill mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $modo === 'login' ? 'active' : '' ?>" href="<?= esc(site_url('login')) ?>">
                    Iniciar sesión
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $modo === 'register' ? 'active' : '' ?>" href="<?= esc(site_url('registro')) ?>">
                    Crear cuenta
                </a>
            </li>
        </ul>

        <?php if (! empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-4" role="alert">
                <?= esc($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if (! empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-4" role="alert">
                <?= esc($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if (! empty($errors) && is_array($errors)): ?>
            <div class="alert alert-danger rounded-4" role="alert">
                <div class="fw-semibold mb-1">Corrige los siguientes errores:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $msg): ?>
                        <li><?= esc($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= esc($action) ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <?php if ($modo === 'register'): ?>
                <div class="mb-3">
                    <label for="nombre" class="form-label fw-semibold">Nombre</label>
                    <input
                        type="text"
                        class="form-control <?= isset($errors['nombre']) ? 'is-invalid' : '' ?>"
                        id="nombre"
                        name="nombre"
                        value="<?= esc(old('nombre') ?? '') ?>"
                        placeholder="Tu nombre completo"
                        required
                        minlength="2"
                        maxlength="100"
                        autocomplete="name"
                    >
                    <?php if (isset($errors['nombre'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['nombre']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="correo" class="form-label fw-semibold">Correo electrónico</label>
                <input
                    type="email"
                    class="form-control <?= isset($errors['correo']) ? 'is-invalid' : '' ?>"
                    id="correo"
                    name="correo"
                    value="<?= esc(old('correo') ?? '') ?>"
                    placeholder="nombre@correo.com"
                    required
                    maxlength="150"
                    autocomplete="email"
                >
                <?php if (isset($errors['correo'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['correo']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="contrasena" class="form-label fw-semibold">Contraseña</label>
                <input
                    type="password"
                    class="form-control <?= isset($errors['contrasena']) ? 'is-invalid' : '' ?>"
                    id="contrasena"
                    name="contrasena"
                    placeholder="Mínimo 6 caracteres"
                    required
                    minlength="6"
                    autocomplete="<?= $modo === 'register' ? 'new-password' : 'current-password' ?>"
                >
                <?php if (isset($errors['contrasena'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['contrasena']) ?></div>
                <?php endif; ?>
            </div>

            <?php if ($modo === 'register'): ?>
                <div class="mb-4">
                    <label for="contrasena_confirm" class="form-label fw-semibold">Confirmar contraseña</label>
                    <input
                        type="password"
                        class="form-control <?= isset($errors['contrasena_confirm']) ? 'is-invalid' : '' ?>"
                        id="contrasena_confirm"
                        name="contrasena_confirm"
                        placeholder="Repite tu contraseña"
                        required
                        minlength="6"
                        autocomplete="new-password"
                    >
                    <?php if (isset($errors['contrasena_confirm'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['contrasena_confirm']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <?= esc($modo === 'register' ? 'Crear cuenta' : 'Iniciar sesión') ?>
            </button>
        </form>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
