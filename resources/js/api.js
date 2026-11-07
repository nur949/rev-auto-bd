import axios from 'axios';
import { deviceId } from './utils/device';

export const TOKEN_KEY = 'rm_token';

const api = axios.create({
    baseURL: '/api/v1',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem(TOKEN_KEY);

    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    const device = deviceId();

    if (device) {
        config.headers['X-Device-Id'] = device;
    }

    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem(TOKEN_KEY);

            // The start-up session check fails quietly and leaves the visitor where they are.
            // Any other 401 comes from a page that needs a signed-in user.
            const isSessionCheck = error.config?.url === '/auth/me';

            if (!isSessionCheck && !window.location.pathname.startsWith('/login')) {
                window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            }
        }

        return Promise.reject(error);
    },
);

/**
 * Pull a readable message (and field errors) out of an axios error.
 */
export function errorMessage(error) {
    const data = error.response?.data;

    if (data?.errors) {
        return Object.values(data.errors).flat()[0];
    }

    return data?.message || 'Something went wrong. Please try again.';
}

export function fieldErrors(error) {
    const errors = error.response?.data?.errors || {};

    return Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0]]));
}

export default api;
