<template>
    <article class="rm-product">
        <RouterLink :to="`/product/${product.slug}`" class="rm-product-img">
            <img :src="product.image || placeholder" :alt="product.name" loading="lazy" @error="onImageError">
            <span v-if="product.discount_percent" class="rm-tag rm-tag-sale">{{ product.discount_percent }}% off</span>
            <span v-else-if="!product.in_stock" class="rm-tag rm-tag-muted">Sold out</span>
        </RouterLink>
        <button
            class="rm-wish"
            :class="{ active: wishlist.has(product.id) }"
            :aria-label="wishlist.has(product.id) ? 'Remove from wishlist' : 'Save to wishlist'"
            @click="toggleWishlist"
        >
            <i class="ti" :class="wishlist.has(product.id) ? 'ti-heart-filled' : 'ti-heart'"></i>
        </button>

        <div class="rm-product-body">
            <div v-if="product.category_name" class="rm-product-cat">{{ product.category_name }}</div>
            <RouterLink :to="`/product/${product.slug}`" class="rm-product-title">{{ product.name }}</RouterLink>

            <div class="rm-product-foot">
                <div class="min-w-0">
                    <div class="rm-price">{{ money(product.price) }}</div>
                    <div v-if="product.discount_percent" class="rm-old-price">{{ money(product.regular_price) }}</div>
                    <div v-else-if="lowStock" class="rm-stock-hint">Only {{ product.stock }} left</div>
                </div>
                <button
                    class="rm-add"
                    :class="{ added: inCart }"
                    :disabled="!product.in_stock"
                    :aria-label="inCart ? 'Add one more to cart' : 'Add to cart'"
                    @click="addToCart"
                >
                    <i class="ti" :class="justAdded ? 'ti-check' : 'ti-shopping-bag-plus'"></i>
                    <span class="rm-add-label">{{ !product.in_stock ? 'Sold out' : inCart ? 'Add more' : 'Add' }}</span>
                </button>
            </div>
        </div>
    </article>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useToastStore } from '@/stores/toast';
import { useWishlistStore } from '@/stores/wishlist';
import { money, onImageError, placeholder } from '@/utils/format';

const props = defineProps({
    product: { type: Object, required: true },
});

const auth = useAuthStore();
const cart = useCartStore();
const toast = useToastStore();
const wishlist = useWishlistStore();
const router = useRouter();
const justAdded = ref(false);

const inCart = computed(() => cart.has(props.product.id));
const lowStock = computed(() => props.product.in_stock && props.product.stock <= 5);

function addToCart() {
    cart.add(props.product);
    toast.success('Added to your cart');
    justAdded.value = true;
    setTimeout(() => (justAdded.value = false), 1200);
}

async function toggleWishlist() {
    if (!auth.isLoggedIn) {
        router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } });

        return;
    }

    const saved = await wishlist.toggle(props.product);
    toast.success(saved ? 'Saved for later' : 'Removed from wishlist');
}
</script>
