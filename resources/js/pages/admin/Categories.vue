<template>
    <div class="page-header mb-3 d-flex justify-content-between align-items-center">
        <h2 class="page-title">Categories</h2>
        <button class="btn btn-primary" @click="openForm()"><i class="ti ti-plus me-1"></i>Add Category</button>
    </div>

    <div class="card">
        <div class="card-body border-bottom py-3">
            <input v-model="search" class="form-control" placeholder="Filter categories">
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Name</th><th>Slug</th><th>Products</th><th>Order</th><th>Status</th><th class="w-1"></th></tr></thead>
                <tbody>
                    <tr v-if="loading"><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>
                    <tr v-for="category in filtered" :key="category.id">
                        <td>
                            <div class="d-flex align-items-center gap-2" :class="{ 'ps-4': category.parent_id }">
                                <i v-if="category.parent_id" class="ti ti-corner-down-right text-secondary"></i>
                                <img v-else :src="category.image || placeholder" class="admin-thumb" alt="" @error="onImageError">
                                <span :class="{ 'fw-bold': !category.parent_id }">{{ category.name }}</span>
                            </div>
                        </td>
                        <td class="text-secondary small">{{ category.slug }}</td>
                        <td>{{ category.products_count }}</td>
                        <td>{{ category.sort_order }}</td>
                        <td><span class="badge" :class="category.is_active ? 'bg-green-lt' : 'bg-secondary-lt'">{{ category.is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td class="text-nowrap">
                            <button class="btn btn-icon btn-ghost-primary btn-sm" title="Edit" @click="openForm(category)"><i class="ti ti-edit"></i></button>
                            <button class="btn btn-icon btn-ghost-danger btn-sm" title="Delete" @click="remove(category)"><i class="ti ti-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div v-if="editing" class="modal modal-blur show rm-modal" tabindex="-1" @click.self="editing = null">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" @submit.prevent="save">
                <div class="modal-header">
                    <h5 class="modal-title">{{ editing.id ? 'Edit category' : 'New category' }}</h5>
                    <button type="button" class="btn-close" @click="editing = null"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">Name</label>
                        <input v-model="editing.name" class="form-control" :class="{ 'is-invalid': errors.name }" required>
                        <div class="invalid-feedback">{{ errors.name }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input v-model="editing.slug" class="form-control" :class="{ 'is-invalid': errors.slug }" placeholder="Auto generated if empty">
                        <div class="invalid-feedback">{{ errors.slug }}</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-8">
                            <label class="form-label">Parent</label>
                            <select v-model="editing.parent_id" class="form-select" :class="{ 'is-invalid': errors.parent_id }">
                                <option :value="null">— None (top level) —</option>
                                <option v-for="category in roots" :key="category.id" :value="category.id" :disabled="category.id === editing.id">{{ category.name }}</option>
                            </select>
                            <div class="invalid-feedback">{{ errors.parent_id }}</div>
                        </div>
                        <div class="col-4">
                            <label class="form-label">Sort order</label>
                            <input v-model.number="editing.sort_order" type="number" min="0" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Image</label>
                        <input type="file" accept="image/*" class="form-control" :class="{ 'is-invalid': errors.image }" @change="imageFile = $event.target.files[0]">
                        <div class="invalid-feedback">{{ errors.image }}</div>
                    </div>
                    <label class="form-check form-switch">
                        <input v-model="editing.is_active" class="form-check-input" type="checkbox">
                        <span class="form-check-label">Visible in store</span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" @click="editing = null">Cancel</button>
                    <button class="btn btn-primary" :disabled="saving">Save</button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import api, { errorMessage, fieldErrors } from '@/api';
import { useToastStore } from '@/stores/toast';
import { onImageError, placeholder } from '@/utils/format';

const toast = useToastStore();

const loading = ref(true);
const saving = ref(false);
const categories = ref([]);
const search = ref('');
const editing = ref(null);
const imageFile = ref(null);
const errors = ref({});

const roots = computed(() => categories.value.filter((category) => !category.parent_id));
const filtered = computed(() => {
    const term = search.value.toLowerCase();

    return term ? categories.value.filter((category) => category.name.toLowerCase().includes(term)) : categories.value;
});

async function load() {
    try {
        const { data } = await api.get('/admin/categories');
        categories.value = data.data;
    } finally {
        loading.value = false;
    }
}

function openForm(category = null) {
    errors.value = {};
    imageFile.value = null;
    editing.value = category
        ? { id: category.id, name: category.name, slug: category.slug, parent_id: category.parent_id, sort_order: category.sort_order, is_active: category.is_active }
        : { id: null, name: '', slug: '', parent_id: null, sort_order: 0, is_active: true };
}

async function save() {
    saving.value = true;
    errors.value = {};

    const body = new FormData();
    body.append('name', editing.value.name);
    body.append('slug', editing.value.slug || '');
    body.append('parent_id', editing.value.parent_id ?? '');
    body.append('sort_order', editing.value.sort_order ?? 0);
    body.append('is_active', editing.value.is_active ? '1' : '0');

    if (imageFile.value) {
        body.append('image', imageFile.value);
    }

    if (editing.value.id) {
        body.append('_method', 'PUT');
    }

    try {
        await api.post(editing.value.id ? `/admin/categories/${editing.value.id}` : '/admin/categories', body);
        toast.success('Category saved');
        editing.value = null;
        load();
    } catch (error) {
        errors.value = fieldErrors(error);
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}

async function remove(category) {
    if (!confirm(`Delete "${category.name}"?`)) {
        return;
    }

    try {
        await api.delete(`/admin/categories/${category.id}`);
        toast.success('Category deleted');
        load();
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

load();
</script>
