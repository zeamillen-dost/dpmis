<script setup>
import { Head } from '@inertiajs/vue3'
defineProps({
  agencies: Array
})
</script>

<template>
  <Head title="Agencies" />

  <div class="p-6">
    <h1 class="text-2xl font-bold mb-4 text-gray-700">Agencies Library</h1>

    <table class="min-w-full bg-white border border-gray-300 rounded text-sm">
      <thead class="bg-blue-100 text-left">
        <tr>
          <th class="p-2 border-b">Agency ID</th>
          <th class="p-2 border-b">Agency Name</th>
          <th class="p-2 border-b">Region</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="agency in agencies" :key="agency.agency_id" class="hover:bg-gray-50">
          <td class="p-2 border-b">{{ agency.agency_id }}</td>
          <td class="p-2 border-b">{{ agency.name }}</td>
          <td class="p-2 border-b">{{ agency.region?.region_name ?? '—' }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
