<template>
    <div class="container-tight py-4">
        <div class="card card-md border-0">
            <div class="card-body">
                <h2 class="h2 text-center mb-1">Welcome back</h2>
                <p class="text-center text-secondary mb-4">Sign in to your RevMart account</p>
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }" autocomplete="email" required>
                        <div class="invalid-feedback">{{ errors.email }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input v-model="form.password" type="password" class="form-control" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-primary w-100" :disabled="loading">
                        <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>Sign in
                    </button>
                </form>
                <div v-if="isDev" class="alert alert-info small mt-3 mb-0">
                    <strong>Demo:</strong> admin@revmart.test / password · customer@revmart.test / password
                </div>
            </div>
        </div>
        <div class="text-center text-secondary mt-3">
            Don't have an account? <RouterLink :to="{ name: 'register', query: $route.query }">Create one</RouterLink>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { fieldErrors } from '@/api';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const isDev = import.meta.env.DEV;
const loading = ref(false);
const errors = ref({});
const form = reactive({ email: '', password: '' });

async function submit() {
    loading.value = true;
    errors.value = {};

    try {
        await auth.login(form);
        router.push(route.query.redirect || (auth.isAdmin ? '/admin' : '/account'));
    } catch (error) {
        errors.value = fieldErrors(error);
    } finally {
        loading.value = false;
    }
}
</script>
