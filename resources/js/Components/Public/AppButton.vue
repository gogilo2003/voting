<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: String,
    type: {
        type: String,
        default: 'button',
    },
    variant: {
        type: String,
        default: 'primary',
    },
    disabled: Boolean,
});

const base = 'inline-flex min-h-[44px] items-center justify-center gap-3 rounded-lg px-[18px] py-[11px] text-sm font-semibold leading-5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2';

const variants = {
    primary: 'bg-brand text-white hover:bg-brand-hover',
    secondary: 'border border-line bg-surface text-ink hover:bg-canvas',
    ghost: 'text-brand hover:bg-brand-soft',
};

const classes = computed(() => {
    if (props.disabled) {
        return [base, 'cursor-not-allowed bg-subtle text-muted'];
    }

    return [base, variants[props.variant] ?? variants.primary];
});
</script>

<template>
    <Link v-if="href && !disabled" :href="href" :class="classes">
        <slot />
    </Link>
    <span v-else-if="href" :class="classes" aria-disabled="true">
        <slot />
    </span>
    <button v-else :type="type" :disabled="disabled" :class="classes">
        <slot />
    </button>
</template>
