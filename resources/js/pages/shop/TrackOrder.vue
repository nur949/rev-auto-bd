<template>
    <div class="container-xl" style="max-width: 860px">
        <div class="card border-0 mb-3">
            <div class="card-body">
                <h1 class="fs-1 fw-bold"><i class="ti ti-map-pin text-primary"></i> Track Your Order</h1>
                <p class="text-secondary">Enter your order number and the mobile number you used at checkout.</p>
                <form class="row g-2" @submit.prevent="track">
                    <div class="col-md-5"><input v-model="form.order_number" class="form-control" placeholder="Order number e.g. RM251025ABCDE" required></div>
                    <div class="col-md-4"><input v-model="form.phone" class="form-control" placeholder="01XXXXXXXXX" required></div>
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100" :disabled="loading">
                            <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>Track
                        </button>
                    </div>
                </form>
                <div v-if="notFound" class="alert alert-warning mt-3 mb-0">No order found with those details.</div>
            </div>
        </div>
        <OrderSummary v-if="order" :order="order" />
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '@/api';
import OrderSummary from '@/components/OrderSummary.vue';

const route = useRoute();
const loading = ref(false);
const notFound = ref(false);
const order = ref(null);
const form = reactive({
    order_number: route.query.order_number || '',
    phone: route.query.phone || '',
});

async function track() {
    loading.value = true;
    notFound.value = false;
    order.value = null;

    try {
        const { data } = await api.get('/orders/track', { params: { ...form, order_number: form.order_number.trim().toUpperCase() } });
        order.value = data.data;
    } catch {
        notFound.value = true;
    } finally {
        loading.value = false;
    }
}

if (form.order_number && form.phone) {
    track();
}
</script>
