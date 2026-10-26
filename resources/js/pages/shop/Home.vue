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
            <section v-if="data.banners.length" class="rm-hero" aria-roledescription="carousel" aria-label="Offers" @mouseenter="paused = true" @mouseleave="paused = false">
                <div class="rm-hero-track" :style="{ transform: `translateX(-${active * 100}%)` }">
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
                <div v-if="data.banners.length > 1" class="rm-hero-dots">
                    <button
                        v-for="(banner, index) in data.banners"
                        :key="banner.id"
                        :class="{ active: index === active }"
                        :aria-label="`Show offer ${index + 1}`"
                        :aria-current="index === active"
                        @click="active = index"
                    ></button>
                </div>
            </section>

            <section class="rm-section">
                <div class="rm-section-head">
                    <div>
                        <h1 class="rm-section-title">Shop by category</h1>
                        <p class="rm-section-note">{{ totalProducts }} products across {{ data.categories.length }} categories.</p>
                    </div>
                    <RouterLink to="/shop" class="rm-link">All products</RouterLink>
                </div>
                <div class="rm-directory">
                    <RouterLink v-for="category in data.categories" :key="category.id" :to="`/category/${category.slug}`">
                        <img :src="category.image || placeholder" alt="" loading="lazy" @error="onImageError">
                        <span class="min-w-0">
                            <strong>{{ category.name }}</strong>
                            <small>{{ category.products_count }} {{ category.products_count === 1 ? 'product' : 'products' }}</small>
                        </span>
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
                        <RouterLink :to="`/product/${product.slug}`" tabindex="-1" aria-hidden="true">
                            <img :src="product.image || placeholder" alt="" loading="lazy" @error="onImageError">
                        </RouterLink>
                        <RouterLink :to="`/product/${product.slug}`" class="rm-deal-name">{{ product.name }}</RouterLink>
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
            />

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
import ProductRail from '@/components/ProductRail.vue';
import { money, onImageError, placeholder } from '@/utils/format';

const router = useRouter();
const loading = ref(true);
const failed = ref(false);
const data = ref({ banners: [], categories: [], deals: [], sections: [], brands: [] });
const active = ref(0);
const paused = ref(false);
let timer = null;

const totalProducts = computed(() => data.value.categories.reduce((sum, category) => sum + category.products_count, 0));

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
        document.title = 'RevMart - Car accessories and parts, cash on delivery';
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

onMounted(async () => {
    await load();

    timer = setInterval(() => {
        const total = data.value.banners.length;

        if (!paused.value && total > 1 && !document.hidden) {
            active.value = (active.value + 1) % total;
        }
    }, 6000);
});

onBeforeUnmount(() => clearInterval(timer));
</script>
