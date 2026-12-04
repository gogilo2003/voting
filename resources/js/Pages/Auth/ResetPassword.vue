<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppButton from '../../Components/Public/AppButton.vue';
import ArrowLeft from '../../Components/Icons/ArrowLeft.vue';
import Eye from '../../Components/Icons/Eye.vue';
import EyeOff from '../../Components/Icons/EyeOff.vue';
import PublicLayout from '../../Layouts/PublicLayout.vue';

const props = defineProps({
    email: String,
    token: String,
});

const showPassword = ref(false);
const showConfirmation = ref(false);

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.update'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Reset password" />

    <PublicLayout title="Reset password" mark>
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
                <h1 class="mt-3 text-3xl font-semibold leading-tight text-ink">Choose a new password</h1>
                <p class="mt-3 text-sm leading-6 text-muted">
                    Set a new password for your account. After resetting, you’ll sign in with your new password.
                </p>

                <form class="mt-8 space-y-6" @submit.prevent="submit">
                    <div>
                        <label for="email" class="block text-sm font-medium leading-5 text-ink">Email address</label>
                        <input id="email" v-model="form.email" type="email" required autofocus autocomplete="username"
                            class="mt-2 block w-full rounded-lg border-line bg-surface px-4 py-3 text-sm leading-5 text-ink shadow-sm placeholder:text-muted focus:border-brand focus:ring-brand" />
                        <p v-if="form.errors.email" class="mt-2 text-sm leading-5 text-critical" role="alert">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium leading-5 text-ink">New password</label>
                        <div class="relative mt-2">
                            <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" required autocomplete="new-password"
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

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium leading-5 text-ink">Confirm password</label>
                        <div class="relative mt-2">
                            <input id="password_confirmation" v-model="form.password_confirmation" :type="showConfirmation ? 'text' : 'password'" required autocomplete="new-password"
                                class="block w-full rounded-lg border-line bg-surface px-4 py-3 pr-12 text-sm leading-5 text-ink shadow-sm placeholder:text-muted focus:border-brand focus:ring-brand" />
                            <button type="button"
                                class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-muted transition hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-r-lg"
                                :aria-label="showConfirmation ? 'Hide password confirmation' : 'Show password confirmation'"
                                @click="showConfirmation = !showConfirmation">
                                <EyeOff v-if="showConfirmation" class="h-5 w-5" />
                                <Eye v-else class="h-5 w-5" />
                            </button>
                        </div>
                        <p v-if="form.errors.password_confirmation" class="mt-2 text-sm leading-5 text-critical" role="alert">{{ form.errors.password_confirmation }}</p>
                    </div>

                    <AppButton type="submit" :disabled="form.processing" class="w-full">
                        {{ form.processing ? 'Resetting password...' : 'Reset password' }}
                    </AppButton>
                </form>
            </div>
        </div>
    </PublicLayout>
</template>