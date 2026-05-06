<script setup>
import { Head } from '@inertiajs/vue3'
import { ref, onMounted, watch } from 'vue'
import axios from 'axios'
import moment from 'moment';

const calls = ref([])
const pagination = ref({})
const search = ref('')
const sortBy = ref('call_proposal_id')
const sortDir = ref('desc')
const limit = ref(10)
const page = ref(1)

const fetchCalls = async () => {
  try {
    const response = await axios.get('/getCallForProposals', {
      params: {
        search: search.value,
        sortBy: sortBy.value,
        sortDir: sortDir.value,
        limit: limit.value,
        page: page.value,
      },
    })
    calls.value = response.data.data
    pagination.value = {
      ...response.data,
      data: undefined,
    }
  } catch (error) {
    console.error('Failed to fetch:', error)
  }
}

const sort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = column
    sortDir.value = 'asc'
  }
  fetchCalls()
}

const formatDate = (date) => {
  return moment(date).format('MMM DD, YYYY hh:mm A'); // Format to 'May 03, 2021 12:00:00 AM'
};

onMounted(fetchCalls)

watch([search, limit], () => {
  page.value = 1
  fetchCalls()
})
</script>

<template>
  <Head title="Call For Proposals" />

  <div class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <!-- Header -->
      <div class="mb-6 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="bg-gradient-to-r from-blue-700 to-sky-700 px-6 py-8 text-white sm:px-8">
          <p class="text-sm font-bold uppercase tracking-[0.22em] text-blue-100">
            Opportunities
          </p>

          <h1 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">
            Call For Proposals
          </h1>

          <p class="mt-3 max-w-3xl text-sm leading-7 text-blue-100 sm:text-base">
            Browse available calls for proposals, check opening schedules, funding year, agency, status, and remarks.
          </p>
        </div>
      </div>

      <!-- Filters -->
      <div class="mb-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
          <div class="w-full lg:max-w-xl">
            <label class="mb-2 block text-sm font-bold text-slate-700">
              Search Call for Proposal
            </label>

            <div class="relative">
              <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                <svg
                  class="h-5 w-5"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"
                  />
                </svg>
              </div>

              <input
                v-model="search"
                type="text"
                placeholder="Search by title"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 py-3 pl-12 pr-4 text-sm font-medium text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-100"
              />
            </div>
          </div>

          <div class="w-full sm:w-48">
            <label class="mb-2 block text-sm font-bold text-slate-700">
              Show Entries
            </label>

            <select
              v-model="limit"
              class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm font-bold text-slate-700 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-100"
            >
              <option :value="10">10</option>
              <option :value="15">15</option>
              <option :value="20">20</option>
              <option :value="25">25</option>
              <option :value="30">30</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
              <option :value="200">200</option>
              <option :value="500">500</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Table Card -->
      <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="border-b border-slate-100 px-6 py-5">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 class="text-lg font-black text-slate-900">
                Proposal Calls List
              </h2>

              <p class="mt-1 text-sm text-slate-500">
                Click the column headers to sort the list.
              </p>
            </div>

            <div class="w-fit rounded-full bg-blue-50 px-4 py-2 text-sm font-bold text-blue-700">
              Page {{ pagination.current_page || 1 }} of {{ pagination.last_page || 1 }}
            </div>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
              <tr>
                <th
                  @click="sort('title')"
                  class="min-w-[260px] cursor-pointer px-5 py-4 text-left text-xs font-black uppercase tracking-wide text-slate-500 transition hover:bg-blue-50 hover:text-blue-700"
                >
                  <div class="flex items-center gap-2">
                    <span>Call For Proposal</span>
                    <font-awesome-icon
                      v-if="sortBy === 'title'"
                      :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'"
                      class="text-xs"
                    />
                    <font-awesome-icon v-else icon="sort" class="text-xs text-slate-400" />
                  </div>
                </th>

                <th
                  @click="sort('start_date')"
                  class="min-w-[170px] cursor-pointer px-5 py-4 text-left text-xs font-black uppercase tracking-wide text-slate-500 transition hover:bg-blue-50 hover:text-blue-700"
                >
                  <div class="flex items-center gap-2">
                    <span>Start Date</span>
                    <font-awesome-icon
                      v-if="sortBy === 'start_date'"
                      :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'"
                      class="text-xs"
                    />
                    <font-awesome-icon v-else icon="sort" class="text-xs text-slate-400" />
                  </div>
                </th>

                <th
                  @click="sort('end_date')"
                  class="min-w-[170px] cursor-pointer px-5 py-4 text-left text-xs font-black uppercase tracking-wide text-slate-500 transition hover:bg-blue-50 hover:text-blue-700"
                >
                  <div class="flex items-center gap-2">
                    <span>End Date</span>
                    <font-awesome-icon
                      v-if="sortBy === 'end_date'"
                      :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'"
                      class="text-xs"
                    />
                    <font-awesome-icon v-else icon="sort" class="text-xs text-slate-400" />
                  </div>
                </th>

                <th
                  @click="sort('year_funded')"
                  class="min-w-[140px] cursor-pointer px-5 py-4 text-center text-xs font-black uppercase tracking-wide text-slate-500 transition hover:bg-blue-50 hover:text-blue-700"
                >
                  <div class="flex items-center justify-center gap-2">
                    <span>Year Funded</span>
                    <font-awesome-icon
                      v-if="sortBy === 'year_funded'"
                      :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'"
                      class="text-xs"
                    />
                    <font-awesome-icon v-else icon="sort" class="text-xs text-slate-400" />
                  </div>
                </th>

                <th
                  @click="sort('agency.title')"
                  class="min-w-[150px] cursor-pointer px-5 py-4 text-center text-xs font-black uppercase tracking-wide text-slate-500 transition hover:bg-blue-50 hover:text-blue-700"
                >
                  <div class="flex items-center justify-center gap-2">
                    <span>Funding Agency</span>
                    <font-awesome-icon
                      v-if="sortBy === 'agency.title'"
                      :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'"
                      class="text-xs"
                    />
                    <font-awesome-icon v-else icon="sort" class="text-xs text-slate-400" />
                  </div>
                </th>

                <th
                  @click="sort('activecall')"
                  class="min-w-[140px] cursor-pointer px-5 py-4 text-center text-xs font-black uppercase tracking-wide text-slate-500 transition hover:bg-blue-50 hover:text-blue-700"
                >
                  <div class="flex items-center justify-center gap-2">
                    <span>Status</span>
                    <font-awesome-icon
                      v-if="sortBy === 'activecall'"
                      :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'"
                      class="text-xs"
                    />
                    <font-awesome-icon v-else icon="sort" class="text-xs text-slate-400" />
                  </div>
                </th>

                <th
                  @click="sort('remarks')"
                  class="min-w-[260px] cursor-pointer px-5 py-4 text-left text-xs font-black uppercase tracking-wide text-slate-500 transition hover:bg-blue-50 hover:text-blue-700"
                >
                  <div class="flex items-center gap-2">
                    <span>Remarks</span>
                    <font-awesome-icon
                      v-if="sortBy === 'remarks'"
                      :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'"
                      class="text-xs"
                    />
                    <font-awesome-icon v-else icon="sort" class="text-xs text-slate-400" />
                  </div>
                </th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100 bg-white">
              <tr
                v-for="call in calls"
                :key="call.call_proposal_id"
                class="transition hover:bg-slate-50"
              >
                <td class="px-5 py-4 align-top">
                  <p class="text-sm font-bold leading-6 text-slate-900">
                    {{ call.title }}
                  </p>
                </td>

                <td class="whitespace-nowrap px-5 py-4 align-top text-sm font-medium text-slate-600">
                  {{ formatDate(call.start_date) }}
                </td>

                <td class="whitespace-nowrap px-5 py-4 align-top text-sm font-medium text-slate-600">
                  {{ formatDate(call.end_date) }}
                </td>

                <td class="whitespace-nowrap px-5 py-4 text-center align-top text-sm font-bold text-slate-700">
                  {{ call.year_funded }}
                </td>

                <td class="whitespace-nowrap px-5 py-4 text-center align-top">
                  <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-black text-slate-700">
                    {{ call.agency?.code || 'DOST-GIA' }}
                  </span>
                </td>

                <td class="whitespace-nowrap px-5 py-4 text-center align-top">
                  <span
                    v-if="call.activecall === 1"
                    class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-black text-green-700"
                  >
                    Open
                  </span>

                  <span
                    v-else-if="call.activecall === 2"
                    class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-black text-blue-700"
                  >
                    Opening Soon
                  </span>

                  <span
                    v-else
                    class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-black text-red-700"
                  >
                    Closed
                  </span>
                </td>

                <td class="px-5 py-4 align-top">
                  <div
                    class="prose prose-sm max-w-none text-sm leading-7 text-slate-600"
                    v-html="call.remarks"
                  ></div>
                </td>
              </tr>

              <tr v-if="calls.length === 0">
                <td colspan="7" class="px-5 py-12 text-center">
                  <div class="mx-auto max-w-md">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                      <svg
                        class="h-7 w-7"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                      >
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2z"
                        />
                      </svg>
                    </div>

                    <p class="mt-4 text-sm font-black text-slate-800">
                      No call for proposals found
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                      Try adjusting your search keyword.
                    </p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="border-t border-slate-100 px-6 py-5">
          <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm font-medium text-slate-500">
              Page
              <span class="font-black text-slate-800">{{ pagination.current_page || 1 }}</span>
              of
              <span class="font-black text-slate-800">{{ pagination.last_page || 1 }}</span>
            </p>

            <div class="flex items-center gap-2">
              <button
                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="!pagination.prev_page_url"
                @click="page--; fetchCalls()"
              >
                Prev
              </button>

              <button
                class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-300"
                :disabled="!pagination.next_page_url"
                @click="page++; fetchCalls()"
              >
                Next
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>