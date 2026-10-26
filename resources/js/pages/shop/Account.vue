<template>
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0">
                    <div class="card-body text-center">
                        <span class="avatar avatar-xl rounded-circle bg-primary-lt mb-2 fs-1">{{ initials }}</span>
                        <h3 class="m-0">{{ auth.user.name }}</h3>
                        <div class="text-secondary small">{{ auth.user.email }}</div>
                    </div>
                    <div class="card-body border-top">
                        <h4 class="mb-2">Profile</h4>
                        <form @submit.prevent="saveProfile">
                            <div class="mb-2">
                                <label class="form-label">Name</label>
                                <input v-model="profile.name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Mobile</label>
                                <input v-model="profile.phone" class="form-control" :class="{ 'is-invalid': errors.phone }" placeholder="01XXXXXXXXX">
                                <div class="invalid-feedback">{{ errors.phone }}</div>
                            </div>
                            <button class="btn btn-primary w-100" :disabled="saving">Save</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0">
                    <div class="card-header"><h3 class="card-title">My Orders</h3></div>
                    <div v-if="loading" class="card-body text-center"><div class="spinner-border text-primary"></div></div>
                    <div v-else-if="!orders.length" class="empty">
                        <p class="empty-title">No orders yet</p>
                        <div class="empty-action"><RouterLink to="/shop" class="btn btn-primary">Start Shopping</RouterLink></div>
                    </div>
                    <div v-else class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                <tr v-for="order in orders" :key="order.id">
                                    <td class="fw-bold">#{{ order.order_number }}</td>
                                    <td class="text-secondary">{{ date(order.created_at) }}</td>
                                    <td>{{ order.items_count }}</td>
                                    <td>{{ money(order.total) }}</td>
                                    <td><span class="badge text-white" :class="`bg-${statusColors[order.status]}`">{{ order.status_label }}</span></td>
                                    <td><RouterLink :to="`/account/orders/${order.order_number}`" class="btn btn-sm">View</RouterLink></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="meta?.last_page > 1" class="card-footer"><Pagination :meta="meta" @change="load" /></div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import api, { fieldErrors } from '@/api';
import Pagination from '@/components/Pagination.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import { date, money, statusColors } from '@/utils/format';

const auth = useAuthStore();
const toast = useToastStore();

const loading = ref(true);
const saving = ref(false);
const orders = ref([]);
const meta = ref(null);
const errors = ref({});
const profile = reactive({ name: auth.user.name, phone: auth.user.phone || '' });

const initials = computed(() => auth.user.name.split(' ').map((part) => part[0]).slice(0, 2).join('').toUpperCase());

async function load(page = 1) {
    loading.value = true;

    try {
        const { data } = await api.get('/account/orders', { params: { page } });
        orders.value = data.data;
        meta.value = data.meta;
    } finally {
        loading.value = false;
    }
}

async function saveProfile() {
    saving.value = true;
    errors.value = {};

    try {
        const { data } = await api.put('/account', { ...profile, phone: profile.phone || null });
        auth.user = data.data;
        toast.success('Profile updated');
    } catch (error) {
        errors.value = fieldErrors(error);
    } finally {
        saving.value = false;
    }
}

load();
</script>
