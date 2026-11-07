import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from './stores/auth';
import ShopLayout from './layouts/ShopLayout.vue';

const routes = [
    {
        path: '/',
        component: ShopLayout,
        children: [
            { path: '', name: 'home', component: () => import('./pages/shop/Home.vue') },
            { path: 'shop', name: 'shop', component: () => import('./pages/shop/Shop.vue') },
            { path: 'category/:slug', name: 'category', component: () => import('./pages/shop/Shop.vue') },
            { path: 'brand/:slug', name: 'brand', component: () => import('./pages/shop/Shop.vue') },
            { path: 'brands', name: 'brands', component: () => import('./pages/shop/Brands.vue') },
            { path: 'product/:slug', name: 'product', component: () => import('./pages/shop/Product.vue') },
            { path: 'cart', name: 'cart', component: () => import('./pages/shop/Cart.vue') },
            { path: 'checkout', name: 'checkout', component: () => import('./pages/shop/Checkout.vue') },
            { path: 'order-success/:number', name: 'order-success', component: () => import('./pages/shop/OrderSuccess.vue') },
            { path: 'track-order', name: 'track-order', component: () => import('./pages/shop/TrackOrder.vue') },
            { path: 'login', name: 'login', component: () => import('./pages/shop/Login.vue'), meta: { guest: true } },
            { path: 'register', name: 'register', component: () => import('./pages/shop/Register.vue'), meta: { guest: true } },
            { path: 'account', name: 'account', component: () => import('./pages/shop/Account.vue'), meta: { auth: true } },
            { path: 'account/orders/:number', name: 'account-order', component: () => import('./pages/shop/AccountOrder.vue'), meta: { auth: true } },
            { path: 'wishlist', name: 'wishlist', component: () => import('./pages/shop/Wishlist.vue'), meta: { auth: true } },
        ],
    },
    {
        path: '/:pathMatch(.*)*',
        component: ShopLayout,
        children: [{ path: '', name: 'not-found', component: () => import('./pages/shop/NotFound.vue') }],
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, saved) {
        if (saved) {
            return saved;
        }

        return to.path === from.path ? false : { top: 0 };
    },
});

router.beforeEach((to) => {
    const auth = useAuthStore();

    if (to.matched.some((route) => route.meta.auth) && !auth.isLoggedIn) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guest && auth.isLoggedIn) {
        return { name: 'account' };
    }
});

export default router;
