<template>
    <div class="rm-shop">
        <div class="rm-topbar d-none d-md-block">
            <div class="container-xl d-flex justify-content-between py-1">
                <div class="d-flex gap-3">
                    <span><i class="ti ti-phone me-1"></i>Hotline: 09610-000000</span>
                    <span><i class="ti ti-truck-delivery me-1"></i>Free delivery on orders over {{ money(5000) }}</span>
                </div>
                <div class="d-flex gap-3">
                    <RouterLink to="/track-order"><i class="ti ti-map-pin me-1"></i>Track Order</RouterLink>
                    <RouterLink v-if="auth.isAdmin" to="/admin"><i class="ti ti-layout-dashboard me-1"></i>Admin Panel</RouterLink>
                </div>
            </div>
        </div>

        <header class="rm-header sticky-top">
            <div class="container-xl py-2 py-md-3">
                <div class="row g-2 g-md-4 align-items-center">
                    <div class="col-auto">
                        <button class="btn btn-ghost-secondary btn-icon d-md-none" @click="mobileMenu = true" aria-label="Menu">
                            <i class="ti ti-menu-2 fs-2"></i>
                        </button>
                        <RouterLink to="/" class="rm-logo ms-1 ms-md-0"><i class="ti ti-steering-wheel text-primary"></i> Rev<span>Mart</span></RouterLink>
                    </div>
                    <div class="col order-last order-md-0 col-12 col-md">
                        <form class="rm-search input-group" @submit.prevent="search">
                            <input v-model="query" type="search" class="form-control" placeholder="Search car accessories, perfume, LED lights...">
                            <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
                        </form>
                    </div>
                    <div class="col-auto ms-auto d-flex align-items-center gap-4">
                        <RouterLink to="/wishlist" class="rm-header-action d-none d-md-inline-flex">
                            <i class="ti ti-heart"></i><span>Wishlist</span>
                            <span v-if="wishlist.count" class="badge bg-red text-white badge-pill">{{ wishlist.count }}</span>
                        </RouterLink>
                        <div v-if="auth.isLoggedIn" class="dropdown">
                            <button class="rm-header-action" data-bs-toggle="dropdown">
                                <i class="ti ti-user-circle"></i><span class="d-none d-md-inline">{{ firstName }}</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <RouterLink v-if="auth.isAdmin" to="/admin" class="dropdown-item"><i class="ti ti-layout-dashboard me-2"></i>Admin Panel</RouterLink>
                                <RouterLink to="/account" class="dropdown-item"><i class="ti ti-package me-2"></i>My Orders</RouterLink>
                                <RouterLink to="/wishlist" class="dropdown-item"><i class="ti ti-heart me-2"></i>Wishlist</RouterLink>
                                <div class="dropdown-divider"></div>
                                <button class="dropdown-item text-danger" @click="logout"><i class="ti ti-logout me-2"></i>Logout</button>
                            </div>
                        </div>
                        <RouterLink v-else to="/login" class="rm-header-action">
                            <i class="ti ti-user"></i><span class="d-none d-md-inline">Sign In</span>
                        </RouterLink>
                        <RouterLink to="/cart" class="rm-header-action">
                            <i class="ti ti-shopping-cart"></i><span class="d-none d-md-inline">{{ money(cart.subtotal) }}</span>
                            <span v-if="cart.count" class="badge bg-primary text-white badge-pill">{{ cart.count }}</span>
                        </RouterLink>
                    </div>
                </div>
            </div>

            <nav class="rm-catnav d-none d-md-block" @mouseleave="openCategory = null">
                <div class="container-xl">
                    <ul class="nav flex-nowrap rm-catnav-scroll">
                        <li class="nav-item">
                            <RouterLink to="/shop" class="nav-link"><i class="ti ti-category me-1"></i>All Products</RouterLink>
                        </li>
                        <li v-for="category in catalog.categories" :key="category.id" class="nav-item" @mouseenter="openCategory = category">
                            <RouterLink :to="`/category/${category.slug}`" class="nav-link">{{ category.name }}</RouterLink>
                        </li>
                    </ul>
                </div>
                <div v-if="openCategory?.children?.length" class="rm-mega">
                    <div class="container-xl py-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <RouterLink :to="`/category/${openCategory.slug}`" class="fw-bold fs-3" @click="openCategory = null">{{ openCategory.name }}</RouterLink>
                        </div>
                        <div class="row row-cols-2 row-cols-md-4 row-cols-lg-5 g-2">
                            <div v-for="child in openCategory.children" :key="child.id" class="col">
                                <RouterLink :to="`/category/${child.slug}`" @click="openCategory = null"><i class="ti ti-chevron-right text-primary"></i> {{ child.name }}</RouterLink>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <main class="py-3 py-md-4">
            <RouterView :key="$route.path" />
        </main>

        <footer class="rm-footer pt-5 pb-3 mt-4">
            <div class="container-xl">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="rm-logo text-white mb-2"><i class="ti ti-steering-wheel text-primary"></i> Rev<span>Mart</span></div>
                        <p>Genuine car accessories, care products, electronics and spare parts delivered all over Bangladesh. Cash on delivery available.</p>
                        <div class="d-flex gap-2">
                            <span class="badge bg-primary-lt"><i class="ti ti-cash me-1"></i>Cash on Delivery</span>
                            <span class="badge bg-primary-lt"><i class="ti ti-truck me-1"></i>Nationwide Delivery</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <h4>Shop</h4>
                        <ul class="list-unstyled">
                            <li v-for="category in catalog.categories.slice(0, 6)" :key="category.id" class="mb-1">
                                <RouterLink :to="`/category/${category.slug}`">{{ category.name }}</RouterLink>
                            </li>
                        </ul>
                    </div>
                    <div class="col-6 col-md-2">
                        <h4>Customer</h4>
                        <ul class="list-unstyled">
                            <li class="mb-1"><RouterLink to="/account">My Account</RouterLink></li>
                            <li class="mb-1"><RouterLink to="/track-order">Track Order</RouterLink></li>
                            <li class="mb-1"><RouterLink to="/wishlist">Wishlist</RouterLink></li>
                            <li class="mb-1"><RouterLink to="/cart">Cart</RouterLink></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h4>Contact</h4>
                        <p class="mb-1"><i class="ti ti-map-pin me-1"></i>Dhaka, Bangladesh</p>
                        <p class="mb-1"><i class="ti ti-phone me-1"></i>09610-000000</p>
                        <p class="mb-1"><i class="ti ti-mail me-1"></i>support@revmart.test</p>
                    </div>
                </div>
                <hr class="border-secondary opacity-25">
                <div class="small text-center">© {{ new Date().getFullYear() }} RevMart. Demo store built with Laravel, Vue &amp; Tabler.</div>
            </div>
        </footer>

        <nav class="rm-mobile-nav d-flex d-md-none">
            <RouterLink to="/"><i class="ti ti-home"></i>Home</RouterLink>
            <RouterLink to="/shop"><i class="ti ti-category"></i>Shop</RouterLink>
            <RouterLink to="/cart"><i class="ti ti-shopping-cart"></i>Cart <span v-if="cart.count" class="badge bg-primary text-white badge-pill position-absolute top-0 start-50 ms-2">{{ cart.count }}</span></RouterLink>
            <RouterLink to="/wishlist"><i class="ti ti-heart"></i>Wishlist</RouterLink>
            <RouterLink :to="auth.isLoggedIn ? '/account' : '/login'"><i class="ti ti-user"></i>Account</RouterLink>
        </nav>

        <template v-if="mobileMenu">
            <div class="offcanvas offcanvas-start show" style="visibility: visible">
                <div class="offcanvas-header">
                    <span class="rm-logo fs-2">Rev<span>Mart</span></span>
                    <button type="button" class="btn-close" @click="mobileMenu = false"></button>
                </div>
                <div class="offcanvas-body p-0">
                    <div class="list-group list-group-flush">
                        <template v-for="category in catalog.categories" :key="category.id">
                            <RouterLink :to="`/category/${category.slug}`" class="list-group-item list-group-item-action fw-medium" @click="mobileMenu = false">
                                {{ category.name }}
                            </RouterLink>
                        </template>
                        <RouterLink to="/track-order" class="list-group-item list-group-item-action" @click="mobileMenu = false"><i class="ti ti-map-pin me-1"></i>Track Order</RouterLink>
                    </div>
                </div>
            </div>
            <div class="offcanvas-backdrop fade show" @click="mobileMenu = false"></div>
        </template>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useCatalogStore } from '@/stores/catalog';
import { useWishlistStore } from '@/stores/wishlist';
import { money } from '@/utils/format';

const auth = useAuthStore();
const cart = useCartStore();
const catalog = useCatalogStore();
const wishlist = useWishlistStore();
const route = useRoute();
const router = useRouter();

const query = ref(route.query.q || '');
const openCategory = ref(null);
const mobileMenu = ref(false);

const firstName = computed(() => auth.user?.name?.split(' ')[0]);

catalog.load();

watch(() => auth.isLoggedIn, (loggedIn) => {
    loggedIn ? wishlist.load() : wishlist.reset();
}, { immediate: true });

watch(() => route.query.q, (value) => {
    query.value = value || '';
});

function search() {
    router.push({ name: 'shop', query: query.value ? { q: query.value } : {} });
}

async function logout() {
    await auth.logout();
    router.push('/');
}
</script>
