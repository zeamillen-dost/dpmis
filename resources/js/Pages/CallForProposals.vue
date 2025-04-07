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
  <div class="container mx-auto p-6">
      <div class="mb-6">
        <h3 class="text-2xl font-bold text-gray-700">Call For Proposals</h3>
        <hr class="border-t border-gray-300 my-4" />
      </div>

    <div class="mb-4 flex gap-4 items-center justify-between">
      <input
        v-model="search"
        type="text"
        placeholder="Search by title"
        class="border px-4 py-2 rounded"
      />
      <select v-model="limit" class="border px-6 py-2 rounded">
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

    <table class="min-w-full bg-white border-collapse">
      <thead class="bg-blue-200">
        <tr>
          <th @click="sort('title')" class="cursor-pointer px-4 py-2 border">
            CALL FOR PROPOSAL    
            <font-awesome-icon v-if="sortBy === 'title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('start_date')" class="cursor-pointer px-4 py-2 border">
            START DATE
            <font-awesome-icon v-if="sortBy === 'start_date'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('end_date')" class="cursor-pointer px-4 py-2 border">
            END DATE
            <font-awesome-icon v-if="sortBy === 'end_date'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('year_funded')" class="cursor-pointer px-4 py-2 border">
            YEAR TO BE FUNDED
            <font-awesome-icon v-if="sortBy === 'year_funded'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('agency.title')" class="cursor-pointer px-4 py-2 border">
            FUNDING AGENCY
            <font-awesome-icon v-if="sortBy === 'agency.title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('activecall')" class="cursor-pointer px-4 py-2 border">
            STATUS
            <font-awesome-icon v-if="sortBy === 'activecall'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('remarks')" class="cursor-pointer px-4 py-2 border">
            REMARKS
            <font-awesome-icon v-if="sortBy === 'remarks'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="call in calls"
          :key="call.call_proposal_id"
          :class="{
            'bg-green-100': call.activecall === 1,
            'bg-blue-100': call.activecall === 2,
            'bg-red-100': call.activecall === 0
          }"
        >
          <td class="border px-4 py-2">{{ call.title }}</td>
          <td class="border px-4 py-2">{{ formatDate(call.start_date) }}</td>
          <td class="border px-4 py-2">{{ formatDate(call.end_date) }}</td>
          <td class="border px-4 py-2 text-center">{{ call.year_funded }}</td>
          <td class="border px-4 py-2 text-center">{{ call.agency?.code || 'DOST-GIA' }}</td>
          <td class="border px-4 py-2 text-center">
            <span v-if="call.activecall === 1">Open</span>
            <span v-else-if="call.activecall === 2">Opening Soon</span>
            <span v-else>Closed</span>
          </td>
          <td class="border px-4 py-2" v-html="call.remarks"></td> <!-- Display HTML content -->
        </tr>
      </tbody>
    </table>


    <div class="mt-4 flex gap-2">
      <button
        class="px-3 py-1 bg-gray-200 rounded"
        :disabled="!pagination.prev_page_url"
        @click="page--; fetchCalls()"
      >
        Prev
      </button>
      <span class="px-3 py-1">Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button
        class="px-3 py-1 bg-gray-200 rounded"
        :disabled="!pagination.next_page_url"
        @click="page++; fetchCalls()"
      >
        Next
      </button>
    </div>
  </div>
</template>

