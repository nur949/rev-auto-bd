import '@tabler/core/dist/js/tabler.esm.min.js';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { useAuthStore } from './stores/auth';

const app = createApp(App);

app.use(createPinia());

const auth = useAuthStore();

auth.init().finally(() => {
    app.use(router);
    app.mount('#app');
});
