<script setup>
import { computed } from 'vue';
import Avatar from './Avatar.vue';
import Check from '../Icons/Check.vue';
import Radio from '../Icons/Radio.vue';

const props = defineProps({
    candidate: {
        type: Object,
        required: true,
    },
    modelValue: {
        type: [Number, String],
        default: null,
    },
    name: {
        type: String,
        required: true,
    },
    locked: Boolean,
});

const emit = defineEmits(['update:modelValue']);

const selected = computed(() => String(props.modelValue) === String(props.candidate.id));

const select = () => {
    if (!props.locked) {
        emit('update:modelValue', props.candidate.id);
    }
};
</script>

<template>
    <label :class="[
        'group flex flex-col gap-5 rounded-xl p-6 transition focus-within:ring-2 focus-within:ring-brand focus-within:ring-offset-2',
        locked ? 'cursor-default' : 'cursor-pointer',
        selected
            ? 'border-2 border-brand bg-brand-soft'
            : 'border border-line bg-surface hover:border-brand/40 hover:bg-canvas',
    ]">
        <input type="radio" class="sr-only" :name="name" :value="candidate.id" :checked="selected" :disabled="locked"
            @change="select" />

        <div class="flex w-full items-center justify-between gap-3">
            <Avatar :name="candidate.name" :photo="candidate.photo" size="md" />

            <span :class="selected ? 'text-brand' : 'text-muted'">
                <Check v-if="selected" class="h-5 w-5" />
                <Radio v-else class="h-6 w-6" />
            </span>
        </div>

        <div>
            <p class="text-lg font-semibold leading-[26px] text-ink">{{ candidate.name }}</p>
            <p :class="['mt-1 text-[13px] leading-[19px]', selected ? 'text-brand' : 'text-muted']">
                {{ locked && selected ? 'Recorded vote' : selected ? 'Selected candidate' : 'Select candidate' }}
            </p>
        </div>
    </label>
</template>
