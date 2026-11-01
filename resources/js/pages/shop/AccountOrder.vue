<template>
    <div class="container-xl rm-narrow">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item"><RouterLink to="/account">My account</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $route.params.number }}</li>
            </ol>
            <h1>Order details</h1>
        </div>
        <div v-if="!order" class="rm-skeleton" style="height: 320px"></div>
        <OrderSummary v-else :order="order" />
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import OrderSummary from '@/components/OrderSummary.vue';

const route = useRoute();
const router = useRouter();
const order = ref(null);

onMounted(() => {
    document.title = `Order ${route.params.number} - Rev Auto BD`;
});

api.get(`/account/orders/${route.params.number}`)
    .then(({ data }) => {
        order.value = data.data;
    })
    .catch(() => router.replace('/account'));
</script>
