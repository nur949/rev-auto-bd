<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li v-if="category || brand" class="breadcrumb-item"><RouterLink :to="brand ? '/brands' : '/shop'">{{ brand ? 'Brands' : 'Shop' }}</RouterLink></li>
                <li v-if="category?.parent" class="breadcrumb-item"><RouterLink :to="`/category/${category.parent.slug}`">{{ category.parent.name }}</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">{{ heading }}</li>
            </ol>
            <h1>{{ heading }}</h1>
        </div>

        <div class="row g-3 g-lg-4">
            <aside class="col-lg-3 rm-filters-col">
                <div v-if="showFilters" class="rm-backdrop d-lg-none" @click="showFilters = false"></div>
                <div class="rm-sheet" :class="{ open: showFilters }" aria-label="Filters">
                    <div class="rm-sheet-head">
                        <strong>Filters</strong>
                        <button class="rm-icon-btn" aria-label="Close filters" @click="showFilters = false"><i class="ti ti-x"></i></button>
                    </div>

                    <div class="rm-sheet-body rm-filters">
                        <div class="rm-filter">
                            <h3>Availability</h3>
                            <label class="rm-check" :class="{ active: draft.in_stock }"><input v-model="draft.in_stock" type="checkbox" @change="applyOnDesktop">In stock</label>
                            <label class="rm-check" :class="{ active: draft.on_sale }"><input v-model="draft.on_sale" type="checkbox" @change="applyOnDesktop">On sale</label>
                        </div>

                        <div class="rm-filter">
                            <h3>Price (&#2547;)</h3>
                            <form class="rm-price-inputs" @submit.prevent="applyFilters">
                                <input v-model.number="draft.min_price" type="number" min="0" inputmode="numeric" class="form-control" placeholder="Min" aria-label="Minimum price">
                                <span class="text-secondary">to</span>
                                <input v-model.number="draft.max_price" type="number" min="0" inputmode="numeric" class="form-control" placeholder="Max" aria-label="Maximum price">
                            </form>
                            <div class="rm-price-presets">
                                <button
                                    v-for="preset in pricePresets"
                                    :key="preset.label"
                                    type="button"
                                    :class="{ active: draft.min_price === preset.min && draft.max_price === preset.max }"
                                    :aria-pressed="draft.min_price === preset.min && draft.max_price === preset.max"
                                    @click="pickPrice(preset)"
                                >{{ preset.label }}</button>
                            </div>
                        </div>

                        <div class="rm-filter">
                            <h3>Categories</h3>
                            <div class="rm-tree rm-filter-scroll" @click="closeOnLink">
                                <template v-for="item in catalog.categories" :key="item.id">
                                    <div class="d-flex align-items-center">
                                        <RouterLink :to="categoryLink(item)" class="flex-fill" :class="{ active: isCurrentCategory(item) }">{{ item.name }}</RouterLink>
                                        <button
                                            v-if="item.children?.length"
                                            class="rm-tree-toggle"
                                            :aria-label="`${expanded.has(item.id) ? 'Hide' : 'Show'} ${item.name} sub categories`"
                                            :aria-expanded="expanded.has(item.id)"
                                            @click="toggleBranch(item.id)"
                                        >
                                            <i class="ti" :class="expanded.has(item.id) ? 'ti-minus' : 'ti-plus'"></i>
                                        </button>
                                    </div>
                                    <div v-if="expanded.has(item.id)" class="rm-tree-children">
                                        <RouterLink v-for="child in item.children" :key="child.id" :to="categoryLink(child)" :class="{ active: isCurrentCategory(child) }">{{ child.name }}</RouterLink>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div v-if="!brand && brands.length" class="rm-filter">
                            <h3>Brands</h3>
                            <div class="rm-filter-scroll">
                                <label v-for="item in brands" :key="item.id" class="rm-check" :class="{ active: draft.brands.includes(item.slug) }">
                                    <input v-model="draft.brands" type="checkbox" :value="item.slug" @change="applyOnDesktop">
                                    {{ item.name }}<span class="count">{{ item.products_count }}</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="rm-sheet-foot">
                        <button class="btn flex-fill" @click="resetFilters">Clear all</button>
                        <button class="btn btn-primary flex-fill" :disabled="previewCount === 0" @click="applyFilters">
                            <span v-if="previewLoading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                            {{ previewCount === null ? 'Show results' : previewCount === 0 ? 'No matches' : `Show ${previewCount} ${previewCount === 1 ? 'result' : 'results'}` }}
                        </button>
                    </div>
                </div>
            </aside>

            <div class="col-lg-9">
                <div class="rm-toolbar">
                    <button class="btn d-lg-none" @click="showFilters = true">
                        <i class="ti ti-adjustments-horizontal me-1"></i>Filters<span v-if="activeChips.length" class="ms-1">({{ activeChips.length }})</span>
                    </button>
                    <span class="rm-result">{{ resultText }}</span>
                    <select v-model="sort" class="form-select" aria-label="Sort products" @change="setQuery({ sort: sort === 'latest' ? null : sort })">
                        <option value="latest">Newest first</option>
                        <option value="price_asc">Price: low to high</option>
                        <option value="price_desc">Price: high to low</option>
                        <option value="discount">Biggest discount</option>
                        <option value="rating">Top rated</option>
                        <option value="name">Name: A to Z</option>
                    </select>
                    <select v-model.number="perPage" class="form-select d-none d-sm-block" aria-label="Products per page" @change="setQuery({ per_page: perPage === 24 ? null : perPage })">
                        <option :value="12">12 per page</option>
                        <option :value="24">24 per page</option>
                        <option :value="48">48 per page</option>
                    </select>
                    <div class="d-flex gap-1">
                        <button class="rm-icon-btn" :class="{ active: view === 'grid' }" aria-label="Grid view" :aria-pressed="view === 'grid'" @click="setView('grid')"><i class="ti ti-layout-grid"></i></button>
                        <button class="rm-icon-btn" :class="{ active: view === 'list' }" aria-label="List view" :aria-pressed="view === 'list'" @click="setView('list')"><i class="ti ti-list"></i></button>
                    </div>
                </div>

                <div v-if="activeChips.length" class="rm-chips">
                    <span v-for="chip in activeChips" :key="chip.key" class="rm-chip">
                        {{ chip.label }}
                        <button :aria-label="`Remove ${chip.label}`" @click="setQuery(chip.clear)"><i class="ti ti-x"></i></button>
                    </span>
                    <button class="btn btn-sm btn-link px-1" @click="resetFilters">Clear all</button>
                </div>

                <div v-if="loading && !products.length" class="row row-cols-2 row-cols-md-3 g-2 g-md-3">
                    <div v-for="n in 6" :key="n" class="col"><div class="rm-skeleton" style="aspect-ratio: 3 / 4.4"></div></div>
                </div>

                <div v-else-if="failed" class="rm-empty">
                    <h2>Products did not load</h2>
                    <p>Check your connection and try again.</p>
                    <button class="btn btn-dark" @click="loadProducts">Try again</button>
                </div>

                <div v-else-if="!products.length && !loading && category && !activeChips.length" class="rm-empty">
                    <h2>{{ category.name }} is being stocked</h2>
                    <p>We are adding products to this category. Call 01878-740480 if you need something from it today.</p>
                    <RouterLink to="/shop" class="btn btn-dark">Browse all products</RouterLink>
                </div>

                <div v-else-if="!products.length && !loading" class="rm-empty">
                    <h2>Nothing matches these filters</h2>
                    <p>Try removing a filter or searching for something broader.</p>
                    <button class="btn btn-dark" @click="resetFilters">Clear filters</button>
                </div>

                <template v-else>
                    <div class="row g-2 g-md-3 mb-4 rm-results" :class="[view === 'list' ? 'row-cols-1 rm-grid-list' : 'row-cols-2 row-cols-md-3', { 'is-refreshing': loading }]" :aria-busy="loading">
                        <div v-for="product in products" :key="product.id" class="col">
                            <ProductCard :product="product" />
                        </div>
                    </div>
                    <Pagination :meta="meta" @change="goToPage" />
                </template>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import Pagination from '@/components/Pagination.vue';
import ProductCard from '@/components/ProductCard.vue';
import { useCatalogStore } from '@/stores/catalog';
import { money } from '@/utils/format';

const VIEW_KEY = 'rm_shop_view';

const route = useRoute();
const router = useRouter();
const catalog = useCatalogStore();

const loading = ref(true);
const failed = ref(false);
const products = ref([]);
const meta = ref(null);
const category = ref(null);
const brand = ref(null);
const brands = ref([]);
const showFilters = ref(false);
const expanded = ref(new Set());
const sort = ref('latest');
const perPage = ref(24);
const view = ref(readView());
const draft = reactive({ in_stock: false, on_sale: false, min_price: null, max_price: null, brands: [] });
const previewCount = ref(null);
const previewLoading = ref(false);
const pricePresets = [
    { label: 'Under ৳1,000', min: null, max: 1000 },
    { label: '৳1,000 - 3,000', min: 1000, max: 3000 },
    { label: '৳3,000 - 5,000', min: 3000, max: 5000 },
    { label: 'Over ৳5,000', min: 5000, max: null },
];
let productsRequest = null;
let previewRequest = null;
let priceTimer = null;
let previewTimer = null;
let syncing = false;

const heading = computed(() => {
    if (brand.value) {
        return brand.value.name;
    }

    if (category.value) {
        return category.value.name;
    }

    return route.query.q ? `Results for "${route.query.q}"` : 'Shop';
});

const resultText = computed(() => {
    if (!meta.value?.total) {
        return loading.value ? 'Loading products' : 'No products';
    }

    return `Showing ${meta.value.from}-${meta.value.to} of ${meta.value.total} ${meta.value.total === 1 ? 'product' : 'products'}`;
});

const activeChips = computed(() => {
    const query = route.query;
    const chips = [];

    if (query.q) chips.push({ key: 'q', label: `"${query.q}"`, clear: { q: null } });
    if (query.in_stock) chips.push({ key: 'stock', label: 'In stock', clear: { in_stock: null } });
    if (query.on_sale) chips.push({ key: 'sale', label: 'On sale', clear: { on_sale: null } });
    if (query.min_price || query.max_price) {
        const label = `${query.min_price ? money(query.min_price) : money(0)} - ${query.max_price ? money(query.max_price) : 'any'}`;
        chips.push({ key: 'price', label, clear: { min_price: null, max_price: null } });
    }

    for (const slug of brandSlugs()) {
        const name = brands.value.find((item) => item.slug === slug)?.name || slug;
        chips.push({ key: `brand-${slug}`, label: name, clear: { brands: brandSlugs().filter((item) => item !== slug).join(',') || null } });
    }

    return chips;
});

function readView() {
    try {
        return localStorage.getItem(VIEW_KEY) === 'list' ? 'list' : 'grid';
    } catch {
        return 'grid';
    }
}

function setView(value) {
    view.value = value;

    try {
        localStorage.setItem(VIEW_KEY, value);
    } catch {
        // Only a convenience, the default grid still works.
    }
}

function brandSlugs() {
    return route.query.brands ? String(route.query.brands).split(',').filter(Boolean) : [];
}

function categoryLink(item) {
    return { path: `/category/${item.slug}`, query: filterQuery() };
}

function isCurrentCategory(item) {
    return route.name === 'category' && route.params.slug === item.slug;
}

function toggleBranch(id) {
    const next = new Set(expanded.value);
    next.has(id) ? next.delete(id) : next.add(id);
    expanded.value = next;
}

function filterQuery() {
    const keep = ['q', 'in_stock', 'on_sale', 'min_price', 'max_price', 'brands', 'sort', 'per_page'];

    return Object.fromEntries(Object.entries(route.query).filter(([key]) => keep.includes(key)));
}

function setQuery(changes) {
    const query = { ...route.query, ...changes };
    delete query.page;

    for (const [key, value] of Object.entries(query)) {
        if (value === null || value === '' || value === undefined) {
            delete query[key];
        }
    }

    router.push({ query });
}

function applyFilters() {
    showFilters.value = false;

    setQuery({
        in_stock: draft.in_stock ? '1' : null,
        on_sale: draft.on_sale ? '1' : null,
        min_price: draft.min_price || null,
        max_price: draft.max_price || null,
        brands: draft.brands.length ? draft.brands.join(',') : null,
    });
}

function isDesktop() {
    return window.matchMedia('(min-width: 992px)').matches;
}

// Desktop filters apply at once. On phones they collect in the sheet until "Show results".
function applyOnDesktop() {
    if (isDesktop()) {
        applyFilters();
    }
}

function pickPrice(preset) {
    const isActive = draft.min_price === preset.min && draft.max_price === preset.max;
    draft.min_price = isActive ? null : preset.min;
    draft.max_price = isActive ? null : preset.max;
    clearTimeout(priceTimer);
    applyOnDesktop();
}

function resetFilters() {
    showFilters.value = false;
    router.push({ query: {} });
}

function closeOnLink(event) {
    if (event.target.closest('a')) {
        showFilters.value = false;
    }
}

function syncFromRoute() {
    const query = route.query;
    syncing = true;

    Object.assign(draft, {
        in_stock: query.in_stock === '1',
        on_sale: query.on_sale === '1',
        min_price: query.min_price ? Number(query.min_price) : null,
        max_price: query.max_price ? Number(query.max_price) : null,
        brands: brandSlugs(),
    });

    sort.value = query.sort || 'latest';
    perPage.value = [12, 24, 48].includes(Number(query.per_page)) ? Number(query.per_page) : 24;
    nextTick(() => (syncing = false));
}

// Request parameters for the current page context, with filter values from the URL or from the sheet draft.
function productParams(filters) {
    const params = {
        ...filterQuery(),
        ...filters,
        search: route.query.q,
        category: route.name === 'category' ? route.params.slug : undefined,
    };

    if (route.name === 'brand') {
        params.brands = route.params.slug;
    }

    delete params.q;

    return params;
}

function draftFilters() {
    return {
        in_stock: draft.in_stock ? 1 : undefined,
        on_sale: draft.on_sale ? 1 : undefined,
        min_price: draft.min_price || undefined,
        max_price: draft.max_price || undefined,
        brands: draft.brands.length ? draft.brands.join(',') : undefined,
    };
}

async function loadPreviewCount() {
    previewRequest?.abort();
    previewRequest = new AbortController();
    previewLoading.value = true;

    try {
        const { data } = await api.get('/products', { params: { ...productParams(draftFilters()), per_page: 1 }, signal: previewRequest.signal });
        previewCount.value = data.meta.total;
    } catch (error) {
        if (error.name !== 'CanceledError') {
            previewCount.value = null;
        }
    } finally {
        previewLoading.value = false;
    }
}

// The view stays mounted across shop, category and brand pages; it ignores the route change that leaves them.
function isListingRoute() {
    return ['shop', 'category', 'brand'].includes(route.name);
}

// The old heading stays until the new category or brand arrives, so switching never flashes "Shop".
async function loadContext() {
    if (!isListingRoute()) {
        return;
    }

    const notFound = () => router.replace({ name: 'not-found', params: { pathMatch: route.path.substring(1).split('/') } });
    const slug = route.params.slug;

    try {
        if (route.name === 'category') {
            const { data } = await api.get(`/categories/${slug}`);

            if (route.params.slug === slug) {
                category.value = data.data;
                brand.value = null;
                expanded.value = new Set([category.value.parent_id || category.value.id]);
            }
        } else if (route.name === 'brand') {
            const { data } = await api.get(`/brands/${slug}`);

            if (route.params.slug === slug) {
                brand.value = data.data;
                category.value = null;
            }
        } else {
            category.value = null;
            brand.value = null;
        }
    } catch {
        notFound();

        return;
    }

    document.title = `${heading.value} - Rev Auto BD`;
}

// The grid stays on screen, dimmed, while the next result set loads; a newer filter change cancels the older request.
async function loadProducts() {
    if (!isListingRoute()) {
        return;
    }

    productsRequest?.abort();
    productsRequest = new AbortController();
    loading.value = true;
    failed.value = false;
    syncFromRoute();

    try {
        const { data } = await api.get('/products', {
            params: { ...productParams({}), page: route.query.page, per_page: perPage.value },
            signal: productsRequest.signal,
        });
        products.value = data.data;
        meta.value = data.meta;
        loading.value = false;
    } catch (error) {
        if (error.name !== 'CanceledError') {
            failed.value = true;
            loading.value = false;
        }
    }
}

function goToPage(page) {
    router.push({ query: { ...route.query, page } });
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

catalog.load();
api.get('/brands').then(({ data }) => (brands.value = data.data.filter((item) => item.products_count > 0)));
watch(() => [route.name, route.params.slug], loadContext, { immediate: true });
watch(() => route.fullPath, loadProducts, { immediate: true });
watch(showFilters, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
    previewCount.value = open ? meta.value?.total ?? null : null;
});

watch(() => [draft.min_price, draft.max_price], () => {
    if (syncing || !isDesktop()) {
        return;
    }

    clearTimeout(priceTimer);
    priceTimer = setTimeout(applyFilters, 700);
});

watch(draft, () => {
    if (syncing || !showFilters.value) {
        return;
    }

    clearTimeout(previewTimer);
    previewTimer = setTimeout(loadPreviewCount, 300);
});

onBeforeUnmount(() => {
    clearTimeout(priceTimer);
    clearTimeout(previewTimer);
    productsRequest?.abort();
    previewRequest?.abort();
    document.body.style.overflow = '';
});
</script>
