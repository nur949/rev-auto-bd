<template>
    <section class="rm-section">
        <div class="rm-section-head">
            <h2 class="rm-section-title">{{ title }}</h2>
            <div class="rm-section-tools">
                <RouterLink v-if="link" :to="link" class="rm-link">{{ linkText }}</RouterLink>
                <template v-if="scrollable">
                    <button class="rm-icon-btn rm-rail-nav" aria-label="Scroll back" :disabled="atStart" @click="scroll(-1)"><i class="ti ti-chevron-left"></i></button>
                    <button class="rm-icon-btn rm-rail-nav" aria-label="Scroll forward" :disabled="atEnd" @click="scroll(1)"><i class="ti ti-chevron-right"></i></button>
                </template>
            </div>
        </div>
        <slot name="before" />
        <div ref="track" class="rm-rail" @scroll.passive="measure">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
    </section>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ProductCard from './ProductCard.vue';

const props = defineProps({
    title: { type: String, required: true },
    link: { type: String, default: null },
    linkText: { type: String, default: 'View all' },
    products: { type: Array, required: true },
});

const track = ref(null);
const scrollable = ref(false);
const atStart = ref(true);
const atEnd = ref(false);

function measure() {
    const el = track.value;

    if (!el) {
        return;
    }

    scrollable.value = el.scrollWidth > el.clientWidth + 4;
    atStart.value = el.scrollLeft <= 4;
    atEnd.value = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4;
}

// Pages by the visible width, so a click always reveals a fresh set of cards.
function scroll(direction) {
    track.value?.scrollBy({ left: direction * track.value.clientWidth, behavior: 'smooth' });
}

onMounted(() => {
    measure();
    window.addEventListener('resize', measure);
});

onBeforeUnmount(() => window.removeEventListener('resize', measure));

watch(() => props.products, () => nextTick(measure));
</script>
