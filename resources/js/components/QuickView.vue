<template>
    <Teleport to="body">
        <div v-if="product" class="rm-backdrop rm-qv-backdrop" @click="close"></div>
        <div
            v-if="product"
            ref="dialog"
            class="rm-qv"
            role="dialog"
            aria-modal="true"
            :aria-label="product.name"
            tabindex="-1"
            @keydown.esc="close"
        >
            <button class="rm-icon-btn rm-qv-close" aria-label="Close" @click="close"><i class="ti ti-x"></i></button>

            <div class="rm-qv-media">
                <img :src="product.image || placeholder" :alt="product.name" @error="onImageError">
                <span v-if="product.discount_percent && product.in_stock" class="rm-badge-off">-{{ product.discount_percent }}%</span>
            </div>

            <div class="rm-qv-body">
                <h2 class="rm-qv-title">{{ product.name }}</h2>
                <p class="rm-qv-stock" :class="product.in_stock ? 'is-in' : 'is-out'">
                    <i class="ti" :class="product.in_stock ? 'ti-circle-check' : 'ti-circle-x'"></i>{{ product.in_stock ? 'In stock' : 'Out of stock' }}
                </p>

                <div v-if="product.has_price" class="rm-qv-price">
                    <span class="rm-price">{{ money(product.price) }}</span>
                    <template v-if="product.discount_percent">
                        <span class="rm-was">{{ money(product.regular_price) }}</span>
                        <span class="rm-off">You save {{ money(product.regular_price - product.price) }}</span>
                    </template>
                </div>
                <p v-else class="rm-price-ask">Call for price</p>

                <div v-if="product.in_stock && product.has_price" class="rm-qv-buy">
                    <div class="rm-qty">
                        <button aria-label="Decrease quantity" :disabled="quantity <= 1" @click="quantity--"><i class="ti ti-minus"></i></button>
                        <span aria-live="polite">{{ quantity }}</span>
                        <button aria-label="Increase quantity" :disabled="quantity >= max" @click="quantity++"><i class="ti ti-plus"></i></button>
                    </div>
                    <button class="btn btn-primary flex-fill" @click="addToCart"><i class="ti ti-shopping-cart-plus me-1"></i>Add to cart</button>
                </div>
                <a v-else-if="product.in_stock" :href="`tel:${store.hotline_tel}`" class="btn btn-outline-dark w-100">Call to order</a>

                <div class="rm-qv-links">
                    <RouterLink :to="`/product/${product.slug}`" class="rm-link" @click="openFull">Full details</RouterLink>
                </div>

                <ul class="rm-qv-notes">
                    <li><i class="ti ti-truck-delivery"></i>Cash on delivery across Bangladesh</li>
                    <li><i class="ti ti-shield-check"></i>Genuine products only</li>
                </ul>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { store } from '@/utils/store';
import { computed, nextTick, ref, watch } from 'vue';
import { maxFor, useCartStore } from '@/stores/cart';
import { useQuickViewStore } from '@/stores/quickView';
import { useToastStore } from '@/stores/toast';
import { money, onImageError, placeholder } from '@/utils/format';
import { rememberProduct } from '@/utils/preview';

const quickView = useQuickViewStore();
const cart = useCartStore();
const toast = useToastStore();
const dialog = ref(null);
const quantity = ref(1);
let opener = null;

const product = computed(() => quickView.product);
const max = computed(() => (product.value ? maxFor(product.value) : 1));

watch(product, async (value) => {
    document.body.style.overflow = value ? 'hidden' : '';

    if (value) {
        opener = document.activeElement;
        quantity.value = 1;
        await nextTick();
        dialog.value?.focus();
    } else {
        opener?.focus?.();
    }
});

function close() {
    quickView.close();
}

function addToCart() {
    if (!cart.add(product.value, quantity.value)) {
        toast.error('Your cart already has all we have in stock of this item.');

        return;
    }

    close();
    cart.openDrawer();
}

function openFull() {
    rememberProduct(product.value);
    close();
}
</script>
