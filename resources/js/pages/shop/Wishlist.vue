<template>
    <div class="container-xl">
        <h1 class="fs-1 fw-bold mb-3">My Wishlist</h1>
        <div v-if="loading" class="text-center py-6"><div class="spinner-border text-primary"></div></div>
        <div v-else-if="!visible.length" class="empty bg-white rounded">
            <div class="empty-icon"><i class="ti ti-heart fs-1"></i></div>
            <p class="empty-title">Your wishlist is empty</p>
            <p class="empty-subtitle text-secondary">Tap the heart on any product to save it here.</p>
            <div class="empty-action"><RouterLink to="/shop" class="btn btn-primary">Browse Products</RouterLink></div>
        </div>
        <div v-else class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
            <div v-for="product in visible" :key="product.id" class="col">
                <ProductCard :product="product" />
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import ProductCard from '@/components/ProductCard.vue';
import { useWishlistStore } from '@/stores/wishlist';

const wishlist = useWishlistStore();
const loading = ref(true);
const products = ref([]);

const visible = computed(() => products.value.filter((product) => wishlist.has(product.id)));

wishlist.load().then((items) => {
    products.value = items;
}).finally(() => {
    loading.value = false;
});
</script>
