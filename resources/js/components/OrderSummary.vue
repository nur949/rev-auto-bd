<template>
    <section class="rm-order">
        <header class="rm-order-head">
            <div>
                <h2>Order {{ order.order_number }}</h2>
                <p>Placed {{ date(order.created_at, true) }}</p>
            </div>
            <span class="rm-status" :class="`is-${order.status}`">{{ order.status_label }}</span>
        </header>

        <ol class="rm-steps" :class="{ 'is-cancelled': order.status === 'cancelled' }" aria-label="Order progress">
            <li v-for="(step, index) in steps" :key="step" :class="{ done: index <= currentIndex }" :aria-current="index === currentIndex ? 'step' : undefined">{{ step }}</li>
        </ol>

        <ul class="rm-summary-items rm-order-items">
            <li v-for="item in order.items" :key="item.id">
                <img :src="item.product_image || placeholder" alt="" @error="onImageError">
                <span class="min-w-0">
                    <RouterLink v-if="item.product_slug" :to="`/product/${item.product_slug}`" class="rm-summary-name text-reset">{{ item.product_name }}</RouterLink>
                    <span v-else class="rm-summary-name">{{ item.product_name }}</span>
                    <small>{{ item.quantity }} &times; {{ money(item.price) }}</small>
                </span>
                <strong>{{ money(item.total) }}</strong>
            </li>
        </ul>

        <div class="rm-order-foot">
            <div>
                <h3>Delivery to</h3>
                <p class="mb-0">{{ order.customer_name }}, {{ order.phone }}<br>{{ order.address }}, {{ order.city }}</p>
                <p v-if="order.note" class="text-secondary mt-2 mb-0">Note: {{ order.note }}</p>
            </div>
            <dl>
                <dt>Subtotal</dt>
                <dd>{{ money(order.subtotal) }}</dd>
                <dt>Delivery</dt>
                <dd>{{ order.shipping_cost ? money(order.shipping_cost) : 'Free' }}</dd>
                <dt class="rm-total">Total, cash on delivery</dt>
                <dd class="rm-total">{{ money(order.total) }}</dd>
            </dl>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue';
import { date, money, onImageError, placeholder } from '@/utils/format';

const props = defineProps({
    order: { type: Object, required: true },
});

const steps = computed(() => (props.order.status === 'cancelled'
    ? ['Pending', 'Cancelled']
    : ['Pending', 'Confirmed', 'Shipped', 'Delivered']));

const currentIndex = computed(() => steps.value.indexOf(props.order.status_label));
</script>
