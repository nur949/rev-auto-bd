<template>
    <div class="container-xl">
        <ol class="breadcrumb mb-3">
            <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
            <li v-if="category?.parent" class="breadcrumb-item"><RouterLink :to="`/category/${category.parent.slug}`">{{ category.parent.name }}</RouterLink></li>
            <li class="breadcrumb-item active">{{ heading }}</li>
        </ol>

        <div class="row g-4">
            <aside class="col-lg-3">
                <div class="offcanvas-lg offcanvas-start" :class="{ show: showFilters }" tabindex="-1" aria-label="Filters">
                <div class="offcanvas-header d-lg-none border-bottom">
                    <h3 class="m-0">Filter &amp; categories</h3>
                    <button type="button" class="btn-close" aria-label="Close" @click="showFilters = false"></button>
                </div>
                <div class="offcanvas-body d-block p-3 p-lg-0" @click="closeOnLink">
                <div class="card border-0 mb-3">
                    <div class="card-header"><h3 class="card-title">{{ category ? 'Sub Categories' : 'Categories' }}</h3></div>
                    <div class="list-group list-group-flush overflow-auto" style="max-height: 360px">
                        <template v-if="category">
                            <RouterLink v-if="category.parent" :to="`/category/${category.parent.slug}`" class="list-group-item list-group-item-action small">
                                <i class="ti ti-arrow-left me-1"></i>All {{ category.parent.name }}
                            </RouterLink>
                            <RouterLink v-for="child in category.children" :key="child.id" :to="`/category/${child.slug}`" class="list-group-item list-group-item-action small">
                                {{ child.name }}
                            </RouterLink>
                            <div v-if="!category.children?.length && !category.parent" class="list-group-item small text-secondary">No sub categories</div>
                        </template>
                        <template v-else>
                            <RouterLink v-for="item in catalog.categories" :key="item.id" :to="`/category/${item.slug}`" class="list-group-item list-group-item-action small">
                                {{ item.name }}
                            </RouterLink>
                        </template>
                    </div>
                </div>

                <div class="card border-0">
                    <div class="card-header"><h3 class="card-title">Filter</h3></div>
                    <div class="card-body">
                        <label class="form-label">Price (৳)</label>
                        <div class="row g-2 mb-3">
                            <div class="col"><input v-model.number="filters.min_price" type="number" min="0" class="form-control form-control-sm" placeholder="Min"></div>
                            <div class="col"><input v-model.number="filters.max_price" type="number" min="0" class="form-control form-control-sm" placeholder="Max"></div>
                        </div>
                        <label class="form-check form-switch mb-3">
                            <input v-model="filters.in_stock" class="form-check-input" type="checkbox">
                            <span class="form-check-label">In stock only</span>
                        </label>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary btn-sm flex-fill" @click="applyFilters">Apply</button>
                            <button class="btn btn-sm" @click="resetFilters">Reset</button>
                        </div>
                    </div>
                </div>
                </div>
                </div>
                <div v-if="showFilters" class="offcanvas-backdrop fade show d-lg-none" @click="showFilters = false"></div>
            </aside>

            <div class="col-lg-9">
                <div class="card border-0 mb-3">
                    <div class="card-body py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="min-w-0">
                            <h2 class="m-0 fs-2 text-truncate">{{ heading }}</h2>
                            <div class="text-secondary small">{{ meta?.total ?? 0 }} {{ meta?.total === 1 ? 'product' : 'products' }}</div>
                        </div>
                        <div class="d-flex gap-2 ms-auto">
                        <button class="btn btn-sm d-lg-none" @click="showFilters = true"><i class="ti ti-adjustments-horizontal me-1"></i>Filter</button>
                        <select v-model="filters.sort" class="form-select form-select-sm w-auto" aria-label="Sort products" @change="applyFilters">
                            <option value="latest">Newest first</option>
                            <option value="price_asc">Price: low to high</option>
                            <option value="price_desc">Price: high to low</option>
                            <option value="discount">Biggest discount</option>
                            <option value="name">Name A-Z</option>
                        </select>
                        </div>
                    </div>
                </div>

                <div v-if="loading" class="text-center py-6"><div class="spinner-border text-primary"></div></div>

                <div v-else-if="!products.length" class="empty bg-white rounded">
                    <div class="empty-icon"><i class="ti ti-mood-empty fs-1"></i></div>
                    <p class="empty-title">No products found</p>
                    <p class="empty-subtitle text-secondary">Try another category or adjust your filters.</p>
                    <div class="empty-action"><RouterLink to="/shop" class="btn btn-primary">Browse all products</RouterLink></div>
                </div>

                <template v-else>
                    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-md-3 mb-4">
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

const route = useRoute();
const router = useRouter();
const catalog = useCatalogStore();

const loading = ref(true);
const products = ref([]);
const meta = ref(null);
const category = ref(null);
const showFilters = ref(false);

function closeOnLink(event) {
    if (event.target.closest('a')) {
        showFilters.value = false;
    }
}
const filters = reactive({ sort: 'latest', min_price: null, max_price: null, in_stock: false });

const heading = computed(() => {
    if (category.value) {
        return category.value.name;
    }

    if (route.query.q) {
        return `Search: "${route.query.q}"`;
    }

    return route.query.featured ? 'Featured Products' : 'All Products';
});

async function loadCategory() {
    if (!route.params.slug) {
        return;
    }

    try {
        const { data } = await api.get(`/categories/${route.params.slug}`);
        category.value = data.data;
    } catch {
        router.replace({ name: 'not-found', params: { pathMatch: route.path.substring(1).split('/') } });
    }
}

async function loadProducts() {
    loading.value = true;

    Object.assign(filters, {
        sort: route.query.sort || 'latest',
        min_price: route.query.min_price ? Number(route.query.min_price) : null,
        max_price: route.query.max_price ? Number(route.query.max_price) : null,
        in_stock: route.query.in_stock === '1',
    });

    const params = {
        ...route.query,
        search: route.query.q,
        category: route.params.slug,
        per_page: 24,
    };
    delete params.q;

    try {
        const { data } = await api.get('/products', { params });
        products.value = data.data;
        meta.value = data.meta;
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    showFilters.value = false;

    const query = { ...route.query, sort: filters.sort };
    delete query.page;

    for (const key of ['min_price', 'max_price']) {
        filters[key] ? (query[key] = filters[key]) : delete query[key];
    }

    filters.in_stock ? (query.in_stock = '1') : delete query.in_stock;

    if (query.sort === 'latest') {
        delete query.sort;
    }

    router.push({ query });
}

function resetFilters() {
    router.push({ query: route.query.q ? { q: route.query.q } : {} });
}

function goToPage(page) {
    router.push({ query: { ...route.query, page } });
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

catalog.load();
loadCategory();
watch(() => route.query, loadProducts, { immediate: true });
</script>
