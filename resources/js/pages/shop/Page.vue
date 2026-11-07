<template>
    <div class="container-xl rm-narrow">
        <div v-if="loading" class="rm-page-head" aria-busy="true">
            <div class="placeholder-glow"><span class="placeholder col-6 mb-3"></span><span class="placeholder col-12"></span><span class="placeholder col-10"></span></div>
        </div>
        <div v-else-if="!page" class="rm-empty">
            <h1 class="h2">Page not found</h1>
            <p>This page was moved or removed.</p>
            <RouterLink to="/" class="btn btn-dark">Back to the shop</RouterLink>
        </div>
        <article v-else>
            <div class="rm-page-head">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><RouterLink to="/">Home</RouterLink></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ page.title }}</li>
                </ol>
                <h1>{{ page.title }}</h1>
            </div>
            <div class="rm-prose" v-html="safeHtml(page.content)"></div>
        </article>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import api from '@/api';
import { safeHtml } from '@/utils/shop';
import { store } from '@/utils/store';

const route = useRoute();
const page = ref(null);
const loading = ref(true);

watch(() => route.params.slug, async (slug) => {
    loading.value = true;

    try {
        const { data } = await api.get(`/pages/${encodeURIComponent(slug)}`);
        page.value = data.data;
        document.title = `${data.data.title} - ${store.name}`;
    } catch {
        page.value = null;
    } finally {
        loading.value = false;
    }
}, { immediate: true });
</script>
