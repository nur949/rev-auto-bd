<template>
    <div class="page-header mb-3 d-flex justify-content-between align-items-center">
        <h2 class="page-title">Products</h2>
        <RouterLink to="/admin/products/create" class="btn btn-primary"><i class="ti ti-plus me-1"></i>Add Product</RouterLink>
    </div>

    <div class="card">
        <div class="card-body border-bottom py-3">
            <form class="row g-2" @submit.prevent="apply">
                <div class="col-md-5"><input v-model="filters.search" class="form-control" placeholder="Search name or SKU"></div>
                <div class="col-md-4">
                    <select v-model="filters.category_id" class="form-select">
                        <option value="">All categories</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.parent_id ? '- ' : '' }}{{ category.name }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select v-model="filters.stock" class="form-select">
                        <option value="">Any stock</option>
                        <option value="low">Low stock (≤5)</option>
                    </select>
                </div>
                <div class="col-md-1"><button class="btn w-100"><i class="ti ti-search"></i></button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="w-1"></th></tr></thead>
                <tbody>
                    <tr v-if="loading"><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>
                    <tr v-for="product in products" v-else :key="product.id">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img :src="product.image || placeholder" class="admin-thumb" alt="" @error="onImageError">
                                <div style="max-width: 340px">
                                    <div class="text-truncate fw-medium">{{ product.name }}</div>
                                    <div class="text-secondary small">{{ product.sku }} <span v-if="product.is_featured" class="badge bg-yellow-lt ms-1">Featured</span></div>
                                </div>
                            </div>
                        </td>
                        <td class="text-secondary small">{{ product.category?.name }}</td>
                        <td class="text-nowrap">
                            {{ money(product.price) }}
                            <div v-if="product.discount_percent" class="small text-secondary text-decoration-line-through">{{ money(product.regular_price) }}</div>
                        </td>
                        <td><span class="badge" :class="product.stock > 5 ? 'bg-green-lt' : product.stock ? 'bg-yellow-lt' : 'bg-red-lt'">{{ product.stock }}</span></td>
                        <td><span class="badge" :class="product.is_active ? 'bg-green-lt' : 'bg-secondary-lt'">{{ product.is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td class="text-nowrap">
                            <a :href="`/product/${product.slug}`" target="_blank" class="btn btn-icon btn-ghost-secondary btn-sm" title="View"><i class="ti ti-external-link"></i></a>
                            <RouterLink :to="`/admin/products/${product.id}/edit`" class="btn btn-icon btn-ghost-primary btn-sm" title="Edit"><i class="ti ti-edit"></i></RouterLink>
                            <button class="btn btn-icon btn-ghost-danger btn-sm" title="Delete" @click="remove(product)"><i class="ti ti-trash"></i></button>
                        </td>
                    </tr>
                    <tr v-if="!loading && !products.length"><td colspan="6" class="text-center text-secondary py-4">No products found.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><Pagination :meta="meta" @change="(page) => go({ page })" /></div>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage } from '@/api';
import Pagination from '@/components/Pagination.vue';
import { useToastStore } from '@/stores/toast';
import { money, onImageError, placeholder } from '@/utils/format';

const route = useRoute();
const router = useRouter();
const toast = useToastStore();

const loading = ref(true);
const products = ref([]);
const categories = ref([]);
const meta = ref(null);
const filters = reactive({
    search: route.query.search || '',
    category_id: route.query.category_id || '',
    brand_id: route.query.brand_id || '',
    stock: route.query.stock || '',
});

function go(extra = {}) {
    const query = Object.fromEntries(Object.entries({ ...filters, ...extra }).filter(([, value]) => value));
    router.push({ query });
}

function apply() {
    go();
}

async function load() {
    try {
        const { data } = await api.get('/admin/products', { params: route.query });
        products.value = data.data;
        meta.value = data.meta;
    } finally {
        loading.value = false;
    }
}

async function remove(product) {
    if (!confirm(`Delete "${product.name}"? This cannot be undone.`)) {
        return;
    }

    try {
        await api.delete(`/admin/products/${product.id}`);
        toast.success('Product deleted');
        load();
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

api.get('/admin/categories').then(({ data }) => {
    categories.value = data.data;
});
load();
</script>
