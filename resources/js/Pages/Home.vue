<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
</script>

<template>
    <Head title="Home" />

    <div class="min-h-screen bg-white text-slate-900">
        <!-- Top Advisory -->
        <div class="bg-blue-950 text-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-3 text-sm sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
                <p class="font-semibold">
                    Advisory: Compressed Four-Day Workweek starts March 9, 2026.
                </p>

                <p class="text-blue-100">
                    Email inquiries: <strong>7:00 AM – 7:00 PM</strong>, Monday to Thursday only.
                    <span class="hidden sm:inline"> Proposals accepted until <strong>5:00 PM</strong> on deadline day.</span>
                </p>
            </div>
        </div>

        <!-- Header -->
        <header class="border-b border-slate-100 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                <Link href="/" class="inline-flex items-center gap-3">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white shadow-sm ring-1 ring-blue-100">
                        <ApplicationLogo class="h-9 w-9 fill-current text-blue-700" />
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.25em] text-blue-700">
                            DPMIS
                        </p>
                        <p class="text-sm font-semibold text-slate-700">
                            Proposal Management System
                        </p>
                    </div>
                </Link>
            </div>
        </header>

        <!-- Hero -->
        <main class="relative overflow-hidden">
            <!-- Soft background -->
            <div class="absolute inset-0 bg-gradient-to-br from-blue-50 via-white to-slate-50"></div>
            <div class="absolute right-0 top-20 h-96 w-96 rounded-full bg-blue-200/40 blur-3xl"></div>
            <div class="absolute bottom-0 left-0 h-96 w-96 rounded-full bg-sky-200/30 blur-3xl"></div>

            <section class="relative mx-auto grid min-h-[calc(100vh-118px)] max-w-7xl items-center gap-12 px-4 py-12 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:px-8">
                <!-- Left Content -->
                <div class="-translate-y-6 lg:-translate-y-12">
                    <p class="mb-5 inline-flex rounded-full bg-white px-4 py-2 text-sm font-bold text-blue-700 shadow-sm ring-1 ring-blue-100">
                        Online Proposal Submission and Monitoring Portal
                    </p>

                    <h1 class="max-w-4xl text-5xl font-black leading-tight tracking-tight text-slate-950 sm:text-6xl">
                        Welcome to DPMIS
                    </h1>

                    <p class="mt-6 max-w-2xl text-xl font-semibold leading-8 text-slate-700">
                        Submit and monitor DOST program/project proposals through one secure online system.
                    </p>

                    <p class="mt-5 max-w-2xl text-justify text-base leading-8 text-slate-600">
                        The DPMIS is a web-based information system that contains information on DOST program/project proposals,
                        funded programs/projects, and researchers. It facilitates data collection, storage, analysis, and reporting
                        to track and monitor the performance of DOST-funded programs and projects.
                    </p>

                    <p class="mt-4 max-w-2xl text-justify text-base leading-8 text-slate-600">
                        Applicants interested in applying for research grants from the DOST and its attached funding agencies/Councils
                        may submit proposals through the DPMIS.
                    </p>

                    <p class="mt-6 text-center text-sm font-medium text-slate-500 lg:max-w-2xl">
                        You need to register and create an account first before you can submit your proposal.
                    </p>

                    <div class="mt-5 flex justify-center lg:max-w-2xl">
                        <Link
                            href="/register"
                            class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-8 py-3.5 text-sm font-black text-white shadow-lg shadow-blue-700/20 transition hover:-translate-y-0.5 hover:bg-blue-800"
                        >
                            Register Now
                        </Link>
                    </div>
                </div>

                <!-- Right Visual / Notice -->
                <div class="relative -translate-y-4 lg:-translate-y-10">
                    <div class="relative overflow-hidden rounded-3xl bg-white shadow-2xl shadow-blue-900/10 ring-1 ring-slate-200">
                        <!-- Mock System Header -->
                        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                            <div>
                                <p class="text-sm font-black text-slate-900">
                                    Proposal Dashboard
                                </p>
                                <p class="mt-1 text-xs font-medium text-slate-400">
                                    Submission and monitoring overview
                                </p>
                            </div>

                           
                        </div>

                        <!-- Mock Preview -->
                        <div class="p-6">
                            <div class="rounded-2xl bg-gradient-to-br from-blue-700 to-sky-700 p-6 text-white">
                                <p class="text-sm font-semibold text-blue-100">
                                    Current Module
                                </p>
                                <p class="mt-2 text-2xl font-black">
                                    Proposal Management
                                </p>
                                <p class="mt-3 text-sm leading-6 text-blue-100">
                                    Create, submit, track, and monitor proposals in one platform.
                                </p>
                            </div>

                            <div class="mt-5 space-y-3">
                                <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-4">
                                    <div>
                                        <p class="text-sm font-bold text-slate-800">
                                            Proposal Submission
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            Online application and requirements
                                        </p>
                                    </div>

                                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-700">
                                        Open
                                    </span>
                                </div>

                                <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-4">
                                    <div>
                                        <p class="text-sm font-bold text-slate-800">
                                            Status Monitoring
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            Track updates and progress
                                        </p>
                                    </div>

                                    <span class="rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-700">
                                        Active
                                    </span>
                                </div>
                            </div>

                            <!-- Advisory inside preview -->
                            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
                                <p class="text-sm font-black text-amber-900">
                                    Important Notice
                                </p>

                                <p class="mt-2 text-justify text-sm leading-6 text-slate-700">
                                    In line with <strong>Memorandum Circular No. 114, s. 2026</strong>,
                                    DOST will implement a <strong>Compressed Four-Day Workweek starting March 9, 2026.</strong>
                                </p>

                                <div class="mt-3 rounded-xl bg-white px-4 py-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">
                                        Email Inquiries
                                    </p>

                                    <p class="mt-1 text-sm font-black text-blue-700">
                                        7:00 AM – 7:00 PM | Monday to Thursday only
                                    </p>
                                </div>

                                <p class="mt-3 text-sm font-bold text-red-600">
                                    Proposals accepted until 5:00 PM on the last day of submission.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</template>