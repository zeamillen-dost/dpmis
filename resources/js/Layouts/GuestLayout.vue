<script setup>
import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
const sidebarOpen = ref(true);
const user = usePage().props.auth?.user;
</script>


<template>
    <div>
        <div class="min-h-screen bg-gray-100 flex flex-col">
            <nav class="border-b border-gray-100 bg-[#0067a2]">
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-2 sm:px-2 lg:px-4">
                    <div class="flex h-18 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <ApplicationLogo
                                        class="block h-15 w-auto fill-current text-gray-800"
                                    />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                             
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('home')"
                                    :class="route().current('home') ? 'text-gray-800 bg-white' : 'text-white text-lg hover:text-blue-800'"
                                >
                                    HOME
                                </NavLink>
                            </div>

                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('track')"
                                    :class="route().current('track') ? 'text-gray-800 bg-white' : 'text-white text-lg hover:text-blue-800'"
                                >
                                    TRACK
                                </NavLink>
                            </div>

                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('execom-gendas.show.public')"
                                    :class="route().current('execom-gendas.show.public') ? 'text-gray-800 bg-white' : 'text-white text-lg hover:text-blue-800'"
                                >
                                    EXECOM
                                </NavLink>
                            </div>

                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('faqs')"
                                    :class="route().current('faqs') ? 'text-gray-800 bg-white' : 'text-white text-lg hover:text-blue-800'"
                                >
                                    FAQs
                                </NavLink>
                            </div>

                            <div class="hidden sm:ms-6 sm:flex sm:items-center">
                                
                            <!-- Transparency Dropdown -->
                                <div class="relative ms-3">
                                    <Dropdown align="left" width="48">
                                        <template #trigger>
                                            <span class="inline-flex rounded-md">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 text-lg font-medium leading-4 text-white transition duration-150 ease-in-out hover:text-blue-700 focus:outline-none"
                                                >
                                                Transparency

                                                    <svg
                                                        class="-me-0.5 ms-2 h-4 w-4"
                                                        xmlns="http://www.w3.org/2000/svg"
                                                        viewBox="0 0 20 20"
                                                        fill="currentColor"
                                                    >
                                                        <path
                                                            fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd"
                                                        />
                                                    </svg>
                                                </button>
                                            </span>
                                        </template>

                                        <template #content>
                                            <DropdownLink :href="route('about-us')">About Us</DropdownLink>
                                            <DropdownLink :href="route('announcements')">Announcements</DropdownLink>
                                            <DropdownLink :href="route('call-for-proposal')">Call for Proposals</DropdownLink>
                                            <DropdownLink :href="route('downloads')">Downloads</DropdownLink>
                                        </template>
                                    </Dropdown>
                                </div>
                            </div>

                            
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('contact-us')"
                                    :class="route().current('contact-us') ? 'text-gray-800 bg-white' : 'text-white text-lg hover:text-blue-800'"
                                >
                                    CONTACT US
                                </NavLink>
                            </div>

                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <!-- Settings Dropdown -->
                            <div class="flex">

                                <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                                >
                                    <NavLink
                                        :href="route('login')"
                                        :class="route().current('login') ? 'text-gray-800 bg-white' : 'text-white text-lg hover:text-blue-800'"
                                    >
                                        LOG IN
                                    </NavLink>
                                </div>

                                <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                                >
                                    <NavLink
                                        :href="route('register')"
                                        :class="route().current('register') ? 'text-gray-800 bg-white' : 'text-white text-lg hover:text-blue-800'"
                                    >
                                        REGISTER
                                    </NavLink>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header
                class="bg-white shadow"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-grow">
                <slot />
            </main>

            <!-- Footer -->
            <footer class="bg-gray-800 text-white py-6">
                <div class="container mx-auto text-center">
                    <p>&copy; 2025 DOST. All Rights Reserved.</p>
                </div>
            </footer>
        </div>
    </div>
</template>
