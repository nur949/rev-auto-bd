<template>
    <article class="rm-card">
        <div class="rm-card-media" :class="{ 'is-out': !product.in_stock }">
            <RouterLink :to="`/product/${product.slug}`" tabindex="-1" aria-hidden="true" @click="rememberProduct(product)">
                <img :src="product.image || placeholder" :alt="product.name" loading="lazy" @error="onImageError">
            </RouterLink>
            <span v-if="product.discount_percent && product.in_stock" class="rm-badge-off">-{{ product.discount_percent }}%</span>
            <div class="rm-card-tools">
                <button
                    class="rm-card-tool"
                    :class="{ active: wishlist.has(product.id) }"
                    :aria-label="wishlist.has(product.id) ? 'Remove from wishlist' : 'Save to wishlist'"
                    :aria-pressed="wishlist.has(product.id)"
                    @click="toggleWishlist"
                >
                    <i class="ti" :class="wishlist.has(product.id) ? 'ti-heart-filled' : 'ti-heart'"></i>
                </button>
                <button class="rm-card-tool" :aria-label="`Quick view: ${product.name}`" @click="quickView.open(product)"><i class="ti ti-eye"></i></button>
            </div>
        </div>

        <div class="rm-card-body">
            <RouterLink :to="`/product/${product.slug}`" class="rm-card-title" :title="product.name" @click="rememberProduct(product)">{{ displayName(product.name) }}</RouterLink>
            <div class="rm-card-meta">
                <span v-if="product.brand?.name" class="rm-card-brand">{{ product.brand.name }}</span>
                <span v-if="!product.in_stock" class="rm-stock is-out">Out of stock</span>
                <span v-else-if="product.stock <= 5" class="rm-stock is-low">Only {{ product.stock }} left</span>
                <span v-else class="rm-stock is-in">In stock</span>
            </div>
            <StarRating v-if="product.reviews_count" :rating="product.rating" :count="product.reviews_count" />

            <div class="rm-price-row">
                <template v-if="product.has_price">
                    <span class="rm-price">{{ money(product.price) }}</span>
                    <span v-if="product.discount_percent" class="rm-was">{{ money(product.regular_price) }}</span>
                </template>
                <span v-else class="rm-price-ask">Call for price</span>
            </div>

            <div class="rm-card-foot">
                <button v-if="!product.in_stock" class="rm-cart-btn is-out" disabled><i class="ti ti-ban"></i>Out of stock</button>
                <div v-else-if="product.has_price && quantity" class="rm-cart-stepper" role="group" :aria-label="`${product.name} in cart`">
                    <button :aria-label="quantity === 1 ? 'Remove from cart' : 'One less'" @click="changeQuantity(-1)">
                        <i class="ti" :class="quantity === 1 ? 'ti-trash' : 'ti-minus'"></i>
                    </button>
                    <span aria-live="polite"><strong>{{ quantity }}</strong> in cart</span>
                    <button aria-label="One more" :disabled="quantity >= maxQuantity" @click="changeQuantity(1)"><i class="ti ti-plus"></i></button>
                </div>
                <button v-else-if="product.has_price" class="rm-cart-btn" @click="addToCart"><i class="ti ti-shopping-cart-plus"></i>Add to cart</button>
                <a v-else :href="`tel:${store.hotline_tel}`" class="rm-cart-btn is-call"><i class="ti ti-phone"></i>Call to order</a>
            </div>
        </div>
    </article>
</template>

<script setup>
import { store } from '@/utils/store';
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import StarRating from './StarRating.vue';
import { useAuthStore } from '@/stores/auth';
import { maxFor, useCartStore } from '@/stores/cart';
import { useQuickViewStore } from '@/stores/quickView';
import { useToastStore } from '@/stores/toast';
import { useWishlistStore } from '@/stores/wishlist';
import { displayName, money, onImageError, placeholder } from '@/utils/format';
import { rememberProduct } from '@/utils/preview';

const props = defineProps({
    product: { type: Object, required: true },
});

const auth = useAuthStore();
const cart = useCartStore();
const quickView = useQuickViewStore();
const toast = useToastStore();
const wishlist = useWishlistStore();
const router = useRouter();

const quantity = computed(() => cart.quantityOf(props.product.id));
const maxQuantity = computed(() => maxFor(props.product));

// Adding keeps the shopper on the page: the button turns into a stepper and the header cart count bumps.
function addToCart() {
    if (!cart.add(props.product)) {
        toast.error('Your cart already has all we have in stock of this item.');

        return;
    }

    toast.success(`Added to cart: ${props.product.name}`);
}

function changeQuantity(step) {
    const next = quantity.value + step;

    if (next < 1) {
        cart.remove(props.product.id);

        return;
    }

    cart.setQuantity(props.product.id, next);

    if (step > 0 && next >= maxQuantity.value) {
        toast.error(props.product.stock && props.product.stock < 20 ? `Only ${props.product.stock} in stock.` : 'Up to 20 per order. Call us for bulk orders.');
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
