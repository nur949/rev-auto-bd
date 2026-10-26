<template>
    <div class="container-xl">
        <h1 class="fs-1 fw-bold mb-3">Shopping Cart</h1>

        <div v-if="!cart.items.length" class="empty bg-white rounded">
            <div class="empty-icon"><i class="ti ti-shopping-cart-off fs-1"></i></div>
            <p class="empty-title">Your cart is empty</p>
            <p class="empty-subtitle text-secondary">Browse our categories and add something you like.</p>
            <div class="empty-action"><RouterLink to="/shop" class="btn btn-primary">Start Shopping</RouterLink></div>
        </div>

        <div v-else class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0">
                    <div class="d-md-none">
                        <div v-for="item in cart.items" :key="item.id" class="rm-cart-item">
                            <img :src="item.image || placeholder" alt="" @error="onImageError">
                            <div class="flex-fill min-w-0">
                                <RouterLink :to="`/product/${item.slug}`" class="text-reset small fw-medium d-block mb-1">{{ item.name }}</RouterLink>
                                <div class="fw-bold mb-2">{{ money(item.price * item.quantity) }} <span v-if="item.quantity > 1" class="text-secondary small fw-normal">({{ money(item.price) }} each)</span></div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="input-group input-group-sm" style="width: 108px">
                                        <button class="btn btn-icon" aria-label="Decrease" @click="cart.setQuantity(item.id, item.quantity - 1)"><i class="ti ti-minus"></i></button>
                                        <input :value="item.quantity" type="number" class="form-control text-center" aria-label="Quantity" @change="cart.setQuantity(item.id, Number($event.target.value))">
                                        <button class="btn btn-icon" aria-label="Increase" @click="cart.setQuantity(item.id, item.quantity + 1)"><i class="ti ti-plus"></i></button>
                                    </div>
                                    <button class="btn btn-ghost-danger btn-sm" @click="cart.remove(item.id)"><i class="ti ti-trash me-1"></i>Remove</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-vcenter card-table">
                            <thead>
                                <tr><th>Product</th><th>Price</th><th class="text-center">Quantity</th><th class="text-end">Total</th><th></th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in cart.items" :key="item.id">
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img :src="item.image || placeholder" class="admin-thumb" alt="" @error="onImageError">
                                            <RouterLink :to="`/product/${item.slug}`" class="text-reset small fw-medium" style="max-width: 280px">{{ item.name }}</RouterLink>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">{{ money(item.price) }}</td>
                                    <td>
                                        <div class="input-group input-group-sm mx-auto" style="width: 110px">
                                            <button class="btn btn-icon" @click="cart.setQuantity(item.id, item.quantity - 1)"><i class="ti ti-minus"></i></button>
                                            <input :value="item.quantity" type="number" class="form-control text-center" @change="cart.setQuantity(item.id, Number($event.target.value))">
                                            <button class="btn btn-icon" @click="cart.setQuantity(item.id, item.quantity + 1)"><i class="ti ti-plus"></i></button>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold text-nowrap">{{ money(item.price * item.quantity) }}</td>
                                    <td class="text-end">
                                        <button class="btn btn-ghost-danger btn-icon btn-sm" title="Remove" @click="cart.remove(item.id)"><i class="ti ti-trash"></i></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer d-flex justify-content-between gap-2">
                        <RouterLink to="/shop" class="btn"><i class="ti ti-arrow-left me-1"></i>Keep shopping</RouterLink>
                        <button class="btn btn-ghost-danger" @click="cart.clear()">Clear cart</button>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0">
                    <div class="card-header"><h3 class="card-title">Order Summary</h3></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2"><span>Subtotal ({{ cart.count }} items)</span><strong>{{ money(cart.subtotal) }}</strong></div>
                        <div class="d-flex justify-content-between mb-2 text-secondary small"><span>Shipping</span><span>Calculated at checkout</span></div>
                        <div v-if="cart.subtotal < freeShippingOver" class="alert alert-info small py-2">
                            Add {{ money(freeShippingOver - cart.subtotal) }} more for <strong>free delivery</strong>.
                        </div>
                        <div v-else class="alert alert-success small py-2"><i class="ti ti-truck me-1"></i>You get free delivery!</div>
                        <RouterLink to="/checkout" class="btn btn-primary w-100 btn-lg">Proceed to Checkout</RouterLink>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useCartStore } from '@/stores/cart';
import { money, onImageError, placeholder } from '@/utils/format';
import { freeShippingOver } from '@/utils/shop';

const cart = useCartStore();
</script>
