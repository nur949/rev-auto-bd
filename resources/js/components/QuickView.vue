<template>
    <div v-if="product" class="rm-modal" role="dialog" aria-modal="true" :aria-label="product.name" @click.self="$emit('close')" @keydown.esc="$emit('close')">
        <div ref="box" class="rm-modal-box" tabindex="-1">
            <button class="rm-icon-btn rm-modal-close" aria-label="Close" @click="$emit('close')"><i class="ti ti-x"></i></button>

            <div class="rm-quick">
                <div class="rm-gallery-main">
                    <span v-if="product.discount_percent" class="rm-badge">-{{ product.discount_percent }}%</span>
                    <img :src="product.image || placeholder" :alt="product.name" @error="onImageError">
                </div>

                <div class="min-w-0">
                    <div class="rm-card-brand">{{ product.brand?.name || product.category_name }}</div>
                    <h2 class="h2 fw-bold mb-2" style="overflow-wrap: anywhere">{{ product.name }}</h2>
                    <div class="rm-meta mb-2">
                        <span>SKU <strong>{{ product.sku }}</strong></span>
                        <span :class="product.in_stock ? 'rm-stock-ok' : 'rm-stock-out'">{{ product.in_stock ? 'In stock' : 'Out of stock' }}</span>
                        <StarRating v-if="product.reviews_count" :rating="product.rating" :count="product.reviews_count" />
                    </div>

                    <div class="rm-pdp-price">
                        <span class="rm-price">{{ money(product.price) }}</span>
                        <span v-if="product.discount_percent" class="rm-was">{{ money(product.regular_price) }}</span>
                    </div>

                    <div v-if="product.in_stock" class="rm-buy">
                        <div class="rm-qty">
                            <button aria-label="Decrease quantity" @click="quantity = Math.max(1, quantity - 1)"><i class="ti ti-minus"></i></button>
                            <input v-model.number="quantity" type="number" min="1" :max="maxQuantity" aria-label="Quantity">
                            <button aria-label="Increase quantity" @click="quantity = Math.min(maxQuantity, quantity + 1)"><i class="ti ti-plus"></i></button>
                        </div>
                        <button class="btn btn-primary" @click="addToCart"><i class="ti ti-shopping-cart-plus me-1"></i>Add to cart</button>
                    </div>

                    <RouterLink :to="`/product/${product.slug}`" class="rm-view-all" @click="$emit('close')">See full details <i class="ti ti-arrow-right"></i></RouterLink>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import StarRating from './StarRating.vue';
import { useCartStore } from '@/stores/cart';
import { useToastStore } from '@/stores/toast';
import { money, onImageError, placeholder } from '@/utils/format';

const props = defineProps({
    product: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const cart = useCartStore();
const toast = useToastStore();
const quantity = ref(1);
const box = ref(null);

const maxQuantity = computed(() => Math.min(props.product?.stock || 1, 20));

watch(() => props.product, async (product) => {
    quantity.value = 1;
    document.body.style.overflow = product ? 'hidden' : '';

    if (product) {
        await nextTick();
        box.value?.focus();
    }
});

function addToCart() {
    cart.add(props.product, quantity.value);
    toast.success('Added to your cart');
    emit('close');
}
</script>
