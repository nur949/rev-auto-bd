<template>
    <div class="container-xl">
        <div v-if="loading" class="rm-pdp">
            <div class="rm-skeleton" style="aspect-ratio: 1"></div>
            <div>
                <div class="rm-skeleton mb-3" style="height: 32px; width: 80%"></div>
                <div class="rm-skeleton mb-3" style="height: 18px; width: 40%"></div>
                <div class="rm-skeleton" style="height: 120px"></div>
            </div>
        </div>

        <template v-else-if="product">
            <ol class="breadcrumb mb-3">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li v-if="product.category?.parent" class="breadcrumb-item">
                    <RouterLink :to="`/category/${product.category.parent.slug}`">{{ product.category.parent.name }}</RouterLink>
                </li>
                <li v-if="product.category" class="breadcrumb-item">
                    <RouterLink :to="`/category/${product.category.slug}`">{{ product.category.name }}</RouterLink>
                </li>
                <li class="breadcrumb-item active text-truncate" style="max-width: 260px" aria-current="page">{{ product.name }}</li>
            </ol>

            <div class="rm-pdp">
                <div class="min-w-0">
                    <div class="rm-gallery-main">
                        <span v-if="product.discount_percent" class="rm-badge">-{{ product.discount_percent }}%</span>
                        <img :src="activeImage" :alt="product.name" @error="onImageError">
                    </div>
                    <div v-if="gallery.length > 1" class="rm-thumbs">
                        <button
                            v-for="(image, index) in gallery"
                            :key="image"
                            class="rm-thumb"
                            :class="{ active: image === activeImage }"
                            :aria-label="`Show image ${index + 1}`"
                            @click="activeImage = image"
                        >
                            <img :src="image" alt="" loading="lazy" @error="onImageError">
                        </button>
                    </div>
                </div>

                <div class="min-w-0">
                    <RouterLink v-if="product.brand" :to="`/brand/${product.brand.slug}`" class="rm-card-brand d-inline-block">{{ product.brand.name }}</RouterLink>
                    <h1>{{ product.name }}</h1>
                    <div class="rm-meta">
                        <span>SKU <strong>{{ product.sku }}</strong></span>
                        <span :class="product.in_stock ? 'rm-stock-ok' : 'rm-stock-out'">
                            <i class="ti" :class="product.in_stock ? 'ti-circle-check' : 'ti-circle-x'"></i>
                            {{ product.in_stock ? (product.stock <= 5 ? `Only ${product.stock} left` : 'In stock') : 'Out of stock' }}
                        </span>
                        <a v-if="product.reviews_count" href="#reviews" class="text-reset" @click.prevent="openReviews">
                            <StarRating :rating="product.rating" :count="product.reviews_count" />
                        </a>
                    </div>

                    <div class="rm-pdp-price">
                        <span class="rm-price">{{ money(product.price) }}</span>
                        <template v-if="product.discount_percent">
                            <span class="rm-was">{{ money(product.regular_price) }}</span>
                            <span class="rm-save">You save {{ money(product.regular_price - product.price) }}</span>
                        </template>
                    </div>

                    <div v-if="product.short_description" class="rm-short rm-rich-text" v-html="safeHtml(product.short_description)"></div>

                    <div v-if="product.in_stock" class="rm-buy">
                        <div class="rm-qty">
                            <button aria-label="Decrease quantity" @click="quantity = Math.max(1, quantity - 1)"><i class="ti ti-minus"></i></button>
                            <input v-model.number="quantity" type="number" min="1" :max="maxQuantity" aria-label="Quantity" @blur="clampQuantity">
                            <button aria-label="Increase quantity" @click="quantity = Math.min(maxQuantity, quantity + 1)"><i class="ti ti-plus"></i></button>
                        </div>
                        <button class="btn btn-primary" @click="addToCart"><i class="ti ti-shopping-cart-plus me-1"></i>Add to cart</button>
                        <button class="btn btn-outline-primary" @click="buyNow">Buy now</button>
                    </div>
                    <div v-else class="alert alert-warning">This item is out of stock right now. Save it to your wishlist and check back soon.</div>

                    <div class="rm-links">
                        <button class="rm-link-btn" :class="{ active: wishlist.has(product.id) }" :aria-pressed="wishlist.has(product.id)" @click="toggleWishlist">
                            <i class="ti" :class="wishlist.has(product.id) ? 'ti-heart-filled' : 'ti-heart'"></i>{{ wishlist.has(product.id) ? 'Saved to wishlist' : 'Add to wishlist' }}
                        </button>
                        <button class="rm-link-btn" :class="{ active: compare.has(product.id) }" :aria-pressed="compare.has(product.id)" @click="toggleCompare">
                            <i class="ti ti-arrows-exchange"></i>{{ compare.has(product.id) ? 'In compare list' : 'Compare' }}
                        </button>
                    </div>

                    <div class="rm-notes">
                        <div><i class="ti ti-truck-delivery"></i><span><strong>Delivery:</strong> inside Dhaka {{ money(shippingZones.inside_dhaka.cost) }}, outside Dhaka {{ money(shippingZones.outside_dhaka.cost) }}. Free on orders over {{ money(freeShippingOver) }}.</span></div>
                        <div><i class="ti ti-cash"></i><span><strong>Cash on delivery:</strong> check the item at your door, then pay the rider.</span></div>
                    </div>

                    <div class="rm-taxonomy">
                        <div v-if="product.category">Category: <RouterLink :to="`/category/${product.category.slug}`">{{ product.category.name }}</RouterLink></div>
                        <div v-if="product.brand">Brand: <RouterLink :to="`/brand/${product.brand.slug}`">{{ product.brand.name }}</RouterLink></div>
                    </div>
                </div>
            </div>

            <div class="rm-promises">
                <div><i class="ti ti-truck-delivery"></i><h3>Fast delivery</h3><p>We call to confirm your order, then deliver in 1-2 days inside Dhaka.</p></div>
                <div><i class="ti ti-shield-check"></i><h3>Genuine stock</h3><p>Sourced from trusted importers, so what you see is what arrives.</p></div>
                <div><i class="ti ti-headset"></i><h3>Help when you need it</h3><p>Not sure it fits your car? Call us 10am to 10pm before you order.</p></div>
            </div>

            <div id="reviews" class="rm-tabs" role="tablist">
                <button role="tab" :class="{ active: tab === 'description' }" :aria-selected="tab === 'description'" @click="tab = 'description'">Description</button>
                <button role="tab" :class="{ active: tab === 'reviews' }" :aria-selected="tab === 'reviews'" @click="tab = 'reviews'">Reviews ({{ product.reviews_count }})</button>
            </div>

            <div v-if="tab === 'description'" class="rm-tab-panel" role="tabpanel">
                <div v-if="product.description" class="rm-rich-text" v-html="safeHtml(product.description)"></div>
                <p v-else class="text-secondary mb-0">No description yet. Call us and we will tell you everything about this item.</p>
            </div>

            <div v-else class="rm-tab-panel" role="tabpanel">
                <div class="rm-reviews">
                    <div>
                        <div class="rm-score">{{ product.reviews_count ? product.rating.toFixed(1) : '-' }}</div>
                        <StarRating :rating="product.rating" />
                        <div class="text-secondary small mt-1">{{ product.reviews_count }} {{ product.reviews_count === 1 ? 'review' : 'reviews' }}</div>
                    </div>

                    <div class="min-w-0">
                        <form v-if="canReview" class="mb-4 pb-4 border-bottom" @submit.prevent="submitReview">
                            <h3 class="h4 mb-2">Write a review</h3>
                            <div class="rm-rate mb-2" role="radiogroup" aria-label="Your rating">
                                <button
                                    v-for="star in 5"
                                    :key="star"
                                    type="button"
                                    role="radio"
                                    :class="{ on: reviewForm.rating >= star }"
                                    :aria-checked="reviewForm.rating === star"
                                    :aria-label="`${star} star${star > 1 ? 's' : ''}`"
                                    @click="reviewForm.rating = star"
                                >
                                    <i class="ti ti-star-filled"></i>
                                </button>
                            </div>
                            <label class="form-label" for="review-body">Your review</label>
                            <textarea id="review-body" v-model="reviewForm.body" class="form-control mb-1" :class="{ 'is-invalid': reviewErrors.body || reviewErrors.rating }" rows="4" maxlength="1000" placeholder="How did it fit and how is it holding up?"></textarea>
                            <div v-if="reviewErrors.body || reviewErrors.rating" class="invalid-feedback d-block">{{ reviewErrors.body || reviewErrors.rating }}</div>
                            <button type="submit" class="btn btn-primary mt-2" :disabled="submitting">
                                <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>Submit review
                            </button>
                        </form>
                        <p v-else-if="!auth.isLoggedIn" class="text-secondary">
                            <RouterLink :to="{ name: 'login', query: { redirect: route.fullPath } }">Sign in</RouterLink> to review this product after it is delivered to you.
                        </p>

                        <div v-if="reviewsLoading" class="text-secondary">Loading reviews...</div>
                        <p v-else-if="!reviews.length" class="text-secondary mb-0">No reviews yet.</p>
                        <div v-for="review in reviews" v-else :key="review.id" class="rm-review">
                            <StarRating :rating="review.rating" />
                            <div class="rm-review-meta mt-1"><strong class="text-reset">{{ review.author }}</strong> &middot; {{ date(review.created_at) }}</div>
                            <p>{{ review.body }}</p>
                        </div>
                        <button v-if="reviewsMeta && reviewsMeta.current_page < reviewsMeta.last_page" class="btn mt-3" @click="loadReviews(reviewsMeta.current_page + 1)">Show more reviews</button>
                    </div>
                </div>
            </div>

            <ProductRail v-if="related.length" title="You may also need" :products="related" />

            <div v-if="product.in_stock" class="rm-buybar d-md-none">
                <div class="min-w-0 flex-fill">
                    <div class="rm-price">{{ money(product.price) }}</div>
                    <div v-if="product.discount_percent" class="rm-was">{{ money(product.regular_price) }}</div>
                </div>
                <button class="btn btn-outline-primary" aria-label="Add to cart" @click="addToCart"><i class="ti ti-shopping-cart-plus"></i></button>
                <button class="btn btn-primary" @click="buyNow">Buy now</button>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors } from '@/api';
import ProductRail from '@/components/ProductRail.vue';
import StarRating from '@/components/StarRating.vue';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useCompareStore } from '@/stores/compare';
import { useToastStore } from '@/stores/toast';
import { useWishlistStore } from '@/stores/wishlist';
import { date, money, onImageError, placeholder } from '@/utils/format';
import { freeShippingOver, safeHtml, shippingZones } from '@/utils/shop';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const cart = useCartStore();
const compare = useCompareStore();
const toast = useToastStore();
const wishlist = useWishlistStore();

const loading = ref(true);
const product = ref(null);
const related = ref([]);
const canReview = ref(false);
const activeImage = ref(placeholder);
const quantity = ref(1);
const tab = ref('description');
const reviews = ref([]);
const reviewsMeta = ref(null);
const reviewsLoading = ref(false);
const submitting = ref(false);
const reviewForm = reactive({ rating: 5, body: '' });
const reviewErrors = ref({});

const gallery = computed(() => [product.value?.image, ...(product.value?.images || []).map((image) => image.url)].filter(Boolean));
const maxQuantity = computed(() => Math.min(product.value?.stock || 1, 20));

async function load() {
    try {
        const { data } = await api.get(`/products/${route.params.slug}`);
        product.value = data.data;
        related.value = data.related;
        canReview.value = data.can_review;
        activeImage.value = data.data.image || placeholder;
        document.title = `${data.data.name} - RevMart`;
    } catch {
        router.replace({ name: 'not-found', params: { pathMatch: route.path.substring(1).split('/') } });
    } finally {
        loading.value = false;
    }
}

async function loadReviews(page = 1) {
    reviewsLoading.value = page === 1;

    try {
        const { data } = await api.get(`/products/${route.params.slug}/reviews`, { params: { page } });
        reviews.value = page === 1 ? data.data : [...reviews.value, ...data.data];
        reviewsMeta.value = data.meta;
    } finally {
        reviewsLoading.value = false;
    }
}

function openReviews() {
    tab.value = 'reviews';
    document.getElementById('reviews')?.scrollIntoView({ behavior: 'smooth' });
}

async function submitReview() {
    submitting.value = true;
    reviewErrors.value = {};

    try {
        const { data } = await api.post(`/products/${route.params.slug}/reviews`, reviewForm);
        toast.success(data.message);
        canReview.value = false;
    } catch (error) {
        reviewErrors.value = fieldErrors(error);

        if (!Object.keys(reviewErrors.value).length) {
            toast.error(errorMessage(error));
        }
    } finally {
        submitting.value = false;
    }
}

function clampQuantity() {
    quantity.value = Math.max(1, Math.min(maxQuantity.value, Math.floor(quantity.value) || 1));
}

function addToCart() {
    clampQuantity();
    cart.add(product.value, quantity.value);
    toast.success('Added to your cart');
}

function buyNow() {
    clampQuantity();
    cart.add(product.value, quantity.value);
    router.push('/checkout');
}

function toggleCompare() {
    const result = compare.toggle(product.value.id);

    if (result === 'full') {
        toast.error('You can compare up to 4 products. Remove one first.');
    } else {
        toast.success(result === 'added' ? 'Added to compare' : 'Removed from compare');
    }
}

async function toggleWishlist() {
    if (!auth.isLoggedIn) {
        router.push({ name: 'login', query: { redirect: route.fullPath } });

        return;
    }

    const saved = await wishlist.toggle(product.value);
    toast.success(saved ? 'Saved to wishlist' : 'Removed from wishlist');
}

watch(tab, (value) => {
    if (value === 'reviews' && !reviewsMeta.value) {
        loadReviews();
    }
});

load();
</script>
