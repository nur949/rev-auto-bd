import { defineStore } from 'pinia';

// Any card can open the modal; the layout renders it once.
export const useQuickViewStore = defineStore('quickView', {
    state: () => ({
        product: null,
    }),

    actions: {
        open(product) {
            this.product = product;
        },

        close() {
            this.product = null;
        },
    },
});
