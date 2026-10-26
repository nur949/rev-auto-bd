<template>
    <section class="rm-section">
        <div class="rm-section-head">
            <h2 class="rm-section-title">{{ title }}</h2>
            <div class="rm-section-tools">
                <button class="rm-icon-btn" :aria-label="`Scroll ${title} left`" @click="scroll(-1)"><i class="ti ti-chevron-left"></i></button>
                <button class="rm-icon-btn" :aria-label="`Scroll ${title} right`" @click="scroll(1)"><i class="ti ti-chevron-right"></i></button>
                <RouterLink v-if="link" :to="link" class="rm-view-all ms-2">View all</RouterLink>
            </div>
        </div>
        <div ref="track" class="rm-rail">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
    </section>
</template>

<script setup>
import { ref } from 'vue';
import ProductCard from './ProductCard.vue';

defineProps({
    title: { type: String, required: true },
    link: { type: String, default: null },
    products: { type: Array, required: true },
});

const track = ref(null);

function scroll(direction) {
    track.value?.scrollBy({ left: direction * track.value.clientWidth, behavior: 'smooth' });
}
</script>
