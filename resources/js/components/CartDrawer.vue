<template>
    <div v-if="cart.drawerOpen" class="rm-backdrop" @click="cart.closeDrawer()"></div>
    <aside
        ref="panel"
        class="rm-cart-drawer"
        :class="{ open: cart.drawerOpen }"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cart-drawer-title"
        :aria-hidden="!cart.drawerOpen"
        :inert="cart.drawerOpen ? null : ''"
        tabindex="-1"
        @keydown.esc="cart.closeDrawer()"
    >
        <div class="rm-cart-drawer-head">
            <h2 id="cart-drawer-title">Your cart <span v-if="cart.count">({{ cart.count }})</span></h2>
            <button class="rm-icon-btn" aria-label="Close cart" @click="cart.closeDrawer()"><i class="ti ti-x"></i></button>
        </div>

        <div v-if="!cart.items.length" class="rm-cart-drawer-empty">
            <p class="fw-semibold mb-1">Your cart is empty</p>
            <p class="text-secondary mb-3">Add something and it will show up here.</p>
            <button class="btn btn-dark" @click="cart.closeDrawer()">Keep shopping</button>
        </div>

        <template v-else>
            <p class="rm-cart-drawer-note">
                <template v-if="remaining > 0">Add {{ money(remaining) }} more for free delivery.</template>
                <template v-else>Your order gets free delivery.</template>
            </p>

            <ul class="rm-cart-drawer-items">
                <li v-for="item in cart.items" :key="item.id">
                    <RouterLink :to="`/product/${item.slug}`" class="rm-cart-drawer-img" tabindex="-1" aria-hidden="true">
                        <img :src="item.image || placeholder" alt="" @error="onImageError">
                    </RouterLink>
                    <div class="min-w-0">
                        <RouterLink :to="`/product/${item.slug}`" class="rm-cart-drawer-name">{{ item.name }}</RouterLink>
                        <div class="rm-cart-drawer-row">
                            <div class="rm-qty rm-qty-sm">
                                <button :aria-label="`Decrease ${item.name}`" :disabled="item.quantity <= 1" @click="cart.setQuantity(item.id, item.quantity - 1)"><i class="ti ti-minus"></i></button>
                                <span aria-live="polite">{{ item.quantity }}</span>
                                <button :aria-label="`Increase ${item.name}`" :disabled="item.quantity >= maxFor(item)" @click="cart.setQuantity(item.id, item.quantity + 1)"><i class="ti ti-plus"></i></button>
                            </div>
                            <span class="rm-price">{{ money(item.price * item.quantity) }}</span>
                        </div>
                        <p v-if="item.quantity >= maxFor(item) && item.stock && item.stock <= 20" class="rm-qty-note mb-0">Only {{ item.stock }} in stock.</p>
                        <button class="rm-cart-drawer-remove" @click="cart.remove(item.id)">Remove</button>
                    </div>
                </li>
            </ul>

            <div class="rm-cart-drawer-foot">
                <div class="d-flex justify-content-between mb-1">
                    <span>Subtotal</span>
                    <strong>{{ money(cart.subtotal) }}</strong>
                </div>
                <p class="text-secondary small mb-3">Delivery is added at checkout. You pay cash when it arrives.</p>
                <RouterLink to="/checkout" class="btn btn-primary w-100 mb-2">Checkout</RouterLink>
                <RouterLink to="/cart" class="btn btn-outline-dark w-100">View cart</RouterLink>
            </div>
        </template>
    </aside>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { maxFor, useCartStore } from '@/stores/cart';
import { money, onImageError, placeholder } from '@/utils/format';
import { freeShippingOver } from '@/utils/shop';

const cart = useCartStore();
const route = useRoute();
const panel = ref(null);
let opener = null;

const remaining = computed(() => (freeShippingOver === null ? 0 : Math.max(0, freeShippingOver - cart.subtotal)));

watch(() => cart.drawerOpen, async (open) => {
    document.body.style.overflow = open ? 'hidden' : '';

    if (open) {
        opener = document.activeElement;
        await nextTick();
        panel.value?.focus();
    } else {
        opener?.focus?.();
        opener = null;
    }
});

watch(() => route.fullPath, () => cart.closeDrawer());
</script>
