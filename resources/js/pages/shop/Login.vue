<template>
    <div class="container-xl">
        <div class="rm-auth">
            <h1>Sign in</h1>
            <p class="rm-auth-sub">See your orders, saved items and delivery details.</p>

            <form novalidate @submit.prevent="submit">
                <div class="mb-3">
                    <label class="form-label" for="login-email">Email</label>
                    <input id="login-email" v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }" autocomplete="email" required>
                    <div class="invalid-feedback">{{ errors.email }}</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="login-password">Password</label>
                    <input id="login-password" v-model="form.password" type="password" class="form-control" :class="{ 'is-invalid': errors.password }" autocomplete="current-password" required>
                    <div class="invalid-feedback">{{ errors.password }}</div>
                </div>
                <button class="btn btn-primary w-100" :disabled="loading">
                    <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>Sign in
                </button>
            </form>

            <p v-if="isDev" class="rm-summary-note mt-3 mb-0">Local demo: admin@revautobd.test or customer@revautobd.test, password "password".</p>

            <p class="rm-auth-switch">
                New here? <RouterLink :to="{ name: 'register', query: $route.query }" class="rm-link">Create an account</RouterLink>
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

        if (!Object.keys(errors.value).length) {
            toast.error(errorMessage(error));
        }
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    document.title = 'Sign in - Rev Auto BD';
});
</script>
