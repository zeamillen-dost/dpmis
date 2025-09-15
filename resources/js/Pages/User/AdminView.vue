<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { Link } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import axios from 'axios'

const props = defineProps({
  type: String,
  submissions: Object
})


const search = ref('')
const sortBy = ref('date_submitted')
const sortDir = ref('desc')
const page = ref(1)
const limit = ref(10)
const isLoading = ref(false)
const submissionLists = ref([])
const pagination = ref({})

const statusLabel = computed(() =>
  props.type?.toUpperCase().replace(/-/g, ' ') || 'All Submissions'
)

onMounted(() => {
  if (props.submissions?.data) {
    submissionLists.value = props.submissions.data
    pagination.value = {
      total: props.submissions.total,
      from: props.submissions.from,
      to: props.submissions.to,
      last_page: props.submissions.last_page,
    }
  }
})

const fetchSubmissions = async () => {
  isLoading.value = true
  try {
    const response = await axios.get('/admin/proposals/view', {
      params: {
        type: props.type,
        search: search.value,
        sortBy: sortBy.value,
        sortDir: sortDir.value,
        page: page.value,
        perPage: limit.value,
      }
    })
  console.log('[DEBUG] response:', response.data)
    submissionLists.value = response.data.data
    pagination.value = {
      total: response.data.total,
      from: response.data.from,
      to: response.data.to,
      last_page: response.data.last_page,
    }
        // DEBUG: Confirm update
    console.log('[DEBUG] submissionLists:', submissionLists.value)
    console.log('[DEBUG] pagination:', pagination.value)
  } catch (err) {
    console.error('[AdminView.vue] Failed to fetch proposals:', err)
  } finally {
    isLoading.value = false
  }
}

// Re-fetch on filter/sort changes
watch([search, sortBy, sortDir, page, limit], fetchSubmissions, { immediate: true })

const toggleSort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = column
    sortDir.value = 'asc'
  }
}
</script>

<template>
  <Head :title="`Submissions: ${statusLabel}`" />

  <div class="w-full px-6"><br/><br/>
    <h2 class="text-2xl font-bold mb-4">Submissions: {{ statusLabel }}</h2>

    <div class="mb-4 flex justify-between items-center gap-4">
      <input  v-model="search" type="text" placeholder="Search by Proposal Title..." class="border border-gray-300 rounded px-4 py-2 w-full max-w-md" />
      <select v-model="limit" class="border border-gray-300 rounded px-5 py-2">
        <option :value="10">10</option>
        <option :value="25">25</option>
        <option :value="50">50</option>
      </select>
    </div>

    <div v-if="isLoading" class="text-gray-500">Loading submissions...</div>

    <table class="min-w-full bg-white shadow rounded" v-else>
      <thead>
        <tr class="bg-blue-200 text-left text-lg uppercase text-black-600">
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('proposal_code')">
            Proposal Code
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('public_title')">
            Project Title
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('program_title')">
            Program Title
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('implementing_agency')">
            Implementing Agency
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('project_leader')">
            Project Leader
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('cfp')">
            Call for Proposal
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('date_submitted')">
            Date Submitted
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('current_status')">
            Current Status
          </th>
          <th class="px-4 py-3">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="submission in submissionLists" :key="submission.submission_id">
            <td class="px-4 py-2 text-lg">{{ submission.proposal_code }}</td>
           <td class="px-4 py-2 text-lg">
              <span v-if="[1,3,5].includes(submission.proposal_type)">—</span>
              <span v-else>{{ submission.project_title }}</span>
            </td>
            <td class="px-4 py-2 text-lg">
              <span v-if="[1,3,5].includes(submission.proposal_type)">{{ submission.project_title }}</span>
              <span v-else>—</span>
            </td>

            <td class="px-4 py-2 text-lg">{{ submission.implementing_agency_title }}</td>
            <td class="px-4 py-2 text-lg">{{ submission.submitter_name }}</td>
            <td class="px-4 py-2 text-lg">{{ submission.call_proposal_title }}</td>
            <td class="px-4 py-2 text-lg">{{ submission.date_submitted }}</td> 
            <td class="px-4 py-2 text-lg">{{ submission.current_status_title }}</td>
            <td class="px-4 py-2 text-lg">
                <!-- You may add actions here -->
                <Link :href="submission.submission_id 
                    ? `/admin/submissions/${submission.submission_id}/view` 
                    : `/concept/${submission.concept_id}/view`"
                  class="text-blue-600 hover:underline"
                >
                  View
                </Link>

            </td>
        </tr>

      </tbody>
    </table>

    <!-- Pagination -->
    <div class="mt-4 flex justify-between items-center text-lg text-red-600">
        <span v-if="pagination.total > 0">
            Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }}
        </span>


        <span v-else>No submissions found.</span>


      <div class="flex gap-2">
        <button :disabled="page <= 1"  @click="page--"class="bg-red-600 text-white px-4 py-1 px-3 py-1 border rounded hover:bg-gray-100">
          Prev
        </button>
        <button :disabled="page >= pagination.last_page" @click="page++"  class=" bg-blue-600 text-white px-4 py-1 px-3 py-1 border rounded hover:bg-gray-100" >
          Next
        </button>
      </div>
    </div>
  </div>
</template>
