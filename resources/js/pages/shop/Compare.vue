<template>
    <div class="container-xl">
        <div class="rm-page-head d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                    <li class="breadcrumb-item active" aria-current="page">Compare</li>
                </ol>
                <h1>Compare products</h1>
            </div>
            <button v-if="products.length" class="btn" @click="clearAll"><i class="ti ti-trash me-1"></i>Clear list</button>
        </div>

        <div v-if="loading" class="rm-skeleton" style="height: 420px"></div>

        <div v-else-if="!products.length" class="rm-empty">
            <h2>Nothing to compare yet</h2>
            <p>Tick "Compare" under up to 4 products to see them side by side.</p>
            <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
        </div>

        <div v-else class="rm-compare-wrap">
            <table class="rm-compare">
                <tbody>
                    <tr>
                        <th scope="row">Product</th>
                        <td v-for="product in products" :key="product.id">
                            <div class="d-flex justify-content-end mb-1">
                                <button class="rm-icon-btn" :aria-label="`Remove ${product.name}`" @click="remove(product.id)"><i class="ti ti-x"></i></button>
                            </div>
                            <RouterLink :to="`/product/${product.slug}`">
                                <img :src="product.image || placeholder" :alt="product.name" loading="lazy" @error="onImageError">
                            </RouterLink>
                            <RouterLink :to="`/product/${product.slug}`" class="d-block fw-semibold text-reset mt-2" style="overflow-wrap: anywhere">{{ product.name }}</RouterLink>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Price</th>
                        <td v-for="product in products" :key="product.id">
                            <template v-if="product.has_price">
                                <span class="rm-price">{{ money(product.price) }}</span>
                                <span v-if="product.discount_percent" class="rm-was ms-2">{{ money(product.regular_price) }}</span>
                            </template>
                            <span v-else class="rm-price-ask">Call for price</span>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Availability</th>
                        <td v-for="product in products" :key="product.id" :class="product.in_stock ? 'rm-stock-ok' : 'rm-stock-out'">
                            {{ product.in_stock ? 'In stock' : 'Out of stock' }}
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Rating</th>
                        <td v-for="product in products" :key="product.id">
                            <StarRating v-if="product.reviews_count" :rating="product.rating" :count="product.reviews_count" />
                            <span v-else class="text-secondary">No reviews yet</span>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Brand</th>
                        <td v-for="product in products" :key="product.id">{{ product.brand?.name || '-' }}</td>
                    </tr>
                    <tr>
                        <th scope="row">Category</th>
                        <td v-for="product in products" :key="product.id">{{ product.category_name || '-' }}</td>
                    </tr>
                    <tr>
                        <th scope="row">SKU</th>
                        <td v-for="product in products" :key="product.id">{{ product.sku }}</td>
                    </tr>
                    <tr>
                        <th scope="row">Summary</th>
                        <td v-for="product in products" :key="product.id" class="rm-rich-text small" v-html="safeHtml(product.short_description) || '-'"></td>
                    </tr>
                    <tr>
                        <th scope="row"><span class="visually-hidden">Actions</span></th>
                        <td v-for="product in products" :key="product.id">
                            <button v-if="product.in_stock && product.has_price" class="btn btn-primary btn-sm w-100" @click="addToCart(product)">Add to cart</button>
                            <a v-else-if="product.in_stock" href="tel:09610000000" class="btn btn-outline-dark btn-sm w-100">Call to order</a>
                            <button v-else class="btn btn-sm w-100 rm-btn-soldout" disabled>Out of stock</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '@/api';
import StarRating from '@/components/StarRating.vue';
import { useCartStore } from '@/stores/cart';
import { useCompareStore } from '@/stores/compare';
import { money, onImageError, placeholder } from '@/utils/format';
import { safeHtml } from '@/utils/shop';

const cart = useCartStore();
const compare = useCompareStore();
const loading = ref(true);
const products = ref([]);

async function load() {
    if (!compare.count) {
        loading.value = false;

        return;
    }

    try {
        const { data } = await api.get('/products/compare', { params: { ids: compare.ids } });
        products.value = data.data;

        // Drop ids for products that were deleted or hidden since they were added.
        const found = new Set(products.value.map((product) => product.id));
        compare.ids.filter((id) => !found.has(id)).forEach((id) => compare.remove(id));
    } finally {
        loading.value = false;
    }
}

function remove(id) {
    compare.remove(id);
    products.value = products.value.filter((product) => product.id !== id);
}

function clearAll() {
    compare.clear();
    products.value = [];
}

function addToCart(product) {
    cart.add(product);
    cart.openDrawer();
}

onMounted(() => {
    document.title = 'Compare products - Rev Auto BD';
    load();
});
</script>
