<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppButton from '../Components/Public/AppButton.vue';
import BallotProgress from '../Components/Public/BallotProgress.vue';
import CandidateOption from '../Components/Public/CandidateOption.vue';
import StatusBadge from '../Components/Public/StatusBadge.vue';
import ArrowLeft from '../Components/Icons/ArrowLeft.vue';
import Check from '../Components/Icons/Check.vue';
import Info from '../Components/Icons/Info.vue';
import PublicLayout from '../Layouts/PublicLayout.vue';

const props = defineProps({
    election: Object,
    elections: Array,
    hasVoted: Boolean,
    voted: Object,
    auth: Object,
});

const page = usePage();

const positions = computed(() => props.election?.positions ?? []);
const recorded = computed(() => props.voted ?? {});
const isComplete = computed(() => Boolean(props.hasVoted));

const draftKey = computed(() => {
    if (!props.election?.id || !props.auth?.user?.id) return null;
    return `ballot:${props.election.id}:${props.auth.user.id}`;
});

const step = ref(0);
const selections = ref({});
const draftReady = ref(false);

const missingPositions = computed(() =>
    positions.value.filter((position) => !recorded.value[position.id]),
);

const reviewStep = computed(() => positions.value.length);
const onReview = computed(() => !isComplete.value && step.value === reviewStep.value);
const currentPosition = computed(() => positions.value[step.value] ?? null);

const allRequiredSelected = computed(() =>
    missingPositions.value.every((position) => selections.value[position.id]),
);

const selectedCandidate = (position) => {
    const selectedId = selections.value[position.id];
    return position.candidates?.find((candidate) => String(candidate.id) === String(selectedId)) ?? null;
};

const recordFor = (position) => recorded.value[position.id] ?? null;

const loadDraft = () => {
    selections.value = {};
    step.value = 0;

    if (!draftKey.value || isComplete.value) {
        draftReady.value = true;
        return;
    }

    try {
        const raw = localStorage.getItem(draftKey.value);
        if (!raw) {
            draftReady.value = true;
            return;
        }

        const parsed = JSON.parse(raw);
        if (parsed?.electionId !== props.election.id || parsed?.userId !== props.auth.user.id) {
            localStorage.removeItem(draftKey.value);
            draftReady.value = true;
            return;
        }

        const validIds = new Set(positions.value.map((position) => String(position.id)));
        const nextSelections = {};

        Object.entries(parsed.selections ?? {}).forEach(([positionId, candidateId]) => {
            if (!validIds.has(String(positionId)) || recorded.value[positionId]) return;
            const position = positions.value.find((item) => String(item.id) === String(positionId));
            const candidate = position?.candidates?.find((item) => String(item.id) === String(candidateId));
            if (candidate) nextSelections[positionId] = candidate.id;
        });

        selections.value = nextSelections;

        const maxStep = reviewStep.value;
        const savedStep = Number(parsed.step);
        step.value = Number.isInteger(savedStep) ? Math.min(Math.max(savedStep, 0), maxStep) : 0;
    } catch {
        localStorage.removeItem(draftKey.value);
    }

    draftReady.value = true;
};

const clearDraft = () => {
    if (draftKey.value) localStorage.removeItem(draftKey.value);
};

const persistDraft = () => {
    if (!draftReady.value || !draftKey.value || isComplete.value) return;

    localStorage.setItem(draftKey.value, JSON.stringify({
        electionId: props.election.id,
        userId: props.auth.user.id,
        step: step.value,
        selections: selections.value,
    }));
};

watch([step, selections], persistDraft, { deep: true });

onMounted(loadDraft);

const form = useForm({
    votes: [],
});

const formError = computed(() => {
    const errors = form.errors ?? {};
    return errors.votes || errors.election || Object.values(errors).find((value) => typeof value === 'string') || null;
});

const goNext = () => {
    if (step.value < reviewStep.value) step.value += 1;
};

const goBack = () => {
    if (step.value > 0) step.value -= 1;
};

const resetBallot = () => {
    clearDraft();
    selections.value = {};
    step.value = 0;
    form.clearErrors();
};

const submit = () => {
    form.votes = missingPositions.value
        .filter((position) => selections.value[position.id])
        .map((position) => ({
            position: position.id,
            candidate: selections.value[position.id],
        }));

    form.post(route('dashboard-vote'), {
        preserveScroll: true,
        onSuccess: () => clearDraft(),
    });
};

const logout = () => router.post(route('logout'));

const currentSelection = computed(() => {
    if (!currentPosition.value) return null;
    return selectedCandidate(currentPosition.value);
});
</script>

<template>
    <Head :title="isComplete ? 'Vote confirmed' : 'Vote'" />

    <PublicLayout :title="isComplete ? 'Vote confirmed' : 'Vote'" :center="election?.title" background="canvas">
        <template #nav>
            <button type="button" @click="logout"
                class="text-sm font-medium leading-5 text-muted transition hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md">
                Sign out
            </button>
        </template>

        <div class="mx-auto w-full max-w-[1440px] px-6 py-8 sm:px-10 lg:px-[120px] lg:py-10">
            <template v-if="election">
                <div v-if="isComplete" class="mx-auto max-w-[760px] rounded-4xl border border-line bg-surface p-8 shadow-sm sm:p-12">
                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-soft text-brand">
                        <Check class="h-7 w-7" />
                    </div>
                    <p class="mt-6 text-sm font-semibold uppercase tracking-[0.08em] text-brand">Vote submitted</p>
                    <h1 class="mt-3 text-4xl font-semibold leading-tight text-ink">Your vote is in.</h1>
                    <p class="mt-4 max-w-[560px] text-base leading-7 text-muted">
                        Thank you for voting in {{ election.title }}. Your ballot has been recorded.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <StatusBadge variant="brand">Ballot recorded</StatusBadge>
                        <span class="text-sm leading-5 text-muted">{{ positions.length }} position{{ positions.length === 1 ? '' : 's' }} completed</span>
                    </div>

                    <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                        <AppButton :href="route('welcome')">View results</AppButton>
                        <AppButton variant="secondary" type="button" @click="logout">Sign out</AppButton>
                    </div>
                </div>

                <template v-else>
                    <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                        <div class="max-w-[760px]">
                            <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand">Ballot</p>
                            <h1 class="mt-3 text-4xl font-semibold leading-tight text-ink sm:text-5xl">{{ election.title }}</h1>
                            <p class="mt-4 text-base leading-7 text-muted">
                                Select one candidate for each position. You can review your choices before submitting your final ballot.
                            </p>
                        </div>
                        <AppButton variant="ghost" type="button" @click="resetBallot">Reset ballot</AppButton>
                    </div>

                    <div class="mt-8">
                        <BallotProgress :positions="positions" :current="Math.min(step, positions.length - 1)" />
                    </div>

                    <div v-if="formError" class="mt-6 rounded-xl border border-critical/20 bg-critical-soft px-4 py-3 text-sm leading-6 text-critical" role="alert">
                        {{ formError }}
                    </div>

                    <div v-if="!onReview && currentPosition" class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
                        <section class="rounded-4xl border border-line bg-surface p-6 shadow-sm sm:p-8">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <p class="text-sm font-semibold uppercase tracking-[0.08em] text-muted">Step {{ step + 1 }} of {{ positions.length }}</p>
                                    <h2 class="mt-2 text-3xl font-semibold leading-tight text-ink">{{ currentPosition.name }}</h2>
                                    <p v-if="currentPosition.description" class="mt-3 max-w-[680px] text-sm leading-6 text-muted">{{ currentPosition.description }}</p>
                                </div>
                                <StatusBadge v-if="recordFor(currentPosition)" variant="neutral">Recorded</StatusBadge>
                            </div>

                            <div v-if="recordFor(currentPosition)" class="mt-8 rounded-2xl border border-line bg-canvas p-5">
                                <p class="text-sm font-medium leading-5 text-ink">Your vote for this position has already been recorded.</p>
                                <p class="mt-2 text-sm leading-6 text-muted">
                                    {{ recordFor(currentPosition).candidate_name }} is recorded for {{ currentPosition.name }}.
                                </p>
                            </div>

                            <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3" role="radiogroup" :aria-label="currentPosition.name">
                                <CandidateOption
                                    v-for="candidate in currentPosition.candidates"
                                    :key="candidate.id"
                                    :candidate="candidate"
                                    :name="`position-${currentPosition.id}`"
                                    :model-value="recordFor(currentPosition)?.candidate_id ?? selections[currentPosition.id]"
                                    :locked="Boolean(recordFor(currentPosition))"
                                    @update:model-value="(value) => selections[currentPosition.id] = value"
                                />
                            </div>

                            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-line pt-6 sm:flex-row sm:items-center sm:justify-between">
                                <AppButton v-if="step === 0" variant="secondary" :href="route('welcome')">
                                    <ArrowLeft class="h-4 w-4" />
                                    Back to results
                                </AppButton>
                                <AppButton v-else variant="secondary" type="button" @click="goBack">Back</AppButton>

                                <AppButton type="button" :disabled="!recordFor(currentPosition) && !selections[currentPosition.id]" @click="goNext">
                                    {{ step === positions.length - 1 ? 'Review ballot' : 'Continue' }}
                                </AppButton>
                            </div>
                        </section>

                        <aside class="rounded-4xl border border-line bg-brand-soft p-6">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-surface text-brand">
                                <Info class="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 text-lg font-semibold leading-6 text-ink">Your vote is private</h3>
                            <p class="mt-3 text-sm leading-6 text-muted">
                                Selections are saved in this browser until you submit. Only your final submitted ballot is recorded on the server.
                            </p>
                            <div v-if="currentSelection || recordFor(currentPosition)" class="mt-6 rounded-xl bg-surface px-4 py-3 text-sm leading-6 text-ink">
                                Selected: <span class="font-semibold">{{ (recordFor(currentPosition)?.candidate_name) || currentSelection?.name }}</span>
                            </div>
                        </aside>
                    </div>

                    <div v-else class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
                        <section class="rounded-4xl border border-line bg-surface p-6 shadow-sm sm:p-8">
                            <p class="text-sm font-semibold uppercase tracking-[0.08em] text-muted">Review</p>
                            <h2 class="mt-2 text-3xl font-semibold leading-tight text-ink">Review your ballot</h2>
                            <p class="mt-3 text-sm leading-6 text-muted">Confirm your choices below. Recorded votes cannot be changed.</p>

                            <div class="mt-8 space-y-4">
                                <div v-for="(position, index) in positions" :key="position.id"
                                    class="flex flex-col gap-4 rounded-2xl border border-line p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-muted">{{ position.name }}</p>
                                        <p class="mt-1 text-base font-semibold leading-6 text-ink">
                                            {{ recordFor(position)?.candidate_name || selectedCandidate(position)?.name || 'No selection' }}
                                        </p>
                                        <p v-if="recordFor(position)" class="mt-1 text-xs leading-5 text-muted">Recorded vote</p>
                                    </div>
                                    <AppButton v-if="!recordFor(position)" variant="secondary" type="button" @click="step = index">Change</AppButton>
                                    <StatusBadge v-else variant="neutral">Locked</StatusBadge>
                                </div>
                            </div>

                            <div class="mt-8 rounded-2xl border border-caution/20 bg-caution-soft px-4 py-4 text-sm leading-6 text-caution">
                                Your vote is final once submitted. Review your selections carefully before confirming.
                            </div>

                            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-line pt-6 sm:flex-row sm:items-center sm:justify-between">
                                <AppButton variant="secondary" type="button" @click="step = Math.max(positions.length - 1, 0)">Back</AppButton>
                                <AppButton type="button" :disabled="form.processing || !allRequiredSelected" @click="submit">
                                    {{ form.processing ? 'Submitting...' : 'Confirm & submit' }}
                                </AppButton>
                            </div>
                        </section>

                        <aside class="rounded-4xl border border-line bg-canvas p-6">
                            <h3 class="text-lg font-semibold leading-6 text-ink">Before you submit</h3>
                            <ul class="mt-4 space-y-3 text-sm leading-6 text-muted">
                                <li>Only missing positions will be submitted.</li>
                                <li>Recorded positions stay locked.</li>
                                <li>You can use Reset ballot to clear unsaved selections on this device.</li>
                            </ul>
                        </aside>
                    </div>
                </template>
            </template>

            <div v-else class="mx-auto max-w-[760px] rounded-4xl border border-line bg-surface p-8 shadow-sm sm:p-12">
                <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand">Elections</p>
                <h1 class="mt-3 text-4xl font-semibold leading-tight text-ink">No active election right now</h1>
                <p class="mt-4 text-base leading-7 text-muted">
                    There are no elections open for voting at the moment. You can review past results while you wait for the next election.
                </p>

                <div v-if="elections?.length" class="mt-8 space-y-3">
                    <Link v-for="item in elections" :key="item.id" :href="route('results', item.id)"
                        class="flex items-center justify-between rounded-xl border border-line px-4 py-3 text-sm font-medium text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                        <span>{{ item.title }}</span>
                        <span class="text-muted">View results</span>
                    </Link>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>