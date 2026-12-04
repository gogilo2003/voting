<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppButton from '../../Components/Public/AppButton.vue';
import ArrowLeft from '../../Components/Icons/ArrowLeft.vue';
import PublicLayout from '../../Layouts/PublicLayout.vue';

defineProps({
    status: String,
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Forgot password" />

    <PublicLayout title="Forgot password" mark>
        <template #nav>
            <Link :href="route('login')"
                class="inline-flex items-center gap-2 text-sm font-medium leading-5 text-muted transition hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md">
                <ArrowLeft class="h-4 w-4" />
                Back to sign in
            </Link>
        </template>

        <div class="mx-auto w-full max-w-[1440px] px-6 py-8 sm:px-10 lg:px-[120px] lg:py-12">
            <div class="mx-auto max-w-[560px] rounded-4xl border border-line bg-surface p-6 shadow-sm sm:p-10">
                <p class="text-sm font-semibold uppercase tracking-[0.08em] text-brand">Account recovery</p>
                <h1 class="mt-3 text-3xl font-semibold leading-tight text-ink">Forgot your password?</h1>
                <p class="mt-3 text-sm leading-6 text-muted">
                    Enter the email address on your account and we’ll send a password reset link. Password reset is email-based; if your account does not have an email address, contact your club administrator.
                </p>

                <div v-if="status" class="mt-6 rounded-xl border border-brand/20 bg-brand-soft px-4 py-3 text-sm leading-6 text-brand" role="status">
                    {{ status }}
                </div>

                <form class="mt-8 space-y-6" @submit.prevent="submit">
                    <div>
                        <label for="email" class="block text-sm font-medium leading-5 text-ink">Email address</label>
                        <input id="email" v-model="form.email" type="email" required autofocus autocomplete="username"
                            class="mt-2 block w-full rounded-lg border-line bg-surface px-4 py-3 text-sm leading-5 text-ink shadow-sm placeholder:text-muted focus:border-brand focus:ring-brand" />
                        <p v-if="form.errors.email" class="mt-2 text-sm leading-5 text-critical" role="alert">{{ form.errors.email }}</p>
                    </div>

                    <AppButton type="submit" :disabled="form.processing" class="w-full">
                        {{ form.processing ? 'Sending link...' : 'Email password reset link' }}
                    </AppButton>
                </form>
            </div>
        </div>
    </PublicLayout>
</template>