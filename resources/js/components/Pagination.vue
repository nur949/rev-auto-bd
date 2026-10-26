<template>
    <div v-if="meta && meta.last_page > 1" class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <p class="m-0 text-secondary small">Showing <span>{{ meta.from }}</span> to <span>{{ meta.to }}</span> of <span>{{ meta.total }}</span></p>
        <ul class="pagination m-0">
            <li class="page-item" :class="{ disabled: meta.current_page === 1 }">
                <button class="page-link" @click="go(meta.current_page - 1)"><i class="ti ti-chevron-left"></i></button>
            </li>
            <li v-for="page in pages" :key="page" class="page-item" :class="{ active: page === meta.current_page, disabled: page === '…' }">
                <button class="page-link" @click="go(page)">{{ page }}</button>
            </li>
            <li class="page-item" :class="{ disabled: meta.current_page === meta.last_page }">
                <button class="page-link" @click="go(meta.current_page + 1)"><i class="ti ti-chevron-right"></i></button>
            </li>
        </ul>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    meta: { type: Object, default: null },
});

const emit = defineEmits(['change']);

const pages = computed(() => {
    const { current_page: current, last_page: last } = props.meta;
    const list = [];

    for (let page = 1; page <= last; page++) {
        if (page === 1 || page === last || Math.abs(page - current) <= 1) {
            list.push(page);
        } else if (list[list.length - 1] !== '…') {
            list.push('…');
        }
    }

    return list;
});

function go(page) {
    if (typeof page === 'number' && page >= 1 && page <= props.meta.last_page && page !== props.meta.current_page) {
        emit('change', page);
    }
}
</script>
