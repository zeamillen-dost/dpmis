<script setup>
import { Head, Link, usePage  } from '@inertiajs/vue3';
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
const inertiaPage = usePage() // <- the current Inertia page object
const isDraftPage = computed(() => inertiaPage.url.includes('type=drafts'))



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

      ///console.log('[DEBUG] Fetched submissions:', response.data); // 👈 Add this line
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

const deletingId = ref(null)

const deleteSubmission = async (item) => {
  const submissionId = item?.submission_id

  if (!submissionId) {
    alert('No submission ID found.')
    return
  }

  const title = item.submission_data?.public_title ?? 'this submission'

  const confirmed = window.confirm(
    `Are you sure you want to delete "${title}"?\n\nThis will delete permanently, then unlink it from the concept proposal.`
  )

  if (!confirmed) return

  deletingId.value = submissionId

  try {
    await axios.delete(route('submissions.deleteSubmissions', submissionId))

    await fetchSubmissions()
  } catch (error) {
    console.error(error)

    alert(
      error.response?.data?.message ||
      'Failed to delete submission. Please try again.'
    )
  } finally {
    deletingId.value = null
  }
}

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
            Proposal Leader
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
  <tr v-for="item in submissionLists" :key="item.submission_id" class="border-t">
    <!-- Proposal Code -->
    <td class="px-4 py-2">
      <template v-if="item.type === 'component' && item.parent">
        {{ item.parent.submission_data?.proposal_code ?? '-' }}
      </template>
      <template v-else>
        {{ item.submission_data?.proposal_code ?? '-' }}
      </template>
    </td>

    <!-- Project Title -->
    <td class="px-4 py-2 text-blue-600 hover:underline">
      <template v-if="item.type === 'component'">
        <Link :href="`/submissions/${item.submission_id}/${isDraftPage ? 'edit' : 'view'}`">
          {{ item.submission_data?.public_title ?? '-' }}
        </Link>
      </template>
      <template v-else>
        <span v-if="[1,3,5].includes(item.proposal_type)">-</span>
        <Link v-else :href="`/submissions/${item.submission_id}/view`">
          {{ item.submission_data?.public_title ?? '-' }}
        </Link>
      </template>
    </td>

    <!-- Program Title -->
    <td class="px-4 py-2 text-blue-600 hover:underline">
      <template v-if="[1,3,5].includes(item.proposal_type)">
        <Link :href="`/submissions/${item.submission_id}/${isDraftPage ? 'edit' : 'view'}`">
          {{ item.submission_data?.public_title ?? '-' }}
        </Link>
      </template>
      <template v-else-if="item.type === 'component' && item.parent">
        <Link :href="`/submissions/${item.parent.submission_id}/${isDraftPage ? 'edit' : 'view'}`">
          {{ item.parent.submission_data?.public_title ?? '-' }}
        </Link>
      </template>
      <template v-else>
        <span>-</span>
      </template>
    </td>

    <!-- Implementing Agency -->
    <td class="px-4 py-2">
      {{ item.submission_data?.implementing_agency?.title ?? '-' }}
      <span v-if="item.submission_data?.implementing_agency?.region?.title">
        ({{ item.submission_data.implementing_agency.region.title }})
      </span>
    </td>

    <!-- Proposal Leader -->
    <td class="px-4 py-2 leading-tight whitespace-normal">
      <!-- If it's a PROGRAM -->
      <template v-if="[1, 3, 5].includes(item.proposal_type)">
        <strong>Program Leader:</strong>
        {{
          item.user
            ? (
                item.user.name ||
                `${item.user.first_name ?? ''} ${item.user.last_name ?? ''}`.trim() ||
                '-'
              )
            : '-'
        }}
      </template>

      <!-- If it's a COMPONENT PROJECT with a parent program -->
      <template v-else-if="item.type === 'component' && item.parent">
        <div>
          <strong>Program Leader:</strong>
          {{
            item.parent.user
              ? (
                  item.parent.user.name ||
                  `${item.parent.user.first_name ?? ''} ${item.parent.user.last_name ?? ''}`.trim() ||
                  '-'
                )
              : '-'
          }}
        </div>
        <div>
          <strong>Project Leader:</strong>
          {{
            item.user
              ? (
                  item.user.name ||
                  `${item.user.first_name ?? ''} ${item.user.last_name ?? ''}`.trim() ||
                  '-'
                )
              : '-'
          }}
        </div>
      </template>

      <!-- If it's a STANDALONE PROJECT -->
      <template v-else>
        <strong>Project Leader:</strong>
        {{
          item.user
            ? (
                item.user.name ||
                `${item.user.first_name ?? ''} ${item.user.last_name ?? ''}`.trim() ||
                '-'
              )
            : '-'
        }}
      </template>
    </td>


    <!-- Call for Proposal -->
    <td class="px-4 py-2">{{ item.cfp?.title ?? '-' }}</td>

    <!-- Date Submitted -->
    <td class="px-4 py-2">
      {{
        item.submission_data?.date_submitted
          ? new Date(item.submission_data.date_submitted)
              .toISOString()
              .slice(0,16)
              .replace('T',' ')
          : '-'
      }}
    </td>

    <!-- Status -->
    <td class="px-4 py-2">{{ item.current_status?.title ?? '-' }}</td>

    <!-- Action -->
    <td class="px-4 py-2">
      <Link
        :href="`/submissions/${item.submission_id}/${item.current_status?.status_id === 1 ? 'edit' : 'view'}`"
        class="text-blue-600 hover:underline"
      >
        {{ item.current_status?.status_id === 1 ? 'Resume' : 'View' }}
      </Link>
      <button
        type="button"
        @click="deleteSubmission(item)"
        :disabled="deletingId === item.submission_id"
        class="text-red-500 hover:underline ml-2 disabled:opacity-50 disabled:cursor-not-allowed"
      >
        {{ deletingId === item.submission_id ? 'Deleting...' : 'Delete' }}
      </button>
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
