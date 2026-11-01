<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">Brands</li>
            </ol>
            <h1>Brands</h1>
            <p v-if="brands.length" class="rm-section-note">{{ brands.length }} brands, {{ totalProducts }} products.</p>
        </div>

        <div v-if="loading" class="rm-brand-grid" aria-busy="true">
            <div v-for="n in 10" :key="n" class="rm-skeleton" style="height: 168px"></div>
        </div>

        <div v-else-if="!brands.length" class="rm-empty">
            <h2>No brands yet</h2>
            <p>Browse every product while we sort the catalogue by brand.</p>
            <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
        </div>

        <template v-else>
            <div class="rm-brand-toolbar">
                <div class="rm-brand-search">
                    <i class="ti ti-search" aria-hidden="true"></i>
                    <input v-model="query" type="search" class="form-control" placeholder="Find a brand" aria-label="Find a brand">
                </div>
                <div class="rm-segment" role="group" aria-label="Sort brands">
                    <button :class="{ active: sort === 'popular' }" :aria-pressed="sort === 'popular'" @click="sort = 'popular'">Most products</button>
                    <button :class="{ active: sort === 'name' }" :aria-pressed="sort === 'name'" @click="sort = 'name'">A to Z</button>
                </div>
            </div>

            <div v-if="visible.length" class="rm-brand-grid">
                <RouterLink v-for="brand in visible" :key="brand.id" :to="`/brand/${brand.slug}`" class="rm-brand-card">
                    <span class="rm-brand-logo">
                        <img v-if="brand.logo" :src="brand.logo" :alt="`${brand.name} logo`" loading="lazy">
                        <span v-else class="rm-brand-word" :class="{ 'is-long': brand.name.length > 9 }" aria-hidden="true">{{ brand.name }}</span>
                    </span>
                    <span class="rm-brand-meta">
                        <strong>{{ brand.name }}</strong>
                        <small>{{ brand.products_count }} {{ brand.products_count === 1 ? 'product' : 'products' }}</small>
                    </span>
                    <i class="ti ti-arrow-right rm-cat-go" aria-hidden="true"></i>
                </RouterLink>
            </div>

            <div v-else class="rm-empty">
                <h2>No brand called "{{ query.trim() }}"</h2>
                <p>Try a shorter name, or search the products instead.</p>
                <RouterLink :to="{ name: 'shop', query: { q: query.trim() } }" class="btn btn-dark">Search products</RouterLink>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/api';

const loading = ref(true);
const brands = ref([]);
const query = ref('');
const sort = ref('popular');

const totalProducts = computed(() => brands.value.reduce((sum, brand) => sum + brand.products_count, 0));

// Filtering happens in the browser: the full list is small and already loaded, so every keystroke is instant.
const visible = computed(() => {
    const term = query.value.trim().toLowerCase().replace(/[^a-z0-9]/g, '');
    const matches = brands.value.filter((brand) => !term || brand.name.toLowerCase().replace(/[^a-z0-9]/g, '').includes(term));

    return matches.sort((a, b) => (sort.value === 'name'
        ? a.name.localeCompare(b.name)
        : b.products_count - a.products_count || a.name.localeCompare(b.name)));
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
