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

        <div class="row g-4">
            <aside class="col-lg-3">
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
                                <button type="submit" class="btn btn-sm mt-2 d-none d-lg-inline-flex" style="grid-column: 1 / -1">Apply price</button>
                            </form>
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
                        <button class="btn btn-primary flex-fill" @click="applyFilters">Show results</button>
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

                <div v-if="loading" class="row row-cols-2 row-cols-md-3 g-2 g-md-3">
                    <div v-for="n in 6" :key="n" class="col"><div class="rm-skeleton" style="aspect-ratio: 3 / 4.4"></div></div>
                </div>

                <div v-else-if="failed" class="rm-empty">
                    <i class="ti ti-wifi-off"></i>
                    <h2>Products did not load</h2>
                    <p>Check your connection and try again.</p>
                    <button class="btn btn-primary" @click="loadProducts">Try again</button>
                </div>

                <div v-else-if="!products.length" class="rm-empty">
                    <i class="ti ti-search-off"></i>
                    <h2>Nothing matches these filters</h2>
                    <p>Try removing a filter or searching for something broader.</p>
                    <button class="btn btn-primary" @click="resetFilters">Clear filters</button>
                </div>

                <template v-else>
                    <div class="row g-2 g-md-3 mb-4" :class="view === 'list' ? 'row-cols-1 rm-grid-list' : 'row-cols-2 row-cols-md-3'">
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
import { computed, reactive, ref, watch } from 'vue';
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

    return `Showing ${meta.value.from}-${meta.value.to} of ${meta.value.total} products`;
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

function applyOnDesktop() {
    if (window.matchMedia('(min-width: 992px)').matches) {
        applyFilters();
    }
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

    Object.assign(draft, {
        in_stock: query.in_stock === '1',
        on_sale: query.on_sale === '1',
        min_price: query.min_price ? Number(query.min_price) : null,
        max_price: query.max_price ? Number(query.max_price) : null,
        brands: brandSlugs(),
    });

    sort.value = query.sort || 'latest';
    perPage.value = [12, 24, 48].includes(Number(query.per_page)) ? Number(query.per_page) : 24;
}

async function loadContext() {
    const notFound = () => router.replace({ name: 'not-found', params: { pathMatch: route.path.substring(1).split('/') } });

    if (route.name === 'category') {
        try {
            const { data } = await api.get(`/categories/${route.params.slug}`);
            category.value = data.data;
            expanded.value = new Set([category.value.parent_id || category.value.id]);
        } catch {
            notFound();
        }
    }

    if (route.name === 'brand') {
        try {
            const { data } = await api.get(`/brands/${route.params.slug}`);
            brand.value = data.data;
        } catch {
            notFound();
        }
    }

    document.title = `${heading.value} - RevMart`;
}

async function loadProducts() {
    loading.value = true;
    failed.value = false;
    syncFromRoute();

    const params = {
        ...filterQuery(),
        page: route.query.page,
        search: route.query.q,
        category: route.name === 'category' ? route.params.slug : undefined,
        brands: route.name === 'brand' ? route.params.slug : route.query.brands,
        per_page: perPage.value,
    };
    delete params.q;

    try {
        const { data } = await api.get('/products', { params });
        products.value = data.data;
        meta.value = data.meta;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

function goToPage(page) {
    router.push({ query: { ...route.query, page } });
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

catalog.load();
loadContext();
api.get('/brands').then(({ data }) => (brands.value = data.data.filter((item) => item.products_count > 0)));
watch(() => route.query, loadProducts, { immediate: true });
watch(showFilters, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});
</script>
