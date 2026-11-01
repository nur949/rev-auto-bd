<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">Wishlist</li>
            </ol>
            <h1>Saved for later</h1>
        </div>

        <div v-if="loading" class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
            <div v-for="n in 5" :key="n" class="col"><div class="rm-skeleton" style="aspect-ratio: 3 / 4.2"></div></div>
        </div>
        <div v-else-if="!visible.length" class="rm-empty">
            <h2>Nothing saved yet</h2>
            <p>Tap the heart on any product to keep it here.</p>
            <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
        </div>
        <div v-else class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
            <div v-for="product in visible" :key="product.id" class="col">
                <ProductCard :product="product" />
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import ProductCard from '@/components/ProductCard.vue';
import { useWishlistStore } from '@/stores/wishlist';

const wishlist = useWishlistStore();
const loading = ref(true);
const products = ref([]);

const visible = computed(() => products.value.filter((product) => wishlist.has(product.id)));

onMounted(() => {
    document.title = 'Wishlist - Rev Auto BD';
});

wishlist.load().then((items) => {
    products.value = items;
}).finally(() => {
    loading.value = false;
});
</script>
