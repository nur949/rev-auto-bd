<template>
    <section class="rm-section">
        <div class="rm-section-head">
            <h1 class="rm-section-title">{{ title }}</h1>
            <div class="rm-section-tools">
                <RouterLink to="/shop" class="rm-link">All products</RouterLink>
                <template v-if="isCarousel">
                    <button class="rm-icon-btn rm-rail-nav" aria-label="Previous categories" :disabled="atStart" @click="scroll(-1)"><i class="ti ti-chevron-left"></i></button>
                    <button class="rm-icon-btn rm-rail-nav" aria-label="Next categories" :disabled="atEnd" @click="scroll(1)"><i class="ti ti-chevron-right"></i></button>
                </template>
            </div>
        </div>

        <div
            ref="track"
            class="rm-cats"
            :class="isCarousel ? 'is-carousel' : 'is-grid'"
            :style="{ '--cat-columns': Math.min(categories.length, perRow) }"
            @scroll.passive="measure"
        >
            <RouterLink v-for="category in categories" :key="category.id" :to="`/category/${category.slug}`" class="rm-cat-tile">
                <span class="rm-cat-media">
                    <img :src="category.image || placeholder" alt="" loading="lazy" @error="onImageError">
                </span>
                <span class="rm-cat-body">
                    <strong>{{ category.name }}</strong>
                    <small v-if="childNames(category)">{{ childNames(category) }}</small>
                    <small v-else-if="category.products_count">{{ category.products_count }} {{ category.products_count === 1 ? 'product' : 'products' }}</small>
                </span>
                <i class="ti ti-arrow-right rm-cat-go" aria-hidden="true"></i>
            </RouterLink>
        </div>
    </section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { onImageError, placeholder } from '@/utils/format';

const props = defineProps({
    categories: { type: Array, required: true },
    title: { type: String, default: 'Shop by category' },
});

// How many tiles one row holds before the strip turns into a carousel. Phones show a 2 x 2 block first.
const BREAKPOINTS = [
    { query: '(min-width: 1200px)', perRow: 6 },
    { query: '(min-width: 768px)', perRow: 4 },
    { query: '(min-width: 0px)', perRow: 4 },
];

const track = ref(null);
const perRow = ref(6);
const atStart = ref(true);
const atEnd = ref(false);

const isCarousel = computed(() => props.categories.length > perRow.value);

function readPerRow() {
    perRow.value = BREAKPOINTS.find((point) => window.matchMedia(point.query).matches).perRow;
}

function childNames(category) {
    const children = category.children || [];

    if (!children.length) {
        return '';
    }

    return children.slice(0, 3).map((child) => child.name).join(', ') + (children.length > 3 ? ' and more' : '');
}

function measure() {
    const el = track.value;

    if (!el) {
        return;
    }

    atStart.value = el.scrollLeft <= 4;
    atEnd.value = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4;
}

function scroll(direction) {
    track.value?.scrollBy({ left: direction * track.value.clientWidth * 0.9, behavior: 'smooth' });
}

function onResize() {
    readPerRow();
    nextTick(measure);
}

readPerRow();

onMounted(() => {
    measure();
    window.addEventListener('resize', onResize);
});

onBeforeUnmount(() => window.removeEventListener('resize', onResize));

watch(() => props.categories, () => nextTick(measure));
</script>
