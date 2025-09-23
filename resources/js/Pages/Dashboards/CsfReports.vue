<script setup>
import { ref } from 'vue'
import axios from 'axios'

const dateFrom = ref('')
const dateTo = ref('')
const results = ref([])

function downloadReport(type) {
  if (!dateFrom.value || !dateTo.value) {
    alert("Please select both dates.")
    return
  }

  const url = route('csf.export', {
    date_start: dateFrom.value,
    date_end: dateTo.value,
    type: type
  })

  window.open(url, '_blank')
}

async function findReports() {
  if (!dateFrom.value || !dateTo.value) {
    alert("Please select both dates.")
    return
  }

  try {
    const { data } = await axios.get(route('csf.search'), {
      params: {
        date_start: dateFrom.value,
        date_end: dateTo.value
      }
    })
    results.value = data
  } catch (e) {
    console.error(e)
    alert("Error fetching reports")
  }
}

function parseFeedback(jsonString) {
  try {
    return JSON.parse(jsonString)
  } catch {
    return {}
  }
}


function formatDate(date) {
  return new Date(date).toLocaleDateString()
}


</script>
<template>
  <div class="flex flex-col items-center mt-10 w-full">
    <h2 class="text-xl font-bold mb-4">CSF Reports Generator</h2>

    <!-- Search Box -->
    <div class="bg-gray-100 p-6 rounded shadow-md w-96">
        <div class="mb-4">
            <label class="block text-sm font-semibold mb-1">Date From:</label>
            <input v-model="dateFrom" type="date" class="w-full border p-2 rounded" />
        </div>

        <div class="mb-4">
            <label class="block text-sm font-semibold mb-1">Date To:</label>
            <input v-model="dateTo" type="date" class="w-full border p-2 rounded" />
        </div>

        <!-- Centered Find Button -->
        <div class="flex justify-center mb-4">
            <button @click="findReports" class="bg-gray-700 text-white px-4 py-2 rounded">
            Find
            </button>
        </div>
        <label class="block text-sm font-semibold mb-1">Export to XSL</label>
        <!-- Export Buttons -->
        <div class="flex justify-between mb-4">
            <button @click="downloadReport('all')" class="bg-green-600 text-white px-4 py-2 rounded">
            List of CSF
            </button>
            <button @click="downloadReport('quarterly')" class="bg-blue-600 text-white px-4 py-2 rounded">
            Quarterly
            </button>
        </div>
    </div>


    <!-- Results Table -->
    <div v-if="results.length" class="mt-6 w-11/12">
    <h3 class="text-lg font-semibold mb-2">Results</h3>
    <table class="w-full border-collapse border border-gray-300">
        <thead>
        <tr class="bg-gray-200">
            <th class="border p-2">Name</th>
            <th class="border p-2">Email</th>
            <th class="border p-2">Sex</th>
            <th class="border p-2">Age</th>
            <th class="border p-2">Affiliation</th>
            <th class="border p-2">Feedback</th>
            <th class="border p-2">Date Submitted</th>
        </tr>
        </thead>
        <tbody>
        <tr v-for="item in results" :key="item.csf_id">
            <td class="border p-2">{{ item.name }}</td>
            <td class="border p-2">{{ item.email }}</td>
            <td class="border p-2">
                {{ item.gender == 1 ? 'Male' : (item.gender == 0 ? 'Female' : '') }}
            </td>

            <td class="border p-2">{{ item.age }}</td>
            <td class="border p-2">{{ item.affiliation }}</td>
            <td class="border p-2">
                <ul class="text-lg list-disc pl-4">
                    <li v-for="(val, key) in item.feedback_parsed" :key="key">
                        <strong>{{ key }}:</strong> {{ val }}
                    </li>
                </ul>
            </td>
            <td class="border p-2">{{ formatDate(item.date_submitted) }}</td>
        </tr>
        </tbody>
    </table>
    </div>
  </div>
</template>


