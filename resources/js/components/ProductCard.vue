<template>
    <article class="rm-card">
        <RouterLink :to="`/product/${product.slug}`" class="rm-card-media" :aria-label="product.name">
            <span v-if="product.discount_percent" class="rm-badge">-{{ product.discount_percent }}%</span>
            <span v-else-if="!product.in_stock" class="rm-badge muted">Sold out</span>
            <img :src="product.image || placeholder" :alt="product.name" loading="lazy" @error="onImageError">
        </RouterLink>

        <div class="rm-card-tools">
            <button
                class="wish"
                :class="{ active: wishlist.has(product.id) }"
                :aria-label="wishlist.has(product.id) ? 'Remove from wishlist' : 'Save to wishlist'"
                :aria-pressed="wishlist.has(product.id)"
                @click="toggleWishlist"
            >
                <i class="ti" :class="wishlist.has(product.id) ? 'ti-heart-filled' : 'ti-heart'"></i>
            </button>
            <button
                class="secondary"
                :class="{ active: compare.has(product.id) }"
                :aria-label="compare.has(product.id) ? 'Remove from compare' : 'Add to compare'"
                :aria-pressed="compare.has(product.id)"
                @click="toggleCompare"
            >
                <i class="ti ti-arrows-exchange"></i>
            </button>
            <button v-if="openQuickView" class="secondary" aria-label="Quick view" @click="openQuickView(product)">
                <i class="ti ti-eye"></i>
            </button>
        </div>

        <div class="rm-card-body">
            <div v-if="product.brand || product.category_name" class="rm-card-brand">{{ product.brand?.name || product.category_name }}</div>
            <RouterLink :to="`/product/${product.slug}`" class="rm-card-title">{{ product.name }}</RouterLink>
            <StarRating v-if="product.reviews_count" :rating="product.rating" :count="product.reviews_count" />

            <div class="rm-price-row">
                <span class="rm-price">{{ money(product.price) }}</span>
                <span v-if="product.discount_percent" class="rm-was">{{ money(product.regular_price) }}</span>
            </div>

            <button v-if="product.in_stock" class="btn btn-primary btn-sm rm-card-cta" @click="addToCart">
                <i class="ti me-1" :class="justAdded ? 'ti-check' : 'ti-shopping-cart-plus'"></i>{{ justAdded ? 'Added' : 'Add to cart' }}
            </button>
            <button v-else class="btn btn-sm rm-card-cta rm-btn-soldout" disabled>Out of stock</button>
        </div>
    </article>
</template>

<script setup>
import { inject, ref } from 'vue';
import { useRouter } from 'vue-router';
import StarRating from './StarRating.vue';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useCompareStore } from '@/stores/compare';
import { useToastStore } from '@/stores/toast';
import { useWishlistStore } from '@/stores/wishlist';
import { money, onImageError, placeholder } from '@/utils/format';

const props = defineProps({
    product: { type: Object, required: true },
});

const auth = useAuthStore();
const cart = useCartStore();
const compare = useCompareStore();
const toast = useToastStore();
const wishlist = useWishlistStore();
const router = useRouter();
const justAdded = ref(false);
const openQuickView = inject('openQuickView', null);

function addToCart() {
    cart.add(props.product);
    toast.success('Added to your cart');
    justAdded.value = true;
    setTimeout(() => (justAdded.value = false), 1200);
}

function toggleCompare() {
    const result = compare.toggle(props.product.id);

    if (result === 'full') {
        toast.error('You can compare up to 4 products. Remove one first.');
    } else {
        toast.success(result === 'added' ? 'Added to compare' : 'Removed from compare');
    }
}

async function toggleWishlist() {
    if (!auth.isLoggedIn) {
        router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } });

        return;
    }

    const saved = await wishlist.toggle(props.product);
    toast.success(saved ? 'Saved to wishlist' : 'Removed from wishlist');
}
</script>
