import { defineStore } from 'pinia';
import api from '@/api';

export const useWishlistStore = defineStore('wishlist', {
    state: () => ({
        ids: [],
        loaded: false,
    }),

    getters: {
        count: (state) => state.ids.length,
        has: (state) => (id) => state.ids.includes(id),
    },

    actions: {
        async load() {
            const { data } = await api.get('/wishlist');
            this.ids = data.data.map((product) => product.id);
            this.loaded = true;

            return data.data;
        },

        async toggle(product) {
            const { data } = await api.post(`/wishlist/${product.id}`);
            this.ids = data.saved ? [...this.ids, product.id] : this.ids.filter((id) => id !== product.id);

            return data.saved;
        },

        reset() {
            this.ids = [];
            this.loaded = false;
        },
    },
});
