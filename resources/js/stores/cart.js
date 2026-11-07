import { defineStore } from 'pinia';
import { trackAddToCart } from '@/utils/track';

const CART_KEY = 'rm_cart';

// One order line is capped at 20 units, and never more than what is in stock.
export function maxFor(product) {
    return Math.max(1, Math.min(product.stock || 20, 20));
}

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
        quantityOf: (state) => (id) => state.items.find((item) => item.id === id)?.quantity || 0,
    },

    actions: {
        openDrawer() {
            this.drawerOpen = true;
        },

        closeDrawer() {
            this.drawerOpen = false;
        },

        /**
         * Adds up to the available stock and returns how many units were actually added,
         * so callers can tell the customer when the cart already holds everything in stock.
         */
        add(product, quantity = 1) {
            const existing = this.items.find((item) => item.id === product.id);
            const max = maxFor(product);

            if (existing) {
                existing.stock = product.stock;
                const before = existing.quantity;
                existing.quantity = Math.min(existing.quantity + quantity, max);
                this.persist();

                if (existing.quantity > before) {
                    trackAddToCart(product, existing.quantity - before);
                }

                return existing.quantity - before;
            }

            const added = Math.min(quantity, max);

            this.items.push({
                id: product.id,
                slug: product.slug,
                name: product.name,
                image: product.image,
                price: product.price,
                regular_price: product.regular_price,
                stock: product.stock,
                quantity: added,
            });
            this.persist();
            trackAddToCart(product, added);

            return added;
        },

        setQuantity(id, quantity) {
            const item = this.items.find((entry) => entry.id === id);

            if (item) {
                item.quantity = Math.max(1, Math.min(quantity, maxFor(item)));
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
