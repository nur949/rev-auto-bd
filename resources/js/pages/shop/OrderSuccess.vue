<template>
    <div class="container-xl" style="max-width: 860px">
        <div class="card border-0 mb-3 text-center">
            <div class="card-body py-5">
                <span class="avatar avatar-xl rounded-circle bg-green-lt mb-3"><i class="ti ti-circle-check fs-1"></i></span>
                <h1 class="fw-bold">Thank you for your order!</h1>
                <p class="text-secondary mb-1">Your order <strong>#{{ $route.params.number }}</strong> has been placed successfully.</p>
                <p class="text-secondary">Our team will call you shortly to confirm it.</p>
                <div class="d-flex justify-content-center gap-2">
                    <RouterLink to="/shop" class="btn btn-primary">Continue Shopping</RouterLink>
                    <RouterLink :to="{ name: 'track-order', query: { order_number: $route.params.number, phone: order?.phone } }" class="btn">Track Order</RouterLink>
                </div>
            </div>
        </div>
        <OrderSummary v-if="order" :order="order" />
    </div>
</template>

<script setup>
import { useRoute } from 'vue-router';
import OrderSummary from '@/components/OrderSummary.vue';

const route = useRoute();

let order = null;

try {
    const saved = JSON.parse(sessionStorage.getItem('rm_last_order'));
    order = saved?.order_number === route.params.number ? saved : null;
} catch {
    order = null;
}
</script>
