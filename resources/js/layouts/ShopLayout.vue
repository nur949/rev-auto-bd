<template>
    <div class="rm-shop" :class="{ 'has-buybar': $route.name === 'product' }">
        <header class="rm-header">
            <div class="container-xl">
                <div class="rm-header-main">
                    <RouterLink to="/" class="rm-logo"><i class="ti ti-steering-wheel"></i>Rev<span>Mart</span></RouterLink>

                    <form class="rm-search" role="search" @submit.prevent="search">
                        <input v-model="query" type="search" placeholder="Search engine oil, wiper blades, dash cams..." aria-label="Search products">
                        <button type="submit" aria-label="Search"><i class="ti ti-search"></i></button>
                    </form>

                    <div class="rm-actions">
                        <div v-if="auth.isLoggedIn" class="position-relative" @mouseleave="accountOpen = false">
                            <button class="rm-account" :aria-expanded="accountOpen" @click="accountOpen = !accountOpen">
                                <span class="rm-account-icon"><i class="ti ti-user"></i></span>
                                <div class="text-start"><small>Hello</small><strong>{{ firstName }}</strong></div>
                            </button>
                            <div v-if="accountOpen" class="rm-dropdown" style="left: auto; right: 0" @click="accountOpen = false">
                                <RouterLink v-if="auth.isAdmin" to="/admin">Admin panel</RouterLink>
                                <RouterLink to="/account">My orders</RouterLink>
                                <RouterLink to="/wishlist">Wishlist</RouterLink>
                                <RouterLink to="/track-order">Track an order</RouterLink>
                                <a href="#" @click.prevent="logout">Sign out</a>
                            </div>
                        </div>
                        <RouterLink v-else to="/login" class="rm-account">
                            <span class="rm-account-icon"><i class="ti ti-user"></i></span>
                            <div><small>Sign in</small><strong>Account</strong></div>
                        </RouterLink>

                        <RouterLink to="/wishlist" class="rm-count-btn" aria-label="Wishlist">
                            <i class="ti ti-heart"></i><span v-if="wishlist.count" class="rm-count">{{ wishlist.count }}</span>
                        </RouterLink>
                        <RouterLink to="/compare" class="rm-count-btn" aria-label="Compare">
                            <i class="ti ti-arrows-exchange"></i><span v-if="compare.count" class="rm-count">{{ compare.count }}</span>
                        </RouterLink>
                        <RouterLink to="/cart" class="rm-count-btn" aria-label="Cart">
                            <i class="ti ti-shopping-cart"></i><span v-if="cart.count" class="rm-count">{{ cart.count }}</span>
                        </RouterLink>
                    </div>
                </div>

                <div class="rm-mobile-head">
                    <button class="rm-count-btn" aria-label="Open menu" @click="drawer = true"><i class="ti ti-menu-2"></i></button>
                    <RouterLink to="/" class="rm-logo"><i class="ti ti-steering-wheel"></i>Rev<span>Mart</span></RouterLink>
                    <RouterLink to="/cart" class="rm-count-btn" aria-label="Cart">
                        <i class="ti ti-shopping-cart"></i><span v-if="cart.count" class="rm-count">{{ cart.count }}</span>
                    </RouterLink>
                </div>
                <form v-if="mobileSearch" class="rm-search rm-mobile-search d-md-none" role="search" @submit.prevent="search">
                    <input ref="mobileSearchInput" v-model="query" type="search" placeholder="Search products" aria-label="Search products">
                    <button type="submit" aria-label="Search"><i class="ti ti-search"></i></button>
                </form>
            </div>

            <nav class="rm-nav" aria-label="Categories" @mouseleave="openMenu = null">
                <div class="container-xl rm-nav-inner">
                    <div class="rm-nav-item" @mouseenter="openMenu = 'all'">
                        <button class="rm-nav-all" :aria-expanded="openMenu === 'all'" @click="openMenu = openMenu === 'all' ? null : 'all'">
                            <i class="ti ti-menu-2"></i>All categories
                        </button>
                        <div v-if="openMenu === 'all'" class="rm-dropdown rm-dropdown-all" @click="openMenu = null">
                            <RouterLink v-for="category in catalog.categories" :key="category.id" :to="`/category/${category.slug}`">
                                {{ category.name }}<i v-if="category.children?.length" class="ti ti-chevron-right text-secondary"></i>
                            </RouterLink>
                            <RouterLink to="/brands">All brands</RouterLink>
                        </div>
                    </div>

                    <div class="rm-nav-links">
                        <div v-for="category in navCategories" :key="category.id" class="rm-nav-item" @mouseenter="openMenu = category.id">
                            <RouterLink :to="`/category/${category.slug}`" class="rm-nav-link" @click="openMenu = null">
                                {{ category.name }}<i v-if="category.children?.length" class="ti ti-chevron-down"></i>
                            </RouterLink>
                            <div v-if="openMenu === category.id && category.children?.length" class="rm-dropdown" @click="openMenu = null">
                                <RouterLink v-for="child in category.children" :key="child.id" :to="`/category/${child.slug}`">{{ child.name }}</RouterLink>
                            </div>
                        </div>
                        <div class="rm-nav-item">
                            <RouterLink to="/brands" class="rm-nav-link">Brands</RouterLink>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <main class="py-3 py-md-4">
            <RouterView :key="$route.path" />
        </main>

        <footer class="rm-footer">
            <div class="container-xl">
                <div class="rm-footer-grid">
                    <div>
                        <RouterLink to="/" class="rm-logo"><i class="ti ti-steering-wheel"></i>Rev<span>Mart</span></RouterLink>
                        <p class="mb-0" style="max-width: 36ch">Car accessories, care products, lubricants and spare parts, delivered across Bangladesh with cash on delivery.</p>
                        <div class="rm-contact">
                            <div><i class="ti ti-phone"></i><div><strong>Call us</strong><a href="tel:09610000000">09610-000000</a></div></div>
                            <div><i class="ti ti-mail"></i><div><strong>Email</strong><a href="mailto:support@revmart.test">support@revmart.test</a></div></div>
                            <div><i class="ti ti-map-pin"></i><div><strong>Address</strong>Dhaka, Bangladesh</div></div>
                        </div>
                    </div>
                    <div>
                        <h2>Shop</h2>
                        <ul>
                            <li v-for="category in catalog.categories.slice(0, 6)" :key="category.id"><RouterLink :to="`/category/${category.slug}`">{{ category.name }}</RouterLink></li>
                        </ul>
                    </div>
                    <div>
                        <h2>Your account</h2>
                        <ul>
                            <li><RouterLink to="/account">My orders</RouterLink></li>
                            <li><RouterLink to="/track-order">Track an order</RouterLink></li>
                            <li><RouterLink to="/wishlist">Wishlist</RouterLink></li>
                            <li><RouterLink to="/compare">Compare</RouterLink></li>
                            <li><RouterLink to="/cart">Cart</RouterLink></li>
                        </ul>
                    </div>
                    <div>
                        <h2>Help</h2>
                        <ul>
                            <li><RouterLink to="/shop">All products</RouterLink></li>
                            <li><RouterLink to="/brands">Brands</RouterLink></li>
                            <li><RouterLink to="/shop?on_sale=1">On sale</RouterLink></li>
                        </ul>
                    </div>
                </div>

                <div class="rm-footer-bar">
                    <div>&copy; {{ year }} RevMart. Developed by Fara IT Fusion Ltd.</div>
                    <div class="rm-pay" aria-label="Payment options">
                        <span>Cash on delivery</span><span>bKash</span><span>Nagad</span><span>Visa</span><span>Mastercard</span>
                    </div>
                </div>
            </div>
        </footer>

        <nav class="rm-bottom-nav" aria-label="Shortcuts">
            <RouterLink to="/"><i class="ti ti-building-store"></i>Store</RouterLink>
            <button @click="openMobileSearch"><i class="ti ti-search"></i>Search</button>
            <RouterLink to="/wishlist"><i class="ti ti-heart"></i>Wishlist<span v-if="wishlist.count" class="rm-count">{{ wishlist.count }}</span></RouterLink>
            <RouterLink :to="auth.isLoggedIn ? '/account' : '/login'"><i class="ti ti-user"></i>Account</RouterLink>
            <button @click="drawer = true"><i class="ti ti-category"></i>Categories</button>
        </nav>

        <div v-if="drawer" class="rm-backdrop" @click="drawer = false"></div>
        <aside class="rm-drawer" :class="{ open: drawer }" :aria-hidden="!drawer" aria-label="Menu">
            <div class="rm-drawer-head">
                <span class="rm-logo"><i class="ti ti-steering-wheel"></i>Rev<span>Mart</span></span>
                <button class="rm-icon-btn" aria-label="Close menu" @click="drawer = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="rm-drawer-body" @click="closeDrawerOnLink">
                <template v-for="category in catalog.categories" :key="category.id">
                    <div class="rm-drawer-row">
                        <RouterLink :to="`/category/${category.slug}`">{{ category.name }}</RouterLink>
                        <button
                            v-if="category.children?.length"
                            :aria-label="`Show ${category.name} sub categories`"
                            :aria-expanded="drawerOpen === category.id"
                            @click="drawerOpen = drawerOpen === category.id ? null : category.id"
                        >
                            <i class="ti" :class="drawerOpen === category.id ? 'ti-minus' : 'ti-plus'"></i>
                        </button>
                    </div>
                    <div v-if="drawerOpen === category.id" class="rm-drawer-sub">
                        <RouterLink v-for="child in category.children" :key="child.id" :to="`/category/${child.slug}`">{{ child.name }}</RouterLink>
                    </div>
                </template>
                <div class="rm-drawer-row"><RouterLink to="/brands">Brands</RouterLink></div>
                <div class="rm-drawer-row"><RouterLink to="/compare">Compare ({{ compare.count }})</RouterLink></div>
                <div class="rm-drawer-row"><RouterLink to="/track-order">Track an order</RouterLink></div>
                <div v-if="auth.isAdmin" class="rm-drawer-row"><RouterLink to="/admin">Admin panel</RouterLink></div>
                <div v-if="auth.isLoggedIn" class="rm-drawer-row"><a href="#" @click.prevent="logout">Sign out</a></div>
            </div>
        </aside>

        <QuickView :product="quickProduct" @close="quickProduct = null" />
    </div>
</template>

<script setup>
import { computed, nextTick, provide, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import QuickView from '@/components/QuickView.vue';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useCatalogStore } from '@/stores/catalog';
import { useCompareStore } from '@/stores/compare';
import { useWishlistStore } from '@/stores/wishlist';

const auth = useAuthStore();
const cart = useCartStore();
const catalog = useCatalogStore();
const compare = useCompareStore();
const wishlist = useWishlistStore();
const route = useRoute();
const router = useRouter();

const query = ref(route.query.q || '');
const openMenu = ref(null);
const accountOpen = ref(false);
const drawer = ref(false);
const drawerOpen = ref(null);
const mobileSearch = ref(false);
const mobileSearchInput = ref(null);
const quickProduct = ref(null);
const year = new Date().getFullYear();

const firstName = computed(() => auth.user?.name?.split(' ')[0]);
const navCategories = computed(() => catalog.categories.slice(0, 6));

provide('openQuickView', (product) => {
    quickProduct.value = product;
});

catalog.load();

watch(() => auth.isLoggedIn, (loggedIn) => {
    loggedIn ? wishlist.load() : wishlist.reset();
}, { immediate: true });

watch(() => route.query.q, (value) => {
    query.value = value || '';
});

watch(() => route.fullPath, () => {
    drawer.value = false;
    openMenu.value = null;
    quickProduct.value = null;
});

watch(drawer, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

function search() {
    mobileSearch.value = false;
    router.push({ name: 'shop', query: query.value ? { q: query.value } : {} });
}

async function openMobileSearch() {
    mobileSearch.value = !mobileSearch.value;
    window.scrollTo({ top: 0, behavior: 'smooth' });
    await nextTick();
    mobileSearchInput.value?.focus();
}

function closeDrawerOnLink(event) {
    if (event.target.closest('a')) {
        drawer.value = false;
    }
}

async function logout() {
    accountOpen.value = false;
    drawer.value = false;
    await auth.logout();
    router.push('/');
}
</script>
