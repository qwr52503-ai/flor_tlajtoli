(function () {
    const { createApp, ref, reactive, computed, watch, onMounted, onBeforeUnmount, nextTick } = Vue;

    /**
     * Traducción al español para DataTables (sin dependencias externas ni peticiones CORS).
     */
    const DATATABLES_ES = {
        processing: 'Procesando...',
        lengthMenu: 'Mostrar _MENU_ registros',
        zeroRecords: 'No se encontraron registros coincidentes',
        emptyTable: 'No hay registros disponibles en esta tabla',
        info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
        infoEmpty: 'Mostrando 0 a 0 de 0 registros',
        infoFiltered: '(filtrado de _MAX_ registros totales)',
        search: 'Buscar:',
        paginate: {
            first: 'Primero',
            last: 'Último',
            next: 'Siguiente',
            previous: 'Anterior',
        },
        aria: {
            sortAscending: ': activar para ordenar de forma ascendente',
            sortDescending: ': activar para ordenar de forma descendente',
        },
    };

    /**
     * Definición de catálogos del panel administrativo.
     */
    const CATALOGOS = {
        vocabulario: {
            titulo: 'Vocabulario',
            singular: 'término de vocabulario',
            icono: 'bi bi-translate',
            pk: 'id_vocabulario',
            columnas: [
                { key: 'id_vocabulario', label: 'ID' },
                { key: 'termino_nahuatl', label: 'Náhuatl' },
                { key: 'traduccion_espanol', label: 'Español' },
                { key: 'categoria_gramatical', label: 'Categoría' },
                { key: 'imgreferencia', label: 'Imagen', type: 'image' },
            ],
            campos: [
                { key: 'termino_nahuatl', label: 'Término en náhuatl', type: 'text', required: true, minLength: 1, maxLength: 100, placeholder: 'Ej. xochitl' },
                { key: 'traduccion_espanol', label: 'Traducción al español', type: 'text', required: true, minLength: 1, maxLength: 100, placeholder: 'Ej. flor' },
                { key: 'categoria_gramatical', label: 'Categoría gramatical', type: 'text', required: false, maxLength: 50, placeholder: 'Ej. sustantivo, verbo, saludo' },
                { key: 'imgreferencia', label: 'Imagen de referencia', type: 'image', required: false, maxLength: 255 },
            ],
        },
        niveles: {
            titulo: 'Niveles',
            singular: 'nivel',
            icono: 'bi bi-layers',
            pk: 'id_nivel',
            columnas: [
                { key: 'id_nivel', label: 'ID' },
                { key: 'nombre_nivel', label: 'Nombre' },
                { key: 'orden', label: 'Orden' },
                { key: 'descripcion', label: 'Descripción' },
            ],
            campos: [
                { key: 'nombre_nivel', label: 'Nombre del nivel', type: 'text', required: true, minLength: 2, maxLength: 100, placeholder: 'Ej. Nivel 1' },
                { key: 'orden', label: 'Orden', type: 'number', required: true, min: 1, placeholder: '1' },
                { key: 'descripcion', label: 'Descripción', type: 'textarea', required: false, maxLength: 1000, placeholder: 'Descripción breve del nivel' },
            ],
        },
        unidades: {
            titulo: 'Unidades',
            singular: 'unidad',
            icono: 'bi bi-collection',
            pk: 'id_unidad',
            columnas: [
                { key: 'id_unidad', label: 'ID' },
                { key: 'nivel_id', label: 'Nivel', relation: { table: 'niveles', pk: 'id_nivel', label: 'nombre_nivel' } },
                { key: 'titulo_unidad', label: 'Título de la unidad' },
                { key: 'numero_orden', label: 'Orden' },
            ],
            campos: [
                { key: 'nivel_id', label: 'Nivel', type: 'select', required: true, relation: { table: 'niveles', pk: 'id_nivel', label: 'nombre_nivel', formatLabel: (n) => (n.descripcion ? `${n.nombre_nivel} – ${n.descripcion}` : n.nombre_nivel) } },
                { key: 'titulo_unidad', label: 'Título de la unidad', type: 'text', required: true, minLength: 2, maxLength: 150, placeholder: 'Ej. Saluda a la gente' },
                { key: 'numero_orden', label: 'Número de orden', type: 'number', required: true, min: 1, placeholder: '1' },
            ],
        },
        lecciones: {
            titulo: 'Lecciones',
            singular: 'lección',
            icono: 'bi bi-journal-text',
            pk: 'id_leccion',
            columnas: [
                { key: 'id_leccion', label: 'ID' },
                { key: 'unidad_id', label: 'Unidad', relation: { table: 'unidades', pk: 'id_unidad', label: 'titulo_unidad' } },
                { key: 'titulo', label: 'Título' },
                { key: 'orden', label: 'Orden' },
            ],
            campos: [
                { key: 'unidad_id', label: 'Unidad', type: 'select', required: true, relation: { table: 'unidades', pk: 'id_unidad', label: 'titulo_unidad' } },
                { key: 'titulo', label: 'Título de la lección', type: 'text', required: true, minLength: 2, maxLength: 150, placeholder: 'Ej. Saludos básicos' },
                { key: 'contenido_teorico', label: 'Contenido teórico', type: 'textarea', required: false, placeholder: 'Explicación teórica de la lección...' },
                { key: 'orden', label: 'Orden', type: 'number', required: true, min: 1, placeholder: '1' },
            ],
        },
        leccion_vocabulario: {
            titulo: 'Vocab. por lección',
            singular: 'relación lección-vocabulario',
            icono: 'bi bi-link-45deg',
            pk: 'id_leccion_vocabulario',
            columnas: [
                { key: 'id_leccion_vocabulario', label: 'ID' },
                { key: 'leccion_id', label: 'Lección', relation: { table: 'lecciones', pk: 'id_leccion', label: 'titulo' } },
                { key: 'vocabulario_id', label: 'Palabra', relation: { table: 'vocabulario', pk: 'id_vocabulario', label: 'termino_nahuatl' } },
            ],
            campos: [
                { key: 'leccion_id', label: 'Lección', type: 'select', required: true, relation: { table: 'lecciones', pk: 'id_leccion', label: 'titulo' } },
                {
                    key: 'vocabulario_id',
                    label: 'Palabra del vocabulario',
                    type: 'select-search',
                    required: true,
                    placeholder: 'Buscar en náhuatl o español...',
                    relation: {
                        table: 'vocabulario',
                        pk: 'id_vocabulario',
                        label: 'termino_nahuatl',
                        searchFields: ['termino_nahuatl', 'traduccion_espanol'],
                        formatLabel: (v) => (v.traduccion_espanol ? `${v.termino_nahuatl} — ${v.traduccion_espanol}` : v.termino_nahuatl),
                    },
                },
            ],
        },
        insignias: {
            titulo: 'Insignias',
            singular: 'insignia',
            icono: 'bi bi-award',
            pk: 'id_insignia',
            columnas: [
                { key: 'id_insignia', label: 'ID' },
                { key: 'nombre_insignia', label: 'Nombre' },
                { key: 'descripcion', label: 'Descripción' },
            ],
            campos: [
                { key: 'nombre_insignia', label: 'Nombre de la insignia', type: 'text', required: true, minLength: 2, maxLength: 100, placeholder: 'Ej. Primer paso' },
                { key: 'descripcion', label: 'Descripción', type: 'textarea', required: false, maxLength: 1000, placeholder: 'Cómo se obtiene esta insignia' },
                { key: 'icono_url', label: 'URL o ruta del ícono (opcional)', type: 'text', required: false, maxLength: 255, placeholder: 'Ej. uploads/icono.png' },
            ],
        },
        usuarios: {
            titulo: 'Usuarios',
            singular: 'usuario',
            icono: 'bi bi-people',
            pk: 'id_usuario',
            columnas: [
                { key: 'id_usuario', label: 'ID' },
                { key: 'nombre', label: 'Nombre' },
                { key: 'correo', label: 'Correo electrónico' },
                { key: 'rol', label: 'Rol', type: 'badge' },
                { key: 'fecha_registro', label: 'Registro' },
            ],
            campos: [
                { key: 'nombre', label: 'Nombre completo', type: 'text', required: true, minLength: 2, maxLength: 100, placeholder: 'Ej. Flor Yaneth' },
                { key: 'correo', label: 'Correo electrónico', type: 'email', required: true, maxLength: 150, placeholder: 'usuario@correo.com' },
                { key: 'rol', label: 'Rol', type: 'select-static', required: true, options: [{ value: 'usuario', label: 'Estudiante (usuario)' }, { value: 'admin', label: 'Administrador (admin)' }] },
                { key: 'contrasena', label: 'Contraseña', type: 'password', requiredOnCreate: true, minLength: 6, maxLength: 255, placeholder: 'Mínimo 6 caracteres (en edición déjalo vacío para conservarla)' },
            ],
        },
    };

    /**
     * Componente reutilizable: Dashboard analítico con Chart.js + accesos a PDF/Excel.
     */
    const AdminDashboard = {
        name: 'AdminDashboard',
        props: {
            data: { type: Object, default: null },
            loading: { type: Boolean, default: false },
            reportes: { type: Object, required: true },
        },
        setup(props) {
            const vocabCanvas = ref(null);
            const xpCanvas = ref(null);
            const leccionesCanvas = ref(null);
            let charts = [];

            const totales = computed(() => (props.data && props.data.totales) ? props.data.totales : {
                usuarios: 0,
                vocabulario: 0,
                lecciones: 0,
                niveles: 0,
                unidades: 0,
                progreso_completado: 0,
                xp_total: 0,
            });

            function destruirGraficas() {
                charts.forEach((c) => {
                    try {
                        c.destroy();
                    } catch (_) {
                        // noop
                    }
                });
                charts = [];
            }

            async function renderizarGraficas() {
                destruirGraficas();
                if (!props.data || !props.data.graficas || typeof Chart === 'undefined') return;

                await nextTick();

                const palette = [
                    '#1e3a8a', '#2563eb', '#0ea5e9', '#10b981',
                    '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899',
                ];

                const gVocab = props.data.graficas.vocabulario_por_categoria || { labels: [], values: [] };
                if (vocabCanvas.value) {
                    charts.push(new Chart(vocabCanvas.value, {
                        type: 'doughnut',
                        data: {
                            labels: gVocab.labels,
                            datasets: [{
                                label: 'Términos',
                                data: gVocab.values,
                                backgroundColor: gVocab.labels.map((_, i) => palette[i % palette.length]),
                                borderWidth: 2,
                                borderColor: '#ffffff',
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' },
                            },
                        },
                    }));
                }

                const gXp = props.data.graficas.xp_por_usuario || { labels: [], values: [] };
                if (xpCanvas.value) {
                    charts.push(new Chart(xpCanvas.value, {
                        type: 'bar',
                        data: {
                            labels: gXp.labels,
                            datasets: [{
                                label: 'Puntos XP acumulados',
                                data: gXp.values,
                                backgroundColor: '#2563eb',
                                borderRadius: 6,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: { beginAtZero: true, ticks: { precision: 0 } },
                            },
                            plugins: {
                                legend: { display: false },
                            },
                        },
                    }));
                }

                const gLec = props.data.graficas.progreso_por_leccion || { labels: [], values: [] };
                if (leccionesCanvas.value) {
                    charts.push(new Chart(leccionesCanvas.value, {
                        type: 'bar',
                        data: {
                            labels: gLec.labels,
                            datasets: [{
                                label: 'Usuarios que la completaron',
                                data: gLec.values,
                                backgroundColor: '#10b981',
                                borderRadius: 6,
                            }],
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                x: { beginAtZero: true, ticks: { precision: 0 } },
                            },
                            plugins: {
                                legend: { display: false },
                            },
                        },
                    }));
                }
            }

            watch(() => props.data, renderizarGraficas, { deep: true });
            onMounted(renderizarGraficas);
            onBeforeUnmount(destruirGraficas);

            return {
                totales,
                vocabCanvas,
                xpCanvas,
                leccionesCanvas,
            };
        },
        template: `
            <div>
                <div v-if="loading && !data" class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>Cargando estadísticas del Dashboard...</div>
                </div>

                <template v-else>
                    <!-- Tarjetas de resumen KPI -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3">
                            <div class="kpi-card p-3 h-100 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Usuarios</div>
                                    <div class="h3 fw-bold mb-0">{{ totales.usuarios }}</div>
                                </div>
                                <span class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="kpi-card p-3 h-100 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Vocabulario</div>
                                    <div class="h3 fw-bold mb-0">{{ totales.vocabulario }}</div>
                                </div>
                                <span class="kpi-icon bg-info-subtle text-info"><i class="bi bi-translate"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="kpi-card p-3 h-100 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Lecciones</div>
                                    <div class="h3 fw-bold mb-0">{{ totales.lecciones }}</div>
                                    <div class="small text-muted">{{ totales.niveles }} niveles · {{ totales.unidades }} unidades</div>
                                </div>
                                <span class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-journal-text"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="kpi-card p-3 h-100 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Completadas</div>
                                    <div class="h3 fw-bold mb-0">{{ totales.progreso_completado }}</div>
                                    <div class="small text-success fw-semibold">{{ totales.xp_total }} XP globales</div>
                                </div>
                                <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-trophy"></i></span>
                            </div>
                        </div>
                    </div>

                    <!-- Gráficas interactivas Chart.js -->
                    <div class="row g-4 mb-4">
                        <div class="col-12 col-lg-5">
                            <div class="card card-soft h-100">
                                <div class="card-header bg-white py-3 fw-bold">
                                    <i class="bi bi-pie-chart me-1 text-primary"></i>Vocabulario por categoría gramatical
                                </div>
                                <div class="card-body">
                                    <div class="chart-box">
                                        <canvas ref="vocabCanvas"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-7">
                            <div class="card card-soft h-100">
                                <div class="card-header bg-white py-3 fw-bold">
                                    <i class="bi bi-bar-chart me-1 text-primary"></i>Puntos XP acumulados por usuario
                                </div>
                                <div class="card-body">
                                    <div class="chart-box">
                                        <canvas ref="xpCanvas"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card card-soft">
                                <div class="card-header bg-white py-3 fw-bold">
                                    <i class="bi bi-check2-circle me-1 text-success"></i>Lecciones completadas por estudiantes
                                </div>
                                <div class="card-body">
                                    <div class="chart-box" style="height: 240px;">
                                        <canvas ref="leccionesCanvas"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Accesos directos a reportes descargables -->
                    <div class="card card-soft">
                        <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div>
                                <h2 class="h6 fw-bold mb-1">Exportación de reportes oficiales</h2>
                                <p class="text-muted small mb-0">Descarga los catálogos actualizados en formato PDF o Excel (.xlsx).</p>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a :href="reportes.vocabPdf" class="btn btn-outline-danger btn-sm fw-semibold">
                                    <i class="bi bi-file-earmark-pdf me-1"></i>Vocabulario PDF
                                </a>
                                <a :href="reportes.vocabExcel" class="btn btn-outline-success btn-sm fw-semibold">
                                    <i class="bi bi-file-earmark-excel me-1"></i>Vocabulario Excel
                                </a>
                                <a :href="reportes.usersPdf" class="btn btn-outline-danger btn-sm fw-semibold">
                                    <i class="bi bi-file-earmark-pdf me-1"></i>Usuarios PDF
                                </a>
                                <a :href="reportes.usersExcel" class="btn btn-outline-success btn-sm fw-semibold">
                                    <i class="bi bi-file-earmark-excel me-1"></i>Usuarios Excel
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        `,
    };

    /**
     * Componente reutilizable: Tabla CRUD con integración limpia de DataTables + Bootstrap 5.
     */
    const CrudTable = {
        name: 'CrudTable',
        props: {
            title: { type: String, required: true },
            tableId: { type: String, required: true },
            columns: { type: Array, required: true },
            rows: { type: Array, required: true },
            pk: { type: String, required: true },
            loading: { type: Boolean, default: false },
            optionsMap: { type: Object, default: () => ({}) },
        },
        emits: ['create', 'edit', 'delete'],
        setup(props) {
            const tableRef = ref(null);
            const renderKey = ref(0);
            let dtInstance = null;

            function destruirDataTable() {
                if (dtInstance) {
                    try {
                        dtInstance.destroy();
                    } catch (_) {
                        // noop
                    }
                    dtInstance = null;
                }
            }

            async function reconstruirDataTable() {
                destruirDataTable();
                renderKey.value++;
                await nextTick();

                if (props.loading || !tableRef.value || props.rows.length === 0) {
                    return;
                }

                if (typeof DataTable !== 'undefined') {
                    const esOrdenable = ['niveles', 'unidades', 'lecciones'].includes(props.tableId);
                    dtInstance = new DataTable(tableRef.value, {
                        language: DATATABLES_ES,
                        pageLength: 10,
                        lengthMenu: [5, 10, 25, 50],
                        order: esOrdenable ? [] : [[0, 'desc']],
                        columnDefs: [
                            { orderable: false, searchable: false, targets: -1 },
                        ],
                    });
                }
            }

            watch(
                () => [props.tableId, props.loading, props.rows],
                () => {
                    reconstruirDataTable();
                },
                { deep: true }
            );

            onMounted(() => {
                if (!props.loading && props.rows.length > 0) {
                    reconstruirDataTable();
                }
            });

            onBeforeUnmount(destruirDataTable);

            function formatearCelda(col, row) {
                const valor = row[col.key];
                if (valor === null || valor === undefined || valor === '') {
                    return '—';
                }
                if (col.relation) {
                    const lista = props.optionsMap[col.relation.table] || [];
                    const encontrado = lista.find((item) => String(item[col.relation.pk]) === String(valor));
                    return encontrado ? encontrado[col.relation.label] : `#${valor}`;
                }
                const texto = String(valor);
                return texto.length > 70 ? texto.slice(0, 70) + '…' : texto;
            }

            function urlImagen(ruta) {
                return ApiClient.getPublicUrl(ruta);
            }

            return {
                tableRef,
                renderKey,
                formatearCelda,
                urlImagen,
            };
        },
        template: `
            <div class="card card-soft">
                <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="fw-bold">
                        {{ title }}
                        <span class="badge text-bg-light border ms-1">{{ rows.length }} registros</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold" @click="$emit('create')">
                        <i class="bi bi-plus-lg me-1"></i>Agregar registro
                    </button>
                </div>

                <div class="card-body">
                    <div v-if="loading" class="text-center py-5 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Cargando registros...
                    </div>

                    <div v-else-if="rows.length === 0" class="text-center py-5 text-muted">
                        No hay registros en este catálogo.
                        <button type="button" class="btn btn-link btn-sm p-0 ms-1" @click="$emit('create')">
                            Crear el primero
                        </button>
                    </div>

                    <div v-else :key="renderKey" class="table-responsive">
                        <table ref="tableRef" class="table table-hover align-middle w-100 mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th v-for="col in columns" :key="col.key">{{ col.label }}</th>
                                    <th class="text-end" style="width: 120px;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in rows" :key="row[pk]">
                                    <td v-for="col in columns" :key="col.key">
                                        <template v-if="col.type === 'image'">
                                            <img v-if="row[col.key]" :src="urlImagen(row[col.key])" class="thumb-img" alt="Referencia">
                                            <span v-else class="text-muted small">Sin imagen</span>
                                        </template>
                                        <template v-else-if="col.type === 'badge'">
                                            <span class="badge" :class="row[col.key] === 'admin' ? 'text-bg-primary' : 'text-bg-secondary'">
                                                {{ row[col.key] }}
                                            </span>
                                        </template>
                                        <template v-else>
                                            {{ formatearCelda(col, row) }}
                                        </template>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" title="Editar" @click="$emit('edit', row)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" title="Eliminar" @click="$emit('delete', row)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `,
    };

    /**
     * Componente reutilizable: Modal de formulario con validación cliente + servidor.
     */
    const CrudFormModal = {
        name: 'CrudFormModal',
        props: {
            visible: { type: Boolean, default: false },
            title: { type: String, default: '' },
            isEdit: { type: Boolean, default: false },
            fields: { type: Array, required: true },
            initialData: { type: Object, default: () => ({}) },
            serverErrors: { type: Object, default: () => ({}) },
            saving: { type: Boolean, default: false },
            uploading: { type: Boolean, default: false },
            optionsMap: { type: Object, default: () => ({}) },
        },
        emits: ['close', 'submit', 'upload'],
        setup(props, { emit }) {
            const form = reactive({});
            const clientErrors = reactive({});
            const searchQueries = reactive({});
            const dropdownOpen = reactive({});

            function normalizarTexto(txt) {
                return String(txt || '')
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLowerCase()
                    .trim();
            }

            function formatearOpcionRelacion(f, opt) {
                return typeof f.relation.formatLabel === 'function'
                    ? f.relation.formatLabel(opt)
                    : opt[f.relation.label];
            }

            function opcionesFiltradas(f) {
                const lista = props.optionsMap[f.relation.table] || [];
                const q = normalizarTexto(searchQueries[f.key] || '');
                if (!q) return lista;
                const campos = f.relation.searchFields || [f.relation.label];
                return lista.filter((opt) =>
                    campos.some((campo) => normalizarTexto(opt[campo]).includes(q))
                );
            }

            function alEscribirBusqueda(f, valor) {
                searchQueries[f.key] = valor;
                form[f.key] = '';
                dropdownOpen[f.key] = true;
                limpiarError(f.key);
            }

            function seleccionarOpcionBuscable(f, opt) {
                form[f.key] = opt[f.relation.pk];
                searchQueries[f.key] = formatearOpcionRelacion(f, opt);
                dropdownOpen[f.key] = false;
                limpiarError(f.key);
            }

            function limpiarBusqueda(f) {
                searchQueries[f.key] = '';
                form[f.key] = '';
                dropdownOpen[f.key] = true;
                limpiarError(f.key);
            }

            function calcularSiguienteOrden(lista, campoOrden, campoPadre = null, valorPadre = null) {
                if (!Array.isArray(lista) || lista.length === 0) return 1;
                const filtrados = campoPadre
                    ? lista.filter((item) => String(item[campoPadre]) === String(valorPadre))
                    : lista;
                if (filtrados.length === 0) return 1;
                const maxOrden = filtrados.reduce((max, item) => {
                    const n = Number(item[campoOrden]) || 0;
                    return n > max ? n : max;
                }, 0);
                return maxOrden + 1;
            }

            function inicializarFormulario() {
                Object.keys(form).forEach((k) => delete form[k]);
                Object.keys(clientErrors).forEach((k) => delete clientErrors[k]);
                Object.keys(searchQueries).forEach((k) => delete searchQueries[k]);
                Object.keys(dropdownOpen).forEach((k) => delete dropdownOpen[k]);

                props.fields.forEach((f) => {
                    const val = props.initialData ? props.initialData[f.key] : undefined;
                    if (f.type === 'password') {
                        form[f.key] = '';
                    } else if (val !== undefined && val !== null) {
                        form[f.key] = val;
                    } else if (f.key === 'rol') {
                        form[f.key] = 'usuario';
                    } else {
                        form[f.key] = '';
                    }

                    if (f.type === 'select-search') {
                        dropdownOpen[f.key] = false;
                        if (form[f.key] !== '') {
                            const lista = props.optionsMap[f.relation.table] || [];
                            const actual = lista.find((opt) => String(opt[f.relation.pk]) === String(form[f.key]));
                            searchQueries[f.key] = actual ? formatearOpcionRelacion(f, actual) : '';
                        } else {
                            searchQueries[f.key] = '';
                        }
                    }
                });

                if (!props.isEdit) {
                    const keys = props.fields.map((f) => f.key);
                    if (keys.includes('nombre_nivel') && keys.includes('orden')) {
                        form.orden = calcularSiguienteOrden(props.optionsMap.niveles, 'orden');
                    } else if (keys.includes('nivel_id') && keys.includes('numero_orden')) {
                        form.numero_orden = form.nivel_id
                            ? calcularSiguienteOrden(props.optionsMap.unidades, 'numero_orden', 'nivel_id', form.nivel_id)
                            : 1;
                    } else if (keys.includes('unidad_id') && keys.includes('orden')) {
                        form.orden = form.unidad_id
                            ? calcularSiguienteOrden(props.optionsMap.lecciones, 'orden', 'unidad_id', form.unidad_id)
                            : 1;
                    }
                }
            }

            watch(
                () => form.nivel_id,
                (nuevoNivel) => {
                    if (props.visible && !props.isEdit && Object.prototype.hasOwnProperty.call(form, 'numero_orden')) {
                        form.numero_orden = nuevoNivel
                            ? calcularSiguienteOrden(props.optionsMap.unidades, 'numero_orden', 'nivel_id', nuevoNivel)
                            : 1;
                    }
                }
            );

            watch(
                () => form.unidad_id,
                (nuevaUnidad) => {
                    if (props.visible && !props.isEdit && Object.prototype.hasOwnProperty.call(form, 'orden')) {
                        form.orden = nuevaUnidad
                            ? calcularSiguienteOrden(props.optionsMap.lecciones, 'orden', 'unidad_id', nuevaUnidad)
                            : 1;
                    }
                }
            );

            watch(
                () => [props.visible, props.initialData, props.fields],
                () => {
                    if (props.visible) {
                        inicializarFormulario();
                    } else {
                        Object.keys(searchQueries).forEach((k) => delete searchQueries[k]);
                        Object.keys(dropdownOpen).forEach((k) => delete dropdownOpen[k]);
                    }
                },
                { immediate: true, deep: true }
            );

            const erroresCombinados = computed(() => ({
                ...(props.serverErrors || {}),
                ...clientErrors,
            }));

            function limpiarError(key) {
                delete clientErrors[key];
            }

            function validarCliente() {
                Object.keys(clientErrors).forEach((k) => delete clientErrors[k]);
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

                for (const f of props.fields) {
                    const raw = form[f.key];
                    const val = raw === null || raw === undefined ? '' : String(raw).trim();
                    const obligatorio = f.required || (!props.isEdit && f.requiredOnCreate);

                    if (obligatorio && val === '') {
                        clientErrors[f.key] = `El campo "${f.label}" es obligatorio.`;
                        continue;
                    }

                    if (val === '') continue;

                    if (f.type === 'email' && !emailRegex.test(val)) {
                        clientErrors[f.key] = 'Ingresa un correo electrónico válido (ejemplo: usuario@dominio.com).';
                        continue;
                    }

                    if (f.type === 'number') {
                        const num = Number(val);
                        if (!Number.isInteger(num) || (f.min !== undefined && num < f.min)) {
                            clientErrors[f.key] = `Ingresa un número entero mayor o igual a ${f.min ?? 1}.`;
                            continue;
                        }
                    }

                    if (f.minLength && val.length < f.minLength) {
                        clientErrors[f.key] = `Debe contener al menos ${f.minLength} caracteres.`;
                        continue;
                    }

                    if (f.maxLength && val.length > f.maxLength) {
                        clientErrors[f.key] = `No debe superar los ${f.maxLength} caracteres.`;
                    }
                }

                return Object.keys(clientErrors).length === 0;
            }

            function enviar() {
                if (!validarCliente()) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Revisa el formulario',
                        text: 'Hay campos incompletos o con formato inválido. Corrige los mensajes marcados en rojo.',
                        confirmButtonText: 'Entendido',
                    });
                    return;
                }
                emit('submit', { ...form });
            }

            function alSeleccionarArchivo(ev, fieldKey) {
                const file = ev.target.files && ev.target.files[0];
                if (!file) return;
                emit('upload', {
                    file,
                    onSuccess: (ruta) => {
                        form[fieldKey] = ruta;
                        limpiarError(fieldKey);
                    },
                });
                ev.target.value = '';
            }

            function urlImagen(ruta) {
                return ApiClient.getPublicUrl(ruta);
            }

            return {
                form,
                searchQueries,
                dropdownOpen,
                erroresCombinados,
                limpiarError,
                formatearOpcionRelacion,
                opcionesFiltradas,
                alEscribirBusqueda,
                seleccionarOpcionBuscable,
                limpiarBusqueda,
                enviar,
                alSeleccionarArchivo,
                urlImagen,
            };
        },
        template: `
            <div v-if="visible" class="modal-backdrop-custom" @click.self="$emit('close')">
                <div class="modal-panel-custom">
                    <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom">
                        <h2 class="h5 fw-bold mb-0">{{ title }}</h2>
                        <button type="button" class="btn-close" aria-label="Cerrar" @click="$emit('close')"></button>
                    </div>

                    <form class="p-4" @submit.prevent="enviar" novalidate>
                        <div v-for="f in fields" :key="f.key" class="mb-3">
                            <label :for="'field-' + f.key" class="form-label fw-semibold">
                                {{ f.label }}
                                <span v-if="f.required || (!isEdit && f.requiredOnCreate)" class="text-danger">*</span>
                            </label>

                            <textarea
                                v-if="f.type === 'textarea'"
                                :id="'field-' + f.key"
                                v-model="form[f.key]"
                                rows="3"
                                class="form-control"
                                :class="{ 'is-invalid': erroresCombinados[f.key] }"
                                :placeholder="f.placeholder || ''"
                                @input="limpiarError(f.key)"
                            ></textarea>

                            <div v-else-if="f.type === 'select-search'" class="position-relative">
                                <div class="input-group">
                                    <input
                                        :id="'field-' + f.key"
                                        type="text"
                                        class="form-control"
                                        :class="{ 'is-invalid': erroresCombinados[f.key] }"
                                        :value="searchQueries[f.key] || ''"
                                        :placeholder="f.placeholder || 'Buscar...'"
                                        autocomplete="off"
                                        @focus="dropdownOpen[f.key] = true"
                                        @blur="dropdownOpen[f.key] = false"
                                        @input="alEscribirBusqueda(f, $event.target.value)"
                                    >
                                    <button
                                        v-if="searchQueries[f.key]"
                                        type="button"
                                        class="btn btn-outline-secondary"
                                        title="Limpiar selección"
                                        @mousedown.prevent="limpiarBusqueda(f)"
                                    >
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                                <div
                                    v-if="dropdownOpen[f.key]"
                                    class="list-group position-absolute w-100 mt-1 shadow-sm bg-white border rounded"
                                    style="max-height: 220px; overflow-y: auto; z-index: 1060;"
                                >
                                    <button
                                        v-for="opt in opcionesFiltradas(f)"
                                        :key="opt[f.relation.pk]"
                                        type="button"
                                        class="list-group-item list-group-item-action py-2 small"
                                        :class="{ active: String(form[f.key]) === String(opt[f.relation.pk]) }"
                                        @mousedown.prevent="seleccionarOpcionBuscable(f, opt)"
                                    >
                                        {{ formatearOpcionRelacion(f, opt) }}
                                    </button>
                                    <div
                                        v-if="opcionesFiltradas(f).length === 0"
                                        class="list-group-item text-muted small py-2"
                                    >
                                        No se encontraron coincidencias.
                                    </div>
                                </div>
                            </div>

                            <select
                                v-else-if="f.type === 'select'"
                                :id="'field-' + f.key"
                                v-model="form[f.key]"
                                class="form-select"
                                :class="{ 'is-invalid': erroresCombinados[f.key] }"
                                @change="limpiarError(f.key)"
                            >
                                <option value="">-- Selecciona una opción --</option>
                                <option
                                    v-for="opt in (optionsMap[f.relation.table] || [])"
                                    :key="opt[f.relation.pk]"
                                    :value="opt[f.relation.pk]"
                                >
                                    {{ typeof f.relation.formatLabel === 'function' ? f.relation.formatLabel(opt) : opt[f.relation.label] }}
                                </option>
                            </select>

                            <select
                                v-else-if="f.type === 'select-static'"
                                :id="'field-' + f.key"
                                v-model="form[f.key]"
                                class="form-select"
                                :class="{ 'is-invalid': erroresCombinados[f.key] }"
                                @change="limpiarError(f.key)"
                            >
                                <option v-for="opt in f.options" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>

                            <div v-else-if="f.type === 'image'">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp,image/gif"
                                        class="form-control form-control-sm"
                                        :disabled="uploading"
                                        @change="alSeleccionarArchivo($event, f.key)"
                                    >
                                    <span v-if="uploading" class="spinner-border spinner-border-sm text-primary"></span>
                                </div>
                                <div v-if="form[f.key]" class="d-flex align-items-center gap-2 p-2 bg-light rounded border">
                                    <img :src="urlImagen(form[f.key])" class="thumb-img" alt="Vista previa">
                                    <span class="small text-muted text-truncate flex-grow-1">{{ form[f.key] }}</span>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" @click="form[f.key] = ''">Quitar</button>
                                </div>
                            </div>

                            <input
                                v-else
                                :id="'field-' + f.key"
                                :type="f.type"
                                v-model="form[f.key]"
                                class="form-control"
                                :class="{ 'is-invalid': erroresCombinados[f.key] }"
                                :placeholder="f.placeholder || ''"
                                :min="f.min"
                                @input="limpiarError(f.key)"
                            >

                            <div v-if="erroresCombinados[f.key]" class="invalid-feedback d-block">
                                {{ erroresCombinados[f.key] }}
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <button type="button" class="btn btn-outline-secondary" :disabled="saving" @click="$emit('close')">
                                Cancelar
                            </button>
                            <button type="submit" class="btn btn-primary fw-semibold" :disabled="saving || uploading">
                                <span v-if="saving" class="spinner-border spinner-border-sm me-1"></span>
                                {{ isEdit ? 'Guardar cambios' : 'Crear registro' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        `,
    };

    const mountEl = document.getElementById('admin-app');
    if (!mountEl) return;

    const app = createApp({
        components: {
            AdminDashboard,
            CrudTable,
            CrudFormModal,
        },
        setup() {
            const tab = ref('dashboard');
            const dashboardData = ref(null);
            const cargandoDashboard = ref(false);

            const filas = ref([]);
            const cargando = ref(false);
            const guardando = ref(false);
            const subiendoImagen = ref(false);

            const modalVisible = ref(false);
            const esEdicion = ref(false);
            const registroEnEdicion = ref({});
            const erroresServidor = ref({});

            const reportes = {
                vocabPdf: mountEl.dataset.pdfVocab || '#',
                vocabExcel: mountEl.dataset.excelVocab || '#',
                usersPdf: mountEl.dataset.pdfUsers || '#',
                usersExcel: mountEl.dataset.excelUsers || '#',
            };

            const opciones = reactive({
                niveles: [],
                unidades: [],
                lecciones: [],
                vocabulario: [],
            });

            const catalogoActual = computed(() => CATALOGOS[tab.value] || null);

            async function cargarDashboard() {
                cargandoDashboard.value = true;
                try {
                    const res = await ApiClient.get('api/admin/dashboard');
                    dashboardData.value = res.data || null;
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al cargar el Dashboard',
                        text: err.message,
                    });
                } finally {
                    cargandoDashboard.value = false;
                }
            }

            async function cargarOpcionesRelacionales() {
                const tablas = ['niveles', 'unidades', 'lecciones', 'vocabulario'];
                for (const t of tablas) {
                    const res = await ApiClient.get(`api/admin/${t}`);
                    opciones[t] = res.data || [];
                }
            }

            async function cargarTabla(nombreTab = tab.value) {
                cargando.value = true;
                try {
                    const res = await ApiClient.get(`api/admin/${nombreTab}`);
                    if (tab.value === nombreTab) {
                        filas.value = res.data || [];
                    }
                    if (Object.prototype.hasOwnProperty.call(opciones, nombreTab)) {
                        opciones[nombreTab] = res.data || [];
                    }
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo cargar el catálogo',
                        text: err.message,
                    });
                } finally {
                    cargando.value = false;
                }
            }

            async function cambiarTab(nuevaTab) {
                if (tab.value === nuevaTab) return;
                tab.value = nuevaTab;
                if (nuevaTab === 'dashboard') {
                    await cargarDashboard();
                } else {
                    await cargarTabla(nuevaTab);
                }
            }

            function abrirCrear() {
                if (!catalogoActual.value) return;
                esEdicion.value = false;
                registroEnEdicion.value = {};
                erroresServidor.value = {};
                modalVisible.value = true;
            }

            function abrirEditar(row) {
                if (!catalogoActual.value) return;
                esEdicion.value = true;
                registroEnEdicion.value = { ...row };
                erroresServidor.value = {};
                modalVisible.value = true;
            }

            function cerrarModal() {
                modalVisible.value = false;
                erroresServidor.value = {};
            }

            async function guardarRegistro(datosFormulario) {
                if (!catalogoActual.value) return;
                guardando.value = true;
                erroresServidor.value = {};
                const pk = catalogoActual.value.pk;
                const tablaActual = tab.value;

                try {
                    let res;
                    if (esEdicion.value) {
                        const id = registroEnEdicion.value[pk];
                        res = await ApiClient.put(`api/admin/${tablaActual}/${id}`, datosFormulario);
                    } else {
                        res = await ApiClient.post(`api/admin/${tablaActual}`, datosFormulario);
                    }

                    modalVisible.value = false;
                    await cargarTabla(tablaActual);

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message || 'Guardado correctamente',
                        showConfirmButton: false,
                        timer: 2500,
                        timerProgressBar: true,
                    });
                } catch (err) {
                    if (err.errors && Object.keys(err.errors).length > 0) {
                        erroresServidor.value = err.errors;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al guardar',
                        text: err.message,
                    });
                } finally {
                    guardando.value = false;
                }
            }

            async function confirmarEliminar(row) {
                if (!catalogoActual.value) return;
                const pk = catalogoActual.value.pk;
                const id = row[pk];

                const confirmacion = await Swal.fire({
                    icon: 'warning',
                    title: '¿Eliminar registro?',
                    text: 'Esta acción eliminará el registro y cualquier dato relacionado en cascada.',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                });

                if (!confirmacion.isConfirmed) return;

                try {
                    const tablaActual = tab.value;
                    const res = await ApiClient.delete(`api/admin/${tablaActual}/${id}`);
                    await cargarTabla(tablaActual);

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message || 'Registro eliminado',
                        showConfirmButton: false,
                        timer: 2500,
                    });
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo eliminar',
                        text: err.message,
                    });
                }
            }

            async function subirImagen({ file, onSuccess }) {
                subiendoImagen.value = true;
                try {
                    const fd = new FormData();
                    fd.append('img', file);
                    const res = await ApiClient.upload('api/admin/upload', fd);
                    if (res.ruta && typeof onSuccess === 'function') {
                        onSuccess(res.ruta);
                    }
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Imagen subida correctamente',
                        showConfirmButton: false,
                        timer: 2000,
                    });
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al subir imagen',
                        text: err.message,
                    });
                } finally {
                    subiendoImagen.value = false;
                }
            }

            onMounted(async () => {
                await Promise.all([
                    cargarDashboard(),
                    cargarOpcionesRelacionales(),
                ]);
            });

            return {
                catalogos: CATALOGOS,
                tab,
                catalogoActual,
                dashboardData,
                cargandoDashboard,
                reportes,
                filas,
                cargando,
                guardando,
                subiendoImagen,
                modalVisible,
                esEdicion,
                registroEnEdicion,
                erroresServidor,
                opciones,
                cargarDashboard,
                cambiarTab,
                abrirCrear,
                abrirEditar,
                cerrarModal,
                guardarRegistro,
                confirmarEliminar,
                subirImagen,
            };
        },
    });

    app.mount('#admin-app');
})();
