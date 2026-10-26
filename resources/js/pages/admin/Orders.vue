<template>
    <div class="page-header mb-3">
        <h2 class="page-title">Orders</h2>
    </div>

    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
                <li v-for="tab in tabs" :key="tab.value" class="nav-item">
                    <RouterLink :to="{ query: tab.value ? { status: tab.value } : {} }" class="nav-link" :class="{ active: (route.query.status || '') === tab.value }">{{ tab.label }}</RouterLink>
                </li>
            </ul>
        </div>
        <div class="card-body border-bottom py-3">
            <form class="input-group" @submit.prevent="router.push({ query: { ...route.query, search: search || undefined, page: undefined } })">
                <input v-model="search" class="form-control" placeholder="Search order number, name or phone">
                <button class="btn"><i class="ti ti-search"></i></button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Order</th><th>Customer</th><th>Area</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <tr v-if="loading"><td colspan="7" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>
                    <tr v-for="order in orders" v-else :key="order.id">
                        <td><RouterLink :to="`/admin/orders/${order.order_number}`" class="fw-bold">#{{ order.order_number }}</RouterLink><div class="text-secondary small">{{ date(order.created_at, true) }}</div></td>
                        <td>{{ order.customer_name }}<div class="text-secondary small">{{ order.phone }}</div></td>
                        <td class="small">{{ order.city }}<div class="text-secondary">{{ order.shipping_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' }}</div></td>
                        <td>{{ order.items_count }}</td>
                        <td class="text-nowrap fw-bold">{{ money(order.total) }}</td>
                        <td><span class="badge text-white" :class="`bg-${statusColors[order.status]}`">{{ order.status_label }}</span></td>
                        <td><RouterLink :to="`/admin/orders/${order.order_number}`" class="btn btn-sm">Manage</RouterLink></td>
                    </tr>
                    <tr v-if="!loading && !orders.length"><td colspan="7" class="text-center text-secondary py-4">No orders found.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><Pagination :meta="meta" @change="(page) => router.push({ query: { ...route.query, page } })" /></div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import Pagination from '@/components/Pagination.vue';
import { date, money, statusColors } from '@/utils/format';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const orders = ref([]);
const meta = ref(null);
const search = ref(route.query.search || '');

const tabs = [
    { value: '', label: 'All' },
    { value: 'pending', label: 'Pending' },
    { value: 'confirmed', label: 'Confirmed' },
    { value: 'shipped', label: 'Shipped' },
    { value: 'delivered', label: 'Delivered' },
    { value: 'cancelled', label: 'Cancelled' },
];

api.get('/admin/orders', { params: route.query })
    .then(({ data }) => {
        orders.value = data.data;
        meta.value = data.meta;
    })
    .finally(() => {
        loading.value = false;
    });
</script>
