<template>
    <div class="container-xl">
        <template v-if="loading">
            <div class="rm-skeleton mb-4" style="aspect-ratio: 1440 / 480"></div>
            <div v-for="row in 2" :key="row" class="rm-section">
                <div class="rm-skeleton mb-3" style="height: 28px; width: 180px"></div>
                <div class="rm-rail">
                    <div v-for="card in 5" :key="card" class="rm-skeleton" style="aspect-ratio: 3 / 4.4"></div>
                </div>
            </div>
        </template>

        <div v-else-if="failed" class="rm-empty">
            <i class="ti ti-wifi-off"></i>
            <h2>We could not load the store</h2>
            <p>Check your connection and try again.</p>
            <button class="btn btn-primary" @click="load">Try again</button>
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
                <template v-if="data.banners.length > 1">
                    <button class="rm-hero-nav prev" aria-label="Previous offer" @click="go(active - 1)"><i class="ti ti-chevron-left"></i></button>
                    <button class="rm-hero-nav next" aria-label="Next offer" @click="go(active + 1)"><i class="ti ti-chevron-right"></i></button>
                    <div class="rm-hero-dots">
                        <button
                            v-for="(banner, index) in data.banners"
                            :key="banner.id"
                            :class="{ active: index === active }"
                            :aria-label="`Show offer ${index + 1}`"
                            :aria-current="index === active"
                            @click="go(index)"
                        ></button>
                    </div>
                </template>
            </section>

            <section v-else class="rm-hero rm-hero-default">
                <div class="rm-hero-default-copy">
                    <h1>Everything your car needs, in one place</h1>
                    <p>Engine oil, filters, cleaning kits, lighting and cabin upgrades. Order today, check it at your door, then pay.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <RouterLink to="/shop" class="btn btn-primary">Shop all products</RouterLink>
                        <RouterLink to="/shop?on_sale=1" class="btn btn-outline-light">See what's on sale</RouterLink>
                    </div>
                </div>
                <div class="rm-hero-default-photo">
                    <img src="/images/banners/car-interior.jpg" alt="" fetchpriority="high">
                </div>
            </section>

            <div class="rm-services">
                <div><i class="ti ti-truck-delivery"></i><div><strong>Delivery across Bangladesh</strong><span>1-2 days inside Dhaka</span></div></div>
                <div><i class="ti ti-cash"></i><div><strong>Cash on delivery</strong><span>Check it first, then pay</span></div></div>
                <div><i class="ti ti-shield-check"></i><div><strong>Genuine products</strong><span>From trusted importers only</span></div></div>
                <div><i class="ti ti-headset"></i><div><strong>Real people on the phone</strong><span>Call us 10am to 10pm</span></div></div>
            </div>

            <ProductRail v-if="data.deals.length" title="On sale this week" link="/shop?on_sale=1&sort=discount" :products="data.deals" />

            <ProductRail
                v-for="section in data.sections"
                :key="section.category.id"
                :title="section.category.name"
                :link="`/category/${section.category.slug}`"
                :products="section.products"
            />

            <section v-if="data.brands.length" class="rm-section">
                <div class="rm-section-head">
                    <h2 class="rm-section-title">Shop by brand</h2>
                    <RouterLink to="/brands" class="rm-view-all">All brands</RouterLink>
                </div>
                <div class="rm-brands">
                    <BrandTile v-for="brand in data.brands.slice(0, 18)" :key="brand.id" :brand="brand" />
                </div>
            </section>
        </template>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api';
import BrandTile from '@/components/BrandTile.vue';
import ProductRail from '@/components/ProductRail.vue';

const router = useRouter();
const loading = ref(true);
const failed = ref(false);
const data = ref({ banners: [], deals: [], sections: [], brands: [] });
const active = ref(0);
const paused = ref(false);
let timer = null;

function go(index) {
    const total = data.value.banners.length;
    active.value = (index + total) % total;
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
        document.title = 'RevMart - Car accessories and parts in Bangladesh';
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

onMounted(async () => {
    await load();

    timer = setInterval(() => {
        if (!paused.value && data.value.banners.length > 1 && !document.hidden) {
            go(active.value + 1);
        }
    }, 6000);
});

onBeforeUnmount(() => clearInterval(timer));
</script>
