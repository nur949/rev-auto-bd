<template>
    <RouterLink :to="`/brand/${brand.slug}`" class="rm-brand">
        <img v-if="brand.logo" :src="brand.logo" :alt="brand.name" loading="lazy">
        <span v-else class="rm-brand-mark">{{ brand.name }}</span>
        <small v-if="brand.products_count !== undefined">{{ brand.products_count }} {{ brand.products_count === 1 ? 'product' : 'products' }}</small>
    </RouterLink>
</template>

<script setup>
defineProps({
    brand: { type: Object, required: true },
});
</script>
