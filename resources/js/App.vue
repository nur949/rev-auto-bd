<template>
    <RouterView />

    <div class="rm-toasts">
        <div
            v-for="toast in toasts.toasts"
            :key="toast.id"
            class="alert alert-dismissible mb-0 shadow-sm bg-white"
            :class="`alert-${toast.type}`"
            role="alert"
        >
            <div class="d-flex align-items-center gap-2">
                <i class="ti" :class="toast.type === 'success' ? 'ti-circle-check' : 'ti-alert-circle'"></i>
                <div>{{ toast.message }}</div>
            </div>
            <button type="button" class="btn-close" @click="toasts.dismiss(toast.id)"></button>
        </div>
    </div>
</template>

<script setup>
import { useToastStore } from './stores/toast';

const toasts = useToastStore();
</script>
