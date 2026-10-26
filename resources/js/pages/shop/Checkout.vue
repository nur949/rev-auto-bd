<template>
    <div class="container-xl">
        <h1 class="fs-1 fw-bold mb-3">Checkout</h1>

        <div v-if="!cart.items.length" class="empty bg-white rounded">
            <p class="empty-title">Your cart is empty</p>
            <div class="empty-action"><RouterLink to="/shop" class="btn btn-primary">Start Shopping</RouterLink></div>
        </div>

        <form v-else class="row g-4" @submit.prevent="placeOrder">
            <div class="col-lg-7">
                <div class="card border-0">
                    <div class="card-header"><h3 class="card-title"><i class="ti ti-map-pin me-1 text-primary"></i>Delivery Information</h3></div>
                    <div class="card-body">
                        <div v-if="!auth.isLoggedIn" class="alert alert-info small py-2">
                            Have an account? <RouterLink :to="{ name: 'login', query: { redirect: '/checkout' } }">Sign in</RouterLink> to track orders easily.
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Full Name</label>
                                <input v-model="form.customer_name" class="form-control" :class="{ 'is-invalid': errors.customer_name }" required>
                                <div class="invalid-feedback">{{ errors.customer_name }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Mobile Number</label>
                                <input v-model="form.phone" class="form-control" :class="{ 'is-invalid': errors.phone }" placeholder="01XXXXXXXXX" required>
                                <div class="invalid-feedback">{{ errors.phone }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email (optional)</label>
                                <input v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }">
                                <div class="invalid-feedback">{{ errors.email }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">City / District</label>
                                <input v-model="form.city" class="form-control" :class="{ 'is-invalid': errors.city }" required>
                                <div class="invalid-feedback">{{ errors.city }}</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label required">Full Address</label>
                                <textarea v-model="form.address" rows="2" class="form-control" :class="{ 'is-invalid': errors.address }" placeholder="House, road, area" required></textarea>
                                <div class="invalid-feedback">{{ errors.address }}</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label required">Delivery Area</label>
                                <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column flex-sm-row">
                                    <label v-for="(zone, key) in shippingZones" :key="key" class="form-selectgroup-item flex-fill">
                                        <input v-model="form.shipping_zone" type="radio" :value="key" class="form-selectgroup-input">
                                        <div class="form-selectgroup-label d-flex align-items-center p-3">
                                            <span class="form-selectgroup-check me-3"></span>
                                            <span class="flex-fill text-start">{{ zone.label }}</span>
                                            <strong>{{ money(zone.cost) }}</strong>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Order Note</label>
                                <textarea v-model="form.note" rows="2" class="form-control" placeholder="Anything we should know?"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 mt-3">
                    <div class="card-header"><h3 class="card-title"><i class="ti ti-wallet me-1 text-primary"></i>Payment Method</h3></div>
                    <div class="card-body">
                        <label class="form-check">
                            <input class="form-check-input" type="radio" checked>
                            <span class="form-check-label"><strong>Cash on Delivery</strong> - pay when you receive the product</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 sticky-lg-top" style="top: 140px">
                    <div class="card-header"><h3 class="card-title">Your Order</h3></div>
                    <div class="list-group list-group-flush">
                        <div v-for="item in cart.items" :key="item.id" class="list-group-item d-flex align-items-center gap-2">
                            <img :src="item.image || placeholder" class="admin-thumb" alt="" @error="onImageError">
                            <div class="flex-fill small text-truncate">{{ item.name }}<div class="text-secondary">{{ item.quantity }} × {{ money(item.price) }}</div></div>
                            <strong class="small text-nowrap">{{ money(item.price * item.quantity) }}</strong>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span>{{ money(cart.subtotal) }}</span></div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Delivery</span>
                            <span :class="{ 'text-success': !shipping }">{{ shipping ? money(shipping) : 'Free' }}</span>
                        </div>
                        <div class="d-flex justify-content-between fs-2 fw-bold border-top pt-2 mb-3"><span>Total</span><span class="text-primary">{{ money(cart.subtotal + shipping) }}</span></div>
                        <div v-if="errors.items" class="alert alert-danger small py-2">{{ errors.items }}</div>
                        <button class="btn btn-primary btn-lg w-100" :disabled="submitting">
                            <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
                            Confirm Order
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors } from '@/api';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useToastStore } from '@/stores/toast';
import { money, onImageError, placeholder } from '@/utils/format';
import { shippingCost, shippingZones } from '@/utils/shop';

const auth = useAuthStore();
const cart = useCartStore();
const toast = useToastStore();
const router = useRouter();

const submitting = ref(false);
const errors = ref({});
const form = reactive({
    customer_name: auth.user?.name || '',
    phone: auth.user?.phone || '',
    email: auth.user?.email || '',
    city: 'Dhaka',
    address: '',
    shipping_zone: 'inside_dhaka',
    note: '',
});

const shipping = computed(() => shippingCost(form.shipping_zone, cart.subtotal));

async function placeOrder() {
    submitting.value = true;
    errors.value = {};

    try {
        const { data } = await api.post('/orders', {
            ...form,
            items: cart.items.map((item) => ({ product_id: item.id, quantity: item.quantity })),
        });

        sessionStorage.setItem('rm_last_order', JSON.stringify(data.data));
        cart.clear();
        router.push({ name: 'order-success', params: { number: data.data.order_number } });
    } catch (error) {
        errors.value = fieldErrors(error);
        toast.error(errorMessage(error));
    } finally {
        submitting.value = false;
    }
}
</script>
