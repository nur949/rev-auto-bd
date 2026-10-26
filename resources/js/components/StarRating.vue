<template>
    <span class="rm-stars" :aria-label="`Rated ${rating} out of 5`">
        <i v-for="star in 5" :key="star" class="ti" :class="iconFor(star)" aria-hidden="true"></i>
        <span v-if="count !== null" class="rm-stars-count">({{ count }})</span>
    </span>
</template>

<script setup>
const props = defineProps({
    rating: { type: Number, default: 0 },
    count: { type: Number, default: null },
});

function iconFor(star) {
    if (props.rating >= star) {
        return 'ti-star-filled';
    }

    return props.rating >= star - 0.5 ? 'ti-star-half-filled' : 'ti-star off';
}
</script>
