<template>
    <div class="mb-3">
        <RouterLink to="/admin/orders" class="small text-secondary"><i class="ti ti-arrow-left"></i> Orders</RouterLink>
        <h2 class="page-title">Order details</h2>
    </div>

    <div v-if="!order" class="text-center py-6"><div class="spinner-border text-primary"></div></div>

    <div v-else class="row row-cards">
        <div class="col-lg-8">
            <OrderSummary :order="order" />
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Update status</h3></div>
                <div class="card-body">
                    <select v-model="status" class="form-select mb-2">
                        <option v-for="option in statuses" :key="option" :value="option">{{ option[0].toUpperCase() + option.slice(1) }}</option>
                    </select>
                    <div class="text-secondary small mb-3">Cancelling an order returns its items to stock.</div>
                    <button class="btn btn-primary w-100" :disabled="saving || status === order.status" @click="updateStatus">
                        <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>Save status
                    </button>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">Customer</h3></div>
                <div class="card-body small">
                    <div class="mb-1"><i class="ti ti-user me-1"></i>{{ order.customer_name }}</div>
                    <div class="mb-1"><i class="ti ti-phone me-1"></i><a :href="`tel:${order.phone}`">{{ order.phone }}</a></div>
                    <div v-if="order.email" class="mb-1"><i class="ti ti-mail me-1"></i>{{ order.email }}</div>
                    <div class="mb-1"><i class="ti ti-map-pin me-1"></i>{{ order.address }}, {{ order.city }}</div>
                    <div class="mb-1"><i class="ti ti-truck-delivery me-1"></i>{{ order.shipping_zone_label }}</div>
                    <div class="text-secondary mt-2">{{ order.user ? `Registered customer: ${order.user.email}` : 'Guest checkout' }}</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute } from 'vue-router';
import api, { errorMessage } from '@/api';
import OrderSummary from '@/components/OrderSummary.vue';
import { useToastStore } from '@/stores/toast';

const route = useRoute();
const toast = useToastStore();

const order = ref(null);
const status = ref('');
const saving = ref(false);
const statuses = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];

function setOrder(data) {
    order.value = data;
    status.value = data.status;
}

async function updateStatus() {
    saving.value = true;

    try {
        const { data } = await api.put(`/admin/orders/${order.value.order_number}`, { status: status.value });
        setOrder(data.data);
        toast.success('Order status updated');
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}

api.get(`/admin/orders/${route.params.number}`).then(({ data }) => setOrder(data.data));
</script>
