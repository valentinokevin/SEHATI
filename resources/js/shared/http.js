// Human JSON API only. Server-side authorization remains authoritative.
function apiError(message, code, status, data) {
    const error = new Error(message);
    error.code = code;
    if (status !== undefined) error.status = status;
    if (data !== undefined) error.data = data;
    return error;
}

function resolveApiUrl(path) {
    // Canonical route segments only; query parameters may be URL-encoded.
    if (typeof path !== 'string' || /[\s\u0000-\u001f\u007f#]/u.test(path)) {
        throw apiError('Invalid API path', 'INVALID_API_PATH');
    }
    const pathname = path.split('?')[0];
    if (!/^\/api\/v1\/[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*$/.test(pathname)) {
        throw apiError('Invalid API path', 'INVALID_API_PATH');
    }
    const origin = window.location.origin;
    const url = new URL(path, origin);
    if (url.origin !== origin || url.pathname !== pathname) {
        throw apiError('Invalid API path', 'INVALID_API_PATH');
    }
    return url.href;
}

export async function apiFetch(path, options = {}) {
    const url = resolveApiUrl(path);
    if (options === null || typeof options !== 'object' || Array.isArray(options)
        || Object.keys(options).some(key => !['method', 'body', 'signal'].includes(key))) {
        throw apiError('Invalid API options', 'INVALID_API_OPTIONS');
    }
    const { method = 'GET', body, signal } = options;
    const verb = typeof method === 'string' ? method.toUpperCase() : '';
    if (!['GET', 'POST', 'PUT', 'PATCH', 'DELETE'].includes(verb)
        || (verb === 'GET' && body !== undefined)) {
        throw apiError('Invalid API options', 'INVALID_API_OPTIONS');
    }
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    if (verb !== 'GET' && !csrf) {
        throw apiError('Token keamanan tidak tersedia.', 'CSRF_TOKEN_MISSING');
    }
    const request = {
        method: verb,
        mode: 'same-origin',
        credentials: 'same-origin',
        redirect: 'error',
        cache: 'no-store',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf ?? '',
        },
        ...(signal === undefined ? {} : { signal }),
    };
    if (body !== undefined) {
        try {
            request.body = JSON.stringify(body);
            if (request.body === undefined) throw new Error();
        } catch {
            throw apiError('Invalid API body', 'INVALID_API_OPTIONS');
        }
    }
    let response;
    try {
        response = await fetch(url, request);
    } catch (error) {
        if (error?.name === 'AbortError') throw error;
        // Fetch does not reliably distinguish blocked redirects from network failures.
        throw apiError('Permintaan API gagal.', 'NETWORK_ERROR');
    }
    if (response.redirected || response.type === 'opaqueredirect'
        || (response.status >= 300 && response.status < 400)) {
        throw apiError('Pengalihan API tidak diizinkan.', 'UNEXPECTED_REDIRECT', response.status);
    }
    const contentType = (response.headers.get('content-type') ?? '')
        .split(';')[0].trim().toLowerCase();
    let data;
    if (/^application\/(?:json|[a-z0-9!#$&^_.+-]+\+json)$/.test(contentType)) {
        try {
            data = await response.json();
        } catch (error) {
            if (error?.name === 'AbortError') throw error;
            // Malformed or unreadable response: reject below.
        }
    }
    const valid = data !== null && typeof data === 'object' && !Array.isArray(data);
    if (!response.ok) {
        const payload = valid ? data : { message: 'Respons server tidak valid.' };
        const message = typeof payload.message === 'string' && payload.message.trim()
            ? payload.message : `HTTP ${response.status}`;
        throw apiError(message, 'HTTP_ERROR', response.status, payload);
    }
    if (!valid) {
        throw apiError('Respons server tidak valid.', 'INVALID_API_RESPONSE', response.status);
    }
    return data;
}
