<script setup>
defineProps({
    positions: {
        type: Array,
        required: true,
    },
    current: {
        type: Number,
        default: 0,
    },
});
</script>

<template>
    <ol class="flex w-full gap-3 overflow-x-auto pb-1 lg:grid lg:grid-cols-4 lg:gap-4" aria-label="Ballot progress">
        <li v-for="(position, index) in positions" :key="position.id"
            :aria-current="index === current ? 'step' : undefined"
            :class="[
                'flex min-w-[180px] flex-1 items-center gap-4 rounded-lg px-3 py-3 text-[13px] leading-[18px] lg:min-w-0',
                index === current ? 'bg-brand-soft font-medium text-brand' : 'bg-surface text-muted',
            ]">
            <span class="font-semibold">{{ index + 1 }}</span>
            <span class="truncate">{{ position.name }}</span>
        </li>
    </ol>
</template>
