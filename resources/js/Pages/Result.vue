<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppButton from '../Components/Public/AppButton.vue';
import Avatar from '../Components/Public/Avatar.vue';
import StatusBadge from '../Components/Public/StatusBadge.vue';
import PublicLayout from '../Layouts/PublicLayout.vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    election: Object,
});

const positions = computed(() => (props.election?.positions ?? []).map((position) => {
    const candidates = [...(position.candidates ?? [])].sort((a, b) => (b.vote_count ?? 0) - (a.vote_count ?? 0));
    const highest = candidates.length ? Math.max(...candidates.map((candidate) => candidate.vote_count ?? 0)) : 0;
    const tied = highest > 0 && candidates.filter((candidate) => (candidate.vote_count ?? 0) === highest).length > 1;

    return {
        ...position,
        candidates: candidates.map((candidate) => ({
            ...candidate,
            leading: highest > 0 && !tied && (candidate.vote_count ?? 0) === highest,
            tied: highest > 0 && tied && (candidate.vote_count ?? 0) === highest,
        })),
        hasVotes: (position.total_votes ?? 0) > 0,
    };
}));

const totalVotesCast = computed(() => props.election?.total_voted ?? 0);
const eligibleVoters = computed(() => Math.max(props.election?.total_voters ?? 0, 0));
const turnout = computed(() => {
    if (eligibleVoters.value <= 0) return 0;
    return Math.min(Math.max((totalVotesCast.value / eligibleVoters.value) * 100, 0), 100);
});

const turnoutLabel = computed(() => `${turnout.value.toFixed(turnout.value % 1 === 0 ? 0 : 1)}%`);

const stats = computed(() => [
    { value: eligibleVoters.value.toLocaleString(), label: 'Eligible voters' },
    { value: totalVotesCast.value.toLocaleString(), label: 'Votes cast' },
    { value: turnoutLabel.value, label: 'Turnout' },
    { value: String(positions.value.length), label: 'Positions' },
]);

const percentage = (candidate, total) => {
    if (!total) return 0;
    return Math.min(Math.max(((candidate.vote_count ?? 0) / total) * 100, 0), 100);
};
</script>

<template>
    <Head :title="election ? `${election.title} results` : 'Election results'" />

    <PublicLayout :title="election ? `${election.title} results` : 'Election results'" background="canvas">
        <template #nav>
            <AppButton v-if="$page.props.auth?.user" :href="route('dashboard')" variant="secondary">Go to ballot</AppButton>
            <template v-else-if="canLogin">
                <AppButton :href="route('login')" variant="secondary">Sign in</AppButton>
            </template>
        </template>

        <div class="mx-auto w-full max-w-[1440px] px-6 py-8 sm:px-10 lg:px-[120px] lg:py-10">
            <template v-if="election">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-[760px]">
                        <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand">Election results</p>
                        <h1 class="mt-3 text-4xl font-semibold leading-tight text-ink sm:text-5xl">{{ election.title }}</h1>
                        <p v-if="election.description" class="mt-4 text-base leading-7 text-muted">{{ election.description }}</p>
                        <p class="mt-3 text-sm leading-5 text-muted">{{ election.start }} – {{ election.end }}</p>
                    </div>

                    <a :href="route('results-pdf', election.id)"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-line bg-surface px-[18px] py-[11px] text-sm font-semibold leading-5 text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                        Download results
                    </a>
                </div>

                <section class="mt-8 overflow-hidden rounded-4xl bg-navy text-white shadow-sm">
                    <div class="px-6 py-8 sm:px-8 lg:px-10">
                        <div class="flex flex-wrap items-center gap-3">
                            <StatusBadge :variant="election.status === 'Active' ? 'brand' : 'neutral'">{{ election.status }}</StatusBadge>
                            <span class="text-sm leading-5 text-white/75">Live summary</span>
                        </div>
                        <p class="mt-5 max-w-[760px] text-base leading-7 text-white/80">
                            Results are based on recorded ballots. Turnout and totals are calculated from the current election data.
                        </p>

                        <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div v-for="stat in stats" :key="stat.label" class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <p class="text-3xl font-semibold leading-none text-white">{{ stat.value }}</p>
                                <p class="mt-3 text-sm leading-5 text-white/75">{{ stat.label }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="mt-8 space-y-6">
                    <article v-for="position in positions" :key="position.id" class="rounded-4xl border border-line bg-surface p-6 shadow-sm sm:p-8">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand">Position</p>
                                <h2 class="mt-2 text-2xl font-semibold leading-tight text-ink sm:text-3xl">{{ position.name }}</h2>
                                <p v-if="position.description" class="mt-2 max-w-[720px] text-sm leading-6 text-muted">{{ position.description }}</p>
                            </div>
                            <div class="text-sm leading-5 text-muted">
                                {{ (position.total_votes ?? 0).toLocaleString() }} vote{{ (position.total_votes ?? 0) === 1 ? '' : 's' }}
                            </div>
                        </div>

                        <div v-if="!position.hasVotes" class="mt-6 rounded-2xl border border-notice/20 bg-notice-soft px-4 py-4 text-sm leading-6 text-notice" role="status">
                            No votes yet for this position.
                        </div>

                        <div class="mt-6 space-y-4">
                            <div v-for="candidate in position.candidates" :key="candidate.id"
                                class="rounded-2xl border border-line p-4 sm:p-5">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex items-center gap-4">
                                        <Avatar :name="candidate.name" :photo="candidate.photo" size="md" />
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-base font-semibold leading-6 text-ink">{{ candidate.name }}</p>
                                                <StatusBadge v-if="candidate.leading" variant="brand">Leading</StatusBadge>
                                                <StatusBadge v-if="candidate.tied" variant="neutral">Tied</StatusBadge>
                                            </div>
                                            <p class="mt-1 text-sm leading-5 text-muted">{{ (candidate.vote_count ?? 0).toLocaleString() }} vote{{ (candidate.vote_count ?? 0) === 1 ? '' : 's' }}</p>
                                        </div>
                                    </div>

                                    <div class="text-sm font-medium leading-5 text-ink sm:text-right">
                                        {{ percentage(candidate, position.total_votes).toFixed(percentage(candidate, position.total_votes) % 1 === 0 ? 0 : 1) }}%
                                    </div>
                                </div>

                                <div class="mt-4 h-2 overflow-hidden rounded-full bg-subtle">
                                    <div class="h-full rounded-full bg-brand transition-all" :style="{ width: `${percentage(candidate, position.total_votes)}%` }"></div>
                                </div>
                            </div>
                        </div>
                    </article>
                </section>
            </template>

            <div v-else class="mx-auto max-w-[760px] rounded-4xl border border-line bg-surface p-8 shadow-sm sm:p-12">
                <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand">Election results</p>
                <h1 class="mt-3 text-4xl font-semibold leading-tight text-ink">No election results yet</h1>
                <p class="mt-4 text-base leading-7 text-muted">
                    There is no election data to display right now. Check back when an election has been scheduled or completed.
                </p>
                <div v-if="canLogin && !$page.props.auth?.user" class="mt-8">
                    <AppButton :href="route('login')" variant="secondary">Sign in</AppButton>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>