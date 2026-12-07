<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div
    id="admin-app"
    data-pdf-vocab="<?= esc(site_url('admin/reportes/vocabulario/pdf')) ?>"
    data-excel-vocab="<?= esc(site_url('admin/reportes/vocabulario/excel')) ?>"
    data-pdf-users="<?= esc(site_url('admin/reportes/usuarios/pdf')) ?>"
    data-excel-users="<?= esc(site_url('admin/reportes/usuarios/excel')) ?>"
    v-cloak
>
    <!-- Encabezado y acciones rápidas -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Panel de Administración</h1>
            <p class="text-muted mb-0">Analítica en tiempo real, gestión CRUD con DataTables y exportación en PDF/Excel.</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Menú de reportes PDF / Excel -->
            <div class="dropdown">
                <button class="btn btn-outline-primary fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i>Reportes PDF / Excel
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm rounded-4 border">
                    <li><h6 class="dropdown-header">Vocabulario</h6></li>
                    <li>
                        <a class="dropdown-item" :href="reportes.vocabPdf">
                            <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Vocabulario en PDF
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" :href="reportes.vocabExcel">
                            <i class="bi bi-file-earmark-excel text-success me-2"></i>Vocabulario en Excel (.xlsx)
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><h6 class="dropdown-header">Usuarios y Progreso</h6></li>
                    <li>
                        <a class="dropdown-item" :href="reportes.usersPdf">
                            <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Usuarios en PDF
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" :href="reportes.usersExcel">
                            <i class="bi bi-file-earmark-excel text-success me-2"></i>Usuarios en Excel (.xlsx)
                        </a>
                    </li>
                </ul>
            </div>

            <button
                v-if="tab !== 'dashboard'"
                type="button"
                class="btn btn-primary fw-semibold"
                @click="abrirCrear"
            >
                <i class="bi bi-plus-lg me-1"></i>Nuevo en {{ catalogoActual.titulo }}
            </button>
            <button
                v-else
                type="button"
                class="btn btn-primary fw-semibold"
                :disabled="cargandoDashboard"
                @click="cargarDashboard"
            >
                <i class="bi bi-arrow-clockwise me-1"></i>Actualizar métricas
            </button>
        </div>
    </div>

    <!-- Selector de pestañas: Dashboard + Catálogos -->
    <div class="card card-soft mb-4">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap gap-2">
                <button
                    type="button"
                    class="btn btn-sm admin-tab-btn"
                    :class="tab === 'dashboard' ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="cambiarTab('dashboard')"
                >
                    <i class="bi bi-bar-chart-line me-1"></i>Dashboard
                </button>
                <button
                    v-for="(cfg, key) in catalogos"
                    :key="key"
                    type="button"
                    class="btn btn-sm admin-tab-btn"
                    :class="tab === key ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="cambiarTab(key)"
                >
                    <i :class="cfg.icono" class="me-1"></i>{{ cfg.titulo }}
                </button>
            </div>
        </div>
    </div>

    <!-- SECCIÓN DASHBOARD CON CHART.JS -->
    <admin-dashboard
        v-if="tab === 'dashboard'"
        :data="dashboardData"
        :loading="cargandoDashboard"
        :reportes="reportes"
    ></admin-dashboard>

    <!-- SECCIÓN CRUD CON DATATABLES -->
    <crud-table
        v-else
        :title="catalogoActual.titulo"
        :table-id="tab"
        :columns="catalogoActual.columnas"
        :rows="filas"
        :pk="catalogoActual.pk"
        :loading="cargando"
        :options-map="opciones"
        @create="abrirCrear"
        @edit="abrirEditar"
        @delete="confirmarEliminar"
    ></crud-table>

    <!-- Componente reutilizable de modal de formulario CRUD -->
    <crud-form-modal
        v-if="catalogoActual"
        :visible="modalVisible"
        :title="esEdicion ? 'Editar ' + catalogoActual.singular : 'Nuevo ' + catalogoActual.singular"
        :is-edit="esEdicion"
        :fields="catalogoActual.campos"
        :initial-data="registroEnEdicion"
        :server-errors="erroresServidor"
        :saving="guardando"
        :uploading="subiendoImagen"
        :options-map="opciones"
        @close="cerrarModal"
        @submit="guardarRegistro"
        @upload="subirImagen"
    ></crud-form-modal>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= esc(base_url('assets/js/admin-app.js')) ?>"></script>
<?= $this->endSection() ?>
