/**
 * Helper centralizado de Fetch API para Tlajtoli (CodeIgniter 4 + Vue.js 3).
 * - Lee y actualiza automáticamente el token CSRF desde <meta name="csrf-token">
 * - Envía X-CSRF-TOKEN y X-Requested-With: XMLHttpRequest en cada petición
 * - Estandariza errores del servidor (incluyendo errores por campo en 422)
 */
(function (global) {
    class ApiError extends Error {
        constructor(message, status = 500, errors = {}) {
            super(message);
            this.name = 'ApiError';
            this.status = status;
            this.errors = errors || {};
        }
    }

    function getMeta(name, fallback = '') {
        const el = document.querySelector(`meta[name="${name}"]`);
        return el ? el.getAttribute('content') || fallback : fallback;
    }

    function getCsrfToken() {
        return getMeta('csrf-token', '');
    }

    function getCsrfHeaderName() {
        return getMeta('csrf-header', 'X-CSRF-TOKEN');
    }

    function updateCsrfToken(newToken) {
        if (!newToken) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', newToken);
        }
        // Sincronizar también inputs ocultos de formularios (como el botón Salir del navbar)
        document.querySelectorAll('input[name="csrf_tlajtoli"]').forEach((input) => {
            input.value = newToken;
        });
    }

    function buildUrl(endpoint, params = null) {
        const base = getMeta('app-base-url', '').replace(/\/+$/, '');
        const cleanEndpoint = String(endpoint).replace(/^\/+/, '');
        let url = `${base}/${cleanEndpoint}`;

        if (params && typeof params === 'object') {
            const qs = new URLSearchParams();
            Object.entries(params).forEach(([k, v]) => {
                if (v !== undefined && v !== null && v !== '') {
                    qs.append(k, String(v));
                }
            });
            const query = qs.toString();
            if (query) {
                url += (url.includes('?') ? '&' : '?') + query;
            }
        }

        return url;
    }

    async function request(method, endpoint, { body = null, params = null } = {}) {
        const isFormData = body instanceof FormData;
        const csrfHeader = getCsrfHeaderName();
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            [csrfHeader]: getCsrfToken(),
        };

        const options = {
            method: method.toUpperCase(),
            credentials: 'same-origin',
            headers,
        };

        if (body !== null && options.method !== 'GET' && options.method !== 'HEAD') {
            if (isFormData) {
                options.body = body;
            } else {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(body);
            }
        }

        const response = await fetch(buildUrl(endpoint, params), options);

        // Actualizar CSRF desde la cabecera HTTP si el servidor lo envía
        const headerToken = response.headers.get(csrfHeader);
        if (headerToken) {
            updateCsrfToken(headerToken);
        }

        let data = {};
        const contentType = response.headers.get('content-type') || '';
        if (contentType.includes('application/json')) {
            try {
                data = await response.json();
            } catch (_) {
                data = {};
            }
        }

        // Actualizar CSRF desde el cuerpo JSON si está presente
        if (data && data.csrf_hash) {
            updateCsrfToken(data.csrf_hash);
        }

        if (!response.ok) {
            if (response.status === 401) {
                const loginUrl = buildUrl('login');
                if (global.Swal) {
                    await global.Swal.fire({
                        icon: 'warning',
                        title: 'Sesión expirada',
                        text: data.error || 'Tu sesión ha expirado. Inicia sesión nuevamente.',
                        confirmButtonText: 'Ir al login',
                    });
                }
                global.location.href = loginUrl;
            }

            const message =
                (data && (data.error || data.message)) ||
                (response.status === 403
                    ? 'Acceso denegado o token de seguridad expirado. Recarga la página e inténtalo de nuevo.'
                    : `Error en la solicitud (HTTP ${response.status}).`);

            throw new ApiError(message, response.status, data.errors || {});
        }

        return data;
    }

    const ApiClient = {
        ApiError,
        getPublicUrl(relativePath) {
            if (!relativePath) return '';
            if (/^https?:\/\//i.test(relativePath)) return relativePath;
            const pub = getMeta('public-base-url', '').replace(/\/+$/, '');
            return `${pub}/${String(relativePath).replace(/^\/+/, '')}`;
        },
        get(endpoint, params = null) {
            return request('GET', endpoint, { params });
        },
        post(endpoint, body = {}) {
            return request('POST', endpoint, { body });
        },
        put(endpoint, body = {}) {
            return request('PUT', endpoint, { body });
        },
        delete(endpoint) {
            return request('DELETE', endpoint);
        },
        upload(endpoint, formData) {
            return request('POST', endpoint, { body: formData });
        },
    };

    global.ApiClient = ApiClient;
})(window);
