<template>
    <form class="rm-search" :class="variant" role="search" @submit.prevent="submit" @focusout="onFocusOut">
        <input
            ref="input"
            v-model="query"
            type="search"
            :placeholder="placeholder"
            aria-label="Search products"
            autocomplete="off"
            role="combobox"
            :aria-expanded="open"
            aria-controls="rm-suggest"
            :aria-activedescendant="activeIndex >= 0 ? `rm-suggest-${activeIndex}` : undefined"
            @focus="onFocus"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.esc="close"
        >
        <button type="submit" aria-label="Search">
            <span v-if="loading" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            <i v-else class="ti ti-search"></i>
        </button>

        <div v-if="open" id="rm-suggest" class="rm-suggest" role="listbox">
            <template v-if="query.trim().length < 2">
                <template v-if="recent.length">
                    <div class="rm-suggest-head">
                        <p class="rm-suggest-label">Recent searches</p>
                        <button type="button" class="rm-suggest-clear" @mousedown.prevent="clearRecent">Clear</button>
                    </div>
                    <div class="rm-suggest-chips">
                        <button v-for="term in recent" :key="term" type="button" @mousedown.prevent="useTerm(term)">
                            <i class="ti ti-history"></i>{{ term }}
                        </button>
                    </div>
                </template>

                <p class="rm-suggest-label">Popular searches</p>
                <div v-if="popular.length" class="rm-suggest-chips">
                    <button v-for="term in popular" :key="`${term.type}-${term.slug}`" type="button" @mousedown.prevent="useTerm(term.name)">
                        <i class="ti" :class="term.type === 'brand' ? 'ti-award' : 'ti-category'"></i>{{ term.name }}<small>{{ term.count }}</small>
                    </button>
                </div>
                <div v-else class="rm-suggest-chips" aria-hidden="true">
                    <span v-for="n in 4" :key="n" class="rm-skeleton rm-suggest-chip-skeleton"></span>
                </div>
            </template>

            <template v-else-if="results">
                <div v-if="results.categories.length || results.brands.length" class="rm-suggest-chips">
                    <RouterLink v-for="category in results.categories" :key="`c${category.id}`" :to="`/category/${category.slug}`" @click="close">
                        <i class="ti ti-category"></i>{{ category.name }}
                    </RouterLink>
                    <RouterLink v-for="brand in results.brands" :key="`b${brand.id}`" :to="`/brand/${brand.slug}`" @click="close">
                        <i class="ti ti-award"></i>{{ brand.name }}
                    </RouterLink>
                </div>

                <RouterLink
                    v-for="(product, index) in results.products"
                    :id="`rm-suggest-${index}`"
                    :key="product.id"
                    :to="`/product/${product.slug}`"
                    class="rm-suggest-item"
                    :class="{ active: index === activeIndex }"
                    role="option"
                    :aria-selected="index === activeIndex"
                    @click="close"
                    @mouseenter="activeIndex = index"
                >
                    <img :src="product.image || imagePlaceholder" alt="" @error="onImageError">
                    <span class="rm-suggest-name" v-html="highlight(product.name)"></span>
                    <span class="rm-suggest-price">
                        <template v-if="!product.in_stock"><small>Out of stock</small></template>
                        <template v-else-if="product.has_price">{{ money(product.price) }}</template>
                        <small v-else>Call for price</small>
                    </span>
                </RouterLink>

                <p v-if="!results.products.length" class="rm-suggest-empty">No products match "{{ query.trim() }}". Try a brand or a shorter word.</p>
                <button v-else type="submit" class="rm-suggest-all">See all {{ results.total }} results<i class="ti ti-arrow-right"></i></button>
            </template>
        </div>
    </form>
</template>

<script>
const RECENT_KEY = 'rm_recent_searches';
const RECENT_LIMIT = 5;

// Module scope: the desktop and mobile search boxes share one request, so the list is fetched once per visit.
let popularRequest = null;
</script>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import { money, onImageError, placeholder as imagePlaceholder } from '@/utils/format';

defineProps({
    placeholder: { type: String, default: 'Search products' },
    variant: { type: String, default: '' },
});

const emit = defineEmits(['done']);

const route = useRoute();
const router = useRouter();
const input = ref(null);
const query = ref(route.query.q || '');
const results = ref(null);
const loading = ref(false);
const open = ref(false);
const activeIndex = ref(-1);
const popular = ref([]);
const recent = ref(readRecent());
let timer = null;
let controller = null;
let fetchNow = false;

const hasPanel = computed(() => query.value.trim().length < 2 || results.value !== null);

watch(() => route.query.q, (value) => {
    query.value = value || '';
});

watch(query, (value) => {
    clearTimeout(timer);
    activeIndex.value = -1;
    const term = value.trim();

    if (term.length < 2) {
        controller?.abort();
        results.value = null;
        loading.value = false;
        open.value = document.activeElement === input.value;

        return;
    }

    // A tapped chip searches at once; typing waits for a short pause.
    timer = setTimeout(() => fetchSuggestions(term), fetchNow ? 0 : 220);
    fetchNow = false;
});

function readRecent() {
    try {
        const terms = JSON.parse(localStorage.getItem(RECENT_KEY));

        return Array.isArray(terms) ? terms.filter((term) => typeof term === 'string').slice(0, RECENT_LIMIT) : [];
    } catch {
        return [];
    }
}

function rememberSearch(term) {
    recent.value = [term, ...recent.value.filter((item) => item.toLowerCase() !== term.toLowerCase())].slice(0, RECENT_LIMIT);

    try {
        localStorage.setItem(RECENT_KEY, JSON.stringify(recent.value));
    } catch {
        // Private mode: recent searches just are not kept.
    }
}

function clearRecent() {
    recent.value = [];

    try {
        localStorage.removeItem(RECENT_KEY);
    } catch {
        // Nothing stored to clear.
    }
}

async function loadPopular() {
    if (popular.value.length) {
        return;
    }

    popularRequest ??= api.get('/search/popular').then(({ data }) => data.terms).catch(() => {
        popularRequest = null;

        return [];
    });

    popular.value = await popularRequest;
}

function onFocus() {
    open.value = hasPanel.value;
    loadPopular();
}

// Only the newest request may update the list, so slow replies never overwrite what the customer typed last.
async function fetchSuggestions(term) {
    controller?.abort();
    controller = new AbortController();
    loading.value = true;

    try {
        const { data } = await api.get('/search/suggest', { params: { q: term }, signal: controller.signal });
        results.value = data;
        open.value = document.activeElement === input.value;
    } catch (error) {
        if (error.name !== 'CanceledError') {
            results.value = null;
        }
    } finally {
        loading.value = false;
    }
}

function move(step) {
    const count = results.value?.products.length || 0;

    if (!count) {
        return;
    }

    open.value = true;
    activeIndex.value = (activeIndex.value + step + count) % count;
}

function submit() {
    const active = results.value?.products[activeIndex.value];

    if (open.value && active) {
        router.push(`/product/${active.slug}`);
    } else {
        const term = query.value.trim();

        if (term) {
            rememberSearch(term);
        }

        router.push({ name: 'shop', query: term ? { q: term } : {} });
    }

    close();
}

function useTerm(term) {
    fetchNow = true;
    query.value = term;
    input.value?.focus();
}

function close() {
    open.value = false;
    activeIndex.value = -1;
    input.value?.blur();
    emit('done');
}

function onFocusOut(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        open.value = false;
    }
}

function escapeHtml(text) {
    return text.replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
}

// Names are escaped first, so only the <mark> tags added here reach v-html.
function highlight(name) {
    const words = query.value.trim().split(/\s+/).filter((word) => word.length > 1).map((word) => word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
    const safe = escapeHtml(name);

    return words.length ? safe.replace(new RegExp(`(${words.map(escapeHtml).join('|')})`, 'gi'), '<mark>$1</mark>') : safe;
}

function focus() {
    input.value?.focus();
}

defineExpose({ focus });

onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>
