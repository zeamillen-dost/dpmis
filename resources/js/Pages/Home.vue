<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
  <GuestLayout>
    <Head title="Home" />

    <!-- Notification Section -->
    <div class="container mx-auto p-6">
      <div class="bg-blue-100 border-l-4 border-yellow-500 text-blue-700 p-4 text-center" role="alert">
        <p class="text-lg font-semibold">Note to users: You are using the beta version of the DPMIS. Suggestions to improve the system are very much welcome.</p>
        <p class="text-sm">Kindly send your suggestions to <a href="mailto:pmis@dost.gov.ph" class="text-blue-500 underline">pmis@dost.gov.ph</a></p>
        
        <p class="mt-4 text-red-600 font-bold">Email inquiries and concerns will be answered during office hours from Monday to Friday at 8:00 AM to 5:00 PM.</p>
        <p class="text-red-600 font-bold">Proposals will only be accepted until 5:00 PM on the last day of submission.</p>
      </div>

      <!-- Welcome Section -->
      <h1 class="text-4xl font-bold text-center my-8">Welcome to DOST Project Management Information System (DPMIS)</h1>

      <p class="text-lg text-center mb-4">The DPMIS is a web-based information system that contains information on DOST program/project proposals, funded programs/projects, and researchers. It facilitates data collection, storage, analysis, and reporting to track and monitor the performance of all programs and projects funded and implemented by the DOST.</p>

      <p class="text-lg text-center mb-4">Applicants interested in applying for research grants from the DOST and its attached funding agencies/Councils may submit proposals through the DPMIS.</p>

      <p class="text-lg text-center mb-8">You need to register and create an account first before you can submit your proposal.</p>

      <!-- Register Button -->
      <div class="text-center">
        <Link href="/register" class="bg-blue-500 text-white px-6 py-3 text-lg rounded-lg shadow-lg hover:bg-blue-600">Register Now!</Link>
      </div>
    </div>
  </GuestLayout>
</template>
