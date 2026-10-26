<template>
    <div class="page-header mb-3">
        <h2 class="page-title">Customers</h2>
    </div>

    <div class="card">
        <div class="card-body border-bottom py-3">
            <form class="input-group" @submit.prevent="router.push({ query: search ? { search } : {} })">
                <input v-model="search" class="form-control" placeholder="Search name, email or phone">
                <button class="btn"><i class="ti ti-search"></i></button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Customer</th><th>Phone</th><th>Orders</th><th>Total spent</th><th>Joined</th></tr></thead>
                <tbody>
                    <tr v-if="loading"><td colspan="5" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>
                    <tr v-for="customer in customers" v-else :key="customer.id">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm bg-primary-lt">{{ customer.name[0] }}</span>
                                <div>{{ customer.name }}<div class="text-secondary small">{{ customer.email }}</div></div>
                            </div>
                        </td>
                        <td>{{ customer.phone || '-' }}</td>
                        <td>{{ customer.orders_count }}</td>
                        <td>{{ money(customer.orders_sum_total) }}</td>
                        <td class="text-secondary">{{ date(customer.created_at) }}</td>
                    </tr>
                    <tr v-if="!loading && !customers.length"><td colspan="5" class="text-center text-secondary py-4">No customers found.</td></tr>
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
import { date, money } from '@/utils/format';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const customers = ref([]);
const meta = ref(null);
const search = ref(route.query.search || '');

api.get('/admin/customers', { params: route.query })
    .then(({ data }) => {
        customers.value = data.data;
        meta.value = data.meta;
    })
    .finally(() => {
        loading.value = false;
    });
</script>
