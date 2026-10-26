<template>
    <div class="card border-0">
        <div class="card-header d-flex justify-content-between flex-wrap gap-2">
            <div>
                <h3 class="card-title mb-0">Order #{{ order.order_number }}</h3>
                <div class="text-secondary small">Placed on {{ date(order.created_at, true) }}</div>
            </div>
            <span class="badge text-white fs-5" :class="`bg-${statusColors[order.status]}`">{{ order.status_label }}</span>
        </div>
        <div class="card-body border-bottom">
            <div class="steps steps-counter steps-primary my-2" :class="{ 'steps-red': order.status === 'cancelled' }">
                <span v-for="step in steps" :key="step" class="step-item" :class="{ active: step === currentStep }">{{ step }}</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <tbody>
                    <tr v-for="item in order.items" :key="item.id">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img :src="item.product_image || placeholder" class="admin-thumb" alt="" @error="onImageError">
                                <RouterLink v-if="item.product_slug" :to="`/product/${item.product_slug}`" class="text-reset small">{{ item.product_name }}</RouterLink>
                                <span v-else class="small">{{ item.product_name }}</span>
                            </div>
                        </td>
                        <td class="text-nowrap small text-secondary">{{ item.quantity }} × {{ money(item.price) }}</td>
                        <td class="text-end fw-bold text-nowrap">{{ money(item.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6 small">
                    <div class="fw-bold mb-1">Delivery to</div>
                    <div>{{ order.customer_name }} · {{ order.phone }}</div>
                    <div class="text-secondary">{{ order.address }}, {{ order.city }}</div>
                    <div v-if="order.note" class="text-secondary mt-1"><i class="ti ti-note"></i> {{ order.note }}</div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between small"><span>Subtotal</span><span>{{ money(order.subtotal) }}</span></div>
                    <div class="d-flex justify-content-between small"><span>Delivery</span><span>{{ order.shipping_cost ? money(order.shipping_cost) : 'Free' }}</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-3 border-top mt-1 pt-1"><span>Total</span><span class="text-primary">{{ money(order.total) }}</span></div>
                    <div class="text-secondary small text-end">Cash on Delivery</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { date, money, onImageError, placeholder, statusColors } from '@/utils/format';

const props = defineProps({
    order: { type: Object, required: true },
});

const steps = computed(() => (props.order.status === 'cancelled'
    ? ['Pending', 'Cancelled']
    : ['Pending', 'Confirmed', 'Shipped', 'Delivered']));

const currentStep = computed(() => props.order.status_label);
</script>
