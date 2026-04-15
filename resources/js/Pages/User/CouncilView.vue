<script setup>
import { ref, computed, watch } from 'vue'
import { Link, Head, usePage, router } from '@inertiajs/vue3'

const props = defineProps({
  type: String,
  section: {
    type: String,
    default: 'concept',
  },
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
const page = ref(props.submissions?.current_page || 1)
const limit = ref(props.submissions?.per_page || 10)
const isLoading = ref(false)

let searchTimer = null

const statusLabel = computed(() =>
  props.type?.toUpperCase().replace(/-/g, ' ') || 'ALL SUBMISSIONS'
)

const submissionLists = computed(() => props.submissions?.data || [])

const pagination = computed(() => ({
  total: props.submissions?.total || 0,
  from: props.submissions?.from || 0,
  to: props.submissions?.to || 0,
  last_page: props.submissions?.last_page || 1,
}))

function fetchSubmissions() {
  isLoading.value = true

  router.get('/council/proposals/view', {
    type: props.type,
    section: props.section,
    council: props.council,
    search: search.value,
    sortBy: sortBy.value,
    sortDir: sortDir.value,
    page: page.value,
    perPage: limit.value,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onFinish: () => {
      isLoading.value = false
    }
  })
}

watch([sortBy, sortDir], () => {
  page.value = 1
  fetchSubmissions()
})

watch(page, () => {
  fetchSubmissions()
})

watch(limit, () => {
  page.value = 1
  fetchSubmissions()
})

watch(search, () => {
  page.value = 1

  if (searchTimer) {
    clearTimeout(searchTimer)
  }

  searchTimer = setTimeout(() => {
    fetchSubmissions()
  }, 350)
})

const toggleSort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = column
    sortDir.value = 'asc'
  }
}

function sortIndicator(column) {
  if (sortBy.value !== column) return ''
  return sortDir.value === 'asc' ? ' ▲' : ' ▼'
}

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
    fontSize: '0.875rem',
    whiteSpace: 'normal',
  }
}

function hasReferenceId(val) {
  return val !== null &&
         val !== undefined &&
         val !== '' &&
         Number(val) !== 0
}

const displaySubmissions = computed(() => {
  return submissionLists.value.filter(
    s => !hasReferenceId(s.reference_id)
  )
})

const viewLink = (c) => {
  if (c.submission_id) {
    return `/submissions/${c.submission_id}/view`
  }

  if (c.concept_id) {
    return `/concept/${c.concept_id}/view`
  }

  return '#'
}
</script>

<template>
  <Head :title="`Council Proposals: ${statusLabel}`" />

  <div class="w-full px-6 py-6">
    <h2 class="text-2xl font-bold mb-5">
      Council Proposals: {{ statusLabel }}
      <span
        v-if="props.council"
        class="text-sm font-semibold text-gray-600 ml-2"
      >
        ({{ props.council.toUpperCase() }})
      </span>
    </h2>

    <!-- Toolbar -->
    <div class="mb-4 flex flex-wrap items-end justify-start gap-3 rounded-lg bg-white p-4 shadow">
      <div class="flex flex-col">
        <label class="text-sm font-medium text-gray-700 mb-1">Search</label>
        <input
          v-model="search"
          type="text"
          placeholder="Search by Proposal Title / Code..."
          class="border border-gray-300 rounded px-4 py-2 w-[320px] md:w-[420px] lg:w-[520px]"
        />
      </div>

      <div class="flex flex-col">
        <label class="text-sm font-medium text-gray-700 mb-1">Sort By</label>
        <select
          v-model="sortBy"
          class="border border-gray-300 rounded px-4 py-2 min-w-[180px]"
        >
          <option value="date_submitted">Date Submitted</option>
          <option value="proposal_code">Proposal Code</option>
          <option value="public_title">Proposal Title</option>
          <option value="current_status">Current Status</option>
        </select>
      </div>

      <div class="flex flex-col">
        <label class="text-sm font-medium text-gray-700 mb-1">Direction</label>
        <select
          v-model="sortDir"
          class="border border-gray-300 rounded px-4 py-2 min-w-[140px]"
        >
          <option value="asc">Ascending</option>
          <option value="desc">Descending</option>
        </select>
      </div>

      <div class="flex flex-col">
        <label class="text-sm font-medium text-gray-700 mb-1">Show</label>
        <select
          v-model="limit"
          class="border border-gray-300 rounded px-4 py-2 min-w-[90px]"
        >
          <option :value="10">10</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
        </select>
      </div>
    </div>

    <div v-if="isLoading" class="mb-3 text-gray-500">
      Loading submissions...
    </div>

    <!-- Table -->
    <div class="overflow-x-auto rounded-lg bg-white shadow">
      <table class="min-w-full table-fixed">
        <colgroup>
          <col style="width: 12%" />
          <col style="width: 56%" />
          <col style="width: 12%" />
          <col style="width: 14%" />
          <col style="width: 6%" />
        </colgroup>

        <thead>
          <tr class="bg-blue-200 text-left text-sm uppercase text-black">
            <th
              class="px-4 py-3 cursor-pointer font-semibold"
              @click="toggleSort('proposal_code')"
            >
              Proposal Code{{ sortIndicator('proposal_code') }}
            </th>

            <th
              class="px-4 py-3 cursor-pointer font-semibold"
              @click="toggleSort('public_title')"
            >
              Proposal Title{{ sortIndicator('public_title') }}
            </th>

            <th
              class="px-4 py-3 cursor-pointer font-semibold"
              @click="toggleSort('date_submitted')"
            >
              Date Submitted{{ sortIndicator('date_submitted') }}
            </th>

            <th
              class="px-4 py-3 cursor-pointer font-semibold"
              @click="toggleSort('current_status')"
            >
              Current Status{{ sortIndicator('current_status') }}
            </th>

            <th class="px-4 py-3 font-semibold text-center">
              Action
            </th>
          </tr>
        </thead>

        <tbody>
          <tr
            v-for="submission in displaySubmissions"
            :key="submission.submission_id || submission.concept_id"
            class="border-t hover:bg-gray-50"
          >
            <td class="px-4 py-3 text-sm align-top break-words">
              {{ submission.proposal_code ?? '-' }}
            </td>

            <td class="px-4 py-3 align-top">
              <Link
                :href="viewLink(submission)"
                class="text-blue-600 hover:underline text-sm leading-6 break-words whitespace-normal block"
              >
                {{ submission.public_title ?? '-' }}
              </Link>
            </td>

            <td class="px-4 py-3 text-sm align-top whitespace-nowrap">
              {{ submission.date_submitted ?? '-' }}
            </td>

            <td class="px-4 py-3 text-sm align-top">
              <span :style="statusStyle(submission)">
                {{ submission.current_status_title ?? '-' }}
              </span>
            </td>

            <td class="px-4 py-3 text-sm align-top text-center whitespace-nowrap">
              <Link
                :href="viewLink(submission)"
                class="text-blue-600 hover:underline"
              >
                View
              </Link>
            </td>
          </tr>

          <tr v-if="!displaySubmissions.length">
            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
              No submissions found.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex flex-wrap justify-between items-center gap-3 text-sm">
      <span v-if="pagination.total > 0" class="text-red-600 font-medium">
        Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }}
      </span>

      <span v-else class="text-gray-500">
        No submissions found.
      </span>

      <div class="flex gap-2">
        <button
          :disabled="page <= 1"
          @click="page--"
          class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 disabled:opacity-50"
        >
          Prev
        </button>

        <button
          :disabled="page >= pagination.last_page"
          @click="page++"
          class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>