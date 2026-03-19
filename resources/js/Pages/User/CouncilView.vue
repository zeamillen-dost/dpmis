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

watch([sortBy, sortDir, page, limit], () => {
  fetchSubmissions()
})

watch(search, () => {
  page.value = 1
  fetchSubmissions()
})

watch(limit, () => {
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

    <div v-if="isLoading" class="text-gray-500">
      Loading submissions...
    </div>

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
            @click="toggleSort('public_title')"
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
          <td class="px-4 py-2 text-lg">
            {{ submission.proposal_code ?? '-' }}
          </td>

          <td class="px-4 py-2 text-blue-600 hover:underline text-lg">
            <Link :href="viewLink(submission)">
              {{ submission.public_title ?? '-' }}
            </Link>
          </td>

          <td class="px-4 py-2 text-lg">
            {{ submission.date_submitted ?? '-' }}
          </td>

          <td class="px-4 py-2 text-lg">
            <span :style="statusStyle(submission)">
              {{ submission.current_status_title ?? '-' }}
            </span>
          </td>

          <td class="px-4 py-2 text-lg">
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
          class="bg-red-600 text-white px-4 py-1 border rounded hover:bg-red-700 disabled:opacity-50"
        >
          Prev
        </button>

        <button
          :disabled="page >= pagination.last_page"
          @click="page++"
          class="bg-blue-600 text-white px-4 py-1 border rounded hover:bg-blue-700 disabled:opacity-50"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>