<template>
    <div class="rm-lp">
        <div v-if="loading" class="container-xl rm-narrow py-5" aria-busy="true">
            <div class="placeholder-glow"><span class="placeholder col-8 mb-3"></span><span class="placeholder col-12"></span><span class="placeholder col-10"></span></div>
        </div>
        <div v-else-if="!page" class="container-xl rm-narrow">
            <div class="rm-empty">
                <h1 class="h2">This offer has ended</h1>
                <p>Have a look at what is in the shop right now.</p>
                <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
            </div>
        </div>
        <template v-else>
            <section class="rm-lp-hero">
                <div class="container-xl">
                    <div class="rm-lp-hero-grid">
                        <div class="min-w-0">
                            <h1>{{ page.headline || page.title }}</h1>
                            <p v-if="page.sub_headline" class="rm-lp-sub">{{ page.sub_headline }}</p>
                            <div v-if="page.product && page.price" class="rm-lp-price">
                                <strong>{{ money(page.price) }}</strong>
                                <del v-if="page.product.regular_price > page.price">{{ money(page.product.regular_price) }}</del>
                            </div>
                            <div v-if="page.type === 'donation' && page.goal_amount" class="rm-lp-goal">
                                <div class="progress" role="progressbar" :aria-valuenow="goalPercent" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" :style="{ width: `${goalPercent}%` }"></div></div>
                                <p>{{ money(page.raised_amount || 0) }} raised of {{ money(page.goal_amount) }}<template v-if="page.donor_count">, {{ page.donor_count }} people</template></p>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <button v-if="canOrder" type="button" class="btn btn-primary btn-lg" @click="orderNow">{{ page.cta_text }}</button>
                                <a :href="`tel:${store.hotline_tel}`" class="btn btn-outline-dark btn-lg">Call {{ store.hotline_display }}</a>
                            </div>
                            <p v-if="page.product && !page.product.in_stock" class="text-danger mt-2 mb-0">Out of stock right now. Call us and we will tell you when it is back.</p>
                        </div>
                        <div class="min-w-0">
                            <div v-if="embedUrl" class="ratio ratio-16x9 rm-lp-media"><iframe :src="embedUrl" :title="page.title" loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>
                            <img v-else-if="page.product?.image" :src="page.product.image" :alt="page.product.name" class="rm-lp-media" @error="onImageError">
                        </div>
                    </div>
                </div>
            </section>

            <section v-if="page.features.length" class="container-xl rm-narrow">
                <ul class="rm-lp-features">
                    <li v-for="feature in page.features" :key="feature"><i class="ti ti-check" aria-hidden="true"></i>{{ feature }}</li>
                </ul>
            </section>

            <section v-if="page.content" class="container-xl rm-narrow">
                <div class="rm-prose" v-html="safeHtml(page.content)"></div>
            </section>

            <section v-if="canOrder" class="container-xl rm-narrow">
                <div class="rm-lp-cta">
                    <div>
                        <strong>{{ page.product.name }}</strong>
                        <span>Cash on delivery. We call to confirm before sending it.</span>
                    </div>
                    <button type="button" class="btn btn-primary" @click="orderNow">{{ page.cta_text }}</button>
                </div>
            </section>
        </template>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import { useCartStore } from '@/stores/cart';
import { money, onImageError } from '@/utils/format';
import { safeHtml } from '@/utils/shop';
import { store } from '@/utils/store';

const route = useRoute();
const router = useRouter();
const cart = useCartStore();
const page = ref(null);
const loading = ref(true);

const canOrder = computed(() => page.value?.type === 'product' && page.value.product?.in_stock && page.value.product?.has_price);
const goalPercent = computed(() => (page.value?.goal_amount ? Math.min(100, Math.round(((page.value.raised_amount || 0) / page.value.goal_amount) * 100)) : 0));

// The admin form only accepts YouTube links; anything else is ignored here too.
const embedUrl = computed(() => {
    const match = (page.value?.video_url || '').match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);

    return match ? `https://www.youtube-nocookie.com/embed/${match[1]}` : null;
});

function orderNow() {
    cart.add({ ...page.value.product, price: page.value.price }, 1);

    try {
        sessionStorage.setItem('rm_landing', page.value.slug);
    } catch {
        // Without it the order is charged the normal price, and the confirmation call sorts it out.
    }

    router.push({ name: 'checkout' });
}

watch(() => route.params.slug, async (slug) => {
    loading.value = true;

    try {
        const { data } = await api.get(`/landing/${encodeURIComponent(slug)}`);
        page.value = data.data;
        document.title = `${data.data.title} - ${store.name}`;
    } catch {
        page.value = null;
    } finally {
        loading.value = false;
    }
}, { immediate: true });
</script>
