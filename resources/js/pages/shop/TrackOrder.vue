<template>
    <div class="container-xl rm-narrow">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">Track an order</li>
            </ol>
            <h1>Track an order</h1>
        </div>

        <form class="rm-track" novalidate @submit.prevent="track">
            <div>
                <label class="form-label" for="track-number">Order number</label>
                <input id="track-number" v-model="form.order_number" class="form-control" placeholder="RAB251025ABCDE" required>
            </div>
            <div>
                <label class="form-label" for="track-phone">Mobile used at checkout</label>
                <input id="track-phone" v-model="form.phone" type="tel" inputmode="numeric" class="form-control" placeholder="01XXXXXXXXX" required>
            </div>
            <button class="btn btn-dark" :disabled="loading || !form.order_number || !form.phone">
                <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>Track
            </button>
        </form>
        <p v-if="notFound" class="text-danger mb-4">We could not find an order with that number and mobile. Check both and try again, or call 09610-000000.</p>

        <OrderSummary v-if="order" :order="order" />
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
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

onMounted(() => {
    document.title = 'Track an order - Rev Auto BD';
});

if (form.order_number && form.phone) {
    track();
}
</script>
