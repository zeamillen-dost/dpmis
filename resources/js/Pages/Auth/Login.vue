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

    <div v-if="status" class="mb-4 text-sm font-medium text-green-600">
        {{ status }}
    </div>

    <div class="flex flex-col items-center bg-gray-100 p-10 mt-10 sm:justify-center">
        <div>
            <Link href="/">
                <ApplicationLogo class="h-20 w-20 fill-current text-gray-500" />
            </Link>
        </div>

        <div class="mt-4">
            <span class="text-5xl font-bold">Log in</span>
        </div>

        <div class="m-10 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg">
            <!-- Info Banner -->
            <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 px-4 py-4 text-sm text-blue-900">
                <p class="text-base font-semibold">Account Notice</p>

                <ol class="mt-3 list-decimal space-y-2 pl-5 leading-relaxed">
                    <li>Use your <span class="font-semibold">DPMIS V1</span> account to log in.</li>

                    <li v-if="canResetPassword">
                        Forgot your credentials?
                        <Link
                            :href="route('password.request')"
                            class="font-semibold underline hover:text-blue-700"
                        >
                            Reset your password here
                        </Link>.
                    </li>

                    <li>
                        No account yet?
                        <Link
                            href="/register"
                            class="font-semibold underline hover:text-blue-700"
                        >
                            Register here
                        </Link>.
                    </li>
                </ol>
            </div>

            <form @submit.prevent="submit">
                <div>
                    <InputLabel for="username" value="User Name" />
                    <TextInput
                        id="username"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="username"
                        required
                        autofocus
                        autocomplete="username"
                    />
                    <InputError class="mt-2" :message="errors.username" />
                </div>

                <div class="mt-4">
                    <InputLabel for="password" value="Password" />
                    <TextInput
                        id="password"
                        type="password"
                        class="mt-1 block w-full"
                        v-model="password"
                        required
                        autocomplete="current-password"
                    />
                    <InputError class="mt-2" :message="errors.password" />
                </div>

                <div class="mt-4 block">
                    <label class="flex items-center">
                        <Checkbox name="remember" v-model:checked="remember" />
                        <span class="ms-2 text-sm text-gray-600">Remember me</span>
                    </label>
                </div>

                <div class="mt-4 flex items-center justify-end">
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Forgot your password?
                    </Link>

                    <PrimaryButton
                        class="ms-4"
                        :class="{ 'opacity-25': processing }"
                        :disabled="processing"
                    >
                        Log in
                    </PrimaryButton>
                </div>
            </form>
        </div>

        <VerifyEmail v-if="!emailVerified" :email="email ?? ''" :status="status" />
        <Blocked v-if="blocked" :email="email ?? ''" />
    </div>
</template>