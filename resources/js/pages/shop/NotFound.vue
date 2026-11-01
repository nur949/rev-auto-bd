<template>
    <div class="container-xl rm-narrow">
        <div class="rm-done">
            <p class="text-secondary mb-1">Error 404</p>
            <h1>This page is not here</h1>
            <p>The link may be old, or the product may have been removed. Try searching for it instead.</p>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <RouterLink to="/shop" class="btn btn-dark">Browse products</RouterLink>
                <RouterLink to="/" class="btn btn-outline-dark">Go to the home page</RouterLink>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted } from 'vue';

onMounted(() => {
    document.title = 'Page not found - Rev Auto BD';
});
</script>
