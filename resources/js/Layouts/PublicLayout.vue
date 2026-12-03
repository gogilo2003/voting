<script setup>
import { Head } from '@inertiajs/vue3';
import PublicNav from '../Components/Public/PublicNav.vue';

defineProps({
    title: String,
    background: {
        type: String,
        default: 'canvas',
    },
    center: String,
    mark: Boolean,
});
</script>

<template>
    <Head :title="title" />

    <div :class="['min-h-screen', background === 'surface' ? 'bg-surface' : 'bg-canvas']">
        <PublicNav :center="center" :mark="mark">
            <slot name="nav" />
        </PublicNav>

        <main>
            <slot />
        </main>
    </div>
</template>
