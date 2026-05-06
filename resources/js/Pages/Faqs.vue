<script setup>
import { Head } from '@inertiajs/vue3';

const faqSections = [
    {
        title: 'Account & Login',
        description: 'Registration, verification, username, and password concerns.',
        faqs: [
            {
                question: 'How to register?',
                answer: 'Please click on the <strong>Register menu</strong> located at the topmost of the page and fill out the registration form.',
            },
            {
                question: "Can't register?",
                answer: 'Please send us a screenshot of the error encountered as well as the registration form containing all the necessary details for us to resolve the issue.',
            },
            {
                question: "Can't Login after registration?",
                answer: 'You need to verify your account by clicking the link sent to your registered email. Once you click the link, an administrator will be notified to activate your account. A notification will be sent to your registered email once an administrator activates your account.',
            },
            {
                question: 'Forgot my password/username?',
                answer: 'You may reset your password or request your username by clicking on the <strong>"Forgot your password?"</strong> or <strong>"Forgot your username?"</strong> respectively on the <strong>Login form</strong>.',
            },
        ],
    },
    {
        title: 'Proposal Submission',
        description: 'Guides, templates, agencies, and concept proposal submission.',
        faqs: [
            {
                question: 'If you need a guide or template for submitting your proposal, please visit the DOST Forms.',
                answer: 'DOST Forms are available as guides for submitting your proposal: <a href="https://dpmisv2.dost.gov.ph/downloads" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-700 underline underline-offset-2 hover:text-blue-900">DOST Forms</a>.',
            },
            {
                question: "Can't find the Implementing Agency from the list in the registration form?",
                answer: "During registration, please type and select <strong>'Other Agency'</strong> and specify the complete name of the agency, for example: <strong>Mother Agency/University - College - Department - Section/Unit</strong>.",
            },
            {
                question: 'How to submit Concept Proposal?',
                answer: 'To learn how to submit a Concept Proposal, just click <a href="https://drive.google.com/file/d/1keQAx4-Twr6vwYZIea5I3RqAhK6gN_Ek/view?usp=sharing" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-700 underline underline-offset-2 hover:text-blue-900">here</a>.',
            },
        ],
    },
    {
        title: 'System Guides',
        description: 'Editor formatting, 6P indicators, and DPMIS V2 manual.',
        faqs: [
            {
                question: 'Copy-pasted text is a mess? How to fix it?',
                answer: 'You can fix this by selecting all the pasted text <strong>(Ctrl+A)</strong> and clicking on the <strong>Format</strong> menu at the top of the editor, then selecting <strong>Clear Formatting</strong>. Alternatively, you can paste the text into Notepad first, then copy it again to remove formatting.',
            },
            {
                question: "What is the New 6P's Indicators? How to use it?",
                answer: 'To watch the New 6P’s Indicators Demo, click <a href="https://drive.google.com/file/d/1VzJUurVfPAwSykNea0yyCHYMJxlOB0Vn/view?usp=drive_link" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-700 underline underline-offset-2 hover:text-blue-900">here</a>.',
            },
            {
                question: 'Is there any manual or guide available for DPMIS V2?',
                answer: 'For more information about the features of DPMIS V2, please click <a href="https://docs.google.com/document/d/1s1rKnBeIYCB4a6hguWwKO_wwUJFOk4TFFo8r3VrO1e0/edit?usp=sharing" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-700 underline underline-offset-2 hover:text-blue-900">here</a>.',
            },
        ],
    },
];
</script>

<template>
    <Head title="FAQs" />

    <div class="min-h-screen bg-slate-50 text-slate-900">
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="mb-8 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200">
                <div class="bg-gradient-to-r from-blue-700 to-sky-700 px-6 py-7 text-white sm:px-8">
                    <p class="text-sm font-bold uppercase tracking-[0.22em] text-blue-100">
                        Help Center
                    </p>

                    <h1 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">
                        Frequently Asked Questions
                    </h1>

                    <p class="mt-3 max-w-3xl text-sm leading-7 text-blue-100 sm:text-base">
                        Browse common questions below. Answers are shown right away so you can quickly find the information you need.
                    </p>
                </div>

                <div class="border-t border-blue-100 bg-blue-50 px-6 py-4 sm:px-8">
                    <p class="text-sm leading-6 text-blue-900">
                        Still need help? Email the DPMIS Helpdesk at
                        <a
                            href="mailto:pmis@dost.gov.ph"
                            class="font-black underline underline-offset-2 hover:text-blue-700"
                        >
                            pmis@dost.gov.ph
                        </a>.
                    </p>
                </div>
            </div>

            <!-- FAQ Sections -->
            <div class="space-y-6">
                <section
                    v-for="(section, sectionIndex) in faqSections"
                    :key="sectionIndex"
                    class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200"
                >
                    <!-- Section Header -->
                    <div class="border-b border-slate-100 bg-slate-50 px-6 py-5 sm:px-8">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h2 class="text-xl font-black text-slate-950">
                                    {{ section.title }}
                                </h2>

                                <p class="mt-1 text-sm leading-6 text-slate-500">
                                    {{ section.description }}
                                </p>
                            </div>

                            <span class="w-fit rounded-full bg-blue-100 px-3 py-1 text-xs font-black text-blue-700">
                                {{ section.faqs.length }} item{{ section.faqs.length > 1 ? 's' : '' }}
                            </span>
                        </div>
                    </div>

                    <!-- Q&A List -->
                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="(faq, faqIndex) in section.faqs"
                            :key="faqIndex"
                            class="px-6 py-5 sm:px-8"
                        >
                            <div class="flex gap-4">
                                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-black text-blue-700">
                                    Q
                                </div>

                                <div class="min-w-0 flex-1">
                                    <h3 class="text-base font-black leading-7 text-slate-900">
                                        {{ faq.question }}
                                    </h3>

                                    <div class="mt-3 flex gap-4">
                                        <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-black text-slate-500">
                                            A
                                        </div>

                                        <p
                                            class="text-sm leading-7 text-slate-600"
                                            v-html="faq.answer"
                                        ></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Bottom Helpdesk -->
            <div class="mt-8 rounded-3xl bg-blue-950 px-6 py-6 text-white shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-black uppercase tracking-[0.2em] text-blue-200">
                            Need more assistance?
                        </p>

                        <p class="mt-2 text-sm leading-6 text-blue-50">
                            For questions or clarifications, please email the DPMIS Helpdesk.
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