<template>
    <section class="rm-section">
        <div class="rm-section-head">
            <div class="min-w-0">
                <h3 class="rm-section-title">{{ title }}</h3>
                <p v-if="subtitle" class="rm-section-sub">{{ subtitle }}</p>
            </div>
            <RouterLink v-if="link" :to="link" class="rm-link-arrow">See all <i class="ti ti-arrow-right"></i></RouterLink>
        </div>
        <div class="rm-row-scroll">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
    </section>
</template>

<script setup>
import ProductCard from './ProductCard.vue';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    link: { type: String, default: null },
    products: { type: Array, required: true },
});
</script>
