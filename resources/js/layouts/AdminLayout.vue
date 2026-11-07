<template>
    <div class="page">
        <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
            <div class="container-fluid">
                <button class="navbar-toggler" type="button" @click="open = !open">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <h1 class="navbar-brand navbar-brand-autodark">
                    <RouterLink to="/admin" class="rm-logo rm-logo-admin"><img src="/images/logo/rev-auto-bd-white.png" alt="Rev Auto BD" width="658" height="96"></RouterLink>
                </h1>
                <div class="collapse navbar-collapse" :class="{ show: open }">
                    <ul class="navbar-nav pt-lg-3">
                        <li v-for="item in menu" :key="item.to" class="nav-item">
                            <RouterLink :to="item.to" class="nav-link" :class="{ active: isActive(item) }" @click="open = false">
                                <span class="nav-link-icon"><i class="ti" :class="item.icon"></i></span>
                                <span class="nav-link-title">{{ item.label }}</span>
                            </RouterLink>
                        </li>
                        <li class="nav-item mt-lg-4">
                            <RouterLink to="/" class="nav-link">
                                <span class="nav-link-icon"><i class="ti ti-building-store"></i></span>
                                <span class="nav-link-title">View Store</span>
                            </RouterLink>
                        </li>
                    </ul>
                </div>
            </div>
        </aside>

        <div class="page-wrapper">
            <header class="navbar navbar-expand-md d-print-none">
                <div class="container-xl">
                    <div class="text-secondary small">Admin Panel</div>
                    <div class="navbar-nav flex-row order-md-last ms-auto">
                        <div class="nav-item dropdown">
                            <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" @click.prevent>
                                <span class="avatar avatar-sm bg-primary-lt">{{ auth.user.name[0] }}</span>
                                <div class="d-none d-xl-block ps-2">
                                    <div>{{ auth.user.name }}</div>
                                    <div class="mt-1 small text-secondary">Administrator</div>
                                </div>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                                <RouterLink to="/" class="dropdown-item">Storefront</RouterLink>
                                <button class="dropdown-item text-danger" @click="logout">Logout</button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="page-body">
                <div class="container-xl">
                    <RouterView :key="$route.fullPath" />
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const open = ref(false);

const menu = [
    { to: '/admin', icon: 'ti-layout-dashboard', label: 'Dashboard', exact: true },
    { to: '/admin/orders', icon: 'ti-shopping-bag', label: 'Orders' },
    { to: '/admin/products', icon: 'ti-package', label: 'Products' },
    { to: '/admin/categories', icon: 'ti-category', label: 'Categories' },
    { to: '/admin/brands', icon: 'ti-tags', label: 'Brands' },
    { to: '/admin/reviews', icon: 'ti-star', label: 'Reviews' },
    { to: '/admin/banners', icon: 'ti-photo', label: 'Banners' },
    { to: '/admin/customers', icon: 'ti-users', label: 'Customers' },
];

function isActive(item) {
    return item.exact ? route.path === item.to : route.path.startsWith(item.to);
}

async function logout() {
    await auth.logout();
    router.push('/login');
}
</script>
