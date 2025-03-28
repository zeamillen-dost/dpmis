<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
  <GuestLayout>
    <Head title="DOST-GIA Program" />
    <div class="container mx-auto p-2">

      <h1 class="text-3xl font-bold mb-8 py-6">About Us</h1>

      <h3 class="text-2xl font-bold text-blue-600 my-6">DOST-GIA</h3>

      <div class="text-justify text-lg text-gray-700 leading-relaxed">
        <p>
          The Department of Science and Technology (DOST) through its Grants-In-Aid (GIA) Program aims to harness the country’s scientific and technological capabilities to spur and attain sustainable economic growth and development. Through the funding of relevant science and technology (S&T) undertakings, the GIA program aims to contribute to productivity improvement and quality of life of Filipinos by generating and promoting appropriate technologies. Likewise, it seeks to strengthen the participation of various S&T sectors particularly in research and development (R&D), promotion, technology transfer and utilization, human resources development, information dissemination, advocacy, and linkages.
        </p>
        <br />
        <p>
          The GIA program provides grants for the implementation of programs/projects identified in the current DOST priorities and thrusts and supports S&T activities classified in the General Appropriations Act (GAA).
        </p>
      </div>

    </div>
  </GuestLayout>
</template>
