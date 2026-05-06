<script setup>
import { ref } from 'vue';
import axios from 'axios';
import { Head, Link } from '@inertiajs/vue3';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import VerifyEmail from '@/Pages/Auth/VerifyEmail.vue';
import Blocked from '@/Pages/Auth/Blocked.vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
    emailVerified: {
        type: Boolean,
        default: true,
    },
    email: String,
    blocked: {
        type: Boolean,
        default: false,
    },
});

const username = ref('');
const password = ref('');
const remember = ref(false);
const errors = ref({});
const processing = ref(false);

const submit = async () => {
    processing.value = true;
    errors.value = {};

    try {
        // ✅ Always get a new CSRF cookie
        await axios.get('/sanctum/csrf-cookie');
        await axios.post('/login', {
            username: username.value,
            password: password.value,
            remember: remember.value
        });

        window.location.href = '/dashboard';
    } catch (error) {
        console.error('Login error:', error.response?.data || error);

        if (error.response?.status === 419) {
            // Force reload and new CSRF token
            document.cookie.split(';').forEach(c => {
                const eqPos = c.indexOf('=');
                const name = eqPos > -1 ? c.substr(0, eqPos).trim() : c.trim();
                if (name.startsWith('laravel_session') || name.startsWith('XSRF-TOKEN')) {
                    document.cookie = `${name}=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/`;
                }
            });

            await axios.get('/sanctum/csrf-cookie');
        }
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <Head title="Log in" />

    <div class="min-h-screen bg-gradient-to-br from-slate-100 via-blue-50 to-slate-100 px-4 py-8">
        <div class="mx-auto flex min-h-[calc(100vh-64px)] max-w-5xl items-center justify-center">
            <div class="w-full overflow-hidden rounded-[2rem] bg-white shadow-xl ring-1 ring-slate-200 lg:grid lg:grid-cols-[0.9fr_1.1fr]">
                <!-- LEFT SIDE -->
                <div class="hidden bg-gradient-to-br from-blue-700 to-slate-900 p-10 text-white lg:flex lg:flex-col lg:justify-between">
                    <div>
                        <Link href="/" class="inline-flex items-center gap-3">
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white shadow-sm">
                                <ApplicationLogo class="h-9 w-9 fill-current text-blue-700" />
                            </div>

                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.25em] text-blue-100">
                                    DPMIS
                                </p>
                                <p class="text-sm font-semibold text-white/90">
                                    Proposal Management System
                                </p>
                            </div>
                        </Link>

                        <div class="mt-16">
                            <p class="mb-4 inline-flex rounded-full bg-white/10 px-4 py-2 text-xs font-bold uppercase tracking-wide text-blue-100 ring-1 ring-white/15">
                                Secure Access
                            </p>

                            <h1 class="max-w-sm text-4xl font-black leading-tight tracking-tight">
                                Welcome back to DPMIS.
                            </h1>

                            <p class="mt-5 max-w-sm text-sm leading-7 text-blue-100">
                                Sign in to access your dashboard, manage submissions, and monitor proposal updates.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-3xl bg-white/10 p-5 ring-1 ring-white/15 backdrop-blur">
                        <div class="flex gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white/15">
                                <svg
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.3"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>

                            <div>
                                <p class="text-sm font-bold">
                                    Existing users
                                </p>
                                <p class="mt-1 text-xs leading-5 text-blue-100">
                                    Use your DPMIS V1 credentials to continue.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT SIDE -->
                <div class="p-6 sm:p-8 lg:p-10">
                    <div class="mx-auto max-w-md">
                        <!-- Mobile Header -->
                        <div class="mb-7 flex flex-col items-center text-center lg:hidden">
                            <Link
                                href="/"
                                class="flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 shadow-sm ring-1 ring-blue-100"
                            >
                                <ApplicationLogo class="h-10 w-10 fill-current text-blue-700" />
                            </Link>

                            <p class="mt-3 text-xs font-bold uppercase tracking-[0.25em] text-blue-600">
                                DPMIS
                            </p>
                        </div>

                        <div class="mb-7">
                            <h2 class="text-3xl font-black tracking-tight text-slate-900">
                                Log in
                            </h2>

                            <p class="mt-2 text-sm leading-6 text-slate-500">
                                Enter your username and password to continue.
                            </p>
                        </div>

                        <div
                            v-if="status"
                            class="mb-5 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700"
                        >
                            {{ status }}
                        </div>

                        <!-- Account Notice -->
                        <div class="mb-6 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4 text-sm text-blue-900">
                            <p class="text-base font-semibold">
                                Account Notice
                            </p>

                            <ol class="mt-3 list-decimal space-y-2 pl-5 leading-relaxed">
                                <li>
                                    Use your <span class="font-semibold">DPMIS V1</span> account to log in.
                                </li>

                                <li v-if="canResetPassword">
                                    Forgot your credentials?
                                    <Link
                                        :href="route('password.request')"
                                        class="font-semibold underline underline-offset-2 hover:text-blue-700"
                                    >
                                        Reset your password here
                                    </Link>.
                                </li>

                                <li>
                                    No account yet?
                                    <Link
                                        href="/register"
                                        class="font-semibold underline underline-offset-2 hover:text-blue-700"
                                    >
                                        Register here
                                    </Link>.
                                </li>
                            </ol>
                        </div>

                        <form @submit.prevent="submit" class="space-y-5">
                            <!-- Username -->
                            <div>
                                <InputLabel
                                    for="username"
                                    value="User Name"
                                    class="text-sm font-bold text-slate-700"
                                />

                                <div class="relative mt-2">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                        <svg
                                            class="h-5 w-5"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 1115 0"
                                            />
                                        </svg>
                                    </div>

                                    <TextInput
                                        id="username"
                                        type="text"
                                        class="block w-full rounded-2xl border-slate-300 bg-slate-50 py-3.5 pl-12 pr-4 text-sm font-semibold text-slate-800 shadow-sm transition focus:border-blue-500 focus:bg-white focus:ring-blue-500"
                                        v-model="username"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="Enter your username"
                                    />
                                </div>

                                <InputError class="mt-2" :message="errors.username" />
                            </div>

                            <!-- Password -->
                            <div>
                                <InputLabel
                                    for="password"
                                    value="Password"
                                    class="text-sm font-bold text-slate-700"
                                />

                                <div class="relative mt-2">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                        <svg
                                            class="h-5 w-5"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M16.5 10.5V7.5a4.5 4.5 0 00-9 0v3m-.75 0h10.5A1.75 1.75 0 0119 12.25v6A1.75 1.75 0 0117.25 20H6.75A1.75 1.75 0 015 18.25v-6a1.75 1.75 0 011.75-1.75z"
                                            />
                                        </svg>
                                    </div>

                                    <TextInput
                                        id="password"
                                        type="password"
                                        class="block w-full rounded-2xl border-slate-300 bg-slate-50 py-3.5 pl-12 pr-4 text-sm font-semibold text-slate-800 shadow-sm transition focus:border-blue-500 focus:bg-white focus:ring-blue-500"
                                        v-model="password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Enter your password"
                                    />
                                </div>

                                <InputError class="mt-2" :message="errors.password" />
                            </div>

                            <!-- Remember / Forgot -->
                            <div class="flex items-center justify-between gap-4">
                                <label class="flex items-center">
                                    <Checkbox name="remember" v-model:checked="remember" />

                                    <span class="ms-2 text-sm font-medium text-slate-600">
                                        Remember me
                                    </span>
                                </label>

                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-sm font-bold text-blue-600 hover:text-blue-800"
                                >
                                    Forgot password?
                                </Link>
                            </div>

                            <!-- Login Button -->
                            <PrimaryButton
                                class="flex w-full justify-center rounded-2xl bg-blue-700 px-5 py-3.5 text-sm font-black uppercase tracking-wide text-white shadow-lg shadow-blue-700/20 transition hover:bg-blue-800 focus:bg-blue-800 active:bg-blue-900"
                                :class="{ 'opacity-60': processing }"
                                :disabled="processing"
                            >
                                <span v-if="processing" class="inline-flex items-center">
                                    <svg
                                        class="mr-2 h-4 w-4 animate-spin"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle
                                            class="opacity-25"
                                            cx="12"
                                            cy="12"
                                            r="10"
                                            stroke="currentColor"
                                            stroke-width="4"
                                        />
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                        />
                                    </svg>
                                    Logging in...
                                </span>

                                <span v-else>
                                    Log in
                                </span>
                            </PrimaryButton>
                        </form>

                        <div class="mt-6 space-y-4">
                            <VerifyEmail v-if="!emailVerified" :email="email ?? ''" :status="status" />
                            <Blocked v-if="blocked" :email="email ?? ''" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>