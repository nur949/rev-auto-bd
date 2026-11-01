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
            <section class="rm-hero" aria-roledescription="carousel" aria-label="Featured" @mouseenter="paused = true" @mouseleave="paused = false">
                <div class="rm-hero-track" :style="{ transform: `translateX(-${active * 100}%)` }">
                    <template v-if="!data.banners.length">
                        <div v-for="(slide, index) in defaultSlides" :key="slide.link" class="rm-hero-slide rm-hero-split" :aria-hidden="index !== active">
                            <div class="rm-hero-copy">
                                <h2>{{ slide.title }}</h2>
                                <p>{{ slide.text }}</p>
                                <RouterLink :to="slide.link" class="btn btn-primary" :tabindex="index === active ? undefined : -1">{{ slide.cta }}</RouterLink>
                            </div>
                            <img :src="slide.image" alt="" :loading="index ? 'lazy' : 'eager'" :fetchpriority="index ? 'auto' : 'high'">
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
                            <img :src="banner.image" :alt="banner.title" :loading="index ? 'lazy' : 'eager'" :fetchpriority="index ? 'auto' : 'high'">
                        </picture>
                    </component>
                </div>
                <template v-if="slideCount > 1">
                    <button class="rm-hero-nav prev" aria-label="Previous slide" @click="go(active - 1)"><i class="ti ti-chevron-left"></i></button>
                    <button class="rm-hero-nav next" aria-label="Next slide" @click="go(active + 1)"><i class="ti ti-chevron-right"></i></button>
                    <div class="rm-hero-dots">
                        <button
                            v-for="index in slideCount"
                            :key="index"
                            :class="{ active: index - 1 === active }"
                            :aria-label="`Show slide ${index}`"
                            :aria-current="index - 1 === active"
                            @click="go(index - 1)"
                        ></button>
                    </div>
                </template>
            </section>

            <section class="rm-section">
                <div class="rm-section-head">
                    <h1 class="rm-section-title">Shop by category</h1>
                    <div class="rm-section-tools">
                        <button class="rm-icon-btn" aria-label="Previous categories" @click="slideCategories(-1)"><i class="ti ti-chevron-left"></i></button>
                        <button class="rm-icon-btn" aria-label="Next categories" @click="slideCategories(1)"><i class="ti ti-chevron-right"></i></button>
                    </div>
                </div>
                <div
                    ref="categoryTrack"
                    class="rm-cat-track"
                    aria-roledescription="carousel"
                    aria-label="Categories"
                    @mouseenter="categoriesPaused = true"
                    @mouseleave="categoriesPaused = false"
                    @focusin="categoriesPaused = true"
                    @focusout="categoriesPaused = false"
                    @touchstart.passive="categoriesPaused = true"
                >
                    <RouterLink v-for="category in data.categories" :key="category.id" :to="`/category/${category.slug}`" class="rm-cat">
                        <img :src="category.image || placeholder" alt="" loading="lazy" @error="onImageError">
                        <strong>{{ category.name }}</strong>
                    </RouterLink>
                </div>
            </section>

            <section v-if="data.deals.length" class="rm-section">
                <div class="rm-section-head">
                    <h2 class="rm-section-title">Price drops</h2>
                    <RouterLink :to="{ path: '/shop', query: { on_sale: '1', sort: 'discount' } }" class="rm-link">Everything on sale</RouterLink>
                </div>
                <div class="rm-deals">
                    <div v-for="product in data.deals" :key="product.id" class="rm-deal">
                        <RouterLink :to="`/product/${product.slug}`" tabindex="-1" aria-hidden="true" @click="rememberProduct(product)">
                            <img :src="product.image || placeholder" alt="" loading="lazy" @error="onImageError">
                        </RouterLink>
                        <RouterLink :to="`/product/${product.slug}`" class="rm-deal-name" @click="rememberProduct(product)">{{ product.name }}</RouterLink>
                        <div class="rm-deal-price">
                            <span class="rm-price">{{ money(product.price) }}</span>
                            <span class="rm-was">{{ money(product.regular_price) }}</span>
                            <span class="rm-off ms-1">{{ product.discount_percent }}% off</span>
                        </div>
                    </div>
                </div>
            </section>

            <ProductRail
                v-for="section in data.sections"
                :key="section.category.id"
                :title="section.category.name"
                :link="`/category/${section.category.slug}`"
                :products="section.products"
            >
                <template #before>
                    <CategoryPromos :category="section.category" :promos="section.promos" :highlight="section.highlight" />
                </template>
            </ProductRail>

            <section v-if="data.brands.length" class="rm-section">
                <div class="rm-section-head">
                    <h2 class="rm-section-title">Brands we stock</h2>
                    <RouterLink to="/brands" class="rm-link">All brands</RouterLink>
                </div>
                <div class="rm-brand-index">
                    <RouterLink v-for="brand in data.brands" :key="brand.id" :to="`/brand/${brand.slug}`">
                        {{ brand.name }}<small>{{ brand.products_count }}</small>
                    </RouterLink>
                </div>
            </section>
        </template>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api';
import CategoryPromos from '@/components/CategoryPromos.vue';
import ProductRail from '@/components/ProductRail.vue';
import { money, onImageError, placeholder } from '@/utils/format';
import { rememberProduct } from '@/utils/preview';

const router = useRouter();
const loading = ref(true);
const failed = ref(false);
const data = ref({ banners: [], categories: [], deals: [], sections: [], brands: [] });
const active = ref(0);
const paused = ref(false);
const categoryTrack = ref(null);
let timer = null;
let categoryTimer = null;

// Shown until the admin uploads banners. Photos are Rev Auto BD's own, links go to real categories.
const defaultSlides = [
    {
        title: 'Brighter nights on the road',
        text: 'LED headlight bulbs, fog lamps and cabin strips that fit most cars sold in Bangladesh.',
        cta: 'Shop lighting',
        image: '/images/banners/led-and-lighting.jpg',
        link: '/category/led-and-lighting',
    },
    {
        title: 'Engine oil, filters and fluids',
        text: 'Mobil, Liqui Moly, Champion and Toyota genuine oils, plus coolant and brake fluid.',
        cta: 'Shop performance',
        image: '/images/banners/performance.jpg',
        link: '/category/performance',
    },
    {
        title: 'Wash, polish, protect',
        text: 'Shampoo, wax, scratch removers and the cloths to use them with. Delivered to your door.',
        cta: 'Shop car care',
        image: '/images/banners/car-care.jpg',
        link: '/category/car-care',
    },
    {
        title: 'A cabin built for traffic',
        text: 'Seat cushions, organisers and steering covers for the long drive home.',
        cta: 'Shop interior',
        image: '/images/banners/car-interior.jpg',
        link: '/category/car-interior',
    },
];

const categoriesPaused = ref(false);
const slideCount = computed(() => data.value.banners.length || defaultSlides.length);

function go(index) {
    active.value = (index + slideCount.value) % slideCount.value;
}

// Moves one tile at a time and wraps around at either end.
function slideCategories(direction) {
    const track = categoryTrack.value;
    const tile = track?.firstElementChild;

    if (!tile) {
        return;
    }

    const step = tile.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 0);
    const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
    const atStart = track.scrollLeft <= 4;

    if (direction > 0 && atEnd) {
        track.scrollTo({ left: 0, behavior: 'smooth' });
    } else if (direction < 0 && atStart) {
        track.scrollTo({ left: track.scrollWidth, behavior: 'smooth' });
    } else {
        track.scrollBy({ left: direction * step, behavior: 'smooth' });
    }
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
    await load();

    timer = setInterval(() => {
        if (!paused.value && slideCount.value > 1 && !document.hidden) {
            go(active.value + 1);
        }
    }, 6000);

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        categoryTimer = setInterval(() => {
            if (!categoriesPaused.value && !document.hidden) {
                slideCategories(1);
            }
        }, 3500);
    }
});

onBeforeUnmount(() => {
    clearInterval(timer);
    clearInterval(categoryTimer);
});
</script>
