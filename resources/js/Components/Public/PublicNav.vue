<script setup>
import { Link } from '@inertiajs/vue3';
import Ballot from '../Icons/Ballot.vue';

defineProps({
    center: String,
    mark: Boolean,
});
</script>

<template>
    <header class="border-b border-line bg-surface">
        <div
            class="mx-auto flex w-full max-w-[1440px] items-center justify-between gap-4 px-6 py-4 sm:px-10 lg:px-[120px] lg:py-5">
            <Link :href="route('welcome')"
                class="flex items-center gap-4 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                <span v-if="mark" class="rounded-[10px] bg-brand-soft p-2.5 text-brand">
                    <Ballot class="h-6 w-6" />
                </span>
                <Ballot v-else class="h-6 w-6 text-muted" />
                <span class="text-lg font-semibold leading-[25px] text-ink">Club elections</span>
            </Link>

            <p v-if="center" class="hidden max-w-[420px] truncate text-sm leading-5 text-muted md:block">
                {{ center }}
            </p>

            <div class="flex items-center gap-3">
                <slot />
            </div>
        </div>
    </header>
</template>
