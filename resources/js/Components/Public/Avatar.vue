<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    name: String,
    photo: String,
    size: {
        type: String,
        default: 'md',
    },
});

const failed = ref(false);

const sizes = {
    sm: 'h-10 w-10 text-xs',
    md: 'h-14 w-14 text-sm',
    lg: 'h-16 w-16 text-base',
};

const initials = computed(() => {
    return (props.name ?? '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase() || '?';
});

const showPhoto = computed(() => Boolean(props.photo) && !failed.value);
</script>

<template>
    <img v-if="showPhoto" :src="photo" :alt="name" :class="['shrink-0 rounded-full object-cover', sizes[size] ?? sizes.md]"
        @error="failed = true" />
    <span v-else
        :class="['flex shrink-0 items-center justify-center rounded-full bg-brand-soft font-semibold text-brand', sizes[size] ?? sizes.md]"
        aria-hidden="true">
        {{ initials }}
    </span>
</template>
