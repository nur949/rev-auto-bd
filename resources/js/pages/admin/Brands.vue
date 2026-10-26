<template>
    <div class="page-header mb-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h2 class="page-title">Brands</h2>
        <button class="btn btn-primary" @click="openForm()"><i class="ti ti-plus me-1"></i>Add brand</button>
    </div>

    <div class="card">
        <div class="card-body border-bottom py-3">
            <input v-model="search" class="form-control" placeholder="Filter brands" aria-label="Filter brands">
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Brand</th><th>Slug</th><th class="text-end">Products</th><th class="text-end">Order</th><th>Status</th><th class="w-1"></th></tr></thead>
                <tbody>
                    <tr v-if="loading"><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>
                    <tr v-else-if="!filtered.length"><td colspan="6" class="text-center text-secondary py-4">No brands found.</td></tr>
                    <tr v-for="brand in filtered" :key="brand.id">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img v-if="brand.logo" :src="brand.logo" class="admin-thumb" alt="">
                                <span v-else class="admin-thumb d-inline-flex align-items-center justify-content-center text-secondary"><i class="ti ti-photo-off"></i></span>
                                <span class="fw-semibold">{{ brand.name }}</span>
                            </div>
                        </td>
                        <td class="text-secondary small">{{ brand.slug }}</td>
                        <td class="text-end">
                            <RouterLink :to="{ name: 'admin.products', query: { brand_id: brand.id } }">{{ brand.products_count }}</RouterLink>
                        </td>
                        <td class="text-end">{{ brand.sort_order }}</td>
                        <td><span class="badge" :class="brand.is_active ? 'bg-green-lt' : 'bg-secondary-lt'">{{ brand.is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td class="text-nowrap">
                            <button class="btn btn-icon btn-ghost-primary btn-sm" :aria-label="`Edit ${brand.name}`" @click="openForm(brand)"><i class="ti ti-edit"></i></button>
                            <button class="btn btn-icon btn-ghost-danger btn-sm" :aria-label="`Delete ${brand.name}`" @click="remove(brand)"><i class="ti ti-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div v-if="editing" class="modal modal-blur show d-block" style="background: rgba(23, 25, 30, .5)" tabindex="-1" @click.self="editing = null">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" @submit.prevent="save">
                <div class="modal-header">
                    <h5 class="modal-title">{{ editing.id ? 'Edit brand' : 'New brand' }}</h5>
                    <button type="button" class="btn-close" aria-label="Close" @click="editing = null"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required" for="brand-name">Name</label>
                        <input id="brand-name" v-model="editing.name" class="form-control" :class="{ 'is-invalid': errors.name }" required maxlength="120">
                        <div class="invalid-feedback">{{ errors.name }}</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-8">
                            <label class="form-label" for="brand-slug">Slug</label>
                            <input id="brand-slug" v-model="editing.slug" class="form-control" :class="{ 'is-invalid': errors.slug }" placeholder="Made from the name if empty">
                            <div class="invalid-feedback">{{ errors.slug }}</div>
                        </div>
                        <div class="col-4">
                            <label class="form-label" for="brand-order">Sort order</label>
                            <input id="brand-order" v-model.number="editing.sort_order" type="number" min="0" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="brand-logo">Logo</label>
                        <input id="brand-logo" type="file" accept="image/png,image/jpeg,image/webp" class="form-control" :class="{ 'is-invalid': errors.logo }" @change="logoFile = $event.target.files[0]">
                        <div class="form-hint">PNG with a transparent background works best. Max 1 MB.</div>
                        <div class="invalid-feedback">{{ errors.logo }}</div>
                    </div>
                    <label class="form-check form-switch">
                        <input v-model="editing.is_active" class="form-check-input" type="checkbox">
                        <span class="form-check-label">Visible in store</span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" @click="editing = null">Cancel</button>
                    <button class="btn btn-primary" :disabled="saving"><span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>Save brand</button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import api, { errorMessage, fieldErrors } from '@/api';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const loading = ref(true);
const saving = ref(false);
const brands = ref([]);
const search = ref('');
const editing = ref(null);
const logoFile = ref(null);
const errors = ref({});

const filtered = computed(() => {
    const term = search.value.toLowerCase();

    return term ? brands.value.filter((brand) => brand.name.toLowerCase().includes(term)) : brands.value;
});

async function load() {
    try {
        const { data } = await api.get('/admin/brands');
        brands.value = data.data;
    } finally {
        loading.value = false;
    }
}

function openForm(brand = null) {
    errors.value = {};
    logoFile.value = null;
    editing.value = brand
        ? { id: brand.id, name: brand.name, slug: brand.slug, sort_order: brand.sort_order, is_active: brand.is_active }
        : { id: null, name: '', slug: '', sort_order: 0, is_active: true };
}

async function save() {
    saving.value = true;
    errors.value = {};

    const body = new FormData();
    body.append('name', editing.value.name);
    body.append('slug', editing.value.slug || '');
    body.append('sort_order', editing.value.sort_order ?? 0);
    body.append('is_active', editing.value.is_active ? '1' : '0');

    if (logoFile.value) {
        body.append('logo', logoFile.value);
    }

    if (editing.value.id) {
        body.append('_method', 'PUT');
    }

    try {
        await api.post(editing.value.id ? `/admin/brands/${editing.value.id}` : '/admin/brands', body);
        toast.success('Brand saved');
        editing.value = null;
        load();
    } catch (error) {
        errors.value = fieldErrors(error);
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}

async function remove(brand) {
    if (!confirm(`Delete "${brand.name}"? Its ${brand.products_count} products stay in the store without a brand.`)) {
        return;
    }

    try {
        await api.delete(`/admin/brands/${brand.id}`);
        toast.success('Brand deleted');
        load();
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

load();
</script>
