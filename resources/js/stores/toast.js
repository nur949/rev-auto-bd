import { defineStore } from 'pinia';

let nextId = 1;

export const useToastStore = defineStore('toast', {
    state: () => ({
        toasts: [],
    }),

    actions: {
        show(message, type = 'success', timeout = 3000) {
            const id = nextId++;
            this.toasts.push({ id, message, type });
            setTimeout(() => this.dismiss(id), timeout);
        },

        success(message) {
            this.show(message, 'success');
        },

        error(message) {
            this.show(message, 'danger', 5000);
        },

        dismiss(id) {
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        },
    },
});
