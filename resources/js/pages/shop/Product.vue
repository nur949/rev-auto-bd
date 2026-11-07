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
                <div class="min-w-0 rm-pdp-gallery">
                    <div
                        class="rm-gallery-main"
                        :class="{ 'is-zoomed': zoomed }"
                        @mousemove="zoomAt"
                        @mouseleave="zoomed = false"
                    >
                        <div ref="slides" class="rm-gallery-slides" @scroll.passive="onSlidesScroll">
                            <img
                                v-for="(image, index) in gallery"
                                :key="image"
                                :src="image"
                                :alt="index ? '' : product.name"
                                :style="image === activeImage ? zoomStyle : null"
                                :loading="index ? 'lazy' : 'eager'"
                                draggable="false"
                                @error="onImageError"
                            >
                            <img v-if="!gallery.length" :src="placeholder" :alt="product.name">
                        </div>
                        <span v-if="product.discount_percent && product.in_stock" class="rm-badge-off">-{{ product.discount_percent }}%</span>
                        <span v-if="gallery.length > 1" class="rm-gallery-count">{{ gallery.indexOf(activeImage) + 1 }} / {{ gallery.length }}</span>
                    </div>
                    <div v-if="gallery.length > 1" class="rm-thumbs">
                        <button
                            v-for="(image, index) in gallery"
                            :key="image"
                            class="rm-thumb"
                            :class="{ active: image === activeImage }"
                            :aria-label="`Show image ${index + 1}`"
                            @click="showImage(index)"
                        >
                            <img :src="image" alt="" loading="lazy" @error="onImageError">
                        </button>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1>{{ product.name }}</h1>
                    <div class="rm-meta">
                        <RouterLink v-if="product.brand" :to="`/brand/${product.brand.slug}`">{{ product.brand.name }}</RouterLink>
                        <span :class="product.in_stock ? 'rm-stock-ok' : 'rm-stock-out'">
                            <i class="ti" :class="product.in_stock ? 'ti-circle-check' : 'ti-circle-x'"></i>
                            {{ product.in_stock ? (product.stock <= 5 ? `Only ${product.stock} left` : 'In stock') : 'Out of stock' }}
                        </span>
                        <a v-if="product.reviews_count" href="#reviews" class="text-reset" @click.prevent="openReviews">
                            <StarRating :rating="product.rating" :count="product.reviews_count" />
                        </a>
                    </div>

                    <div v-if="!product.has_price" class="rm-pdp-price">
                        <span class="rm-price-ask">Call for price</span>
                        <span class="rm-qty-note mb-0">We are updating this price. Call <a :href="`tel:${store.hotline_tel}`">{{ store.hotline_display }}</a> and we will quote you.</span>
                    </div>
                    <div v-else class="rm-pdp-price">
                        <span class="rm-price">{{ money(product.price) }}</span>
                        <template v-if="product.discount_percent">
                            <span class="rm-was">{{ money(product.regular_price) }}</span>
                            <span class="rm-save">Save {{ money(product.regular_price - product.price) }} ({{ product.discount_percent }}%)</span>
                        </template>
                    </div>

                    <div v-if="product.short_description" class="rm-short rm-rich-text" v-html="safeHtml(product.short_description)"></div>

                    <div v-if="product.in_stock && product.has_price" ref="buyBox" class="rm-buy">
                        <div class="rm-qty">
                            <button aria-label="Decrease quantity" :disabled="quantity <= 1" @click="quantity = Math.max(1, quantity - 1)"><i class="ti ti-minus"></i></button>
                            <input v-model.number="quantity" type="number" min="1" :max="maxQuantity" aria-label="Quantity" @blur="clampQuantity">
                            <button aria-label="Increase quantity" :disabled="quantity >= maxQuantity" @click="quantity = Math.min(maxQuantity, quantity + 1)"><i class="ti ti-plus"></i></button>
                        </div>
                        <button class="btn btn-primary" @click="addToCart"><i class="ti ti-shopping-cart-plus me-1"></i>Add to cart</button>
                        <button class="btn btn-outline-dark" @click="buyNow">Buy now</button>
                    </div>
                    <a v-else-if="product.in_stock" :href="`tel:${store.hotline_tel}`" class="btn btn-dark mb-3">Call to order</a>
                    <div v-else class="alert alert-warning">This item is out of stock right now. Save it to your wishlist and check back soon.</div>

                    <p v-if="product.in_stock && product.has_price && quantity >= maxQuantity" class="rm-qty-note">
                        {{ product.stock === 1 ? 'Only 1 left, so you can order one.' : product.stock <= 20 ? `Only ${product.stock} in stock.` : 'Up to 20 per order. Call us for bulk orders.' }}
                    </p>
                    <p v-if="inCart" class="rm-in-cart">
                        <i class="ti ti-circle-check-filled"></i>{{ inCart }} in your cart
                        <button type="button" class="rm-link" @click="cart.openDrawer()">View cart</button>
                    </p>

                    <div class="rm-links">
                        <button class="rm-link-btn" :class="{ active: wishlist.has(product.id) }" :aria-pressed="wishlist.has(product.id)" @click="toggleWishlist">
                            <i class="ti" :class="wishlist.has(product.id) ? 'ti-heart-filled' : 'ti-heart'"></i>{{ wishlist.has(product.id) ? 'Saved to wishlist' : 'Add to wishlist' }}
                        </button>
                        <button class="rm-link-btn" @click="share"><i class="ti ti-share"></i>Share</button>
                        <a :href="`tel:${store.hotline_tel}`" class="rm-link-btn"><i class="ti ti-phone"></i>Order by phone</a>
                        <a :href="whatsappLink(`I want to order: ${product.name}`)" target="_blank" rel="noopener" class="rm-link-btn"><i class="ti ti-brand-whatsapp"></i>Order on WhatsApp</a>
                    </div>

                    <div v-if="product.has_price" class="rm-ship-calc">
                        <label for="pdp-district"><i class="ti ti-truck-delivery"></i>Delivery to</label>
                        <select id="pdp-district" v-model="district" class="form-select form-select-sm">
                            <option value="">Choose district</option>
                            <optgroup v-for="(districts, division) in divisions" :key="division" :label="`${division} division`">
                                <option v-for="name in districts" :key="name" :value="name">{{ name }}</option>
                            </optgroup>
                        </select>
                        <p class="rm-ship-calc-note" aria-live="polite">
                            <template v-if="!deliveryZone">Inside Dhaka {{ money(shippingZones.inside_dhaka.cost) }}, everywhere else {{ money(shippingZones.outside_dhaka.cost) }}.</template>
                            <template v-else-if="!deliveryCharge"><strong>Free delivery</strong> to {{ district }} on this order.</template>
                            <template v-else>
                                <strong>{{ money(deliveryCharge) }}</strong> delivery to {{ district }}.
                                <span v-if="toFreeDelivery > 0">Add {{ money(toFreeDelivery) }} more for free delivery.</span>
                            </template>
                        </p>
                    </div>

                    <dl class="rm-facts">
                        <template v-if="product.brand">
                            <dt>Brand</dt>
                            <dd><RouterLink :to="`/brand/${product.brand.slug}`">{{ product.brand.name }}</RouterLink></dd>
                        </template>
                        <template v-if="product.category">
                            <dt>Category</dt>
                            <dd><RouterLink :to="`/category/${product.category.slug}`">{{ product.category.name }}</RouterLink></dd>
                        </template>
                        <dt>SKU</dt>
                        <dd>{{ product.sku }}</dd>
                    </dl>
                </div>
            </div>

            <ul class="rm-assure">
                <li><i class="ti ti-truck-delivery"></i><div><strong>Delivery all over Bangladesh</strong><span>Inside Dhaka {{ money(shippingZones.inside_dhaka.cost) }}, everywhere else {{ money(shippingZones.outside_dhaka.cost) }}.<template v-if="freeShippingOver"> Free over {{ money(freeShippingOver) }}.</template></span></div></li>
                <li><i class="ti ti-cash"></i><div><strong>Cash on delivery</strong><span>We call to confirm your order, and you pay the rider when it arrives.</span></div></li>
                <li><i class="ti ti-phone"></i><div><strong>Not sure it fits?</strong><span>Call <a :href="`tel:${store.hotline_tel}`">{{ store.hotline_display }}</a>, {{ store.office_hours }}, before you order.</span></div></li>
            </ul>

            <div id="reviews" class="rm-tabs" role="tablist">
                <button role="tab" :class="{ active: tab === 'description' }" :aria-selected="tab === 'description'" @click="tab = 'description'">Description</button>
                <button role="tab" :class="{ active: tab === 'reviews' }" :aria-selected="tab === 'reviews'" @click="tab = 'reviews'">Reviews ({{ product.reviews_count }})</button>
            </div>

            <div v-if="tab === 'description'" class="rm-tab-panel" role="tabpanel">
                <div v-if="detailsLoading" aria-busy="true">
                    <div v-for="n in 4" :key="n" class="rm-skeleton mb-2" :style="{ height: '14px', width: `${90 - n * 12}%` }"></div>
                </div>
                <div v-else-if="product.description" class="rm-rich-text" v-html="safeHtml(product.description)"></div>
                <p v-else class="text-secondary mb-0">No description yet. Call us and we will tell you everything about this item.</p>
            </div>

            <div v-else class="rm-tab-panel" role="tabpanel">
                <div class="rm-reviews">
                    <div>
                        <template v-if="product.reviews_count">
                            <div class="rm-score">{{ product.rating.toFixed(1) }}</div>
                            <StarRating :rating="product.rating" />
                        </template>
                        <div v-else class="fw-semibold">No ratings yet</div>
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

            <div v-if="product.in_stock && product.has_price" class="rm-buybar d-md-none" :class="{ 'is-visible': showBuybar }" :aria-hidden="!showBuybar" :inert="showBuybar ? null : ''">
                <img :src="product.image || placeholder" alt="" @error="onImageError">
                <div class="min-w-0 flex-fill">
                    <div class="rm-price">{{ money(product.price) }}</div>
                    <div v-if="product.discount_percent" class="rm-was">{{ money(product.regular_price) }}</div>
                </div>
                <button class="rm-buybar-cart" :aria-label="inCart ? `View cart, ${inCart} of this item` : 'Add to cart'" @click="inCart ? cart.openDrawer() : addToCart()">
                    <i class="ti" :class="inCart ? 'ti-shopping-cart-check' : 'ti-shopping-cart-plus'"></i><span v-if="inCart" class="rm-dot">{{ inCart }}</span>
                </button>
                <button class="btn btn-primary" @click="buyNow">Buy now</button>
            </div>
        </template>
    </div>
</template>

<script setup>
import { store, whatsappLink } from '@/utils/store';
import { trackViewContent } from '@/utils/track';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors } from '@/api';
import ProductRail from '@/components/ProductRail.vue';
import StarRating from '@/components/StarRating.vue';
import { useAuthStore } from '@/stores/auth';
import { maxFor, useCartStore } from '@/stores/cart';
import { useToastStore } from '@/stores/toast';
import { useWishlistStore } from '@/stores/wishlist';
import { date, money, onImageError, placeholder } from '@/utils/format';
import { previewFor } from '@/utils/preview';
import { rememberViewed } from '@/utils/recent';
import { divisions, freeShippingOver, safeHtml, saveDistrict, savedDistrict, shippingCost, shippingZones, zoneForDistrict } from '@/utils/shop';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const cart = useCartStore();
const toast = useToastStore();
const wishlist = useWishlistStore();

const loading = ref(true);
const detailsLoading = ref(true);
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

const slides = ref(null);
const buyBox = ref(null);
const zoomed = ref(false);
const zoomOrigin = ref('50% 50%');
const showBuybar = ref(false);
const district = ref(savedDistrict());
let buyBoxObserver = null;

const gallery = computed(() => [product.value?.image, ...(product.value?.images || []).map((image) => image.url)].filter(Boolean));
const maxQuantity = computed(() => (product.value ? maxFor(product.value) : 1));
const inCart = computed(() => (product.value ? cart.quantityOf(product.value.id) : 0));
const zoomStyle = computed(() => (zoomed.value ? { transformOrigin: zoomOrigin.value, transform: 'scale(1.9)' } : null));

// The estimate counts what is already in the cart plus this item, so the free delivery hint is honest.
const orderSubtotal = computed(() => cart.subtotal + (inCart.value || !product.value ? 0 : product.value.price * quantity.value));
const deliveryZone = computed(() => zoneForDistrict(district.value));
const deliveryCharge = computed(() => (deliveryZone.value ? shippingCost(deliveryZone.value, orderSubtotal.value) : 0));
const toFreeDelivery = computed(() => (freeShippingOver === null ? 0 : freeShippingOver - orderSubtotal.value));

// Hover zoom follows the pointer on desktop; touch screens swipe through the photos instead.
function zoomAt(event) {
    if (!window.matchMedia('(hover: hover) and (min-width: 768px)').matches) {
        return;
    }

    const box = event.currentTarget.getBoundingClientRect();
    zoomOrigin.value = `${((event.clientX - box.left) / box.width) * 100}% ${((event.clientY - box.top) / box.height) * 100}%`;
    zoomed.value = true;
}

function showImage(index) {
    activeImage.value = gallery.value[index];
    slides.value?.scrollTo({ left: index * slides.value.clientWidth, behavior: 'smooth' });
}

function onSlidesScroll() {
    const el = slides.value;
    const image = gallery.value[Math.round(el.scrollLeft / el.clientWidth)];

    if (image) {
        activeImage.value = image;
    }
}

async function share() {
    const url = window.location.href;

    if (navigator.share) {
        try {
            await navigator.share({ title: product.value.name, url });
        } catch {
            // The customer closed the share sheet.
        }

        return;
    }

    try {
        await navigator.clipboard.writeText(url);
        toast.success('Link copied');
    } catch {
        toast.error('Could not copy the link. Copy it from the address bar.');
    }
}

// On phones the sticky buy bar only appears once the main buttons have scrolled out of sight.
function watchBuyBox(el) {
    buyBoxObserver?.disconnect();
    showBuybar.value = false;

    if (el && 'IntersectionObserver' in window) {
        buyBoxObserver = new IntersectionObserver(([entry]) => {
            showBuybar.value = !entry.isIntersecting && entry.boundingClientRect.top < 0;
        });
        buyBoxObserver.observe(el);
    }
}

watch(buyBox, watchBuyBox);
watch(district, saveDistrict);
watch(() => product.value?.id, () => {
    slides.value?.scrollTo({ left: 0 });
    zoomed.value = false;
});
onBeforeUnmount(() => buyBoxObserver?.disconnect());

async function load() {
    const preview = previewFor(route.params.slug);

    if (preview) {
        product.value = { ...preview, images: [] };
        activeImage.value = preview.image || placeholder;
        document.title = `${preview.name} - Rev Auto BD`;
        loading.value = false;
    }

    try {
        const { data } = await api.get(`/products/${route.params.slug}`);
        product.value = data.data;
        related.value = data.related;
        canReview.value = data.can_review;
        activeImage.value = data.data.image || placeholder;
        document.title = `${data.data.name} - Rev Auto BD`;
        rememberViewed(data.data);
        trackViewContent(data.data);
    } catch {
        router.replace({ name: 'not-found', params: { pathMatch: route.path.substring(1).split('/') } });
    } finally {
        loading.value = false;
        detailsLoading.value = false;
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
    const added = cart.add(product.value, quantity.value);

    if (!added) {
        toast.error(maxQuantity.value === 1
            ? 'This one is already in your cart, and it is the last one we have.'
            : `Your cart already has all ${maxQuantity.value} we can send.`);

        return;
    }

    if (added < quantity.value) {
        toast.success(`Added ${added}. That is all we have in stock.`);
    }

    cart.openDrawer();
}

function buyNow() {
    clampQuantity();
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

watch(tab, (value) => {
    if (value === 'reviews' && !reviewsMeta.value) {
        loadReviews();
    }
});

load();
</script>
