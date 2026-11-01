<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">My account</li>
            </ol>
            <h1>Hello, {{ firstName }}</h1>
        </div>

        <div class="rm-checkout">
            <section class="min-w-0">
                <h2 class="rm-section-title mb-3">Your orders</h2>

                <div v-if="loading" class="rm-skeleton" style="height: 200px"></div>
                <div v-else-if="!orders.length" class="rm-empty">
                    <h2>No orders yet</h2>
                    <p>When you place an order it shows up here with its delivery status.</p>
                    <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
                </div>
                <template v-else>
                    <div class="table-responsive">
                        <table class="table rm-table">
                            <thead><tr><th>Order</th><th>Date</th><th class="text-end">Items</th><th class="text-end">Total</th><th>Status</th><th><span class="visually-hidden">View</span></th></tr></thead>
                            <tbody>
                                <tr v-for="order in orders" :key="order.id">
                                    <td class="fw-semibold text-nowrap">{{ order.order_number }}</td>
                                    <td class="text-secondary text-nowrap">{{ date(order.created_at) }}</td>
                                    <td class="text-end">{{ order.items_count }}</td>
                                    <td class="text-end text-nowrap">{{ money(order.total) }}</td>
                                    <td><span class="rm-status" :class="`is-${order.status}`">{{ order.status_label }}</span></td>
                                    <td class="text-end"><RouterLink :to="`/account/orders/${order.order_number}`" class="rm-link">View</RouterLink></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <Pagination v-if="meta?.last_page > 1" :meta="meta" @change="load" />
                </template>
            </section>

            <aside class="rm-summary">
                <h2>Your details</h2>
                <p class="rm-summary-note">{{ auth.user.email }}</p>
                <form novalidate @submit.prevent="saveProfile">
                    <div class="mb-3">
                        <label class="form-label" for="acc-name">Name</label>
                        <input id="acc-name" v-model="profile.name" class="form-control" :class="{ 'is-invalid': errors.name }" autocomplete="name" required>
                        <div class="invalid-feedback">{{ errors.name }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="acc-phone">Mobile</label>
                        <input id="acc-phone" v-model="profile.phone" type="tel" inputmode="numeric" class="form-control" :class="{ 'is-invalid': errors.phone }" placeholder="01XXXXXXXXX" autocomplete="tel">
                        <div class="invalid-feedback">{{ errors.phone }}</div>
                    </div>
                    <button class="btn btn-dark w-100" :disabled="saving">
                        <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>Save details
                    </button>
                </form>
            </aside>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api, { fieldErrors } from '@/api';
import Pagination from '@/components/Pagination.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import { date, money } from '@/utils/format';

const auth = useAuthStore();
const toast = useToastStore();

const loading = ref(true);
const saving = ref(false);
const orders = ref([]);
const meta = ref(null);
const errors = ref({});
const profile = reactive({ name: auth.user.name, phone: auth.user.phone || '' });

const firstName = computed(() => auth.user.name.split(' ')[0]);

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
        toast.success('Details saved');
    } catch (error) {
        errors.value = fieldErrors(error);
    } finally {
        saving.value = false;
    }
}

onMounted(() => {
    document.title = 'My account - Rev Auto BD';
});

load();
</script>
