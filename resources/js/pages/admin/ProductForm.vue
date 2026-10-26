<template>
    <div class="mb-3">
        <RouterLink to="/admin/products" class="small text-secondary"><i class="ti ti-arrow-left"></i> Products</RouterLink>
        <h2 class="page-title">{{ isEdit ? 'Edit Product' : 'Add Product' }}</h2>
    </div>

    <div v-if="loading" class="text-center py-6"><div class="spinner-border text-primary"></div></div>

    <form v-else class="row row-cards" @submit.prevent="save">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Product name</label>
                        <input v-model="form.name" class="form-control" :class="{ 'is-invalid': errors.name }" required>
                        <div class="invalid-feedback">{{ errors.name }}</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Slug</label>
                            <input v-model="form.slug" class="form-control" :class="{ 'is-invalid': errors.slug }" placeholder="Auto generated if empty">
                            <div class="invalid-feedback">{{ errors.slug }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">SKU</label>
                            <input v-model="form.sku" class="form-control" :class="{ 'is-invalid': errors.sku }" required>
                            <div class="invalid-feedback">{{ errors.sku }}</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Short description (HTML allowed)</label>
                        <textarea v-model="form.short_description" rows="3" class="form-control"></textarea>
                    </div>
                    <div>
                        <label class="form-label">Full description (HTML allowed)</label>
                        <textarea v-model="form.description" rows="10" class="form-control font-monospace small"></textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Images</h3></div>
                <div class="card-body">
                    <label class="form-label" :class="{ required: !isEdit }">Main image</label>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img :src="mainPreview || placeholder" class="rounded border" style="width: 96px; height: 96px; object-fit: cover" alt="">
                        <div class="flex-fill">
                            <input type="file" accept="image/*" class="form-control" :class="{ 'is-invalid': errors.image }" @change="pickMain">
                            <div class="invalid-feedback">{{ errors.image }}</div>
                        </div>
                    </div>

                    <label class="form-label">Gallery</label>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <div v-for="image in existingImages" :key="image.id" class="position-relative">
                            <img :src="image.url" class="rounded border" :class="{ 'opacity-25': removeImages.includes(image.id) }" style="width: 80px; height: 80px; object-fit: cover" alt="">
                            <button type="button" class="btn btn-sm btn-icon position-absolute top-0 end-0" :class="removeImages.includes(image.id) ? 'btn-success' : 'btn-danger'" @click="toggleRemove(image.id)">
                                <i class="ti" :class="removeImages.includes(image.id) ? 'ti-arrow-back-up' : 'ti-x'"></i>
                            </button>
                        </div>
                        <img v-for="(preview, index) in galleryPreviews" :key="index" :src="preview" class="rounded border border-primary" style="width: 80px; height: 80px; object-fit: cover" alt="">
                    </div>
                    <input type="file" accept="image/*" multiple class="form-control" @change="pickGallery">
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Category</label>
                        <select v-model="form.category_id" class="form-select" :class="{ 'is-invalid': errors.category_id }" required>
                            <option value="" disabled>Select category</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.parent_id ? '- ' : '' }}{{ category.name }}</option>
                        </select>
                        <div class="invalid-feedback">{{ errors.category_id }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="product-brand">Brand</label>
                        <select id="product-brand" v-model="form.brand_id" class="form-select" :class="{ 'is-invalid': errors.brand_id }">
                            <option :value="null">No brand</option>
                            <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
                        </select>
                        <div class="invalid-feedback">{{ errors.brand_id }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Regular price (৳)</label>
                        <input v-model.number="form.regular_price" type="number" min="1" class="form-control" :class="{ 'is-invalid': errors.regular_price }" required>
                        <div class="invalid-feedback">{{ errors.regular_price }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sale price (৳)</label>
                        <input v-model.number="form.sale_price" type="number" min="1" class="form-control" :class="{ 'is-invalid': errors.sale_price }">
                        <div class="invalid-feedback">{{ errors.sale_price }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Stock</label>
                        <input v-model.number="form.stock" type="number" min="0" class="form-control" :class="{ 'is-invalid': errors.stock }" required>
                        <div class="invalid-feedback">{{ errors.stock }}</div>
                    </div>
                    <label class="form-check form-switch">
                        <input v-model="form.is_active" class="form-check-input" type="checkbox">
                        <span class="form-check-label">Visible in store</span>
                    </label>
                    <label class="form-check form-switch">
                        <input v-model="form.is_featured" class="form-check-input" type="checkbox">
                        <span class="form-check-label">Featured on home page</span>
                    </label>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary w-100" :disabled="saving">
                        <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>{{ isEdit ? 'Save changes' : 'Create product' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors } from '@/api';
import { useToastStore } from '@/stores/toast';
import { placeholder } from '@/utils/format';

const route = useRoute();
const router = useRouter();
const toast = useToastStore();

const isEdit = computed(() => !!route.params.id);
const loading = ref(true);
const saving = ref(false);
const errors = ref({});
const categories = ref([]);
const brands = ref([]);
const existingImages = ref([]);
const removeImages = ref([]);
const mainFile = ref(null);
const mainPreview = ref(null);
const galleryFiles = ref([]);
const galleryPreviews = ref([]);

const form = reactive({
    name: '',
    slug: '',
    sku: '',
    category_id: '',
    brand_id: null,
    regular_price: null,
    sale_price: null,
    stock: 10,
    short_description: '',
    description: '',
    is_active: true,
    is_featured: false,
});

function pickMain(event) {
    mainFile.value = event.target.files[0] || null;
    mainPreview.value = mainFile.value ? URL.createObjectURL(mainFile.value) : mainPreview.value;
}

function pickGallery(event) {
    galleryFiles.value = [...event.target.files];
    galleryPreviews.value = galleryFiles.value.map((file) => URL.createObjectURL(file));
}

function toggleRemove(id) {
    removeImages.value = removeImages.value.includes(id)
        ? removeImages.value.filter((value) => value !== id)
        : [...removeImages.value, id];
}

async function save() {
    saving.value = true;
    errors.value = {};

    const body = new FormData();

    Object.entries(form).forEach(([key, value]) => {
        if (typeof value === 'boolean') {
            body.append(key, value ? '1' : '0');
        } else {
            body.append(key, value ?? '');
        }
    });

    if (mainFile.value) {
        body.append('image', mainFile.value);
    }

    galleryFiles.value.forEach((file) => body.append('gallery[]', file));
    removeImages.value.forEach((id) => body.append('remove_images[]', id));

    if (isEdit.value) {
        body.append('_method', 'PUT');
    }

    try {
        await api.post(isEdit.value ? `/admin/products/${route.params.id}` : '/admin/products', body);
        toast.success(isEdit.value ? 'Product updated' : 'Product created');
        router.push('/admin/products');
    } catch (error) {
        errors.value = fieldErrors(error);
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}

async function load() {
    const requests = [api.get('/admin/categories'), api.get('/admin/brands')];

    if (isEdit.value) {
        requests.push(api.get(`/admin/products/${route.params.id}`));
    }

    try {
        const [categoryResponse, brandResponse, productResponse] = await Promise.all(requests);
        categories.value = categoryResponse.data.data;
        brands.value = brandResponse.data.data;

        if (productResponse) {
            const product = productResponse.data.data;
            Object.keys(form).forEach((key) => {
                form[key] = product[key] ?? form[key];
            });
            form.sale_price = product.sale_price;
            mainPreview.value = product.image;
            existingImages.value = product.images || [];
        }
    } finally {
        loading.value = false;
    }
}

load();
</script>
