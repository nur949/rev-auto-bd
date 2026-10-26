<template>
    <section class="rm-section">
        <div class="rm-section-head">
            <h2 class="rm-section-title">{{ title }}</h2>
            <RouterLink v-if="link" :to="link" class="rm-link">{{ linkText }}</RouterLink>
        </div>
        <slot name="before" />
        <div class="rm-rail">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
    </section>
</template>

<script setup>
import ProductCard from './ProductCard.vue';

defineProps({
    title: { type: String, required: true },
    link: { type: String, default: null },
    linkText: { type: String, default: 'See all' },
    products: { type: Array, required: true },
});
</script>
