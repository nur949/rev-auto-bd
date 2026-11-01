<template>
    <section
        class="rm-section rm-catc"
        aria-roledescription="carousel"
        aria-labelledby="home-categories"
        @mouseenter="hovering = true"
        @mouseleave="hovering = false"
        @focusin="focused = true"
        @focusout="focused = false"
        @touchstart.passive="touched = true"
    >
        <h2 id="home-categories" class="visually-hidden">Shop by category</h2>

        <div ref="track" class="rm-catc-track" @scroll.passive="measure">
            <RouterLink v-for="category in categories" :key="category.id" :to="`/category/${category.slug}`" class="rm-catc-tile">
                <span class="rm-catc-media">
                    <img v-if="category.image" :src="category.image" alt="" loading="lazy" @error="onImageError">
                    <i v-else class="ti rm-catc-icon" :class="`ti-${iconFor(category.slug)}`" aria-hidden="true"></i>
                </span>
                <span class="rm-catc-name">{{ category.name }}</span>
            </RouterLink>
        </div>

        <button class="rm-catc-nav prev" aria-label="Previous categories" :disabled="!scrollable" @click="step(-1)"><i class="ti ti-chevron-left"></i></button>
        <button class="rm-catc-nav next" aria-label="Next categories" :disabled="!scrollable" @click="step(1)"><i class="ti ti-chevron-right"></i></button>
    </section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { onImageError } from '@/utils/format';

const props = defineProps({
    categories: { type: Array, required: true },
});

const AUTOPLAY_MS = 3500;

// Shown until the admin uploads a photo for the category, so a new category never looks like a broken image.
const ICONS = {
    interior: 'armchair',
    exterior: 'car',
    'electronics-gadgets': 'cpu',
    'perfume-showpiece': 'perfume',
    'care-cleaning': 'spray',
    'wheels-tires': 'wheel',
    'safety-security': 'shield-check',
    'lighting-lamps': 'bulb',
    'combo-packages': 'package',
    'tools-equipment': 'tools',
    filter: 'filter',
    'oils-fluids': 'droplet',
};

function iconFor(slug) {
    return ICONS[slug] || 'category';
}

const track = ref(null);
const scrollable = ref(false);
const hovering = ref(false);
const focused = ref(false);
const touched = ref(false);
const autoplay = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let timer = null;

// Once the visitor swipes, the strip stops moving on its own so it never fights their finger.
const isPaused = computed(() => hovering.value || focused.value || touched.value);

function measure() {
    const el = track.value;
    scrollable.value = !!el && el.scrollWidth > el.clientWidth + 4;
}

// One tile per step, wrapping at both ends so the arrows and autoplay never dead-end.
function step(direction) {
    const el = track.value;
    const tile = el?.firstElementChild;

    if (!tile) {
        return;
    }

    const distance = tile.getBoundingClientRect().width + parseFloat(getComputedStyle(el).columnGap || 0);
    const atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4;
    const atStart = el.scrollLeft <= 4;

    if (direction > 0 && atEnd) {
        el.scrollTo({ left: 0, behavior: 'smooth' });
    } else if (direction < 0 && atStart) {
        el.scrollTo({ left: el.scrollWidth, behavior: 'smooth' });
    } else {
        el.scrollBy({ left: direction * distance, behavior: 'smooth' });
    }
}

onMounted(() => {
    measure();
    window.addEventListener('resize', measure);

    if (autoplay) {
        timer = setInterval(() => {
            if (scrollable.value && !isPaused.value && !document.hidden) {
                step(1);
            }
        }, AUTOPLAY_MS);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', measure);
    clearInterval(timer);
});

watch(() => props.categories, () => nextTick(measure));
</script>
