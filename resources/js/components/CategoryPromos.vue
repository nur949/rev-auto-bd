<template>
    <div class="rm-promos">
        <template v-for="tile in tiles" :key="tile.key">
            <component
                :is="tile.link?.startsWith('/') ? 'RouterLink' : 'a'"
                v-if="tile.type === 'banner'"
                v-bind="tile.link?.startsWith('/') ? { to: tile.link } : { href: tile.link || undefined }"
                class="rm-promo rm-promo-image"
            >
                <img :src="tile.image" :alt="tile.title" loading="lazy">
            </component>

            <RouterLink v-else-if="tile.type === 'category'" :to="`/category/${category.slug}`" class="rm-promo rm-promo-light">
                <div class="rm-promo-copy">
                    <span v-if="brandNames.length" class="rm-promo-brands">{{ brandNames.join(' / ') }}</span>
                    <h3>{{ category.name }}</h3>
                    <span class="rm-promo-btn">Shop now <i class="ti ti-arrow-right" aria-hidden="true"></i></span>
                </div>
                <div class="rm-promo-art">
                    <img :src="category.image || placeholder" alt="" loading="lazy" @error="onImageError">
                </div>
            </RouterLink>

            <RouterLink v-else :to="`/product/${highlight.slug}`" class="rm-promo rm-promo-dark" @click="rememberProduct(highlight)">
                <div class="rm-promo-copy">
                    <span v-if="highlight.discount_percent && highlight.has_price" class="rm-promo-deal">-{{ highlight.discount_percent }}%</span>
                    <span v-else class="rm-promo-new">New in {{ category.name }}</span>
                    <h3>{{ highlight.name }}</h3>
                    <p v-if="highlight.has_price" class="rm-promo-price">
                        <strong>{{ money(highlight.price) }}</strong>
                        <s v-if="highlight.discount_percent">{{ money(highlight.regular_price) }}</s>
                    </p>
                    <p v-else class="rm-promo-price"><strong>Call for price</strong></p>
                    <span class="rm-promo-link">See the deal <i class="ti ti-arrow-right" aria-hidden="true"></i></span>
                </div>
                <div class="rm-promo-product">
                    <img :src="highlight.image || placeholder" alt="" loading="lazy" @error="onImageError">
                </div>
            </RouterLink>
        </template>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { money, onImageError, placeholder } from '@/utils/format';
import { rememberProduct } from '@/utils/preview';

const props = defineProps({
    category: { type: Object, required: true },
    promos: { type: Array, default: () => [] },
    highlight: { type: Object, default: null },
    brandNames: { type: Array, default: () => [] },
});

// Admin uploads come first; empty slots are filled from the catalogue so every rail gets two mini banners.
const tiles = computed(() => {
    const tiles = props.promos.slice(0, 2).map((banner) => ({ ...banner, key: `banner-${banner.id}`, type: 'banner' }));

    if (tiles.length < 2) {
        tiles.push({ key: 'category', type: 'category' });
    }

    if (tiles.length < 2 && props.highlight) {
        tiles.push({ key: 'highlight', type: 'highlight' });
    }

    return tiles;
});
</script>
