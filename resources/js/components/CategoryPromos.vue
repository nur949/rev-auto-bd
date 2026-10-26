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
                    <h3>{{ headline }}</h3>
                    <span class="rm-promo-cta">Shop {{ category.name }}</span>
                </div>
                <img :src="category.image || placeholder" alt="" loading="lazy" @error="onImageError">
            </RouterLink>

            <RouterLink v-else :to="`/product/${highlight.slug}`" class="rm-promo rm-promo-dark" @click="rememberProduct(highlight)">
                <div class="rm-promo-copy">
                    <h3>{{ highlight.name }}</h3>
                    <p v-if="highlight.has_price">
                        <strong>{{ money(highlight.price) }}</strong>
                        <s v-if="highlight.discount_percent">{{ money(highlight.regular_price) }}</s>
                        <span v-if="highlight.discount_percent" class="rm-promo-off">{{ highlight.discount_percent }}% off</span>
                    </p>
                    <p v-else><strong>Call for price</strong></p>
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
});

// Admin uploads come first. Empty slots are filled from the catalogue so the row never looks unfinished.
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

// The rail heading already names the category, so the promo says what is inside it instead.
const headline = computed(() => {
    const children = (props.category.children || []).slice(0, 3).map((child) => child.name);

    if (children.length) {
        return children.join(', ') + (props.category.children.length > 3 ? ' and more' : '');
    }

    return `${props.category.products_count} ${props.category.products_count === 1 ? 'item' : 'items'} in stock, ready to ship`;
});
</script>
