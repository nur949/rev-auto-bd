<template>
    <div class="container-xl">
        <template v-if="loading">
            <div class="rm-skeleton mb-4" style="height: 28px; width: 220px"></div>
            <div class="rm-directory mb-5">
                <div v-for="n in 8" :key="n" class="py-3"><div class="rm-skeleton" style="height: 40px"></div></div>
            </div>
            <div class="rm-rail">
                <div v-for="n in 5" :key="n" class="rm-skeleton" style="aspect-ratio: 3 / 4.2"></div>
            </div>
        </template>

        <div v-else-if="failed" class="rm-empty">
            <h2>We could not load the store</h2>
            <p>Check your connection and try again.</p>
            <button class="btn btn-dark" @click="load">Try again</button>
        </div>

        <template v-else>
            <section
                ref="hero"
                class="rm-hero"
                :class="{ 'is-dragging': dragging }"
                aria-roledescription="carousel"
                aria-label="Featured"
                @mouseenter="hovering = true"
                @mouseleave="hovering = false"
                @focusin="focused = true"
                @focusout="onHeroFocusOut"
                @keydown.left.prevent="go(active - 1)"
                @keydown.right.prevent="go(active + 1)"
                @pointerdown="dragStart"
                @pointermove="dragMove"
                @pointerup="dragEnd"
                @pointercancel="dragEnd"
                @click.capture="swallowClickAfterDrag"
            >
                <div class="rm-hero-track" :style="{ transform: `translateX(calc(${-active * 100}% + ${dragOffset}px))` }" :aria-live="autoplay && !isPaused ? 'off' : 'polite'">
                    <template v-if="!data.banners.length">
                        <div v-for="(slide, index) in defaultSlides" :key="slide.link" class="rm-hero-slide rm-hero-split" :class="{ 'is-active': index === active }" :aria-hidden="index !== active">
                            <div class="rm-hero-copy">
                                <h2>{{ slide.title }}</h2>
                                <p>{{ slide.text }}</p>
                                <RouterLink :to="slide.link" class="btn btn-primary" :tabindex="index === active ? undefined : -1">{{ slide.cta }}</RouterLink>
                            </div>
                            <img :src="slide.image" alt="" :loading="loadingFor(index)" :fetchpriority="index ? 'auto' : 'high'" draggable="false">
                        </div>
                    </template>
                    <component
                        :is="banner.link ? 'a' : 'div'"
                        v-for="(banner, index) in data.banners"
                        :key="banner.id"
                        :href="banner.link || undefined"
                        class="rm-hero-slide"
                        :aria-hidden="index !== active"
                        :tabindex="index === active ? undefined : -1"
                        @click="followBanner($event, banner)"
                    >
                        <picture>
                            <source v-if="banner.mobile_image" media="(max-width: 767px)" :srcset="banner.mobile_image">
                            <img :src="banner.image" :alt="banner.title" :loading="loadingFor(index)" :fetchpriority="index ? 'auto' : 'high'" draggable="false">
                        </picture>
                    </component>
                </div>
                <template v-if="slideCount > 1">
                    <button class="rm-hero-nav prev" aria-label="Previous slide" @click="go(active - 1)"><i class="ti ti-chevron-left"></i></button>
                    <button class="rm-hero-nav next" aria-label="Next slide" @click="go(active + 1)"><i class="ti ti-chevron-right"></i></button>
                    <div v-if="autoplay" class="rm-hero-progress" aria-hidden="true">
                        <span :key="`${active}-${restarts}`" :class="{ 'is-paused': isPaused }" @animationend="go(active + 1, false)"></span>
                    </div>
                </template>
            </section>

            <CategoryStrip v-if="data.categories.length" :categories="data.categories" />

            <ProductRail
                v-if="data.deals.length"
                title="Deals"
                :link="dealsLink"
                link-text="All deals"
                :products="data.deals"
            />

            <ProductRail
                v-for="section in data.sections"
                :key="section.category.id"
                :title="section.category.name"
                :link="`/category/${section.category.slug}`"
                :products="section.products"
            >
                <template v-if="section.promos?.length" #before>
                    <CategoryPromos :category="section.category" :promos="section.promos" :highlight="section.highlight" />
                </template>
            </ProductRail>

            <ProductRail v-if="recent.length" title="Recently viewed" :products="recent" />

            <section v-if="data.brands.length" class="rm-section">
                <div class="rm-section-head">
                    <h2 class="rm-section-title">Shop by brand</h2>
                    <RouterLink to="/brands" class="rm-link">All brands</RouterLink>
                </div>
                <div class="rm-brand-tiles">
                    <RouterLink v-for="brand in data.brands" :key="brand.id" :to="`/brand/${brand.slug}`" class="rm-brand-tile">
                        <img v-if="brand.logo" :src="brand.logo" :alt="brand.name" loading="lazy">
                        <span v-else class="rm-brand-word" aria-hidden="true">{{ brand.name }}</span>
                        <small>{{ brand.products_count }} {{ brand.products_count === 1 ? 'product' : 'products' }}</small>
                    </RouterLink>
                </div>
            </section>
        </template>
    </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api';
import CategoryPromos from '@/components/CategoryPromos.vue';
import CategoryStrip from '@/components/CategoryStrip.vue';
import ProductRail from '@/components/ProductRail.vue';
import { recentProducts } from '@/utils/recent';

const router = useRouter();
const loading = ref(true);
const failed = ref(false);
const data = ref({ banners: [], categories: [], deals: [], sections: [], brands: [] });
const recent = ref(recentProducts());
const dealsLink = '/shop?on_sale=1&sort=discount';
const hero = ref(null);
const active = ref(0);
const hovering = ref(false);
const focused = ref(false);
const inView = ref(true);
const pageHidden = ref(document.hidden);
const dragging = ref(false);
const dragOffset = ref(0);
const restarts = ref(0);
const autoplay = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const SWIPE_DISTANCE = 50;
let dragStartX = 0;
let dragStartY = 0;
let dragAxis = null;
let suppressClick = false;
let observer = null;

// Shown until the admin uploads banners; each slide links to a real category.
const defaultSlides = [
    {
        title: 'Engine oil and fluids',
        text: 'Shell and Liqui Moly engine oil, additives and fuel system cleaners.',
        cta: 'Shop oils and fluids',
        image: '/images/banners/performance.jpg',
        link: '/category/oils-fluids',
    },
    {
        title: 'Wash, polish, protect',
        text: 'Soft99 and Bullsone shampoo, wax and glass coating. Delivered to your door.',
        cta: 'Shop car care',
        image: '/images/banners/car-care.jpg',
        link: '/category/car-care',
    },
    {
        title: 'Air, cabin and oil filters',
        text: 'Denso and Denckermann filters, including Toyota and hybrid fitments.',
        cta: 'Shop filters',
        image: '/images/banners/car-interior.jpg',
        link: '/category/filter',
    },
];

const slideCount = computed(() => data.value.banners.length || defaultSlides.length);

// The progress bar is the autoplay clock: it stops whenever the visitor is reading, interacting or looking elsewhere.
const isPaused = computed(() => hovering.value || focused.value || dragging.value || !inView.value || pageHidden.value);

// A manual change restarts the countdown so the next slide never arrives a second after a click.
function go(index, manual = true) {
    active.value = (index + slideCount.value) % slideCount.value;

    if (manual) {
        restarts.value++;
    }
}

// The current and next slide load straight away, so moving forward never shows an empty frame.
function loadingFor(index) {
    return index === active.value || index === (active.value + 1) % slideCount.value ? 'eager' : 'lazy';
}

function onHeroFocusOut(event) {
    if (!hero.value?.contains(event.relatedTarget)) {
        focused.value = false;
    }
}

// Touch and pen only: the slide follows the finger, and a vertical swipe is left to the page scroll.
function dragStart(event) {
    if (event.pointerType === 'mouse' || slideCount.value < 2) {
        return;
    }

    dragStartX = event.clientX;
    dragStartY = event.clientY;
    dragAxis = null;
    dragging.value = true;
}

function dragMove(event) {
    if (!dragging.value) {
        return;
    }

    const dx = event.clientX - dragStartX;
    const dy = event.clientY - dragStartY;

    if (!dragAxis && Math.abs(dx) + Math.abs(dy) > 8) {
        dragAxis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
    }

    if (dragAxis === 'x') {
        dragOffset.value = dx;
    } else if (dragAxis === 'y') {
        dragging.value = false;
    }
}

function dragEnd() {
    if (!dragging.value) {
        return;
    }

    const dx = dragOffset.value;
    dragging.value = false;
    dragOffset.value = 0;

    if (Math.abs(dx) > SWIPE_DISTANCE) {
        suppressClick = true;
        go(active.value + (dx < 0 ? 1 : -1));
    }
}

function swallowClickAfterDrag(event) {
    if (suppressClick) {
        suppressClick = false;
        event.preventDefault();
        event.stopPropagation();
    }
}

function onVisibilityChange() {
    pageHidden.value = document.hidden;
}

function followBanner(event, banner) {
    if (banner.link?.startsWith('/')) {
        event.preventDefault();
        router.push(banner.link);
    }
}

async function load() {
    loading.value = true;
    failed.value = false;

    try {
        const response = await api.get('/home');
        data.value = response.data;
        document.title = 'Rev Auto BD - Car accessories and parts, cash on delivery';
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

onMounted(async () => {
    document.addEventListener('visibilitychange', onVisibilityChange);
    await load();
    await nextTick();

    if (hero.value && 'IntersectionObserver' in window) {
        observer = new IntersectionObserver(([entry]) => (inView.value = entry.isIntersecting), { threshold: 0.4 });
        observer.observe(hero.value);
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('visibilitychange', onVisibilityChange);
    observer?.disconnect();
});
</script>
