<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppButton from '../../Components/Public/AppButton.vue';
import ArrowLeft from '../../Components/Icons/ArrowLeft.vue';
import Eye from '../../Components/Icons/Eye.vue';
import EyeOff from '../../Components/Icons/EyeOff.vue';
import PublicLayout from '../../Layouts/PublicLayout.vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const showPassword = ref(false);

const form = useForm({
    identifier: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in" />

    <PublicLayout title="Sign in" mark>
        <template #nav>
            <Link :href="route('welcome')"
                class="inline-flex items-center gap-2 text-sm font-medium leading-5 text-muted transition hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md">
                <ArrowLeft class="h-4 w-4" />
                Back to results
            </Link>
        </template>

        <div class="mx-auto w-full max-w-[1440px] px-6 py-8 sm:px-10 lg:px-[120px] lg:py-12">
            <div class="grid overflow-hidden rounded-4xl border border-line bg-surface shadow-sm lg:grid-cols-[minmax(0,1fr)_432px]">
                <section class="bg-navy px-6 py-10 text-white sm:px-10 lg:px-12 lg:py-14">
                    <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand-soft/80">Secure voting</p>
                    <h1 class="mt-4 max-w-[560px] text-4xl font-semibold leading-[1.1] sm:text-5xl">
                        Sign in to cast your ballot
                    </h1>
                    <p class="mt-5 max-w-[560px] text-base leading-7 text-white/80">
                        Use the email address or phone number on your member account. Your selections stay private and are recorded only when you confirm your ballot.
                    </p>

                    <ol class="mt-10 space-y-5">
                        <li class="flex gap-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-semibold text-white">1</span>
                            <div>
                                <p class="text-sm font-semibold leading-5">Sign in</p>
                                <p class="mt-1 text-sm leading-6 text-white/75">Use your registered email or phone number.</p>
                            </div>
                        </li>
                        <li class="flex gap-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-semibold text-white">2</span>
                            <div>
                                <p class="text-sm font-semibold leading-5">Choose candidates</p>
                                <p class="mt-1 text-sm leading-6 text-white/75">Make one selection for each position in the election.</p>
                            </div>
                        </li>
                        <li class="flex gap-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-semibold text-white">3</span>
                            <div>
                                <p class="text-sm font-semibold leading-5">Review and confirm</p>
                                <p class="mt-1 text-sm leading-6 text-white/75">Check your choices before submitting your final ballot.</p>
                            </div>
                        </li>
                    </ol>

                    <p class="mt-12 text-sm leading-6 text-white/70">
                        Need access? Contact your club administrator.
                    </p>
                </section>

                <section class="px-6 py-10 sm:px-10 lg:px-12 lg:py-14">
                    <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand">Member sign in</p>
                    <h2 class="mt-3 text-3xl font-semibold leading-tight text-ink">Welcome back</h2>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        Enter your account details to continue to the ballot.
                    </p>

                    <div v-if="status" class="mt-6 rounded-xl border border-brand/20 bg-brand-soft px-4 py-3 text-sm leading-6 text-brand" role="status">
                        {{ status }}
                    </div>

                    <div v-if="form.errors.identifier" class="mt-6 rounded-xl border border-critical/20 bg-critical-soft px-4 py-3 text-sm leading-6 text-critical" role="alert">
                        {{ form.errors.identifier }}
                    </div>

                    <form class="mt-8 space-y-6" @submit.prevent="submit">
                        <div>
                            <label for="identifier" class="block text-sm font-medium leading-5 text-ink">Email or phone number</label>
                            <input id="identifier" v-model="form.identifier" type="text" required autofocus autocomplete="username"
                                class="mt-2 block w-full rounded-lg border-line bg-surface px-4 py-3 text-sm leading-5 text-ink shadow-sm placeholder:text-muted focus:border-brand focus:ring-brand" />
                            <p class="mt-2 text-xs leading-5 text-muted">Example: you@example.com or +254700000000</p>
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium leading-5 text-ink">Password</label>
                            <div class="relative mt-2">
                                <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" required autocomplete="current-password"
                                    class="block w-full rounded-lg border-line bg-surface px-4 py-3 pr-12 text-sm leading-5 text-ink shadow-sm placeholder:text-muted focus:border-brand focus:ring-brand" />
                                <button type="button"
                                    class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-muted transition hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-r-lg"
                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                    @click="showPassword = !showPassword">
                                    <EyeOff v-if="showPassword" class="h-5 w-5" />
                                    <Eye v-else class="h-5 w-5" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="mt-2 text-sm leading-5 text-critical" role="alert">{{ form.errors.password }}</p>
                        </div>

                        <div class="flex items-center justify-between gap-4">
                            <label class="flex items-center gap-2 text-sm leading-5 text-muted">
                                <input v-model="form.remember" type="checkbox" name="remember"
                                    class="rounded border-line text-brand focus:ring-brand" />
                                Remember me
                            </label>

                            <Link v-if="canResetPassword" :href="route('password.request')"
                                class="text-sm font-medium leading-5 text-brand transition hover:text-brand-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md">
                                Forgot password?
                            </Link>
                        </div>

                        <AppButton type="submit" :disabled="form.processing" class="w-full">
                            {{ form.processing ? 'Signing in...' : 'Sign in' }}
                        </AppButton>

                        <p class="text-center text-xs leading-5 text-muted">
                            Your vote is private. Only your submission status is recorded.
                        </p>
                    </form>
                </section>
            </div>
        </div>
    </PublicLayout>
</template>