<script setup>
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import { ref, watch, onMounted,computed } from 'vue';

const props = defineProps({
  user: Object,
});

const submissionLists = ref([]);
const pagination = ref({});
const search = ref('');
const sortBy = ref('submission_id');
const sortDir = ref('desc');
const limit = ref(10);
const page = ref(1);
const isLoading = ref(false);

// Fetch table data
const fetchSubmissions = async () => {
  isLoading.value = true;

  try {
    // Determine if we're on the under-evaluation route
    const isUnderEvaluation = window.location.pathname.includes('under-evaluations');
    const routeName = 'submissions.filter';
    const routeType = window.location.search.split('type=')[1] ?? 'all';    
    
    const response = await axios.get(route(routeName), {
      params: {
        type: routeType, 
        search: search.value,
        sortBy: sortBy.value,
        sortDir: sortDir.value,
        limit: limit.value,
        page: page.value,
      }
    });

       console.log('[DEBUG] Fetched submissions:', response.data); // 👈 Add this line
    submissionLists.value = response.data.data;
    pagination.value = {
      ...response.data,
      data: undefined,
    };
  } finally {
    isLoading.value = false;
  }
};


const toggleSort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = column;
    sortDir.value = 'asc';
  }
};

// Refresh when search, sort, page, or limit changes
watch([search, sortBy, sortDir, page, limit], fetchSubmissions);

// Initial load
onMounted(() => fetchSubmissions());

const statusLabel = computed(() => {
  const params = new URLSearchParams(window.location.search);
  const type = params.get('type');

  switch (type) {
    case 'under-evaluation':
      return 'Under Evaluation';
    case 'drafts':
      return 'Drafts';
    case 'received':
      return 'Received';
    case 'for-revisions':
      return 'For Revisions';
    case 'approved':
      return 'Approved';
    case 'deferred':
      return 'Deferred';
    case 'disapproved':
      return 'Disapproved';
    default:
      return 'All Submissions';
  }
});


</script>

<template>
  <Head title="Submissions: Full Blown Proposals" />

  <div class="container mx-auto p-6">
    <h2 class="text-2xl font-bold mb-4">Submissions: {{ statusLabel }}</h2>


    <div class="mb-4 flex justify-between items-center gap-4">
      <input
        v-model="search"
        type="text"
        placeholder="Search by Proposal Title..."
        class="border border-gray-300 rounded px-4 py-2 w-full max-w-md"
      />
      <select v-model="limit" class="border border-gray-300 rounded px-5 py-2">
        <option :value="10">10</option>
        <option :value="25">25</option>
        <option :value="50">50</option>
      </select>
    </div>

    <div v-if="isLoading" class="text-gray-500">Loading submissions...</div>

    <table class="min-w-full bg-white shadow rounded">
      <thead>
        <tr class="bg-gray-100 text-left text-sm uppercase text-gray-600">
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('proposal_code')">
            Proposal Code
            <font-awesome-icon v-if="sortBy === 'proposal_code'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3" @click="toggleSort('public_title')">
            Project Title
            <font-awesome-icon v-if="sortBy === 'public_title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3" @click="toggleSort('program_title')">
            Program Title
            <font-awesome-icon v-if="sortBy === 'program_title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3" @click="toggleSort('implementing_agency')">
            Implementing Agency
            <font-awesome-icon v-if="sortBy === 'implementing_agency'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <!-- <th class="px-4 py-3">Site of Implementation</th> -->
          <th class="px-4 py-3" @click="toggleSort('project_leader')">
            Project Leader
            <font-awesome-icon v-if="sortBy === 'project_leader'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3" @click="toggleSort('cfp')">
            Call For Proposal
            <font-awesome-icon v-if="sortBy === 'cfp'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3" @click="toggleSort('date_submitted')">
            Date Submitted
            <font-awesome-icon v-if="sortBy === 'date_submitted'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3" @click="toggleSort('current_status')">
            Current Status
            <font-awesome-icon v-if="sortBy === 'current_status'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="submission in submissionLists" :key="submission.submission_id" class="border-t">
          <td class="px-4 py-2">{{ submission.submission_data?.proposal_code }}</td>
          <td class="px-4 py-2">{{ submission.submission_data?.public_title }}</td>
          <td class="px-4 py-2">{{ submission.program?.submission_data?.public_title }}</td>
          <td class="px-4 py-2">
            {{ submission.submission_data?.implementing_agency?.title }}
            <span v-if="submission.submission_data?.implementing_agency?.region">
              ({{ submission.submission_data?.implementing_agency?.region?.title }})
            </span>
          </td>
          <td class="px-4 py-2">
            {{ submission.project_lead?.first_name }}
            {{ submission.project_lead?.middle_name }}
            {{ submission.project_lead?.last_name }}
          </td>
          <td class="px-4 py-2">{{ submission.cfp?.title }}</td>
          <td class="px-4 py-2">
            {{ submission.submission_data?.date_submitted 
                ? new Date(submission.submission_data.date_submitted)
                    .toISOString()
                    .slice(0, 16)
                    .replace('T', ' ')
                : '' }}
          </td>
          <td class="px-4 py-2">{{ submission.current_status?.title }}</td>
          <td class="px-4 py-2">
            <div v-if="submission.current_status?.status_id == 1" class="flex gap-2">
              <Link :href="`/submissions/${submission.submission_id}/edit`" class="text-blue-500 hover:underline">Resume</Link>
              <Link :href="`/submissions/${submission.submission_id}/delete`" class="text-red-500 hover:underline">Delete</Link>
            </div>
            <div v-else ="submission.current_status?.status_id > 1" class="flex gap-2">
              <Link :href="`/submissions/${submission.submission_id}/view`" class="text-blue-500 hover:underline">View</Link>
              <Link :href="`/submissions/${submission.submission_id}/delete`" class="text-red-500 hover:underline">Delete</Link>
            </div>
          </td>
        </tr>
      </tbody>


    </table>

    <!-- Pagination -->
    <div class="mt-4 flex justify-between items-center text-sm text-gray-600">
      <span v-if="pagination.total">Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }}</span>
      <span v-else>No submissions found.</span>      <div class="flex gap-2">
        <button
          :disabled="page <= 1"
          @click="page--"
          class="px-3 py-1 border rounded hover:bg-gray-100"
        >
          Prev
        </button>
        <button
          :disabled="page >= pagination.last_page"
          @click="page++"
          class="px-3 py-1 border rounded hover:bg-gray-100"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>
