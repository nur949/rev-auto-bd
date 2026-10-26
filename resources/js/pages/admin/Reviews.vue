<template>
    <div class="page-header mb-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h2 class="page-title">Reviews</h2>
        <div class="btn-group" role="group" aria-label="Filter reviews">
            <button v-for="option in filters" :key="option.value" class="btn" :class="{ active: status === option.value }" @click="setStatus(option.value)">{{ option.label }}</button>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Review</th><th>Product</th><th>Customer</th><th>Date</th><th>Status</th><th class="w-1"></th></tr></thead>
                <tbody>
                    <tr v-if="loading"><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>
                    <tr v-else-if="!reviews.length"><td colspan="6" class="text-center text-secondary py-4">No reviews here.</td></tr>
                    <tr v-for="review in reviews" :key="review.id">
                        <td style="min-width: 260px">
                            <StarRating :rating="review.rating" />
                            <div class="small mt-1 text-break" style="max-width: 420px">{{ review.body }}</div>
                        </td>
                        <td class="small"><a :href="`/product/${review.product.slug}`" target="_blank" rel="noopener" class="text-reset">{{ review.product.name }}</a></td>
                        <td class="small">{{ review.author }}<div class="text-secondary text-break">{{ review.author_email }}</div></td>
                        <td class="small text-nowrap">{{ date(review.created_at, true) }}</td>
                        <td><span class="badge" :class="review.is_approved ? 'bg-green-lt' : 'bg-yellow-lt'">{{ review.is_approved ? 'Approved' : 'Pending' }}</span></td>
                        <td class="text-nowrap">
                            <button v-if="!review.is_approved" class="btn btn-sm btn-success" :disabled="busy === review.id" @click="setApproved(review, true)">Approve</button>
                            <button v-else class="btn btn-sm" :disabled="busy === review.id" @click="setApproved(review, false)">Hide</button>
                            <button class="btn btn-icon btn-ghost-danger btn-sm ms-1" aria-label="Delete review" @click="remove(review)"><i class="ti ti-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="meta?.last_page > 1" class="card-footer">
            <Pagination :meta="meta" @change="load" />
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import api, { errorMessage } from '@/api';
import Pagination from '@/components/Pagination.vue';
import StarRating from '@/components/StarRating.vue';
import { useToastStore } from '@/stores/toast';
import { date } from '@/utils/format';

const toast = useToastStore();

const filters = [
    { value: 'pending', label: 'Pending' },
    { value: 'approved', label: 'Approved' },
    { value: '', label: 'All' },
];

const loading = ref(true);
const reviews = ref([]);
const meta = ref(null);
const status = ref('pending');
const busy = ref(null);

async function load(page = 1) {
    loading.value = true;

    try {
        const { data } = await api.get('/admin/reviews', { params: { status: status.value || undefined, page } });
        reviews.value = data.data;
        meta.value = data.meta;
    } finally {
        loading.value = false;
    }
}

function setStatus(value) {
    status.value = value;
    load();
}

async function setApproved(review, approved) {
    busy.value = review.id;

    try {
        const { data } = await api.patch(`/admin/reviews/${review.id}`, { is_approved: approved });
        Object.assign(review, data.data);
        toast.success(approved ? 'Review approved' : 'Review hidden');
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        busy.value = null;
    }
}

async function remove(review) {
    if (!confirm('Delete this review? This cannot be undone.')) {
        return;
    }

    try {
        await api.delete(`/admin/reviews/${review.id}`);
        toast.success('Review deleted');
        load(meta.value?.current_page || 1);
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

load();
</script>
