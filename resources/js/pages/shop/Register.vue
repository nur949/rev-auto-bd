<template>
    <div class="container-tight py-4">
        <div class="card card-md border-0">
            <div class="card-body">
                <h2 class="h2 text-center mb-1">Create account</h2>
                <p class="text-center text-secondary mb-4">Track orders and save your favourite products</p>
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <label class="form-label required">Name</label>
                        <input v-model="form.name" class="form-control" :class="{ 'is-invalid': errors.name }" required>
                        <div class="invalid-feedback">{{ errors.name }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Email</label>
                        <input v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }" required>
                        <div class="invalid-feedback">{{ errors.email }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mobile</label>
                        <input v-model="form.phone" class="form-control" :class="{ 'is-invalid': errors.phone }" placeholder="01XXXXXXXXX">
                        <div class="invalid-feedback">{{ errors.phone }}</div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label required">Password</label>
                            <input v-model="form.password" type="password" class="form-control" :class="{ 'is-invalid': errors.password }" autocomplete="new-password" required>
                            <div class="invalid-feedback">{{ errors.password }}</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label required">Confirm</label>
                            <input v-model="form.password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button class="btn btn-primary w-100" :disabled="loading">
                        <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>Create account
                    </button>
                </form>
            </div>
        </div>
        <div class="text-center text-secondary mt-3">
            Already have an account? <RouterLink :to="{ name: 'login', query: $route.query }">Sign in</RouterLink>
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
    } finally {
        loading.value = false;
    }
}
</script>
