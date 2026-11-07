<template>
    <div class="container-xl">
        <div class="rm-page-head">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                <li class="breadcrumb-item active" aria-current="page">Cart</li>
            </ol>
            <h1>Your cart</h1>
        </div>

        <div v-if="!cart.items.length" class="rm-empty">
            <h2>Your cart is empty</h2>
            <p>Browse the shop and add what your car needs.</p>
            <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
        </div>

        <div v-else class="rm-checkout">
            <div class="min-w-0">
                <ul class="rm-lines">
                    <li v-for="item in cart.items" :key="item.id">
                        <RouterLink :to="`/product/${item.slug}`" class="rm-line-img" tabindex="-1" aria-hidden="true">
                            <img :src="item.image || placeholder" alt="" @error="onImageError">
                        </RouterLink>
                        <div class="rm-line-main">
                            <RouterLink :to="`/product/${item.slug}`" class="rm-line-name">{{ item.name }}</RouterLink>
                            <div class="rm-line-unit">{{ money(item.price) }} each</div>
                            <p v-if="item.quantity >= maxFor(item) && item.stock && item.stock <= 20" class="rm-qty-note mb-0">Only {{ item.stock }} in stock.</p>
                        </div>
                        <div class="rm-qty rm-qty-sm">
                            <button :aria-label="`Decrease ${item.name}`" :disabled="item.quantity <= 1" @click="cart.setQuantity(item.id, item.quantity - 1)"><i class="ti ti-minus"></i></button>
                            <span aria-live="polite">{{ item.quantity }}</span>
                            <button :aria-label="`Increase ${item.name}`" :disabled="item.quantity >= maxFor(item)" @click="cart.setQuantity(item.id, item.quantity + 1)"><i class="ti ti-plus"></i></button>
                        </div>
                        <div class="rm-line-total">
                            <span class="rm-price">{{ money(item.price * item.quantity) }}</span>
                            <button class="rm-cart-drawer-remove" @click="cart.remove(item.id)">Remove</button>
                        </div>
                    </li>
                </ul>
                <div class="d-flex justify-content-between gap-2 mt-3">
                    <RouterLink to="/shop" class="rm-link">Keep shopping</RouterLink>
                    <button class="rm-link border-0 bg-transparent p-0" @click="clearCart">Clear cart</button>
                </div>
            </div>

            <aside class="rm-summary">
                <h2>Order summary</h2>
                <dl>
                    <dt>Subtotal ({{ cart.count }} {{ cart.count === 1 ? 'item' : 'items' }})</dt>
                    <dd>{{ money(cart.subtotal) }}</dd>
                    <dt>Delivery</dt>
                    <dd>{{ qualifiesForFreeShipping(cart.subtotal) ? 'Free' : 'Added at checkout' }}</dd>
                </dl>
                <p v-if="freeShippingOver" class="rm-summary-note">
                    <template v-if="cart.subtotal < freeShippingOver">Add {{ money(freeShippingOver - cart.subtotal) }} more for free delivery.</template>
                    <template v-else>This order gets free delivery.</template>
                </p>
                <RouterLink to="/checkout" class="btn btn-primary w-100">Go to checkout</RouterLink>
            </aside>
        </div>
    </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { maxFor, useCartStore } from '@/stores/cart';
import { money, onImageError, placeholder } from '@/utils/format';
import { freeShippingOver, qualifiesForFreeShipping } from '@/utils/shop';

const cart = useCartStore();

function clearCart() {
    if (confirm('Remove everything from your cart?')) {
        cart.clear();
    }
}

onMounted(() => {
    document.title = 'Your cart - Rev Auto BD';
});
</script>
