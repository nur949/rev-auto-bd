<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">Brands</li>
            </ol>
            <h1>Shop by brand</h1>
        </div>

        <div v-if="loading" class="rm-brands">
            <div v-for="n in 12" :key="n" class="rm-brand"><div class="rm-skeleton" style="height: 24px; width: 70%"></div></div>
        </div>

        <div v-else-if="!brands.length" class="rm-empty">
            <i class="ti ti-tags"></i>
            <h2>No brands yet</h2>
            <p>Browse every product while we sort the catalogue by brand.</p>
            <RouterLink to="/shop" class="btn btn-primary">Browse products</RouterLink>
        </div>

        <div v-else class="rm-brands">
            <BrandTile v-for="brand in brands" :key="brand.id" :brand="brand" />
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '@/api';
import BrandTile from '@/components/BrandTile.vue';

const loading = ref(true);
const brands = ref([]);

onMounted(async () => {
    document.title = 'Brands - RevMart';

    try {
        const { data } = await api.get('/brands');
        brands.value = data.data.filter((brand) => brand.products_count > 0);
    } finally {
        loading.value = false;
    }
});
</script>
