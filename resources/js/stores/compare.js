import { defineStore } from 'pinia';

const COMPARE_KEY = 'rm_compare';
export const COMPARE_LIMIT = 4;

function load() {
    try {
        const ids = JSON.parse(localStorage.getItem(COMPARE_KEY));

        return Array.isArray(ids) ? ids.filter(Number.isInteger).slice(0, COMPARE_LIMIT) : [];
    } catch {
        return [];
    }
}

export const useCompareStore = defineStore('compare', {
    state: () => ({
        ids: load(),
    }),

    getters: {
        count: (state) => state.ids.length,
        has: (state) => (id) => state.ids.includes(id),
        isFull: (state) => state.ids.length >= COMPARE_LIMIT,
    },

    actions: {
        /**
         * Returns 'added', 'removed' or 'full' so the caller can word the toast.
         */
        toggle(id) {
            if (this.has(id)) {
                this.remove(id);

                return 'removed';
            }

            if (this.isFull) {
                return 'full';
            }

            this.ids = [...this.ids, id];
            this.persist();

            return 'added';
        },

        remove(id) {
            this.ids = this.ids.filter((entry) => entry !== id);
            this.persist();
        },

        clear() {
            this.ids = [];
            this.persist();
        },

        persist() {
            try {
                localStorage.setItem(COMPARE_KEY, JSON.stringify(this.ids));
            } catch {
                // Private mode or full storage: compare still works for this visit.
            }
        },
    },
});
