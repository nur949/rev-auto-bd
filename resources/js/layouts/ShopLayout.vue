<template>
    <div class="rm-shop" :class="{ 'has-buybar': $route.name === 'product' }">
        <header class="rm-header">
            <div class="container-xl">
                <div class="rm-header-main">
                    <RouterLink to="/" class="rm-logo"><img :src="store.logo" :alt="store.name" width="658" height="96"></RouterLink>

                    <SearchBox variant="rm-search-main" placeholder="Search engine oil, filters, car care..." />

                    <div class="rm-actions">
                        <RouterLink to="/track-order" class="rm-action"><i class="ti ti-map-pin"></i><span class="rm-label rm-label-stack"><small>Your order</small>Track order</span></RouterLink>

                        <div v-if="auth.isLoggedIn" class="position-relative" @mouseleave="accountOpen = false">
                            <button class="rm-action" :aria-expanded="accountOpen" @click="accountOpen = !accountOpen">
                                <i class="ti ti-user"></i><span class="rm-label rm-label-stack"><small>Hello</small>{{ firstName }}</span>
                            </button>
                            <div v-if="accountOpen" class="rm-dropdown" style="left: auto; right: 0" @click="accountOpen = false">
                                <a v-if="auth.isAdmin" href="/admin">Admin panel</a>
                                <RouterLink to="/account">My orders</RouterLink>
                                <RouterLink to="/wishlist">Wishlist</RouterLink>
                                <a href="#" @click.prevent="logout">Sign out</a>
                            </div>
                        </div>
                        <RouterLink v-else to="/login" class="rm-action"><i class="ti ti-user"></i><span class="rm-label rm-label-stack"><small>Sign in</small>Account</span></RouterLink>

                        <RouterLink to="/wishlist" class="rm-action" aria-label="Wishlist">
                            <i class="ti ti-heart"></i><span v-if="wishlist.count" class="rm-dot">{{ wishlist.count }}</span>
                        </RouterLink>
                        <button class="rm-action" :aria-label="`Open cart, ${cart.count} items`" @click="cart.openDrawer()">
                            <i class="ti ti-shopping-cart"></i><span :key="cartBumps" class="rm-dot" :class="{ 'is-bumped': cartBumps }">{{ cart.count }}</span>
                        </button>
                    </div>
                </div>

                <div class="rm-mobile-head">
                    <button class="rm-action" aria-label="Open menu" @click="drawer = true"><i class="ti ti-menu-2"></i></button>
                    <RouterLink to="/" class="rm-logo"><img :src="store.logo" :alt="store.name" width="658" height="96"></RouterLink>
                    <button class="rm-action" :aria-label="`Open cart, ${cart.count} items`" @click="cart.openDrawer()">
                        <i class="ti ti-shopping-cart"></i><span v-if="cart.count" :key="cartBumps" class="rm-dot" :class="{ 'is-bumped': cartBumps }">{{ cart.count }}</span>
                    </button>
                </div>
                <SearchBox v-if="mobileSearch" ref="mobileSearchInput" variant="rm-mobile-search d-md-none" placeholder="Search products" @done="mobileSearch = false" />

            </div>

            <div class="rm-navbar">
                <nav class="container-xl rm-nav-inner" aria-label="Categories" @mouseleave="openMenu = null">
                    <div class="rm-nav-item" @mouseenter="openMenu = 'all'">
                        <button class="rm-nav-all" :aria-expanded="openMenu === 'all'" @click="openMenu = openMenu === 'all' ? null : 'all'">
                            <i class="ti ti-menu-2"></i>All categories
                        </button>
                        <div v-if="openMenu === 'all'" class="rm-dropdown rm-dropdown-all" @click="openMenu = null">
                            <RouterLink v-for="category in catalog.categories" :key="category.id" :to="`/category/${category.slug}`">{{ category.name }}</RouterLink>
                        </div>
                    </div>

                    <div ref="navLinks" class="rm-nav-links">
                        <div v-for="(category, index) in navCategories" v-show="index < visibleNavCount" :key="category.id" class="rm-nav-item" data-nav-category @mouseenter="openMenu = category.id">
                            <RouterLink :to="`/category/${category.slug}`" class="rm-nav-link" @click="openMenu = null">
                                {{ category.name }}<i v-if="category.children?.length" class="ti ti-chevron-down"></i>
                            </RouterLink>
                            <div v-if="openMenu === category.id && category.children?.length" class="rm-dropdown" @click="openMenu = null">
                                <RouterLink v-for="child in category.children" :key="child.id" :to="`/category/${child.slug}`">{{ child.name }}</RouterLink>
                            </div>
                        </div>
                    </div>

                    <div class="rm-nav-fixed">
                        <div class="rm-nav-item"><RouterLink to="/brands" class="rm-nav-link">Brands</RouterLink></div>
                    </div>
                </nav>
            </div>
        </header>

        <main class="rm-main py-3 py-md-4">
            <RouterView :key="viewKey" />
        </main>

        <footer class="rm-footer">
            <div class="container-xl">
                <section class="rm-trust" aria-label="Ordering from Rev Auto BD">
                    <div><i class="ti ti-cash" aria-hidden="true"></i><p><strong>Cash on delivery</strong><span>Check it at your door, then pay</span></p></div>
                    <div><i class="ti ti-truck-delivery" aria-hidden="true"></i><p><strong>Delivery {{ money(shippingZones.inside_dhaka.cost) }} in Dhaka</strong><span>{{ money(shippingZones.outside_dhaka.cost) }} anywhere else in Bangladesh</span></p></div>
                    <div><i class="ti ti-rosette-discount-check" aria-hidden="true"></i><p><strong>Genuine brands</strong><span>Shell, Liqui Moly, Denso, Soft99 and more</span></p></div>
                    <a :href="whatsappLink()" target="_blank" rel="noopener"><i class="ti ti-brand-whatsapp" aria-hidden="true"></i><p><strong>WhatsApp {{ store.whatsapp_display }}</strong><span>Ask before you order, {{ store.office_hours }}</span></p></a>
                </section>

                <div class="rm-footer-grid">
                    <div>
                        <RouterLink to="/" class="rm-logo rm-logo-footer"><img :src="store.logo" :alt="store.name" width="658" height="96" loading="lazy"></RouterLink>
                        <p class="mt-2 mb-0" style="max-width: 38ch">Car accessories, care products, lubricants and spare parts. We call to confirm every order, and you pay the rider when it arrives.</p>
                        <address>
                            <template v-if="store.address">{{ store.address }}<br></template>
                            <a :href="`tel:${store.hotline_tel}`">{{ store.hotline_display }}</a>, {{ store.office_hours }}<br>
                            <a :href="whatsappLink()" target="_blank" rel="noopener">WhatsApp {{ store.whatsapp_display }}</a>
                            <template v-if="store.email"><br><a :href="`mailto:${store.email}`">{{ store.email }}</a></template>
                        </address>
                        <div v-if="socialLinks.length" class="rm-social" :aria-label="`${store.name} on social media`">
                            <a v-for="link in socialLinks" :key="link.url" :href="link.url" target="_blank" rel="noopener"><i class="ti" :class="link.icon" aria-hidden="true"></i>{{ link.label }}</a>
                        </div>
                    </div>
                    <div>
                        <h2>Shop</h2>
                        <ul>
                            <li v-for="category in catalog.categories.slice(0, 6)" :key="category.id"><RouterLink :to="`/category/${category.slug}`">{{ category.name }}</RouterLink></li>
                        </ul>
                    </div>
                    <div>
                        <h2>Your orders</h2>
                        <ul>
                            <li><RouterLink to="/account">My orders</RouterLink></li>
                            <li><RouterLink to="/track-order">Track an order</RouterLink></li>
                            <li><RouterLink to="/wishlist">Wishlist</RouterLink></li>
                            <li><RouterLink to="/cart">Cart</RouterLink></li>
                            <li v-for="page in store.footer_pages" :key="page.slug"><RouterLink :to="`/page/${page.slug}`">{{ page.title }}</RouterLink></li>
                        </ul>
                    </div>
                    <div>
                        <h2>Delivery</h2>
                        <ul>
                            <li v-for="zone in shippingZones" :key="zone.label">{{ zone.label }}: {{ money(zone.cost) }}</li>
                            <li v-if="freeShippingOver">Free over {{ money(freeShippingOver) }}</li>
                            <li>Payment: cash on delivery</li>
                        </ul>
                    </div>
                </div>

                <div class="rm-footer-bar">
                    <span>&copy; {{ year }} Rev Auto BD</span>
                    <span>Developed by Fara IT Fusion Ltd.</span>
                </div>
            </div>
        </footer>

        <nav class="rm-bottom-nav" aria-label="Shortcuts">
            <RouterLink to="/"><i class="ti ti-home"></i>Home</RouterLink>
            <button @click="drawer = true"><i class="ti ti-category"></i>Categories</button>
            <button @click="openMobileSearch"><i class="ti ti-search"></i>Search</button>
            <RouterLink to="/wishlist"><i class="ti ti-heart"></i>Saved<span v-if="wishlist.count" class="rm-dot">{{ wishlist.count }}</span></RouterLink>
            <RouterLink :to="auth.isLoggedIn ? '/account' : '/login'"><i class="ti ti-user"></i>Account</RouterLink>
        </nav>

        <div v-if="drawer" class="rm-backdrop" @click="drawer = false"></div>
        <aside class="rm-drawer" :class="{ open: drawer }" :aria-hidden="!drawer" :inert="drawer ? null : ''" aria-label="Menu">
            <div class="rm-drawer-head">
                <span class="rm-logo"><img :src="store.logo" :alt="store.name" width="658" height="96"></span>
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
                <div class="rm-drawer-row"><RouterLink to="/track-order">Track an order</RouterLink></div>
                <div v-if="auth.isAdmin" class="rm-drawer-row"><a href="/admin">Admin panel</a></div>
                <div v-if="auth.isLoggedIn" class="rm-drawer-row"><a href="#" @click.prevent="logout">Sign out</a></div>
            </div>
        </aside>

        <CartDrawer />
        <QuickView />
    </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import CartDrawer from '@/components/CartDrawer.vue';
import QuickView from '@/components/QuickView.vue';
import SearchBox from '@/components/SearchBox.vue';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useCatalogStore } from '@/stores/catalog';
import { useQuickViewStore } from '@/stores/quickView';
import { useWishlistStore } from '@/stores/wishlist';
import { money } from '@/utils/format';
import { freeShippingOver, shippingZones } from '@/utils/shop';
import { store, whatsappLink } from '@/utils/store';

const socialLabels = {
    facebook: ['Facebook', 'ti-brand-facebook'],
    facebook_secondary: ['Facebook', 'ti-brand-facebook'],
    instagram: ['Instagram', 'ti-brand-instagram'],
    youtube: ['YouTube', 'ti-brand-youtube'],
    tiktok: ['TikTok', 'ti-brand-tiktok'],
};
const socialEntries = Object.entries(store.social || {}).filter(([key, url]) => socialLabels[key] && /^https:\/\//.test(url));
const facebookCount = socialEntries.filter(([key]) => key.startsWith('facebook')).length;
const socialLinks = socialEntries.map(([key, url], index) => ({
    url,
    icon: socialLabels[key][1],
    label: key.startsWith('facebook') && facebookCount > 1 ? `Facebook page ${key === 'facebook' ? 1 : 2}` : socialLabels[key][0],
}));

const auth = useAuthStore();
const cart = useCartStore();
const catalog = useCatalogStore();
const quickView = useQuickViewStore();
const wishlist = useWishlistStore();
const route = useRoute();
const router = useRouter();

const openMenu = ref(null);
const accountOpen = ref(false);
const drawer = ref(false);
const drawerOpen = ref(null);
const mobileSearch = ref(false);
const mobileSearchInput = ref(null);
const year = new Date().getFullYear();

const firstName = computed(() => auth.user?.name?.split(' ')[0]);
const navCategories = computed(() => catalog.categories.slice(0, 10));
const navLinks = ref(null);
const cartBumps = ref(0);

// A new key replays the bump animation each time the cart grows.
watch(() => cart.count, (now, before) => {
    if (now > before) {
        cartBumps.value++;
    }
});
const visibleNavCount = ref(Infinity);

// Shows as many category links as fit the bar; the rest stay one click away under "All categories".
async function fitNavCategories() {
    visibleNavCount.value = Infinity;
    await nextTick();

    const box = navLinks.value;

    if (!box || !box.offsetParent) {
        return;
    }

    let used = 0;
    let count = 0;

    for (const item of box.querySelectorAll('[data-nav-category]')) {
        used += item.offsetWidth;

        if (used > box.clientWidth) {
            break;
        }

        count++;
    }

    visibleNavCount.value = count;
}

// Shop, category and brand pages share one listing view, so moving between them keeps the filter sidebar mounted.
const CATALOG_ROUTES = ['shop', 'category', 'brand'];
const viewKey = computed(() => (CATALOG_ROUTES.includes(route.name) ? 'catalog' : route.path));

catalog.load();

// Fetch the product page code while the visitor browses, so opening a product never waits on a download.
onMounted(() => {
    const prefetch = () => import('@/pages/shop/Product.vue');
    'requestIdleCallback' in window ? window.requestIdleCallback(prefetch) : setTimeout(prefetch, 1500);

    window.addEventListener('resize', fitNavCategories);
    document.fonts?.ready.then(fitNavCategories);
});

onBeforeUnmount(() => window.removeEventListener('resize', fitNavCategories));

watch(navCategories, fitNavCategories);

watch(() => auth.isLoggedIn, (loggedIn) => {
    loggedIn ? wishlist.load() : wishlist.reset();
}, { immediate: true });

watch(() => route.fullPath, () => {
    drawer.value = false;
    openMenu.value = null;
    quickView.close();
});

watch(drawer, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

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
