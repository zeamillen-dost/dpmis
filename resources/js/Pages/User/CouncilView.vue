<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { Link, Head, usePage } from '@inertiajs/vue3'
import axios from 'axios'

const props = defineProps({
  type: String,
  council: String,
  submissions: Object,
  auth: Object,
  errors: Object,
  impersonator_id: [String, Number, null],
})

const pageProps = usePage().props

const search = ref('')
const sortBy = ref('date_submitted')
const sortDir = ref('desc')
const page = ref(1)
const limit = ref(10)
const isLoading = ref(false)

const submissionLists = ref([])
const pagination = ref({})

const initialized = ref(false)

const statusLabel = computed(() =>
  props.type?.toUpperCase().replace(/-/g, ' ') || 'ALL SUBMISSIONS'
)

/**
 * Initial load from Inertia props
 */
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

  initialized.value = true
})

/**
 * Fetch submissions via AJAX
 */
const fetchSubmissions = async () => {
  isLoading.value = true

  try {
    const response = await axios.get('/council/proposals/view', {
      params: {
        type: props.type,
        council: props.council,
        search: search.value,
        sortBy: sortBy.value,
        sortDir: sortDir.value,
        page: page.value,
        perPage: limit.value,
      }
    })

    submissionLists.value = response.data.data

    pagination.value = {
      total: response.data.total,
      from: response.data.from,
      to: response.data.to,
      last_page: response.data.last_page,
    }

  } catch (err) {
    console.error('[CouncilProposalsView.vue] Failed to fetch proposals:', err)
  } finally {
    isLoading.value = false
  }
}

/**
 * Watch filters but skip first load
 */
watch([search, sortBy, sortDir, page, limit], () => {
  if (!initialized.value) return
  fetchSubmissions()
})

/**
 * Reset page when searching
 */
watch(search, () => {
  page.value = 1
})

const toggleSort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = column
    sortDir.value = 'asc'
  }
}

/**
 * UI helpers
 */
function hexToRgb(hex) {
  if (!hex) return null
  let h = hex.replace('#', '').trim()

  if (h.length === 3) {
    h = h.split('').map(c => c + c).join('')
  }

  if (h.length !== 6) return null

  const num = parseInt(h, 16)

  return {
    r: (num >> 16) & 255,
    g: (num >> 8) & 255,
    b: num & 255
  }
}

function getTextColor(bgHex) {
  const rgb = hexToRgb(bgHex)
  if (!rgb) return '#111827'

  const luminance =
    (0.2126 * rgb.r +
     0.7152 * rgb.g +
     0.0722 * rgb.b) / 255

  return luminance > 0.55 ? '#111827' : '#FFFFFF'
}

function statusStyle(submission) {
  const bg = submission.current_status_legend || '#E5E7EB'

  return {
    backgroundColor: bg,
    color: getTextColor(bg),
    padding: '4px 10px',
    borderRadius: '9999px',
    fontWeight: '600',
    display: 'inline-block',
    lineHeight: '1.2',
    fontSize: '0.95rem',
  }
}

function hasReferenceId(val) {
  return val !== null &&
         val !== undefined &&
         val !== '' &&
         Number(val) !== 0
}

const displaySubmissions = computed(() => {
  return (submissionLists.value || []).filter(
    s => !hasReferenceId(s.reference_id)
  )
})

/**
 * Concept view link
 */
const viewLink = (c) => {

  // FULLBLOWN proposal
  if (c.submission_id) {
    return `/submissions/${c.submission_id}/view`
  }

  // CONCEPT proposal
  if (c.concept_id) {
    return `/concept/${c.concept_id}/view`
  }

  return '#'
}
</script>

<template>
  <Head :title="`Council Proposals: ${statusLabel}`" />

  <div class="w-full px-6">
    <br /><br />

    <h2 class="text-2xl font-bold mb-4">
      Council Proposals: {{ statusLabel }}

      <span
        v-if="props.council"
        class="text-sm font-semibold text-gray-600 ml-2"
      >
        ({{ props.council.toUpperCase() }})
      </span>
    </h2>

    <!-- Search + PerPage -->
    <div class="mb-4 flex justify-end items-center gap-4">
      <div class="flex gap-2">

        <input
          v-model="search"
          type="text"
          placeholder="Search by Proposal Title / Code..."
          class="border border-gray-300 rounded px-4 py-2 w-full max-w-md"
        />

        <select
          v-model="limit"
          class="border border-gray-300 rounded px-5 py-2"
        >
          <option :value="10">10</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
        </select>

      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="text-gray-500">
      Loading submissions...
    </div>

    <!-- Table -->
    <table class="min-w-full bg-white shadow rounded">

      <thead>
        <tr class="bg-blue-200 text-left text-lg uppercase text-black-600">

          <th
            class="px-4 py-3 cursor-pointer"
            @click="toggleSort('proposal_code')"
          >
            Proposal Code
          </th>

          <th
            class="px-4 py-3 cursor-pointer"
            @click="toggleSort('project_title')"
          >
            Proposal Title
          </th>

          <th
            class="px-4 py-3 cursor-pointer"
            @click="toggleSort('date_submitted')"
          >
            Date Submitted
          </th>

          <th
            class="px-4 py-3 cursor-pointer"
            @click="toggleSort('current_status')"
          >
            Current Status
          </th>

          <th class="px-4 py-3">
            Action
          </th>

        </tr>
      </thead>

      <tbody>

        <tr
          v-for="submission in displaySubmissions"
         :key="submission.submission_id || submission.concept_id"
          class="border-t"
        >

          <!-- Proposal Code -->
          <td class="px-4 py-2 text-lg">
            {{ submission.proposal_code ?? '-' }}
          </td>

          <!-- Proposal Title -->
          <td class="px-4 py-2 text-blue-600 hover:underline text-lg">
            <Link :href="viewLink(submission)">
              {{ submission.public_title ?? '-' }}
            </Link>
          </td>

          <!-- Date Submitted -->
          <td class="px-4 py-2 text-lg">
            {{ submission.date_submitted ?? '-' }}
          </td>

          <!-- Current Status -->
          <td class="px-4 py-2 text-lg">
            <span :style="statusStyle(submission)">
              {{ submission.current_status_title ?? '-' }}
            </span>
          </td>

          <!-- Action -->
          <td class="px-4 py-2 text-lg">
            <Link
              :href="viewLink(submission)"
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
        Showing {{ pagination.from }}
        to {{ pagination.to }}
        of {{ pagination.total }}
      </span>

      <span v-else>
        No submissions found.
      </span>

      <div class="flex gap-2">

        <button
          :disabled="page <= 1"
          @click="page--"
          class="bg-red-600 text-white px-4 py-1 border rounded hover:bg-gray-100 disabled:opacity-50"
        >
          Prev
        </button>

        <button
          :disabled="page >= pagination.last_page"
          @click="page++"
          class="bg-blue-600 text-white px-4 py-1 border rounded hover:bg-gray-100 disabled:opacity-50"
        >
          Next
        </button>

      </div>

    </div>

  </div>
</template>