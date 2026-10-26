<template>
    <div class="container-xl" style="max-width: 860px">
        <RouterLink to="/account" class="btn btn-ghost-secondary mb-3"><i class="ti ti-arrow-left me-1"></i>My Orders</RouterLink>
        <div v-if="!order" class="text-center py-6"><div class="spinner-border text-primary"></div></div>
        <OrderSummary v-else :order="order" />
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import OrderSummary from '@/components/OrderSummary.vue';

const route = useRoute();
const router = useRouter();
const order = ref(null);

api.get(`/account/orders/${route.params.number}`)
    .then(({ data }) => {
        order.value = data.data;
    })
    .catch(() => router.replace('/account'));
</script>
