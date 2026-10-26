import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from './stores/auth';
import ShopLayout from './layouts/ShopLayout.vue';
import AdminLayout from './layouts/AdminLayout.vue';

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
            { path: 'compare', name: 'compare', component: () => import('./pages/shop/Compare.vue') },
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
        path: '/admin',
        component: AdminLayout,
        meta: { auth: true, admin: true },
        children: [
            { path: '', name: 'admin.dashboard', component: () => import('./pages/admin/Dashboard.vue') },
            { path: 'products', name: 'admin.products', component: () => import('./pages/admin/Products.vue') },
            { path: 'products/create', name: 'admin.products.create', component: () => import('./pages/admin/ProductForm.vue') },
            { path: 'products/:id/edit', name: 'admin.products.edit', component: () => import('./pages/admin/ProductForm.vue') },
            { path: 'categories', name: 'admin.categories', component: () => import('./pages/admin/Categories.vue') },
            { path: 'brands', name: 'admin.brands', component: () => import('./pages/admin/Brands.vue') },
            { path: 'banners', name: 'admin.banners', component: () => import('./pages/admin/Banners.vue') },
            { path: 'reviews', name: 'admin.reviews', component: () => import('./pages/admin/Reviews.vue') },
            { path: 'orders', name: 'admin.orders', component: () => import('./pages/admin/Orders.vue') },
            { path: 'orders/:number', name: 'admin.orders.show', component: () => import('./pages/admin/OrderShow.vue') },
            { path: 'customers', name: 'admin.customers', component: () => import('./pages/admin/Customers.vue') },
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

    if (to.matched.some((route) => route.meta.admin) && !auth.isAdmin) {
        return { name: 'home' };
    }

    if (to.meta.guest && auth.isLoggedIn) {
        return { name: auth.isAdmin ? 'admin.dashboard' : 'account' };
    }
});

export default router;
