<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div>
    <div v-if="cargando" class="text-center py-5 text-muted">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <div>Cargando tu progreso...</div>
    </div>

    <!-- SECCIÓN EXPLORAR (Hero verde esmeralda + 3 tarjetas originales) -->
    <section v-else-if="seccion === 'explorar'">
        <div class="explore-hero">
            <h1 class="hero-title display-6">¡Niltze, {{ (nombreUsuario || 'Estudiante').split(' ')[0] }}!</h1>
            <p class="hero-sub">Traduce palabras en náhuatl o español y continúa tu aprendizaje</p>
            <div class="search-wrap">
                <input
                    id="buscador-vocab"
                    type="search"
                    class="form-control search-input"
                    v-model="terminoBusqueda"
                    @input="buscarPalabra"
                    placeholder="🔍 Traducir en náhuatl o español (ej. atl, hola, xochitl)"
                >
            </div>
        </div>

        <!-- Resultados del traductor rápido -->
        <div v-if="terminoBusqueda.trim().length > 1" class="mb-4">
            <div class="tl-lbl mb-3">Resultados de búsqueda</div>
            <div v-if="resultadosBusqueda.length === 0" class="cardx text-center text-muted">
                No se encontraron coincidencias para "{{ terminoBusqueda }}".
            </div>
            <div v-else class="row g-3">
                <div class="col-md-6 col-lg-4" v-for="w in resultadosBusqueda" :key="w.id_vocabulario">
                    <div class="cardx d-flex align-items-center gap-3 h-100 py-3">
                        <img v-if="w.imgreferencia" :src="urlImagen(w.imgreferencia)" class="word-img" alt="">
                        <div>
                            <div class="fw-bold text-primary">{{ w.termino_nahuatl }}</div>
                            <div class="text-muted small">{{ w.traduccion_espanol }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjetas principales de Explorar -->
        <div v-if="terminoBusqueda.trim().length <= 1">
            <div class="tl-lbl mb-3">Continúa aprendiendo</div>
            <div class="row g-3 mb-4">
                <!-- Siguiente lección -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div
                        v-if="siguienteLeccion"
                        class="cardx cardx-interactive h-100 d-flex flex-column justify-content-between"
                        role="button"
                        @click="abrirLeccion(siguienteLeccion.id_leccion)"
                    >
                        <div>
                            <div class="card-icon">🍎</div>
                            <div class="tl-lbl mb-1">Siguiente lección</div>
                            <h3 class="h5 fw-bold mb-3">{{ siguienteLeccion.titulo }}</h3>
                        </div>
                        <div>
                            <div class="tl-bar"><i :style="{ width: (siguienteLeccion.porcentaje || 0) + '%' }"></i></div>
                            <div class="card-cta">Continuar lección →</div>
                        </div>
                    </div>
                    <div v-else class="cardx h-100 text-center d-flex flex-column align-items-center justify-content-center">
                        <div class="fs-1 mb-2">🎉</div>
                        <div class="fw-semibold">¡Completaste todo el contenido disponible!</div>
                    </div>
                </div>

                <!-- Mis palabras -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div
                        class="cardx cardx-interactive h-100 d-flex flex-column justify-content-between"
                        role="button"
                        @click="cambiarSeccion('vocabulario')"
                    >
                        <div>
                            <div class="card-icon">📚</div>
                            <div class="tl-lbl mb-1">Vocabulario</div>
                            <h3 class="h5 fw-bold mb-1">Mis palabras</h3>
                            <div class="text-muted small">
                                {{ stats.palabras || 0 }} de {{ stats.total_palabras || 0 }} aprendidas
                            </div>
                        </div>
                        <div>
                            <div class="tl-bar mt-3">
                                <i :style="{ width: (stats.total_palabras ? Math.round((stats.palabras / stats.total_palabras) * 100) : 0) + '%' }"></i>
                            </div>
                            <div class="card-cta">Repasar vocabulario →</div>
                        </div>
                    </div>
                </div>

                <!-- Palabra del día (Verde menta) -->
                <div class="col-12 col-lg-4" v-if="palabraDia">
                    <div class="cardx cardx-accent h-100 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="tl-lbl mb-2">Palabra del día</div>
                                <h3 class="h4 fw-bold mb-1" style="color: var(--tl-primary-dark);">{{ palabraDia.termino_nahuatl }}</h3>
                                <div class="fs-6 mb-2">{{ palabraDia.traduccion_espanol }}</div>
                                <span v-if="palabraDia.categoria_gramatical" class="badge rounded-pill text-bg-light border">
                                    {{ palabraDia.categoria_gramatical }}
                                </span>
                            </div>
                            <img v-if="palabraDia.imgreferencia" :src="urlImagen(palabraDia.imgreferencia)" class="word-img" alt="">
                        </div>
                        <div class="small fw-semibold mt-3" style="color: var(--tl-primary);">
                            ✨ Aprende una nueva palabra cada día
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resumen de estadísticas (Componente Vue 3) -->
            <stats-summary :stats="stats" :nombre="nombreUsuario"></stats-summary>
        </div>
    </section>

    <!-- SECCIÓN CURSO -->
    <section v-else-if="seccion === 'curso'">
        <div class="mb-4">
            <h2 class="h4 fw-bold mb-1">Mi curso</h2>
            <p class="text-muted mb-0">Selecciona una lección para estudiar su teoría y practicar</p>
        </div>
        <div v-if="curso.length === 0" class="cardx text-center text-muted">
            Aún no hay niveles cargados en el curso.
        </div>
        <div v-for="nivel in curso" :key="nivel.id_nivel" class="mb-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="tl-lbl mb-0">{{ nivel.nombre_nivel }}</div>
                <span v-if="!nivel.desbloqueado" class="badge rounded-pill text-bg-light border text-muted small">
                    🔒 Bloqueado
                </span>
            </div>
            <div class="row g-3">
                <div class="col-md-6" v-for="unidad in nivel.unidades" :key="unidad.id_unidad">
                    <div class="cardx h-100" :style="!nivel.desbloqueado ? { opacity: 0.65 } : {}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 class="h6 fw-bold mb-0">{{ unidad.titulo_unidad }}</h3>
                            <span class="badge rounded-pill text-bg-light border">{{ unidad.hechas }} / {{ unidad.total }}</span>
                        </div>
                        <div class="tl-bar mb-3">
                            <i :style="{ width: porcentajeUnidad(unidad) + '%' }"></i>
                        </div>
                        <div class="list-group list-group-flush">
                            <button
                                v-for="lec in unidad.lecciones"
                                :key="lec.id_leccion"
                                type="button"
                                class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-2 rounded-3"
                                :class="{ 'text-muted': !nivel.desbloqueado }"
                                :style="!nivel.desbloqueado ? { cursor: 'not-allowed', opacity: 0.8 } : {}"
                                @click="abrirLeccion(lec.id_leccion, !nivel.desbloqueado)"
                            >
                                <span>
                                    {{ !nivel.desbloqueado ? '🔒' : (lec.estado === 'completada' ? '✅' : '▶️') }}
                                    {{ lec.titulo }}
                                </span>
                                <span
                                    class="badge rounded-pill"
                                    :class="!nivel.desbloqueado ? 'text-bg-light border text-muted' : (lec.estado === 'completada' ? 'text-bg-success' : 'text-bg-secondary')"
                                >
                                    {{ !nivel.desbloqueado ? 'Bloqueada' : (lec.estado === 'completada' ? 'Completada' : 'Pendiente') }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN VOCABULARIO -->
    <section v-else-if="seccion === 'vocabulario'">
        <div class="cardx mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h4 fw-bold mb-0">Glosario de vocabulario ({{ vocabulario.length }})</h2>
                <div class="small fw-semibold">
                    ⭐ <b>{{ stats.palabras || 0 }}</b> de {{ stats.total_palabras || 0 }} palabras aprendidas
                </div>
            </div>
            <div class="tl-bar">
                <i :style="{ width: (stats.total_palabras ? Math.round((stats.palabras / stats.total_palabras) * 100) : 0) + '%' }"></i>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-sm-6 col-lg-4" v-for="w in vocabulario" :key="w.id_vocabulario">
                <div class="cardx h-100 d-flex align-items-center gap-3 py-3">
                    <img v-if="w.imgreferencia" :src="urlImagen(w.imgreferencia)" class="word-img" alt="">
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <strong class="text-primary">{{ w.termino_nahuatl }}</strong>
                            <span v-if="Number(w.aprendida) === 1" class="badge rounded-pill text-bg-success">Aprendida</span>
                        </div>
                        <div class="text-muted small">{{ w.traduccion_espanol }}</div>
                        <div v-if="w.categoria_gramatical" class="small text-secondary mt-1">{{ w.categoria_gramatical }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN LECCIÓN Y QUIZ -->
    <section v-else-if="seccion === 'leccion' && leccionActual">
        <div class="cardx mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h4 fw-bold mb-0">{{ leccionActual.titulo }}</h2>
                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" @click="cambiarSeccion('curso')">
                    <i class="bi bi-arrow-left me-1"></i>Volver al curso
                </button>
            </div>

            <p class="lead fs-6 text-secondary mb-4" style="white-space: pre-line;">
                {{ leccionActual.contenido_teorico || 'Revisa las palabras de esta lección y comienza la práctica.' }}
            </p>

            <div class="tl-lbl mb-3">Vocabulario de la lección</div>
            <div v-if="!leccionActual.vocabulario || leccionActual.vocabulario.length === 0" class="alert alert-warning rounded-4">
                Esta lección aún no tiene vocabulario asignado.
            </div>
            <div v-else class="row g-3 mb-4">
                <div class="col-sm-6 col-md-4" v-for="w in leccionActual.vocabulario" :key="w.id_vocabulario">
                    <div class="p-3 border rounded-4 bg-light d-flex align-items-center gap-3 h-100">
                        <img v-if="w.imgreferencia" :src="urlImagen(w.imgreferencia)" class="word-img" alt="">
                        <div>
                            <div class="fw-bold text-primary">{{ w.termino_nahuatl }}</div>
                            <div class="text-muted small">{{ w.traduccion_espanol }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <button
                v-if="!quizActivo && leccionActual.vocabulario && leccionActual.vocabulario.length > 0"
                type="button"
                class="btn btn-primary fw-semibold px-4 py-2"
                @click="iniciarQuiz"
            >
                <i class="bi bi-play-fill me-1"></i>Iniciar práctica
            </button>
        </div>

        <!-- Componente reutilizable de Quiz -->
        <lesson-quiz
            v-if="quizActivo"
            :preguntas="preguntasQuiz"
            :enviando="enviandoQuiz"
            @finish="completarQuiz"
            @cancel="quizActivo = false"
        ></lesson-quiz>
    </section>

    <!-- MODAL INTERACTIVO: TU BUENA RACHA -->
    <div v-if="modalRacha" class="modal-backdrop-custom" @click.self="cerrarModalRacha">
        <div class="tl-streak-modal">
            <div class="tl-lbl mb-2">TU BUENA RACHA</div>
            <div style="font-size: 3.75rem; line-height: 1.1;" class="mb-2">⚡</div>
            <h2 class="display-5 fw-bold mb-2">{{ stats.dias || 0 }} {{ Number(stats.dias) === 1 ? 'día' : 'días' }}</h2>
            <p class="mb-2 fw-semibold text-secondary">
                🏆 Mejor racha: <strong class="text-dark">{{ stats.mejor || 0 }} días</strong>
            </p>
            <p class="mb-4" :class="stats.hoy ? 'text-success fw-semibold' : 'text-muted'">
                {{ stats.hoy ? '✅ ¡Ya completaste tu práctica hoy!' : '⏳ Practica hoy para mantener tu racha' }}
            </p>
            <button type="button" class="btn btn-primary px-5 py-2 fw-semibold" @click="cerrarModalRacha">
                Seguir aprendiendo
            </button>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= esc(base_url('assets/js/curso-app.js')) ?>"></script>
<?= $this->endSection() ?>
