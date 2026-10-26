import { defineStore } from 'pinia';
import api, { TOKEN_KEY } from '@/api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
    }),

    getters: {
        isLoggedIn: (state) => !!state.user,
        isAdmin: (state) => !!state.user?.is_admin,
    },

    actions: {
        async init() {
            if (!localStorage.getItem(TOKEN_KEY)) {
                return;
            }

            try {
                const { data } = await api.get('/auth/me');
                this.user = data.data;
            } catch {
                localStorage.removeItem(TOKEN_KEY);
            }
        },

        async login(credentials) {
            const { data } = await api.post('/auth/login', credentials);
            this.setSession(data);
        },

        async register(payload) {
            const { data } = await api.post('/auth/register', payload);
            this.setSession(data);
        },

        async logout() {
            try {
                await api.post('/auth/logout');
            } finally {
                localStorage.removeItem(TOKEN_KEY);
                this.user = null;
            }
        },

        setSession({ token, user }) {
            localStorage.setItem(TOKEN_KEY, token);
            this.user = user;
        },
    },
});
