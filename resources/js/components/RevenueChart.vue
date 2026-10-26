<template>
    <div>
        <div class="position-relative" @mouseleave="hover = null">
            <svg :viewBox="`0 0 ${width} ${height}`" class="w-100" role="img" aria-label="Revenue per day, last 14 days" style="height: 220px; overflow: visible">
                <g v-for="tick in ticks" :key="tick">
                    <line :x1="padLeft" :x2="width" :y1="y(tick)" :y2="y(tick)" stroke="var(--tblr-border-color)" stroke-width="1" />
                    <text :x="padLeft - 6" :y="y(tick) + 4" text-anchor="end" font-size="11" fill="var(--tblr-secondary)">{{ short(tick) }}</text>
                </g>
                <g v-for="(point, index) in points" :key="point.day">
                    <path :d="barPath(index, point.revenue)" fill="var(--tblr-primary)" :opacity="hover === null || hover === index ? 1 : 0.45" />
                    <rect :x="x(index)" :y="0" :width="step" :height="plotBottom" fill="transparent" @mouseenter="hover = index" />
                    <text v-if="index % 2 === 0 || points.length <= 7" :x="x(index) + step / 2" :y="height - 4" text-anchor="middle" font-size="11" fill="var(--tblr-secondary)">{{ label(point.day) }}</text>
                </g>
            </svg>
            <div v-if="hover !== null" class="card card-sm position-absolute shadow-sm" :style="tooltipStyle">
                <div class="card-body py-1 px-2 small text-nowrap">
                    <div class="text-secondary">{{ label(points[hover].day, true) }}</div>
                    <div class="fw-bold">{{ money(points[hover].revenue) }}</div>
                </div>
            </div>
        </div>
        <details class="mt-2 small">
            <summary class="text-secondary cursor-pointer">Show as table</summary>
            <table class="table table-sm mt-2 mb-0">
                <tbody>
                    <tr v-for="point in points" :key="point.day"><td>{{ label(point.day, true) }}</td><td class="text-end">{{ money(point.revenue) }}</td></tr>
                </tbody>
            </table>
        </details>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { money } from '@/utils/format';

const props = defineProps({
    points: { type: Array, required: true },
});

const width = 640;
const height = 220;
const padLeft = 44;
const plotBottom = height - 22;
const hover = ref(null);

const step = computed(() => (width - padLeft) / Math.max(props.points.length, 1));
const max = computed(() => {
    const top = Math.max(...props.points.map((point) => point.revenue), 1000);
    const magnitude = 10 ** Math.floor(Math.log10(top));

    return Math.ceil(top / magnitude) * magnitude;
});
const ticks = computed(() => [0, max.value / 2, max.value]);

const x = (index) => padLeft + index * step.value;
const y = (value) => plotBottom - (value / max.value) * (plotBottom - 8);

function barPath(index, value) {
    const barWidth = Math.max(step.value - 2, 2) * 0.6;
    const left = x(index) + (step.value - barWidth) / 2;
    const top = y(value);
    const radius = Math.min(4, (plotBottom - top) / 2, barWidth / 2);

    if (value <= 0) {
        return '';
    }

    return `M${left},${plotBottom} V${top + radius} Q${left},${top} ${left + radius},${top} H${left + barWidth - radius} Q${left + barWidth},${top} ${left + barWidth},${top + radius} V${plotBottom} Z`;
}

const tooltipStyle = computed(() => {
    const percent = ((x(hover.value) + step.value / 2) / width) * 100;

    return {
        left: `${percent}%`,
        top: '0px',
        transform: percent > 75 ? 'translateX(-100%)' : 'translateX(-50%)',
        pointerEvents: 'none',
    };
});

function label(day, long = false) {
    return new Date(day).toLocaleDateString('en-GB', long ? { weekday: 'short', day: 'numeric', month: 'short' } : { day: 'numeric', month: 'short' });
}

function short(value) {
    return value >= 1000 ? `${Math.round(value / 100) / 10}k` : String(value);
}
</script>
