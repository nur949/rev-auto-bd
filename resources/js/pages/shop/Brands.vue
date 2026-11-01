<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">Brands</li>
            </ol>
            <h1>Brands</h1>
        </div>

        <div v-if="loading" class="rm-skeleton" style="height: 240px"></div>

        <div v-else-if="!brands.length" class="rm-empty">
            <h2>No brands yet</h2>
            <p>Browse every product while we sort the catalogue by brand.</p>
            <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
        </div>

        <div v-else class="rm-brand-index">
            <template v-for="group in groups" :key="group.letter">
                <div class="rm-brand-letter">{{ group.letter }}</div>
                <RouterLink v-for="brand in group.brands" :key="brand.id" :to="`/brand/${brand.slug}`">
                    {{ brand.name }}<small>{{ brand.products_count }}</small>
                </RouterLink>
            </template>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/api';

const loading = ref(true);
const brands = ref([]);

const groups = computed(() => {
    const byLetter = new Map();

    [...brands.value].sort((a, b) => a.name.localeCompare(b.name)).forEach((brand) => {
        const letter = /[a-z]/i.test(brand.name[0]) ? brand.name[0].toUpperCase() : '#';
        byLetter.set(letter, [...(byLetter.get(letter) || []), brand]);
    });

    return [...byLetter].map(([letter, items]) => ({ letter, brands: items }));
});

onMounted(async () => {
    document.title = 'Brands - Rev Auto BD';

    try {
        const { data } = await api.get('/brands');
        brands.value = data.data.filter((brand) => brand.products_count > 0);
    } finally {
        loading.value = false;
    }
});
</script>
