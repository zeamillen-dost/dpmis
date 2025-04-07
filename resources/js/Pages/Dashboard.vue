<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3'
import { usePage } from '@inertiajs/vue3';

const { auth } = usePage().props;;
</script>

<template>
    <Head title="Dashboard" />
            <h2
                class="text-xl font-semibold leading-tight text-gray-800"
            >
                Dashboard
                {{ auth  }}
            </h2>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden bg-white shadow-sm sm:rounded-lg"
                >
                    <div class="p-6 text-gray-900">
                        You're logged in!
                    </div>
                </div>
            </div>
        </div>
</template>
