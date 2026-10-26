<template>
    <article class="rm-card">
        <RouterLink :to="`/product/${product.slug}`" class="rm-card-media" :class="{ 'is-out': !product.in_stock }" :aria-label="product.name" @click="rememberProduct(product)">
            <img :src="product.image || placeholder" :alt="product.name" loading="lazy" @error="onImageError">
            <span v-if="!product.in_stock" class="rm-card-out">Out of stock</span>
        </RouterLink>
        <button
            class="rm-wish"
            :class="{ active: wishlist.has(product.id) }"
            :aria-label="wishlist.has(product.id) ? 'Remove from wishlist' : 'Save to wishlist'"
            :aria-pressed="wishlist.has(product.id)"
            @click="toggleWishlist"
        >
            <i class="ti" :class="wishlist.has(product.id) ? 'ti-heart-filled' : 'ti-heart'"></i>
        </button>

        <div class="rm-card-body">
            <RouterLink :to="`/product/${product.slug}`" class="rm-card-title" @click="rememberProduct(product)">{{ product.name }}</RouterLink>
            <StarRating v-if="product.reviews_count" :rating="product.rating" :count="product.reviews_count" />

            <div class="rm-price-row">
                <template v-if="product.has_price">
                    <span class="rm-price">{{ money(product.price) }}</span>
                    <template v-if="product.discount_percent">
                        <span class="rm-was">{{ money(product.regular_price) }}</span>
                        <span class="rm-off">{{ product.discount_percent }}% off</span>
                    </template>
                </template>
                <span v-else class="rm-price-ask">Call for price</span>
            </div>

            <div class="rm-card-foot">
                <button v-if="product.in_stock && product.has_price" class="btn btn-sm btn-outline-dark" @click="addToCart">Add to cart</button>
                <a v-else-if="product.in_stock" href="tel:09610000000" class="btn btn-sm btn-outline-dark">Call to order</a>
                <button
                    class="rm-compare-toggle"
                    :class="{ active: compare.has(product.id) }"
                    :aria-pressed="compare.has(product.id)"
                    @click="toggleCompare"
                >
                    <i class="ti" :class="compare.has(product.id) ? 'ti-square-check' : 'ti-square'"></i>Compare
                </button>
            </div>
        </div>
    </article>
</template>

<script setup>
import { useRouter } from 'vue-router';
import StarRating from './StarRating.vue';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useCompareStore } from '@/stores/compare';
import { useToastStore } from '@/stores/toast';
import { useWishlistStore } from '@/stores/wishlist';
import { money, onImageError, placeholder } from '@/utils/format';
import { rememberProduct } from '@/utils/preview';

const props = defineProps({
    product: { type: Object, required: true },
});

const auth = useAuthStore();
const cart = useCartStore();
const compare = useCompareStore();
const toast = useToastStore();
const wishlist = useWishlistStore();
const router = useRouter();

function addToCart() {
    if (!cart.add(props.product)) {
        toast.error('Your cart already has all we have in stock of this item.');

        return;
    }

    cart.openDrawer();
}

function toggleCompare() {
    const result = compare.toggle(props.product.id);

    if (result === 'full') {
        toast.error('You can compare up to 4 products. Remove one first.');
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
