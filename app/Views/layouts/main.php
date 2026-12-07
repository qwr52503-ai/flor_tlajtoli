<?php
$nombreUsuario = (string) (session()->get('nombre') ?? 'Usuario');
$rolUsuario    = (string) (session()->get('rol') ?? 'usuario');
$flashError    = session()->getFlashdata('error');
$flashSuccess  = session()->getFlashdata('success');
$baseApiUrl    = rtrim(site_url(), '/');
$publicBaseUrl = rtrim(base_url(), '/');
$rutaActual    = trim(uri_string(), '/');
$esAdminRuta   = $rutaActual === 'admin' || str_starts_with($rutaActual, 'admin/');
$esVistaCurso  = ! $esAdminRuta;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <meta name="csrf-header" content="<?= esc(csrf_header()) ?>">
    <meta name="app-base-url" content="<?= esc($baseApiUrl) ?>">
    <meta name="public-base-url" content="<?= esc($publicBaseUrl) ?>">
    <title><?= esc($titulo ?? 'Tlajtoli – Aprende náhuatl') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= esc(base_url('assets/css/tlajtoli-theme.css')) ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body>
<div
    class="tl-shell"
    <?php if ($esVistaCurso): ?>
        id="curso-app"
        data-user-name="<?= esc($nombreUsuario) ?>"
        v-cloak
    <?php endif; ?>
>
    <!-- Barra lateral fija (Escritorio >= 992px) -->
    <aside class="tl-sidebar tl-sidebar-desktop" aria-label="Navegación principal">
        <div class="tl-sidebar-head">
            <a class="tl-brand tl-sidebar-brand" href="<?= esc(site_url('/')) ?>">tlajtoli</a>
            <div class="tl-sidebar-sub">Náhuatl paso a paso</div>
        </div>

        <nav class="d-flex flex-column gap-2">
            <?php if ($esVistaCurso): ?>
                <button
                    type="button"
                    class="tl-nav-link border-0 bg-transparent text-start w-100"
                    :class="{ active: seccion === 'explorar' }"
                    @click="cambiarSeccion('explorar')"
                >
                    <i class="bi bi-translate fs-5"></i>
                    <span>Traducir</span>
                </button>
                <button
                    type="button"
                    class="tl-nav-link border-0 bg-transparent text-start w-100"
                    :class="{ active: seccion === 'curso' || seccion === 'leccion' }"
                    @click="cambiarSeccion('curso')"
                >
                    <i class="bi bi-book fs-5"></i>
                    <span>Mi curso</span>
                </button>
                <button
                    type="button"
                    class="tl-nav-link border-0 bg-transparent text-start w-100"
                    :class="{ active: seccion === 'vocabulario' }"
                    @click="cambiarSeccion('vocabulario')"
                >
                    <i class="bi bi-journal-bookmark fs-5"></i>
                    <span>Vocabulario</span>
                </button>
            <?php else: ?>
                <a class="tl-nav-link" href="<?= esc(site_url('/')) ?>">
                    <i class="bi bi-book fs-5"></i>
                    <span>Curso</span>
                </a>
            <?php endif; ?>

            <?php if ($rolUsuario === 'admin'): ?>
                <a class="tl-nav-link <?= $esAdminRuta ? 'active' : '' ?>" href="<?= esc(site_url('admin')) ?>">
                    <i class="bi bi-sliders fs-5"></i>
                    <span>Administración</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="tl-sidebar-foot d-flex flex-column gap-2">
            <div class="tl-sidebar-badge">
                🌿 Aprende a tu ritmo
            </div>
            <form action="<?= esc(site_url('logout')) ?>" method="post" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger w-100 fw-semibold rounded-3">
                    <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
                </button>
            </form>
        </div>
    </aside>

    <!-- Menú lateral colapsable (Móvil / Tablet < 992px) -->
    <div class="offcanvas offcanvas-start tl-sidebar d-lg-none" tabindex="-1" id="tlMobileSidebar" aria-labelledby="tlMobileSidebarLabel" style="width: 272px;">
        <div class="offcanvas-header border-bottom" style="border-color: #d1fae5 !important;">
            <div>
                <a class="tl-brand fs-3 d-block" id="tlMobileSidebarLabel" href="<?= esc(site_url('/')) ?>">tlajtoli</a>
                <div class="tl-sidebar-sub">Náhuatl paso a paso</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar menú"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-2">
            <?php if ($esVistaCurso): ?>
                <button
                    type="button"
                    class="tl-nav-link border-0 bg-transparent text-start w-100"
                    :class="{ active: seccion === 'explorar' }"
                    data-bs-dismiss="offcanvas"
                    @click="cambiarSeccion('explorar')"
                >
                    <i class="bi bi-translate fs-5"></i>
                    <span>Traducir</span>
                </button>
                <button
                    type="button"
                    class="tl-nav-link border-0 bg-transparent text-start w-100"
                    :class="{ active: seccion === 'curso' || seccion === 'leccion' }"
                    data-bs-dismiss="offcanvas"
                    @click="cambiarSeccion('curso')"
                >
                    <i class="bi bi-book fs-5"></i>
                    <span>Mi curso</span>
                </button>
                <button
                    type="button"
                    class="tl-nav-link border-0 bg-transparent text-start w-100"
                    :class="{ active: seccion === 'vocabulario' }"
                    data-bs-dismiss="offcanvas"
                    @click="cambiarSeccion('vocabulario')"
                >
                    <i class="bi bi-journal-bookmark fs-5"></i>
                    <span>Vocabulario</span>
                </button>
            <?php else: ?>
                <a class="tl-nav-link" href="<?= esc(site_url('/')) ?>">
                    <i class="bi bi-book fs-5"></i>
                    <span>Curso</span>
                </a>
            <?php endif; ?>

            <?php if ($rolUsuario === 'admin'): ?>
                <a class="tl-nav-link <?= $esAdminRuta ? 'active' : '' ?>" href="<?= esc(site_url('admin')) ?>">
                    <i class="bi bi-sliders fs-5"></i>
                    <span>Administración</span>
                </a>
            <?php endif; ?>

            <div class="mt-auto pt-3 d-flex flex-column gap-2">
                <div class="tl-sidebar-badge">🌿 Aprende a tu ritmo</div>
                <form action="<?= esc(site_url('logout')) ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger w-100 fw-semibold rounded-3">
                        <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Barra superior (Topbar) -->
    <header class="tl-topbar">
        <div class="tl-main-inner d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <button
                    class="btn btn-outline-primary btn-sm d-lg-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#tlMobileSidebar"
                    aria-controls="tlMobileSidebar"
                    aria-label="Abrir menú"
                >
                    <i class="bi bi-list fs-5"></i>
                </button>
                <a class="tl-brand fs-4 d-lg-none" href="<?= esc(site_url('/')) ?>">tlajtoli</a>

                <div class="d-none d-sm-flex align-items-center gap-2">
                    <span class="tl-avatar"><?= esc(mb_strtoupper(mb_substr($nombreUsuario, 0, 1))) ?></span>
                    <div class="lh-sm">
                        <div class="fw-bold small"><?= esc($nombreUsuario) ?></div>
                        <?php if ($esVistaCurso): ?>
                            <span class="xp-pill">✨ {{ stats.xp || 0 }} XP</span>
                        <?php else: ?>
                            <span class="tl-role-pill">
                                <?= esc($rolUsuario === 'admin' ? 'Administrador' : 'Estudiante') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <?php if ($esVistaCurso): ?>
                    <button type="button" class="streak-btn" @click="abrirModalRacha" title="Ver detalles de tu racha">
                        <span>⚡</span>
                        <b>{{ stats.dias || 0 }}</b>
                        <span class="d-none d-sm-inline fw-semibold small">días de racha</span>
                    </button>
                <?php elseif ($rolUsuario === 'admin'): ?>
                    <a
                        class="btn btn-sm btn-outline-primary d-none d-md-inline-flex align-items-center gap-1 fw-semibold"
                        href="<?= esc(site_url('/')) ?>"
                    >
                        <i class="bi bi-book"></i>
                        <span>Ver curso</span>
                    </a>
                <?php endif; ?>

                <form action="<?= esc(site_url('logout')) ?>" method="post" class="m-0 d-lg-none">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Cerrar sesión">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Área principal -->
    <main class="tl-main">
        <div class="tl-main-inner">
            <?php if (! empty($flashSuccess)): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4" role="alert">
                    <?= esc($flashSuccess) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?php if (! empty($flashError)): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4" role="alert">
                    <?= esc($flashError) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script src="<?= esc(base_url('assets/js/api.js')) ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
