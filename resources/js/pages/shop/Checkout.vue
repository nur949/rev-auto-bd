<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item"><RouterLink to="/cart">Cart</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">Checkout</li>
            </ol>
            <h1>Checkout</h1>
        </div>

        <div v-if="!cart.items.length" class="rm-empty">
            <h2>Your cart is empty</h2>
            <p>Add something to your cart before checking out.</p>
            <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
        </div>

        <form v-else class="rm-checkout" novalidate @submit.prevent="placeOrder">
            <div class="min-w-0">
                <p v-if="!auth.isLoggedIn" class="rm-summary-note mb-4">
                    Ordered before? <RouterLink :to="{ name: 'login', query: { redirect: '/checkout' } }" class="rm-link">Sign in</RouterLink> to see your orders in one place. You can also check out as a guest.
                </p>

                <fieldset class="rm-fieldset">
                    <legend>Delivery details</legend>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="co-name">Full name</label>
                            <input id="co-name" v-model="form.customer_name" class="form-control" :class="{ 'is-invalid': errors.customer_name }" autocomplete="name" required>
                            <div class="invalid-feedback">{{ errors.customer_name }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="co-phone">Mobile number</label>
                            <input id="co-phone" v-model="form.phone" type="tel" inputmode="numeric" class="form-control" :class="{ 'is-invalid': errors.phone }" placeholder="01XXXXXXXXX" autocomplete="tel" required>
                            <div class="invalid-feedback">{{ errors.phone }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="co-district">District</label>
                            <select id="co-district" v-model="form.district" class="form-select" :class="{ 'is-invalid': errors.district }" autocomplete="address-level2" required>
                                <option value="" disabled>Choose your district</option>
                                <optgroup v-for="(districts, division) in divisions" :key="division" :label="`${division} division`">
                                    <option v-for="district in districts" :key="district" :value="district">{{ district }}</option>
                                </optgroup>
                            </select>
                            <div class="invalid-feedback">{{ errors.district }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="co-address">Full address</label>
                            <textarea id="co-address" v-model="form.address" rows="3" class="form-control" :class="{ 'is-invalid': errors.address }" placeholder="House and road number, area or thana, a landmark nearby" autocomplete="street-address" required></textarea>
                            <div class="invalid-feedback">{{ errors.address }}</div>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rm-fieldset">
                    <legend>Delivery charge</legend>
                    <ul class="rm-zones" aria-live="polite">
                        <li v-for="(zone, key) in shippingZones" :key="key" :class="{ active: deliveryZone === key }">
                            <i class="ti" :class="deliveryZone === key ? 'ti-circle-check-filled' : 'ti-circle'"></i>
                            <span class="flex-fill">{{ zone.label }}</span>
                            <strong>{{ cart.subtotal >= freeShippingOver ? 'Free' : money(zone.cost) }}</strong>
                        </li>
                    </ul>
                    <p class="rm-summary-note mt-2 mb-0">
                        {{ deliveryZone ? `${form.district} is ${shippingZones[deliveryZone].label.toLowerCase()}, so this charge applies.` : 'Choose your district and the right charge is applied for you.' }}
                    </p>
                </fieldset>

                <fieldset class="rm-fieldset">
                    <legend>Payment</legend>
                    <div class="rm-options">
                        <label class="rm-option active">
                            <input type="radio" name="payment" checked readonly>
                            <span class="flex-fill">Cash on delivery<small class="d-block text-secondary">We call to confirm, then you pay the rider when it arrives.</small></span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="rm-fieldset">
                    <legend>Order note <span class="text-secondary fw-normal">(optional)</span></legend>
                    <textarea v-model="form.note" rows="2" class="form-control" maxlength="500" aria-label="Order note" placeholder="Car model, a landmark near your address, a good time to call"></textarea>
                </fieldset>
            </div>

            <aside class="rm-summary">
                <h2>Your order</h2>
                <ul class="rm-summary-items">
                    <li v-for="item in cart.items" :key="item.id">
                        <img :src="item.image || placeholder" alt="" @error="onImageError">
                        <span class="min-w-0">
                            <span class="rm-summary-name">{{ item.name }}</span>
                            <small>{{ item.quantity }} &times; {{ money(item.price) }}</small>
                        </span>
                        <strong>{{ money(item.price * item.quantity) }}</strong>
                    </li>
                </ul>
                <dl>
                    <dt>Subtotal</dt>
                    <dd>{{ money(cart.subtotal) }}</dd>
                    <dt>Delivery<small v-if="deliveryZone" class="d-block text-secondary fw-normal">{{ shippingZones[deliveryZone].label }}</small></dt>
                    <dd>{{ !deliveryZone ? 'Choose district' : shipping ? money(shipping) : 'Free' }}</dd>
                    <dt class="rm-total">Total</dt>
                    <dd class="rm-total">{{ money(cart.subtotal + shipping) }}</dd>
                </dl>
                <p v-if="errors.items" class="text-danger small">{{ errors.items }}</p>
                <button class="btn btn-primary w-100" :disabled="submitting">
                    <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>Place order
                </button>
                <p class="rm-summary-note mt-2 mb-0">
                    {{ deliveryZone ? `You pay ${money(cart.subtotal + shipping)} in cash when the order arrives.` : 'Choose your district to see the delivery charge.' }}
                </p>
            </aside>
        </form>
    </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors } from '@/api';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useToastStore } from '@/stores/toast';
import { money, onImageError, placeholder } from '@/utils/format';
import { divisions, freeShippingOver, saveDistrict, savedDistrict, shippingCost, shippingZones, zoneForDistrict } from '@/utils/shop';

const auth = useAuthStore();
const cart = useCartStore();
const toast = useToastStore();
const router = useRouter();

const submitting = ref(false);
const errors = ref({});
const form = reactive({
    customer_name: auth.user?.name || '',
    phone: auth.user?.phone || '',
    district: savedDistrict(),
    address: '',
    note: '',
});

const deliveryZone = computed(() => zoneForDistrict(form.district));

watch(() => form.district, saveDistrict);
const shipping = computed(() => (deliveryZone.value ? shippingCost(deliveryZone.value, cart.subtotal) : 0));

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
        const found = fieldErrors(error);
        // items.N.* errors point at cart lines that were deleted or hidden since they were added.
        const stale = Object.keys(found).map((key) => key.match(/^items\.(\d+)\./)?.[1]).filter(Boolean).map(Number);

        if (stale.length) {
            const gone = stale.map((index) => cart.items[index]).filter(Boolean);
            gone.forEach((item) => cart.remove(item.id));
            toast.error(gone.length === 1
                ? `${gone[0].name} is no longer available, so we removed it from your cart.`
                : `${gone.length} items are no longer available, so we removed them from your cart.`);
            errors.value = {};

            return;
        }

        errors.value = found;
        toast.error(errorMessage(error));
        await nextTick();
        document.querySelector('.rm-checkout .is-invalid')?.focus();
    } finally {
        submitting.value = false;
    }
}

onMounted(() => {
    document.title = 'Checkout - Rev Auto BD';
});
</script>
