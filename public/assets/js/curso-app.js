(function () {
    const { createApp, ref, computed, onMounted } = Vue;

    /**
     * Componente reutilizable: Resumen de estadísticas de gamificación.
     */
    const StatsSummary = {
        name: 'StatsSummary',
        props: {
            stats: { type: Object, required: true },
            nombre: { type: String, default: 'Estudiante' },
        },
        computed: {
            primerNombre() {
                return (this.nombre || 'Estudiante').split(' ')[0];
            },
        },
        template: `
            <div class="mb-4">
                <h1 class="h3 fw-bold mb-1">¡Niltze, {{ primerNombre }}!</h1>
                <p class="text-muted mb-3">Continúa aprendiendo náhuatl y registra tu avance diario.</p>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="stat-card p-3">
                            <div class="text-muted small">Experiencia</div>
                            <div class="h4 fw-bold text-primary mb-0">{{ stats.xp || 0 }} XP</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card p-3">
                            <div class="text-muted small">Racha actual</div>
                            <div class="h4 fw-bold text-warning mb-0">{{ stats.dias || 0 }} días</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card p-3">
                            <div class="text-muted small">Palabras aprendidas</div>
                            <div class="h4 fw-bold text-success mb-0">{{ stats.palabras || 0 }} / {{ stats.total_palabras || 0 }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card p-3">
                            <div class="text-muted small">Insignias</div>
                            <div class="h4 fw-bold text-info mb-0">{{ (stats.insignias || []).length }}</div>
                        </div>
                    </div>
                </div>
            </div>
        `,
    };

    /**
     * Componente reutilizable: Práctica / Quiz interactivo de una lección.
     */
    const LessonQuiz = {
        name: 'LessonQuiz',
        props: {
            preguntas: { type: Array, required: true },
            enviando: { type: Boolean, default: false },
        },
        emits: ['finish', 'cancel'],
        setup(props, { emit }) {
            const indice = ref(0);
            const aciertos = ref(0);
            const seleccionada = ref(null);

            const actual = computed(() => props.preguntas[indice.value] || null);

            function elegir(opcion) {
                if (seleccionada.value !== null || !actual.value) return;
                seleccionada.value = opcion;
                if (opcion === actual.value.correcta) {
                    aciertos.value++;
                }
            }

            function siguiente() {
                if (indice.value + 1 < props.preguntas.length) {
                    indice.value++;
                    seleccionada.value = null;
                } else {
                    emit('finish', {
                        aciertos: aciertos.value,
                        total: props.preguntas.length,
                    });
                }
            }

            function claseOpcion(opcion) {
                if (seleccionada.value === null) return 'btn-outline-secondary';
                if (opcion === actual.value.correcta) return 'btn-success';
                if (opcion === seleccionada.value) return 'btn-danger';
                return 'btn-outline-secondary';
            }

            return {
                indice,
                aciertos,
                seleccionada,
                actual,
                elegir,
                siguiente,
                claseOpcion,
            };
        },
        template: `
            <div class="card card-soft" v-if="actual">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge text-bg-primary">Pregunta {{ indice + 1 }} de {{ preguntas.length }}</span>
                        <button type="button" class="btn btn-link btn-sm text-muted p-0" @click="$emit('cancel')">Cancelar</button>
                    </div>

                    <p class="text-muted small mb-1">¿Qué significa en español?</p>
                    <h3 class="h3 fw-bold mb-4">{{ actual.pregunta }}</h3>

                    <div class="d-grid gap-2 mb-4">
                        <button
                            v-for="op in actual.opciones"
                            :key="op"
                            type="button"
                            class="btn quiz-option py-2 px-3 fw-semibold"
                            :class="claseOpcion(op)"
                            :disabled="seleccionada !== null"
                            @click="elegir(op)"
                        >
                            {{ op }}
                        </button>
                    </div>

                    <div class="d-flex justify-content-end" v-if="seleccionada !== null">
                        <button type="button" class="btn btn-primary fw-semibold" :disabled="enviando" @click="siguiente">
                            <span v-if="enviando" class="spinner-border spinner-border-sm me-1"></span>
                            {{ indice + 1 < preguntas.length ? 'Siguiente pregunta' : 'Finalizar práctica' }}
                        </button>
                    </div>
                </div>
            </div>
        `,
    };

    const mountEl = document.getElementById('curso-app');
    if (!mountEl) return;

    const app = createApp({
        components: {
            StatsSummary,
            LessonQuiz,
        },
        setup() {
            const nombreUsuario = ref(mountEl.dataset.userName || 'Estudiante');
            const cargando = ref(true);
            const seccion = ref('explorar');
            const stats = ref({});
            const curso = ref([]);
            const vocabulario = ref([]);
            const palabraDia = ref(null);

            const terminoBusqueda = ref('');
            const resultadosBusqueda = ref([]);
            let timerBusqueda = null;

            const leccionActual = ref(null);
            const quizActivo = ref(false);
            const preguntasQuiz = ref([]);
            const enviandoQuiz = ref(false);
            const modalRacha = ref(false);

            function cambiarSeccion(nuevaSeccion) {
                seccion.value = nuevaSeccion;
                quizActivo.value = false;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function abrirModalRacha() {
                modalRacha.value = true;
            }

            function cerrarModalRacha() {
                modalRacha.value = false;
            }

            const siguienteLeccion = computed(() => {
                for (const n of curso.value) {
                    if (n.desbloqueado === false) continue;
                    for (const u of n.unidades || []) {
                        for (const l of u.lecciones || []) {
                            if (l.estado !== 'completada') return l;
                        }
                    }
                }
                return null;
            });

            async function cargarTodo() {
                cargando.value = true;
                try {
                    const [resStats, resCurso, resVocab, resDia] = await Promise.all([
                        ApiClient.get('api/stats'),
                        ApiClient.get('api/curso'),
                        ApiClient.get('api/vocabulario'),
                        ApiClient.get('api/vocabulario/palabra-dia'),
                    ]);
                    stats.value = resStats.data || {};
                    curso.value = resCurso.data || [];
                    vocabulario.value = resVocab.data || [];
                    palabraDia.value = resDia.data || null;
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al cargar datos',
                        text: err.message,
                    });
                } finally {
                    cargando.value = false;
                }
            }

            function buscarPalabra() {
                clearTimeout(timerBusqueda);
                const q = terminoBusqueda.value.trim();
                if (q.length < 2) {
                    resultadosBusqueda.value = [];
                    return;
                }
                timerBusqueda = setTimeout(async () => {
                    try {
                        const res = await ApiClient.get('api/vocabulario/buscar', { q });
                        resultadosBusqueda.value = res.data || [];
                    } catch (_) {
                        resultadosBusqueda.value = [];
                    }
                }, 250);
            }

            async function abrirLeccion(id, bloqueada = false) {
                if (bloqueada) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Nivel bloqueado',
                        text: 'Completa todas las lecciones del nivel anterior para desbloquear este nivel.',
                        confirmButtonText: 'Entendido',
                    });
                    return;
                }

                try {
                    const res = await ApiClient.get(`api/lecciones/${id}`);
                    leccionActual.value = res.data;
                    quizActivo.value = false;
                    preguntasQuiz.value = [];
                    seccion.value = 'leccion';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } catch (err) {
                    if (err.status === 403) {
                        seccion.value = 'curso';
                        Swal.fire({
                            icon: 'warning',
                            title: 'Nivel bloqueado',
                            text: err.message || 'Completa todas las lecciones del nivel anterior para desbloquear este nivel.',
                            confirmButtonText: 'Entendido',
                        });
                        return;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo abrir la lección',
                        text: err.message,
                    });
                }
            }

            async function iniciarQuiz() {
                if (!leccionActual.value) return;
                try {
                    const res = await ApiClient.get(`api/lecciones/${leccionActual.value.id_leccion}/quiz`);
                    preguntasQuiz.value = res.data || [];
                    quizActivo.value = true;
                } catch (err) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Práctica no disponible',
                        text: err.message,
                    });
                }
            }

            async function completarQuiz({ aciertos, total }) {
                if (!leccionActual.value) return;
                enviandoQuiz.value = true;
                try {
                    const res = await ApiClient.post(
                        `api/lecciones/${leccionActual.value.id_leccion}/completar`,
                        { aciertos, total }
                    );
                    quizActivo.value = false;
                    const info = res.data || {};
                    const insigniasTxt = (info.insignias && info.insignias.length > 0)
                        ? ` Nuevas insignias: ${info.insignias.join(', ')}.`
                        : '';

                    await Swal.fire({
                        icon: info.aprobado ? 'success' : 'info',
                        title: info.aprobado ? '¡Lección completada!' : 'Práctica finalizada',
                        text: `${res.message || ''}${insigniasTxt}`,
                    });
                    await cargarTodo();
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al guardar progreso',
                        text: err.message,
                    });
                } finally {
                    enviandoQuiz.value = false;
                }
            }

            function porcentajeUnidad(unidad) {
                return unidad.total ? Math.round((unidad.hechas / unidad.total) * 100) : 0;
            }

            function urlImagen(ruta) {
                return ApiClient.getPublicUrl(ruta);
            }

            onMounted(cargarTodo);

            return {
                nombreUsuario,
                cargando,
                seccion,
                stats,
                curso,
                vocabulario,
                palabraDia,
                terminoBusqueda,
                resultadosBusqueda,
                leccionActual,
                quizActivo,
                preguntasQuiz,
                enviandoQuiz,
                modalRacha,
                siguienteLeccion,
                cambiarSeccion,
                abrirModalRacha,
                cerrarModalRacha,
                buscarPalabra,
                abrirLeccion,
                iniciarQuiz,
                completarQuiz,
                porcentajeUnidad,
                urlImagen,
            };
        },
    });

    app.mount('#curso-app');
})();
