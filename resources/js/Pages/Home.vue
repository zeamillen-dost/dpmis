<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Home" />

<!-- Notification Section -->
<div class="container mx-auto p-6">
  <div class="bg-blue-100 border-l-4 border-yellow-500 text-gray-700 p-6 text-center rounded">

    <!-- Memorandum Notice -->
    <p class="text-sm text-gray-600">
      In line with <strong>Memorandum Circular No. 114, s. 2026</strong> issued by the Office of the President,
      the Department of Science and Technology will implement a
      <strong>Compressed Four-Day Workweek starting March 9, 2026.</strong>
    </p>

    <!-- Email Schedule Highlight -->
    <div class="bg-yellow-100 mt-4 p-4 rounded-md inline-block">
      <p class="font-semibold text-gray-800">
        📧 Email inquiries and concerns will be accommodated during office hours:
      </p>

      <p class="text-lg font-bold text-red-600">
        7:00 AM – 7:00 PM | Monday to Thursday ONLY
      </p>
    </div>

    <!-- Proposal Deadline -->
    <p class="mt-4 font-semibold text-red-600">
      Proposals will only be accepted until 5:00 PM on the last day of submission.
    </p>

  </div>

  <!-- Welcome Section -->
  <h1 class="text-4xl font-bold text-center my-8">
    Welcome to DOST Project Management Information System (DPMIS)
  </h1>

  <p class="text-lg text-center mb-4">
    The DPMIS is a web-based information system that contains information on DOST program/project proposals,
    funded programs/projects, and researchers. It facilitates data collection, storage, analysis, and reporting
    to track and monitor the performance of all programs and projects funded and implemented by the DOST.
  </p>

  <p class="text-lg text-center mb-4">
    Applicants interested in applying for research grants from the DOST and its attached funding agencies/Councils
    may submit proposals through the DPMIS.
  </p>

  <p class="text-lg text-center mb-8">
    You need to register and create an account first before you can submit your proposal.
  </p>

  <!-- Register Button -->
  <div class="text-center">
    <Link href="/register"
      class="bg-blue-500 text-white px-6 py-3 text-lg rounded-lg shadow-lg hover:bg-blue-600">
      Register Now!
    </Link>
  </div>
</div>
</template>
