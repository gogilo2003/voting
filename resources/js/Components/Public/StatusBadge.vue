<script setup>
defineProps({
    variant: {
        type: String,
        default: 'brand',
    },
});

const variants = {
    brand: 'bg-brand-soft text-brand',
    caution: 'bg-caution-soft text-caution',
    critical: 'bg-critical-soft text-critical',
    notice: 'bg-notice-soft text-notice',
    neutral: 'bg-subtle text-muted',
};
</script>

<template>
    <span
        :class="['inline-flex items-center rounded-md px-2.5 py-1 text-xs font-medium leading-[17px]', variants[variant] ?? variants.brand]">
        <slot />
    </span>
</template>
