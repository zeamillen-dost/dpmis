<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'

const submissionId = 2938
const libOptions = ref('')
const orsRows = ref('')
const obligations = ref('')

async function fetchYears() {
  const { data } = await axios.post('/api/budget/project-years', { submission_id: submissionId })
  libOptions.value = data.select_options
  await fetchLibItems()
  await fetchObligations()
}

async function fetchLibItems() {
  const { data } = await axios.post('/api/budget/lib-items', { lib_id: selectedLib.value })
  orsRows.value = data.lib_items
}

async function fetchObligations() {
  const { data } = await axios.post('/api/budget/obligations', { lib_id: selectedLib.value })
  obligations.value = data.obligation_list
}

onMounted(fetchYears)
</script>


<template>
  <div>
    <h2 class="text-lg font-semibold mb-3">Agency/ies</h2>
    <select id="budget_projectYears" v-model="selectedYear" class="border rounded p-1"></select>

    <div class="mt-4">
      <table class="table-auto w-full border">
        <thead>
          <tr class="bg-gray-100">
            <th>Agency</th>
            <th>Approved Budget</th>
            <th>Unobligated</th>
            <th>Obligated</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="budget_ORS_table">
          <tr><td colspan="5" class="text-center py-2">Select a project year to load data</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
