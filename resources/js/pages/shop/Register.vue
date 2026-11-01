<template>
    <div class="container-xl">
        <div class="rm-auth">
            <h1>Create an account</h1>
            <p class="rm-auth-sub">Track your orders and keep a wishlist. Checkout works without one too.</p>

            <form novalidate @submit.prevent="submit">
                <div class="mb-3">
                    <label class="form-label required" for="reg-name">Name</label>
                    <input id="reg-name" v-model="form.name" class="form-control" :class="{ 'is-invalid': errors.name }" autocomplete="name" required>
                    <div class="invalid-feedback">{{ errors.name }}</div>
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="reg-email">Email</label>
                    <input id="reg-email" v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }" autocomplete="email" required>
                    <div class="invalid-feedback">{{ errors.email }}</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="reg-phone">Mobile <span class="text-secondary fw-normal">(optional)</span></label>
                    <input id="reg-phone" v-model="form.phone" type="tel" inputmode="numeric" class="form-control" :class="{ 'is-invalid': errors.phone }" placeholder="01XXXXXXXXX" autocomplete="tel">
                    <div class="invalid-feedback">{{ errors.phone }}</div>
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="reg-password">Password</label>
                    <input id="reg-password" v-model="form.password" type="password" class="form-control" :class="{ 'is-invalid': errors.password }" autocomplete="new-password" required>
                    <div class="invalid-feedback">{{ errors.password }}</div>
                </div>
                <div class="mb-4">
                    <label class="form-label required" for="reg-confirm">Confirm password</label>
                    <input id="reg-confirm" v-model="form.password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary w-100" :disabled="loading">
                    <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>Create account
                </button>
            </form>

            <p class="rm-auth-switch">
                Already have an account? <RouterLink :to="{ name: 'login', query: $route.query }" class="rm-link">Sign in</RouterLink>
            </p>
        </div>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { errorMessage, fieldErrors } from '@/api';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const auth = useAuthStore();
const toast = useToastStore();
const route = useRoute();
const router = useRouter();

const loading = ref(false);
const errors = ref({});
const form = reactive({ name: '', email: '', phone: '', password: '', password_confirmation: '' });

async function submit() {
    loading.value = true;
    errors.value = {};

    try {
        await auth.register({ ...form, phone: form.phone || null });
        router.push(route.query.redirect || '/account');
    } catch (error) {
        errors.value = fieldErrors(error);

        if (!Object.keys(errors.value).length) {
            toast.error(errorMessage(error));
        }
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    document.title = 'Create an account - Rev Auto BD';
});
</script>
