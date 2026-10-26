import { defineStore } from 'pinia';
import api from '@/api';

export const useCatalogStore = defineStore('catalog', {
    state: () => ({
        categories: [],
        loading: null,
    }),

    actions: {
        load() {
            if (this.categories.length) {
                return Promise.resolve(this.categories);
            }

            this.loading ??= api.get('/categories').then(({ data }) => {
                this.categories = data.data;

                return this.categories;
            }).finally(() => {
                this.loading = null;
            });

            return this.loading;
        },
    },
});
