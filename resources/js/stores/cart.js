import { defineStore } from 'pinia';

const CART_KEY = 'rm_cart';

function load() {
    try {
        return JSON.parse(localStorage.getItem(CART_KEY)) || [];
    } catch {
        return [];
    }
}

export const useCartStore = defineStore('cart', {
    state: () => ({
        items: load(),
        drawerOpen: false,
    }),

    getters: {
        count: (state) => state.items.reduce((sum, item) => sum + item.quantity, 0),
        subtotal: (state) => state.items.reduce((sum, item) => sum + item.price * item.quantity, 0),
        has: (state) => (id) => state.items.some((item) => item.id === id),
    },

    actions: {
        openDrawer() {
            this.drawerOpen = true;
        },

        closeDrawer() {
            this.drawerOpen = false;
        },

        add(product, quantity = 1) {
            const existing = this.items.find((item) => item.id === product.id);
            const max = product.stock || 20;

            if (existing) {
                existing.quantity = Math.min(existing.quantity + quantity, max, 20);
            } else {
                this.items.push({
                    id: product.id,
                    slug: product.slug,
                    name: product.name,
                    image: product.image,
                    price: product.price,
                    regular_price: product.regular_price,
                    stock: product.stock,
                    quantity: Math.min(quantity, max, 20),
                });
            }

            this.persist();
        },

        setQuantity(id, quantity) {
            const item = this.items.find((entry) => entry.id === id);

            if (item) {
                item.quantity = Math.max(1, Math.min(quantity, item.stock || 20, 20));
                this.persist();
            }
        },

        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
            this.persist();
        },

        clear() {
            this.items = [];
            this.persist();
        },

        persist() {
            localStorage.setItem(CART_KEY, JSON.stringify(this.items));
        },
    },
});
