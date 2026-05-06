<script setup>
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Contact Us" />

    <div class="min-h-screen bg-slate-50 text-slate-900">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="mb-8 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200">
                <div class="bg-gradient-to-r from-blue-700 to-sky-700 px-6 py-8 text-white sm:px-8">
                    <p class="text-sm font-bold uppercase tracking-[0.22em] text-blue-100">
                        DPMIS Helpdesk
                    </p>

                    <h1 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">
                        Contact Us
                    </h1>

                    <p class="mt-3 max-w-3xl text-sm leading-7 text-blue-100 sm:text-base">
                        For inquiries, assistance, or concerns regarding DPMIS, you may contact us through our official helpdesk email.
                    </p>
                </div>
            </div>

            <!-- Main Contact Card -->
            <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200">
                <div class="grid gap-0 lg:grid-cols-[1.1fr_0.9fr]">
                    <!-- Contact Details -->
                    <div class="p-6 sm:p-8 lg:p-10">
                        <div class="mb-8">
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-blue-700">
                                Contact Information
                            </p>

                            <h2 class="mt-3 text-2xl font-black text-slate-950">
                                How can we help you?
                            </h2>

                            <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600">
                                Please send your questions or concerns to the DPMIS Helpdesk. Our team will assist you regarding account access, proposal submission, system concerns, and other DPMIS-related inquiries.
                            </p>
                        </div>

                        <!-- Email Card -->
                        <div class="rounded-2xl border border-blue-100 bg-blue-50 px-5 py-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-4">
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white text-blue-700 shadow-sm">
                                        <img
                                            src="/media/contacts/images/emailButton.png"
                                            alt="Email Icon"
                                            class="h-6 w-6"
                                        />
                                    </div>

                                    <div>
                                        <p class="text-sm font-bold text-slate-900">
                                            Email Address
                                        </p>

                                        <a
                                            href="mailto:pmis@dost.gov.ph"
                                            class="mt-1 block text-lg font-black text-blue-700 hover:text-blue-900 hover:underline"
                                        >
                                            pmis@dost.gov.ph
                                        </a>
                                    </div>
                                </div>

                                <a
                                    href="mailto:pmis@dost.gov.ph"
                                    class="inline-flex w-fit items-center justify-center rounded-xl bg-blue-700 px-5 py-3 text-sm font-black text-white shadow-sm transition hover:bg-blue-800"
                                >
                                    Send Email
                                </a>
                            </div>
                        </div>

                        <!-- vCard -->
                        <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4">
                            <p class="text-sm leading-6 text-slate-600">
                                You may also download our contact information as a
                                <a
                                    href="/index.php/contact-us?format=vcf"
                                    class="font-bold text-blue-700 underline underline-offset-2 hover:text-blue-900"
                                >
                                    vCard
                                </a>.
                            </p>
                        </div>

                        <!-- Note -->
                        <div class="mt-8 border-t border-slate-100 pt-6">
                            <p class="text-sm leading-7 text-slate-500">
                                When sending an inquiry, kindly include your full name, registered email address, and a short description of your concern so we can assist you faster.
                            </p>
                        </div>
                    </div>

                    <!-- Image / Banner -->
                    <div class="border-t border-slate-100 bg-slate-50 p-6 sm:p-8 lg:border-l lg:border-t-0 lg:p-10">
                        <div class="flex h-full items-center justify-center">
                            <div class="w-full overflow-hidden rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                                <img
                                    src="https://dpmis.dost.gov.ph/images/banner.png"
                                    alt="DPMIS Contact Banner"
                                    class="h-auto w-full rounded-2xl object-cover"
                                />

                                <div class="px-2 py-5 text-center">
                                    <p class="text-sm font-black text-slate-900">
                                        DOST Project Management Information System
                                    </p>

                                    <p class="mt-1 text-xs leading-5 text-slate-500">
                                        Official helpdesk support for DPMIS-related concerns.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Reminder -->
            <div class="mt-8 rounded-3xl bg-blue-950 px-6 py-6 text-white shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-black uppercase tracking-[0.2em] text-blue-200">
                            Need assistance?
                        </p>

                        <p class="mt-2 text-sm leading-6 text-blue-50">
                            Contact the DPMIS Helpdesk for questions, clarifications, and technical concerns.
                        </p>
                    </div>

                    <a
                        href="mailto:pmis@dost.gov.ph"
                        class="inline-flex w-fit items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-black text-blue-900 transition hover:bg-blue-50"
                    >
                        pmis@dost.gov.ph
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>