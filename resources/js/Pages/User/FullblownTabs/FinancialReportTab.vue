<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'

const props = defineProps({
  submissionId: { type: [Number, String], required: true },
  implementingAgencyId: { type: [Number, String], required: true },
  userRoleIds: { type: Array, default: () => [] },
})

/**
 * Roles (same style as EquipmentTab)
 */
const isProponent = computed(() => (props.userRoleIds || []).map(Number).includes(2))

/**
 * State (same naming as EquipmentTab)
 */
const libYears = ref([])                 // [{lib_id, cyear}]
const selectedLibId = ref(null)

const agencies = ref([])                 // [{id, title}]
const selectedAgencyId = ref(Number(props.implementingAgencyId) || 0)

const budgetAllocationSummary = ref({})
const projectExpenses = ref([])
const financialReport = ref({})

const openSection = ref(null)
const loading = ref(false)

const toggleSection = (section) => {
  openSection.value = openSection.value === section ? null : section
}

/**
 * ✅ API calls (same flow as equipment)
 * IMPORTANT: Replace endpoints below with your real financial report endpoints.
 */

/**
 * 1) LIB Years (same as equipment/lib/years)
 * If financial report uses the same LIB years table, you can reuse the same endpoint.
 */
async function fetchLibYears() {
  // OPTION A: reuse same endpoint (recommended if same data)
  const { data } = await axios.post(`/equipment/lib/years`, {
    submission_id: Number(props.submissionId),
  })

  libYears.value = data?.submission_lib || []

  if (!selectedLibId.value && libYears.value.length) {
    selectedLibId.value = libYears.value[0].lib_id
  }
}

/**
 * 2) Agencies dropdown (reuse your equipment/agencies endpoint)
 * This already returns: [{id:0,title:'All Agencies'}, ...]
 */
async function fetchAgencies() {
  const { data } = await axios.post(`/equipment/agencies`, {
    submission_id: Number(props.submissionId),
  })

  agencies.value = data?.agencies || []

  // if current selected not in list, reset to 0
  const exists = agencies.value.some(a => Number(a.id) === Number(selectedAgencyId.value))
  if (!exists) selectedAgencyId.value = 0
}

/**
 * 3) Allocation Summary
 */
async function fetchBudgetAllocationSummary() {
  if (!selectedLibId.value) return

  // 🔁 CHANGE THIS ENDPOINT to your real one
  const { data } = await axios.post(`/financial-report/allocation-summary`, {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    impl_agency: Number(selectedAgencyId.value),
  })

  budgetAllocationSummary.value = data || {}
}

/**
 * 4) Project Expenses
 */
async function fetchProjectExpenses() {
  if (!selectedLibId.value) return

  // 🔁 CHANGE THIS ENDPOINT to your real one
  const { data } = await axios.post(`/financial-report/expenses`, {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    impl_agency: Number(selectedAgencyId.value),
  })

  projectExpenses.value = data?.rows || data || []
}

/**
 * 5) Financial Report (Form 8)
 */
async function fetchFinancialReport() {
  if (!selectedLibId.value) return

  // 🔁 CHANGE THIS ENDPOINT to your real one
  const { data } = await axios.post(`/financial-report/form8`, {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    impl_agency: Number(selectedAgencyId.value),
  })

  financialReport.value = data || {}
}

async function refreshAll() {
  loading.value = true
  try {
    await fetchLibYears()
    await fetchAgencies()
    await fetchBudgetAllocationSummary()
    await fetchProjectExpenses()
    await fetchFinancialReport()
  } catch (e) {
    console.error(e)
    await Swal.fire('Error', 'Failed to load financial report data.', 'error')
  } finally {
    loading.value = false
  }
}

/**
 * Watchers (same as equipment)
 */
watch(selectedLibId, async () => {
  await fetchAgencies()
  await fetchBudgetAllocationSummary()
  await fetchProjectExpenses()
  await fetchFinancialReport()
})

watch(selectedAgencyId, async () => {
  await fetchBudgetAllocationSummary()
  await fetchProjectExpenses()
  await fetchFinancialReport()
})

onMounted(refreshAll)
</script>

<template>
  <div class="space-y-6">
    <!-- Header row: same structure as equipment -->
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
      <!-- Year -->
      <div class="w-full md:w-72">
        <label class="block text-sm font-semibold text-gray-700">Select Year (LIB)</label>
        <select
          v-model="selectedLibId"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm px-3 py-2"
          :disabled="loading"
        >
          <option v-for="y in libYears" :key="y.lib_id" :value="y.lib_id">
            {{ y.cyear ?? ('LIB ' + y.lib_id) }}
          </option>
        </select>
      </div>

      <!-- Implementing Agency -->
      <div class="w-full md:w-96">
        <label class="block text-sm font-semibold text-gray-700">Implementing Agency/Institution</label>
        <select
          v-model="selectedAgencyId"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm px-3 py-2"
          :disabled="loading"
        >
          <option v-for="a in agencies" :key="a.id" :value="a.id">
            {{ a.title }}
          </option>
        </select>
      </div>
    </div>

    <!-- Accordions -->
    <div class="border border-gray-200 text-sm">
      <!-- Allocation -->
      <button
        type="button"
        class="w-full flex items-center justify-between bg-gray-100 px-4 py-3"
        @click="toggleSection('allocation')"
      >
        <span>Budget Allocation - Itemized</span>
        <span class="text-indigo-600 text-lg font-bold">
          {{ openSection === 'allocation' ? '−' : '+' }}
        </span>
      </button>

      <div v-if="openSection === 'allocation'" class="px-4 py-4 bg-white border-t border-gray-200 text-xs">
        <!-- Put your real allocation table here -->
        <div class="flex flex-wrap gap-8 mb-4">
          <div>
            <span class="font-semibold">Total Released:</span>
            <span class="ml-2">
              {{ Number(budgetAllocationSummary?.totalReleased ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
            </span>
          </div>
        </div>

        <div class="text-gray-500">
          (Reuse your existing allocation table markup here.)
        </div>
      </div>

      <!-- Expenses -->
      <button
        type="button"
        class="w-full flex items-center justify-between bg-gray-100 px-4 py-3 border-t border-gray-200"
        @click="toggleSection('expenses')"
      >
        <span>Project Expenses</span>
        <span class="text-indigo-600 text-lg font-bold">
          {{ openSection === 'expenses' ? '−' : '+' }}
        </span>
      </button>

      <div v-if="openSection === 'expenses'" class="px-4 py-4 bg-white border-t border-gray-200 text-xs">
        <div class="overflow-x-auto">
          <table class="min-w-full border border-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-2 py-2 border-b text-left">Expense Item</th>
                <th class="px-2 py-2 border-b text-right">Total Obligation</th>
                <th class="px-2 py-2 border-b text-right">Amount</th>
                <th class="px-2 py-2 border-b text-center">Date From</th>
                <th class="px-2 py-2 border-b text-center">Date To</th>
                <th class="px-2 py-2 border-b text-center">Status</th>
                <th class="px-2 py-2 border-b text-left">Remarks</th>
                <th class="px-2 py-2 border-b text-center">Cost Type</th>
                <th class="px-2 py-2 border-b text-center">Date Created</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="expense in projectExpenses" :key="expense.id" class="border-t">
                <td class="px-2 py-2">{{ expense.expense_item }}</td>
                <td class="px-2 py-2 text-right">{{ Number(expense.total_obligation ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</td>
                <td class="px-2 py-2 text-right">{{ Number(expense.amount ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</td>
                <td class="px-2 py-2 text-center">{{ expense.date_from }}</td>
                <td class="px-2 py-2 text-center">{{ expense.date_to }}</td>
                <td class="px-2 py-2 text-center">{{ expense.status }}</td>
                <td class="px-2 py-2">{{ expense.remarks }}</td>
                <td class="px-2 py-2 text-center">{{ expense.cost_type }}</td>
                <td class="px-2 py-2 text-center">{{ expense.created_at }}</td>
              </tr>

              <tr v-if="projectExpenses.length === 0">
                <td colspan="9" class="px-2 py-4 text-center text-gray-500">
                  No project expenses recorded for the selected year and agency.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Form 8 -->
      <button
        type="button"
        class="w-full flex items-center justify-between bg-gray-100 px-4 py-3 border-t border-gray-200"
        @click="toggleSection('fr')"
      >
        <span>Financial Report (Form 8)</span>
        <span class="text-indigo-600 text-lg font-bold">
          {{ openSection === 'fr' ? '−' : '+' }}
        </span>
      </button>

      <div v-if="openSection === 'fr'" class="px-4 py-4 bg-white border-t border-gray-200 text-xs">
        <div class="flex flex-wrap items-center gap-4 mb-4">
          <div>
            <span class="font-semibold">Report Type:</span>
            <span class="ml-2">{{ financialReport.type ?? '—' }}</span>
          </div>
          <div v-if="financialReport.yearLabel">
            <span class="font-semibold">Year:</span>
            <span class="ml-2">{{ financialReport.yearLabel }}</span>
          </div>

          <div class="ml-auto">
            <button
              type="button"
              class="inline-flex items-center rounded bg-amber-500 px-3 py-1 text-white text-xs font-semibold shadow hover:bg-amber-600"
            >
              Export Generated (PDF)
            </button>
          </div>
        </div>

        <div class="text-gray-500">
          (Reuse your existing Form 8 table markup here.)
        </div>
      </div>
    </div>
  </div>
</template>
