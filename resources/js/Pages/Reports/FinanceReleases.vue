<script setup>
import { ref } from 'vue'
import { Head } from '@inertiajs/vue3'

const props = defineProps({
  projectYears: {
    type: Array,
    default: () => [],
  },
  agencies: {
    type: Array,
    default: () => [],
  },
  budgetAllocationSummary: {
    type: Object,
    default: () => ({}),
  },
  projectExpenses: {
    type: Array,
    default: () => [],
  },
  financialReport: {
    type: Object,
    default: () => ({}),
  },
})

const selectedYear = ref(props.projectYears[0]?.value ?? null)
const selectedAgency = ref(props.agencies[0]?.value ?? null)

// Which accordion is open: 'allocation' | 'expenses' | 'fr' | null
const openSection = ref(null)

const toggleSection = (section) => {
  openSection.value = openSection.value === section ? null : section
}
</script>

<template>
  <Head title="Financial Report" />

  <div class="w-full">
    <!-- Top 4 tabs (Progress / ORS-DV / Financial Report / Equipment) -->
    <div class="flex w-full text-xs font-semibold border border-black">
      <div class="flex-1 text-center border-r border-black">
        <div class="flex items-center justify-center h-10">
          <span class="mr-1">📈</span>
          <span>PROGRESS REPORT</span>
        </div>
      </div>

      <div class="flex-1 text-center border-r border-black">
        <div class="flex items-center justify-center h-10">
          <span class="mr-1">📘</span>
          <span>ORS/DV</span>
        </div>
      </div>

      <div class="flex-1 text-center border-r border-black bg-gray-800 text-white">
        <div class="flex items-center justify-center h-10">
          <span class="mr-1">$</span>
          <span>FINANCIAL REPORT</span>
        </div>
      </div>

      <div class="flex-1 text-center">
        <div class="flex items-center justify-center h-10">
          <span class="mr-1">⚙️</span>
          <span>EQUIPMENT</span>
        </div>
      </div>
    </div>

    <div class="mt-6 px-4 pb-10">
      <!-- Page title -->
      <h2 class="text-lg font-semibold text-sky-700 mb-4">
        Financial Report
      </h2>

      <!-- Filters: Project Year + Agency (top selects) -->
      <div class="flex flex-wrap gap-4 mb-4">
        <div class="w-48">
          <select
            v-model="selectedYear"
            class="w-full border border-gray-300 rounded px-2 py-1 text-sm"
          >
            <option
              v-for="year in projectYears"
              :key="year.value"
              :value="year.value"
            >
              {{ year.label }}
            </option>
          </select>
        </div>

        <div class="min-w-[320px] flex-1">
          <select
            v-model="selectedAgency"
            class="w-full border border-gray-300 rounded px-2 py-1 text-sm"
          >
            <option
              v-for="agency in agencies"
              :key="agency.value"
              :value="agency.value"
            >
              {{ agency.label }}
            </option>
          </select>
        </div>
      </div>

      <!-- MAIN ACCORDIONS -->
      <div class="border border-gray-200 text-sm">
        <!-- 1. Budget Allocation - Itemized -->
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

        <transition name="fade">
          <div
            v-if="openSection === 'allocation'"
            class="px-4 py-4 bg-white border-t border-gray-200 text-xs"
          >
            <!-- Header stats -->
            <div class="flex flex-wrap gap-8 mb-4">
              <div>
                <span class="font-semibold">Total Released:</span>
                <span class="ml-2">
                  {{
                    Number(budgetAllocationSummary.totalReleased ?? 0)
                      .toLocaleString(undefined, {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                      })
                  }}
                </span>
              </div>
              <div>
                <span class="font-semibold">Total Allocated:</span>
                <span class="ml-2">
                  {{
                    Number(budgetAllocationSummary.totalAllocated ?? 0)
                      .toLocaleString(undefined, {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                      })
                  }}
                </span>
              </div>
            </div>

            <!-- Itemized allocation table (view-only) -->
            <div class="overflow-x-auto">
              <table class="min-w-full border border-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-2 py-2 border-b text-left">LDDAP No.</th>
                    <th class="px-2 py-2 border-b text-left">Particular</th>
                    <th class="px-2 py-2 border-b text-right">Amount</th>
                    <th class="px-2 py-2 border-b text-left">Date Allocated</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="item in budgetAllocationSummary.items ?? []"
                    :key="item.id ?? item.lddap_no"
                  >
                    <td class="px-2 py-2 border-b">
                      {{ item.lddap_no }}
                    </td>
                    <td class="px-2 py-2 border-b">
                      {{ item.particular }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(item.amount ?? 0).toLocaleString(
                          undefined,
                          {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          },
                        )
                      }}
                    </td>
                    <td class="px-2 py-2 border-b">
                      {{ item.date_allocated }}
                    </td>
                  </tr>

                  <tr v-if="(budgetAllocationSummary.items ?? []).length === 0">
                    <td
                      colspan="4"
                      class="px-2 py-4 text-center text-gray-500"
                    >
                      No allocation data found for the selected year and agency.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </transition>

        <!-- 2. Project Expenses -->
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

        <transition name="fade">
          <div
            v-if="openSection === 'expenses'"
            class="px-4 py-4 bg-white border-t border-gray-200 text-xs"
          >
            <div class="overflow-x-auto">
              <table class="min-w-full border border-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-2 py-2 border-b text-left">Expense Item</th>
                    <th class="px-2 py-2 border-b text-right">
                      Total Obligation
                    </th>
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
                  <tr
                    v-for="expense in projectExpenses"
                    :key="expense.id"
                  >
                    <td class="px-2 py-2 border-b">
                      {{ expense.expense_item }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(expense.total_obligation ?? 0).toLocaleString(
                          undefined,
                          {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          },
                        )
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(expense.amount ?? 0).toLocaleString(
                          undefined,
                          {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          },
                        )
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-center">
                      {{ expense.date_from }}
                    </td>
                    <td class="px-2 py-2 border-b text-center">
                      {{ expense.date_to }}
                    </td>
                    <td class="px-2 py-2 border-b text-center">
                      {{ expense.status }}
                    </td>
                    <td class="px-2 py-2 border-b">
                      {{ expense.remarks }}
                    </td>
                    <td class="px-2 py-2 border-b text-center">
                      {{ expense.cost_type }}
                    </td>
                    <td class="px-2 py-2 border-b text-center">
                      {{ expense.created_at }}
                    </td>
                  </tr>

                  <tr v-if="projectExpenses.length === 0">
                    <td
                      colspan="9"
                      class="px-2 py-4 text-center text-gray-500"
                    >
                      No project expenses recorded for the selected year and
                      agency.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </transition>

        <!-- 3. Financial Report (Form 8) -->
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

        <transition name="fade">
          <div
            v-if="openSection === 'fr'"
            class="px-4 py-4 bg-white border-t border-gray-200 text-xs"
          >
            <!-- Header info + export -->
            <div class="flex flex-wrap items-center gap-4 mb-4">
              <div>
                <span class="font-semibold">Report Type:</span>
                <span class="ml-2">
                  {{ financialReport.type ?? '—' }}
                </span>
              </div>
              <div v-if="financialReport.yearLabel">
                <span class="font-semibold">Year:</span>
                <span class="ml-2">
                  {{ financialReport.yearLabel }}
                </span>
              </div>
              <div class="ml-auto">
                <!-- View-only: just an export button -->
                <a
                  href="#"
                  class="inline-flex items-center rounded bg-amber-500 px-3 py-1 text-white text-xs font-semibold shadow hover:bg-amber-600"
                >
                  Export Generated (PDF)
                </a>
              </div>
            </div>

            <!-- Financial Statement Table -->
            <div class="overflow-x-auto">
              <table class="min-w-full border border-gray-300 text-[11px]">
                <thead class="bg-gray-50">
                  <tr>
                    <th
                      rowspan="2"
                      class="px-2 py-2 border-b text-left align-bottom min-w-[260px]"
                    >
                      Particulars
                    </th>
                    <th
                      rowspan="2"
                      class="px-2 py-2 border-b text-right align-bottom"
                    >
                      Total Approved Budget
                      <br />
                      for the Year
                    </th>
                    <th
                      rowspan="2"
                      class="px-2 py-2 border-b text-right align-bottom"
                    >
                      Latest Reprogrammed
                      <br />
                      Budget as of
                    </th>
                    <th
                      colspan="3"
                      class="px-2 py-2 border-b text-center align-bottom"
                    >
                      Releases – Year of Implementation
                    </th>
                    <th
                      colspan="3"
                      class="px-2 py-2 border-b text-center align-bottom"
                    >
                      Disbursements – Year of Implementation
                    </th>
                    <th
                      rowspan="2"
                      class="px-2 py-2 border-b text-right align-bottom"
                    >
                      Accounts Payable
                      <br />
                      to Date
                    </th>
                    <th
                      rowspan="2"
                      class="px-2 py-2 border-b text-right align-bottom"
                    >
                      Total Expenditures
                      <br />
                      to Date
                    </th>
                    <th
                      rowspan="2"
                      class="px-2 py-2 border-b text-right align-bottom"
                    >
                      Unreleased Budget
                      <br />
                      to Date
                    </th>
                    <th
                      rowspan="2"
                      class="px-2 py-2 border-b text-right align-bottom"
                    >
                      Unexpended Budget
                      <br />
                      to Date
                    </th>
                  </tr>
                  <tr>
                    <th class="px-2 py-2 border-b text-right">
                      Total Previous Quarter
                    </th>
                    <th class="px-2 py-2 border-b text-right">
                      Total This Quarter
                    </th>
                    <th class="px-2 py-2 border-b text-right">
                      Total to Date
                    </th>
                    <th class="px-2 py-2 border-b text-right">
                      Total Previous Quarter
                    </th>
                    <th class="px-2 py-2 border-b text-right">
                      Total This Quarter
                    </th>
                    <th class="px-2 py-2 border-b text-right">
                      Total to Date
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(row, idx) in financialReport.rows ?? []"
                    :key="idx"
                  >
                    <td class="px-2 py-2 border-b">
                      {{ row.particulars }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.approved_budget ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.reprogrammed_budget ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.releases_prev ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.releases_this ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.releases_to_date ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.disb_prev ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.disb_this ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.disb_to_date ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.accounts_payable ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.total_expenditures ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.unreleased_budget ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                    <td class="px-2 py-2 border-b text-right">
                      {{
                        Number(row.unexpended_budget ?? 0)
                          .toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                      }}
                    </td>
                  </tr>

                  <tr v-if="(financialReport.rows ?? []).length === 0">
                    <td
                      colspan="13"
                      class="px-2 py-4 text-center text-gray-500"
                    >
                      No financial report data generated yet.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </transition>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
