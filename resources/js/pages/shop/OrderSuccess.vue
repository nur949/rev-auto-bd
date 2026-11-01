<template>
    <div class="container-xl rm-narrow">
        <div class="rm-done">
            <h1>Order placed</h1>
            <p>Your order number is <strong>{{ $route.params.number }}</strong>. Keep it to track the delivery.</p>
            <p>We will call you shortly to confirm. You pay in cash when it arrives.</p>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <RouterLink :to="{ name: 'track-order', query: { order_number: $route.params.number, phone: order?.phone } }" class="btn btn-dark">Track this order</RouterLink>
                <RouterLink to="/shop" class="btn btn-outline-dark">Keep shopping</RouterLink>
            </div>
        </div>
        <OrderSummary v-if="order" :order="order" />
    </div>
</template>

<script setup>
import { onMounted } from 'vue';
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

onMounted(() => {
    document.title = 'Order placed - Rev Auto BD';
});
</script>
