<template>
    <div class="container-xl">
        <div v-if="loading" class="text-center py-6"><div class="spinner-border text-primary"></div></div>

        <template v-else>
            <div class="row g-3 mb-3">
                <div class="col-lg-8">
                    <div class="rm-hero">
                        <div
                            v-for="(slide, index) in slides"
                            :key="index"
                            class="rm-hero-slide"
                            :class="{ active: index === active }"
                            :aria-hidden="index !== active"
                        >
                            <img :src="slide.image" alt="" class="rm-hero-photo" :style="{ objectPosition: slide.position }" :loading="index ? 'lazy' : 'eager'">
                            <div class="rm-hero-copy">
                                <span class="rm-hero-eyebrow">{{ slide.tag }}</span>
                                <h2 class="mb-2">{{ slide.title }}</h2>
                                <p class="mb-3">{{ slide.text }}</p>
                                <RouterLink :to="slide.link" class="btn btn-primary">{{ slide.cta }} <i class="ti ti-arrow-right ms-1"></i></RouterLink>
                            </div>
                        </div>
                        <div class="rm-hero-dots">
                            <button v-for="(slide, index) in slides" :key="index" :class="{ active: index === active }" :aria-label="`Show slide ${index + 1}`" @click="active = index"></button>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="row g-3 h-100">
                        <div class="col-6 col-lg-12">
                            <RouterLink to="/shop?sort=discount" class="rm-promo h-100">
                                <img src="/images/banners/car-care.jpg" alt="" class="rm-promo-photo" style="object-position: 50% 60%">
                                <span class="rm-promo-badge">Up to {{ maxDiscount }}% off</span>
                                <div class="small opacity-75">This week's markdowns</div>
                                <div class="rm-promo-title">Wash, wax &amp; save</div>
                            </RouterLink>
                        </div>
                        <div class="col-6 col-lg-12">
                            <RouterLink to="/category/engine-oil" class="rm-promo h-100">
                                <img src="/images/banners/performance.jpg" alt="" class="rm-promo-photo" style="object-position: 70% 70%">
                                <div class="small opacity-75">Service due?</div>
                                <div class="rm-promo-title">Engine oil &amp; filters</div>
                            </RouterLink>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rm-promise mb-4">
                <div><i class="ti ti-truck-delivery"></i><div><strong>Fast delivery</strong><span>1-2 days in Dhaka</span></div></div>
                <div><i class="ti ti-cash"></i><div><strong>Cash on delivery</strong><span>Check first, then pay</span></div></div>
                <div><i class="ti ti-rosette-discount-check"></i><div><strong>Genuine stock</strong><span>Sourced from trusted importers</span></div></div>
                <div><i class="ti ti-message-circle"></i><div><strong>Real humans</strong><span>Call us 10am-10pm</span></div></div>
            </div>

            <section class="rm-section">
                <div class="rm-section-head">
                    <div>
                        <h3 class="rm-section-title">Shop by category</h3>
                        <p class="rm-section-sub">Everything your car needs, sorted.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="rm-round-btn" aria-label="Previous categories" @click="slideCategories(-1)"><i class="ti ti-chevron-left"></i></button>
                        <button class="rm-round-btn" aria-label="Next categories" @click="slideCategories(1)"><i class="ti ti-chevron-right"></i></button>
                    </div>
                </div>
                <div ref="categoryTrack" class="rm-cat-carousel" @mouseenter="pauseCategories = true" @mouseleave="pauseCategories = false" @touchstart.passive="pauseCategories = true">
                    <RouterLink v-for="category in data.categories" :key="category.id" :to="`/category/${category.slug}`" class="rm-cat-tile">
                        <div class="rm-cat-img">
                            <img v-if="category.image" :src="category.image" :alt="category.name" loading="lazy" @error="onImageError">
                            <i v-else class="ti ti-car fs-1 text-secondary"></i>
                        </div>
                        <span class="small">{{ category.name }}</span>
                    </RouterLink>
                </div>
            </section>

            <ProductSection
                v-if="data.deals.length"
                title="Deals worth grabbing"
                subtitle="Biggest price drops right now - while stock lasts."
                link="/shop?sort=discount"
                :products="data.deals"
            />

            <section v-if="data.lubricants?.products.length" class="rm-section rm-lube">
                <div class="row g-3 align-items-end mb-3 position-relative" style="z-index: 1">
                    <div class="col-lg-7">
                        <div class="small text-uppercase fw-semibold mb-1" style="color: #ffb37a; letter-spacing: .06em">Engine Oil &amp; Lubricants</div>
                        <h2>Keep your engine happy</h2>
                        <p class="mb-0">Full synthetic, semi synthetic and mineral oils, plus brake fluid, coolant and additives. Not sure which grade? Check your owner's manual, then pick it below.</p>
                    </div>
                    <div class="col-lg-5">
                        <div class="small mb-2 opacity-75">Shop by viscosity</div>
                        <div class="d-flex flex-wrap gap-2">
                            <RouterLink v-for="grade in grades" :key="grade" :to="{ name: 'shop', query: { q: grade } }" class="rm-chip">{{ grade }}</RouterLink>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mb-3 position-relative" style="z-index: 1">
                    <RouterLink v-for="category in data.lubricants.categories" :key="category.id" :to="`/category/${category.slug}`" class="rm-chip">
                        <i class="ti ti-droplet-filled"></i>{{ category.name }}
                    </RouterLink>
                </div>
                <div class="rm-row-scroll">
                    <ProductCard v-for="product in data.lubricants.products" :key="product.id" :product="product" />
                </div>
            </section>

            <ProductSection
                v-if="data.featured.length"
                title="Picked by our team"
                subtitle="Things we'd put in our own cars."
                link="/shop?featured=1"
                :products="data.featured"
            />

            <section class="rm-section">
                <div class="rm-section-head">
                    <div>
                        <h3 class="rm-section-title">Ordering is simple</h3>
                        <p class="rm-section-sub">No advance payment, no hassle.</p>
                    </div>
                </div>
                <div class="rm-steps">
                    <div class="rm-step"><span class="rm-step-num">1</span><div><strong>Add to cart</strong><p>Browse, compare and add what fits your car. No account needed.</p></div></div>
                    <div class="rm-step"><span class="rm-step-num">2</span><div><strong>We call to confirm</strong><p>Our team calls you to confirm the order and delivery time.</p></div></div>
                    <div class="rm-step"><span class="rm-step-num">3</span><div><strong>Pay on delivery</strong><p>Check the product at your door, then pay the rider in cash.</p></div></div>
                </div>
            </section>

            <ProductSection
                v-for="section in data.sections"
                :key="section.category.id"
                :title="section.category.name"
                :link="`/category/${section.category.slug}`"
                :products="section.products"
            />
        </template>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import api from '@/api';
import ProductCard from '@/components/ProductCard.vue';
import ProductSection from '@/components/ProductSection.vue';
import { onImageError } from '@/utils/format';

const loading = ref(true);
const data = ref({ categories: [], featured: [], deals: [], sections: [], lubricants: null });
const active = ref(0);
const categoryTrack = ref(null);
const pauseCategories = ref(false);
const grades = ['0W-20', '5W-30', '5W-40', '10W-40', '20W-50'];
let timer = null;
let categoryTimer = null;

const slides = [
    {
        tag: 'Modifications',
        title: 'Make it look like yours',
        text: 'Spoilers, body kits and the little details that turn heads on the road.',
        cta: 'Explore mods',
        image: '/images/banners/modifications.jpg',
        position: '60% 55%',
        link: '/category/modifications',
    },
    {
        tag: 'LED & Lighting',
        title: 'Light up every night drive',
        text: 'Ambient cabin lights, brighter headlights and fog lamps that actually help.',
        cta: 'Shop lighting',
        image: '/images/banners/led-and-lighting.jpg',
        position: '50% 55%',
        link: '/category/led-and-lighting',
    },
    {
        tag: 'Car Interior',
        title: 'Comfort for the long Dhaka jam',
        text: 'Seat covers, cushions, organisers and steering covers for a cabin you enjoy.',
        cta: 'Upgrade interior',
        image: '/images/banners/car-interior.jpg',
        position: '50% 50%',
        link: '/category/car-interior',
    },
];

const maxDiscount = computed(() => Math.max(10, ...data.value.deals.map((product) => product.discount_percent)));

function slideCategories(direction) {
    const track = categoryTrack.value;

    if (!track) {
        return;
    }

    const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
    const atStart = track.scrollLeft <= 4;

    if (direction > 0 && atEnd) {
        track.scrollTo({ left: 0, behavior: 'smooth' });
    } else if (direction < 0 && atStart) {
        track.scrollTo({ left: track.scrollWidth, behavior: 'smooth' });
    } else {
        track.scrollBy({ left: direction * track.clientWidth * 0.8, behavior: 'smooth' });
    }
}

onMounted(async () => {
    try {
        const response = await api.get('/home');
        data.value = response.data;
    } finally {
        loading.value = false;
    }

    timer = setInterval(() => {
        active.value = (active.value + 1) % slides.length;
    }, 6000);

    categoryTimer = setInterval(() => {
        if (!pauseCategories.value) {
            slideCategories(1);
        }
    }, 4000);
});

onBeforeUnmount(() => {
    clearInterval(timer);
    clearInterval(categoryTimer);
});
</script>
