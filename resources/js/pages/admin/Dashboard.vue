<template>
    <div class="page-header mb-3">
        <h2 class="page-title">Dashboard</h2>
    </div>

    <div v-if="!data" class="text-center py-6"><div class="spinner-border text-primary"></div></div>

    <template v-else>
        <div class="row row-cards mb-3">
            <div v-for="card in cards" :key="card.label" class="col-sm-6 col-lg-3">
                <RouterLink :to="card.to" class="card card-sm text-reset text-decoration-none">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="avatar" :class="card.avatar"><i class="ti fs-2" :class="card.icon"></i></span>
                        <div>
                            <div class="fw-bold fs-3">{{ card.value }}</div>
                            <div class="text-secondary small">{{ card.label }}</div>
                        </div>
                    </div>
                </RouterLink>
            </div>
        </div>

        <div class="row row-cards mb-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Revenue, last 14 days</h3>
                            <div class="text-secondary small">{{ money(trendTotal) }} from non-cancelled orders</div>
                        </div>
                    </div>
                    <div class="card-body"><RevenueChart :points="data.trend" /></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Orders by status</h3></div>
                    <div class="card-body">
                        <div v-for="(count, status) in data.status_breakdown" :key="status" class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <RouterLink :to="{ name: 'admin.orders', query: { status } }" class="text-reset text-capitalize">
                                    <span class="badge me-1" :class="`bg-${statusColors[status]}`"></span>{{ status }}
                                </RouterLink>
                                <strong>{{ count }}</strong>
                            </div>
                            <div class="progress progress-sm">
                                <div class="progress-bar" :class="`bg-${statusColors[status]}`" :style="{ width: `${(count / Math.max(data.stats.orders, 1)) * 100}%` }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row row-cards">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent orders</h3>
                        <div class="card-actions"><RouterLink to="/admin/orders" class="btn btn-sm">View all</RouterLink></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
                            <tbody>
                                <tr v-for="order in data.recent_orders" :key="order.id">
                                    <td><RouterLink :to="`/admin/orders/${order.order_number}`">#{{ order.order_number }}</RouterLink><div class="text-secondary small">{{ date(order.created_at, true) }}</div></td>
                                    <td>{{ order.customer_name }}<div class="text-secondary small">{{ order.phone }}</div></td>
                                    <td class="text-nowrap">{{ money(order.total) }}</td>
                                    <td><span class="badge text-white" :class="`bg-${statusColors[order.status]}`">{{ order.status_label }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card mb-3">
                    <div class="card-header"><h3 class="card-title">Top selling products</h3></div>
                    <div class="list-group list-group-flush">
                        <div v-for="(product, index) in data.top_products" :key="product.name" class="list-group-item d-flex gap-2 align-items-center">
                            <span class="avatar avatar-sm bg-primary-lt">{{ index + 1 }}</span>
                            <div class="flex-fill small text-truncate">{{ product.name }}</div>
                            <div class="text-end small text-nowrap"><strong>{{ product.sold }}</strong> sold<div class="text-secondary">{{ money(product.revenue) }}</div></div>
                        </div>
                        <div v-if="!data.top_products.length" class="list-group-item text-secondary small">No sales yet.</div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="ti ti-alert-triangle text-warning me-1"></i>Low stock</h3></div>
                    <div class="list-group list-group-flush">
                        <RouterLink v-for="product in data.low_stock_products" :key="product.id" :to="`/admin/products/${product.id}/edit`" class="list-group-item list-group-item-action d-flex gap-2 align-items-center">
                            <img :src="product.image || placeholder" class="admin-thumb" alt="" @error="onImageError">
                            <div class="flex-fill small text-truncate">{{ product.name }}</div>
                            <span class="badge" :class="product.stock ? 'bg-yellow-lt' : 'bg-red-lt'">{{ product.stock }} left</span>
                        </RouterLink>
                        <div v-if="!data.low_stock_products.length" class="list-group-item text-secondary small">All products are well stocked.</div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</template>

<script setup>
import { computed, ref } from 'vue';
import api from '@/api';
import RevenueChart from '@/components/RevenueChart.vue';
import { date, money, onImageError, placeholder, statusColors } from '@/utils/format';

const data = ref(null);

const cards = computed(() => [
    { label: 'Total revenue', value: money(data.value.stats.revenue), icon: 'ti-currency-taka', avatar: 'bg-primary-lt', to: '/admin/orders' },
    { label: `Orders · ${data.value.stats.pending_orders} pending`, value: data.value.stats.orders, icon: 'ti-shopping-bag', avatar: 'bg-blue-lt', to: '/admin/orders' },
    { label: `Products · ${data.value.stats.low_stock} low stock`, value: data.value.stats.products, icon: 'ti-package', avatar: 'bg-green-lt', to: '/admin/products' },
    { label: 'Customers', value: data.value.stats.customers, icon: 'ti-users', avatar: 'bg-purple-lt', to: '/admin/customers' },
]);

const trendTotal = computed(() => data.value.trend.reduce((sum, point) => sum + point.revenue, 0));

api.get('/admin/dashboard').then((response) => {
    data.value = response.data;
});
</script>
