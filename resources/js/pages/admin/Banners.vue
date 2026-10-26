<template>
    <div class="page-header mb-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div>
            <h2 class="page-title">Home banners</h2>
            <div class="text-secondary small">Shown as a slider at the top of the home page. With no active banner, the store shows its default hero.</div>
        </div>
        <button class="btn btn-primary" @click="openForm()"><i class="ti ti-plus me-1"></i>Add banner</button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Banner</th><th>Link</th><th class="text-end">Order</th><th>Status</th><th class="w-1"></th></tr></thead>
                <tbody>
                    <tr v-if="loading"><td colspan="5" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>
                    <tr v-else-if="!banners.length"><td colspan="5" class="text-center text-secondary py-4">No banners yet. Add one at 1440 x 480 px for the best fit.</td></tr>
                    <tr v-for="banner in banners" :key="banner.id">
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img :src="banner.image" class="admin-banner-thumb" alt="">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate" style="max-width: 260px">{{ banner.title }}</div>
                                    <div class="text-secondary small">{{ banner.mobile_image ? 'Has a mobile image' : 'Desktop image on mobile too' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-secondary small text-break">{{ banner.link || '-' }}</td>
                        <td class="text-end">{{ banner.sort_order }}</td>
                        <td><span class="badge" :class="banner.is_active ? 'bg-green-lt' : 'bg-secondary-lt'">{{ banner.is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td class="text-nowrap">
                            <button class="btn btn-icon btn-ghost-primary btn-sm" :aria-label="`Edit ${banner.title}`" @click="openForm(banner)"><i class="ti ti-edit"></i></button>
                            <button class="btn btn-icon btn-ghost-danger btn-sm" :aria-label="`Delete ${banner.title}`" @click="remove(banner)"><i class="ti ti-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div v-if="editing" class="modal modal-blur show d-block" style="background: rgba(23, 25, 30, .5)" tabindex="-1" @click.self="editing = null">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" @submit.prevent="save">
                <div class="modal-header">
                    <h5 class="modal-title">{{ editing.id ? 'Edit banner' : 'New banner' }}</h5>
                    <button type="button" class="btn-close" aria-label="Close" @click="editing = null"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required" for="banner-title">Title</label>
                        <input id="banner-title" v-model="editing.title" class="form-control" :class="{ 'is-invalid': errors.title }" required maxlength="160">
                        <div class="form-hint">Used as the image description for screen readers and search engines.</div>
                        <div class="invalid-feedback">{{ errors.title }}</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-8">
                            <label class="form-label" for="banner-link">Link</label>
                            <input id="banner-link" v-model="editing.link" class="form-control" :class="{ 'is-invalid': errors.link }" placeholder="/category/engine-oil">
                            <div class="invalid-feedback">{{ errors.link }}</div>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="banner-order">Sort order</label>
                            <input id="banner-order" v-model.number="editing.sort_order" type="number" min="0" class="form-control">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label" :class="{ required: !editing.id }" for="banner-image">Desktop image</label>
                            <input id="banner-image" type="file" accept="image/png,image/jpeg,image/webp" class="form-control" :class="{ 'is-invalid': errors.image }" :required="!editing.id" @change="imageFile = $event.target.files[0]">
                            <div class="form-hint">At least 1200 px wide, 1440 x 480 recommended. Max 4 MB.</div>
                            <div class="invalid-feedback">{{ errors.image }}</div>
                            <img v-if="editing.image" :src="editing.image" class="admin-banner-thumb mt-2" alt="Current desktop image">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="banner-mobile">Mobile image</label>
                            <input id="banner-mobile" type="file" accept="image/png,image/jpeg,image/webp" class="form-control" :class="{ 'is-invalid': errors.mobile_image }" @change="mobileFile = $event.target.files[0]">
                            <div class="form-hint">Optional, at least 600 px wide. 800 x 600 recommended.</div>
                            <div class="invalid-feedback">{{ errors.mobile_image }}</div>
                            <label v-if="editing.mobile_image && !mobileFile" class="form-check mt-2">
                                <input v-model="editing.remove_mobile_image" class="form-check-input" type="checkbox">
                                <span class="form-check-label">Remove current mobile image</span>
                            </label>
                        </div>
                    </div>
                    <label class="form-check form-switch">
                        <input v-model="editing.is_active" class="form-check-input" type="checkbox">
                        <span class="form-check-label">Show on the home page</span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" @click="editing = null">Cancel</button>
                    <button class="btn btn-primary" :disabled="saving"><span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>Save banner</button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import api, { errorMessage, fieldErrors } from '@/api';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const loading = ref(true);
const saving = ref(false);
const banners = ref([]);
const editing = ref(null);
const imageFile = ref(null);
const mobileFile = ref(null);
const errors = ref({});

async function load() {
    try {
        const { data } = await api.get('/admin/banners');
        banners.value = data.data;
    } finally {
        loading.value = false;
    }
}

function openForm(banner = null) {
    errors.value = {};
    imageFile.value = null;
    mobileFile.value = null;
    editing.value = banner
        ? { ...banner, remove_mobile_image: false }
        : { id: null, title: '', link: '', sort_order: banners.value.length, is_active: true, image: null, mobile_image: null, remove_mobile_image: false };
}

async function save() {
    saving.value = true;
    errors.value = {};

    const body = new FormData();
    body.append('title', editing.value.title);
    body.append('link', editing.value.link || '');
    body.append('sort_order', editing.value.sort_order ?? 0);
    body.append('is_active', editing.value.is_active ? '1' : '0');
    body.append('remove_mobile_image', editing.value.remove_mobile_image ? '1' : '0');

    if (imageFile.value) {
        body.append('image', imageFile.value);
    }

    if (mobileFile.value) {
        body.append('mobile_image', mobileFile.value);
    }

    if (editing.value.id) {
        body.append('_method', 'PUT');
    }

    try {
        await api.post(editing.value.id ? `/admin/banners/${editing.value.id}` : '/admin/banners', body);
        toast.success('Banner saved');
        editing.value = null;
        load();
    } catch (error) {
        errors.value = fieldErrors(error);
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}

async function remove(banner) {
    if (!confirm(`Delete the banner "${banner.title}"?`)) {
        return;
    }

    try {
        await api.delete(`/admin/banners/${banner.id}`);
        toast.success('Banner deleted');
        load();
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

load();
</script>
