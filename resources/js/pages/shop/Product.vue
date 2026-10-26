<template>
    <div class="container-xl">
        <div v-if="loading" class="text-center py-6"><div class="spinner-border text-primary"></div></div>

        <template v-else-if="product">
            <ol class="breadcrumb mb-3">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li v-if="product.category?.parent" class="breadcrumb-item">
                    <RouterLink :to="`/category/${product.category.parent.slug}`">{{ product.category.parent.name }}</RouterLink>
                </li>
                <li v-if="product.category" class="breadcrumb-item">
                    <RouterLink :to="`/category/${product.category.slug}`">{{ product.category.name }}</RouterLink>
                </li>
                <li class="breadcrumb-item active text-truncate" style="max-width: 280px">{{ product.name }}</li>
            </ol>

            <div class="card border-0 mb-4">
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-5">
                            <div class="rm-gallery-main mb-2 border">
                                <img :src="activeImage" :alt="product.name" @error="onImageError">
                            </div>
                            <div v-if="gallery.length > 1" class="d-flex gap-2 overflow-auto pb-1">
                                <button v-for="image in gallery" :key="image" class="rm-thumb" :class="{ active: image === activeImage }" @click="activeImage = image">
                                    <img :src="image" alt="" @error="onImageError">
                                </button>
                            </div>
                        </div>

                        <div class="col-md-7">
                            <h1 class="fw-bold mb-2" style="font-size: clamp(1.15rem, 2.4vw, 1.6rem)">{{ product.name }}</h1>
                            <div class="d-flex flex-wrap gap-3 text-secondary small mb-3">
                                <span>SKU: <strong>{{ product.sku }}</strong></span>
                                <span v-if="product.category">Category: <RouterLink :to="`/category/${product.category.slug}`">{{ product.category.name }}</RouterLink></span>
                                <span :class="product.in_stock ? 'text-success' : 'text-danger'">
                                    <i class="ti" :class="product.in_stock ? 'ti-circle-check' : 'ti-circle-x'"></i>
                                    {{ product.in_stock ? `In stock (${product.stock})` : 'Out of stock' }}
                                </span>
                            </div>

                            <div class="d-flex align-items-baseline gap-3 mb-3">
                                <span class="rm-price fs-1">{{ money(product.price) }}</span>
                                <template v-if="product.discount_percent">
                                    <span class="rm-old-price fs-3">{{ money(product.regular_price) }}</span>
                                    <span class="badge bg-red text-white">Save {{ money(product.regular_price - product.price) }}</span>
                                </template>
                            </div>

                            <div v-if="product.short_description" class="rm-rich-text rm-highlights mb-3" v-html="safeHtml(product.short_description)"></div>

                            <div v-if="product.in_stock" class="d-flex flex-wrap gap-2 mb-3">
                                <div class="input-group rm-qty">
                                    <button class="btn btn-icon" @click="quantity = Math.max(1, quantity - 1)"><i class="ti ti-minus"></i></button>
                                    <input v-model.number="quantity" type="number" min="1" :max="maxQuantity" class="form-control">
                                    <button class="btn btn-icon" @click="quantity = Math.min(maxQuantity, quantity + 1)"><i class="ti ti-plus"></i></button>
                                </div>
                                <button class="btn btn-outline-primary" @click="addToCart"><i class="ti ti-shopping-cart-plus me-1"></i>Add to Cart</button>
                                <button class="btn btn-primary" @click="buyNow"><i class="ti ti-bolt me-1"></i>Buy Now</button>
                                <button class="btn btn-icon" :class="{ 'text-danger': wishlist.has(product.id) }" title="Wishlist" @click="toggleWishlist">
                                    <i class="ti" :class="wishlist.has(product.id) ? 'ti-heart-filled' : 'ti-heart'"></i>
                                </button>
                            </div>
                            <div v-else class="alert alert-warning">This product is currently out of stock.</div>

                            <div class="row g-2 small">
                                <div class="col-sm-6"><div class="border rounded p-2"><i class="ti ti-truck-delivery text-primary me-1"></i>Inside Dhaka {{ money(70) }} · Outside {{ money(130) }}</div></div>
                                <div class="col-sm-6"><div class="border rounded p-2"><i class="ti ti-cash text-primary me-1"></i>Cash on delivery available</div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 mb-4">
                <div class="card-header"><h3 class="card-title">Product Description</h3></div>
                <div class="card-body rm-rich-text" v-html="safeHtml(product.description) || '<p>No description available.</p>'"></div>
            </div>

            <ProductSection v-if="related.length" title="You might also like" subtitle="More from the same shelf." :products="related" />

            <template v-if="product.in_stock">
                <div class="d-md-none" style="height: 64px"></div>
                <div class="rm-buybar d-md-none">
                    <div class="min-w-0 flex-fill">
                        <div class="rm-price">{{ money(product.price) }}</div>
                        <div v-if="product.discount_percent" class="rm-old-price">{{ money(product.regular_price) }}</div>
                    </div>
                    <button class="btn btn-outline-primary btn-icon" aria-label="Add to cart" @click="addToCart"><i class="ti ti-shopping-bag-plus"></i></button>
                    <button class="btn btn-primary" @click="buyNow">Buy now</button>
                </div>
            </template>
        </template>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import ProductSection from '@/components/ProductSection.vue';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useToastStore } from '@/stores/toast';
import { useWishlistStore } from '@/stores/wishlist';
import { money, onImageError, placeholder } from '@/utils/format';
import { safeHtml } from '@/utils/shop';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const cart = useCartStore();
const toast = useToastStore();
const wishlist = useWishlistStore();

const loading = ref(true);
const product = ref(null);
const related = ref([]);
const activeImage = ref(placeholder);
const quantity = ref(1);

const gallery = computed(() => [product.value?.image, ...(product.value?.images || []).map((image) => image.url)].filter(Boolean));
const maxQuantity = computed(() => Math.min(product.value?.stock || 1, 20));

async function load() {
    try {
        const { data } = await api.get(`/products/${route.params.slug}`);
        product.value = data.data;
        related.value = data.related;
        activeImage.value = data.data.image || placeholder;
        document.title = `${data.data.name} - RevMart`;
    } catch {
        router.replace({ name: 'not-found', params: { pathMatch: route.path.substring(1).split('/') } });
    } finally {
        loading.value = false;
    }
}

function addToCart() {
    cart.add(product.value, quantity.value);
    toast.success('Added to cart');
}

function buyNow() {
    cart.add(product.value, quantity.value);
    router.push('/checkout');
}

async function toggleWishlist() {
    if (!auth.isLoggedIn) {
        router.push({ name: 'login', query: { redirect: route.fullPath } });

        return;
    }

    const saved = await wishlist.toggle(product.value);
    toast.success(saved ? 'Saved to wishlist' : 'Removed from wishlist');
}

load();
</script>
