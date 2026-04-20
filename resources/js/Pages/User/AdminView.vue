<script setup>
import { ref, computed, watch, onMounted, reactive} from 'vue'
import { router } from '@inertiajs/vue3'
import { Link } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import axios from 'axios'
import ForwardProposalButton from '@/Components/ForwardProposalButton.vue' // 🆕 your button component
  import Swal from 'sweetalert2';


const props = defineProps({
  type: String,
  submissions: Object,
  auth: Object,
  errors: Object,
  impersonator_id: [String, Number, null],
   filters: { type: Object, default: () => ({}) },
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

watch(
  () => props.submissions,
  (val) => {
    if (!val) return

    submissionLists.value = val.data || []
    pagination.value = {
      total: val.total ?? 0,
      from: val.from ?? 0,
      to: val.to ?? 0,
      last_page: val.last_page ?? 1,
    }
  },
  { immediate: true, deep: true }
)


const fetchSubmissions = async () => {
  isLoading.value = true
  try {
    const response = await axios.get('/admin/proposals/view', {
      params: {
        type: props.type,

        // ✅ use your Joomla-style filter state
        search: filter.search,
        call_proposal_id: filter.call_proposal_id,
        current_status: filter.current_status,

        // ✅ THIS is your leader dropdown
        user_id: filter.user_id,

        implementing_agency_id: filter.implementing_agency_id,
        cfp_agency: filter.cfp_agency,
        evaluating_agency: filter.evaluating_agency,
        region_id: filter.region_id,

        sortBy: filter.sortBy,
        sortDir: filter.sortDir,

        page: page.value,
        perPage: filter.perPage,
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
    console.error('[AdminView.vue] Failed to fetch proposals:', err)
  } finally {
    isLoading.value = false
  }
}

const toggleSort = (column) => {
  if (filter.sortBy === column) {
    filter.sortDir = filter.sortDir === 'asc' ? 'desc' : 'asc'
  } else {
    filter.sortBy = column
    filter.sortDir = 'asc'
  }
  applyFilters()
}

// --- Added checkbox selection and council forwarding logic ---
const userRoleIds = computed(() => props.auth?.user?.roles?.map(r => r.role_id) || []) // 🆕
const canDisapprove = computed(() => userRoleIds.value.some(id => [1, 3, 8].includes(id))) // 🆕
const isAdmin = computed(() => userRoleIds.value.includes(1))

const selectedIds = ref([])
const selectAll = ref(false)

function toggleSelectAll() {
  if (selectAll.value) {
    selectedIds.value = displaySubmissions.value.map(
      (p) => p.submission_id ?? p.concept_id
    )

  } else {
    selectedIds.value = []
  }
}



async function getCouncilToken(code) {
  const { data } = await axios.get(`/councils/${code}/oauth-token`)
  if (!data?.ok) throw new Error(data?.message || 'Token request failed.')
  return data
}


// COUNCIL MAP
const COUNCIL_MAP = {
  1: "NRCP",
  2: "PCAARRD",
  3: "PCIEERD",
  4: "PCHRD"
};

// AUTO FORWARD HANDLER
async function autoForwardSelected() {
  if (!selectedIds.value.length) {
    Swal.fire("No Selection", "Please select at least one proposal.", "warning");
    return;
  }

  Swal.fire({
    title: "Forwarding...",
    text: "Please wait while proposals are being forwarded.",
    allowOutsideClick: false,
    allowEscapeKey: false,
    didOpen: () => Swal.showLoading()
  });

  try {
    // LOOP THROUGH EACH SELECTED PROPOSAL
    for (const id of selectedIds.value) {
      const submission = submissionLists.value.find(
        s =>
          s.submission_id === id ||
          s.concept_id === id
      );

      if (!submission) continue;

      // GET CALL PROPOSAL AGENCY ID
      const agencyId =
        submission.call_proposal_agency_id ??
        submission.call_proposal?.agency_id ??
        null;

      if (!agencyId || !COUNCIL_MAP[agencyId]) {
        console.warn(`❌ Missing or invalid agency_id for concept_id ${id}`);
        continue;
      }

      const council = COUNCIL_MAP[agencyId];

      // OPTIONAL TOKEN PRECHECK
      await getCouncilToken(council);

      const payload = {
        council,
        concept_id: submission.concept_id ?? submission.submission_id,
        remarks: `Auto-forwarded via AdminView based on call proposal agency_id = ${agencyId}`,
        debug: false
      };

      console.log("📤 Sending payload:", payload);

      const { data } = await axios.post("/forward-proposal", payload);

      console.log("✔️ Response:", data);
    }

    Swal.close();
    Swal.fire(
      "Success",
      "Selected proposals were forwarded to their designated councils.",
      "success"
    );

    await fetchSubmissions();
  } catch (err) {
    Swal.close();
    console.error(err);
    Swal.fire(
      "Error",
      err.response?.data?.message || err.message,
      "error"
    );
  }
}

//Disapprove proposal
async function disapproveSelected() {
  if (!selectedIds.value.length) {
    Swal.fire(
      'No Selection',
      'Please select at least one proposal to disapprove.',
      'warning'
    )
    return
  }

  const confirm = await Swal.fire({
    title: 'Disapprove Proposal(s)?',
    text: 'This action will mark the selected proposal(s) as Disapproved.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626', // red-600
    confirmButtonText: 'Yes, Disapprove',
  })

  if (!confirm.isConfirmed) return

  try {
    Swal.fire({
      title: 'Processing...',
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading(),
    })

    await axios.post('/admin/proposals/disapprove', {
      ids: selectedIds.value,
      status_id: 15,
    })

    Swal.fire(
      'Disapproved',
      'Selected proposal(s) have been disapproved.',
      'success'
    )

    selectedIds.value = []
    selectAll.value = false

    await fetchSubmissions()
  } catch (err) {
    console.error(err)
    Swal.fire(
      'Error',
      err.response?.data?.message || 'Failed to disapprove proposals.',
      'error'
    )
  }
}


function hexToRgb(hex) {
  if (!hex) return null
  let h = hex.replace('#', '').trim()
  if (h.length === 3) h = h.split('').map(c => c + c).join('')
  if (h.length !== 6) return null
  const num = parseInt(h, 16)
  return { r: (num >> 16) & 255, g: (num >> 8) & 255, b: num & 255 }
}

function getTextColor(bgHex) {
  const rgb = hexToRgb(bgHex)
  if (!rgb) return '#111827' // gray-900
  // relative luminance / contrast heuristic
  const luminance = (0.2126 * rgb.r + 0.7152 * rgb.g + 0.0722 * rgb.b) / 255
  return luminance > 0.55 ? '#111827' : '#FFFFFF'
}

function statusStyle(submission) {
  const bg = submission.current_status_legend || '#E5E7EB' // gray-200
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
  return val !== null && val !== undefined && val !== '' && Number(val) !== 0
}

function isProgramProposal(submission) {
  return [1, 3, 5].includes(Number(submission?.proposal_type))
}

const roleIds = computed(() =>
  (props.auth?.user?.roles || []).map(r => Number(r.role_id))
)

const isPureProponent = computed(() =>
  roleIds.value.includes(2) && roleIds.value.length === 1
)

const displaySubmissions = computed(() => {
  let rows = submissionLists.value || []

  if (!filter.search?.trim()) {
    rows = rows.filter(s => !isProgramProposal(s))
  }

  if (isPureProponent.value) {
    rows = rows.filter(s => !hasReferenceId(s.reference_id))
  }

  return rows
})


// ✅ filter state
const filter = reactive({
  search: props.filters?.search ?? '',
  call_proposal_id: props.filters?.call_proposal_id ?? '',
  current_status: props.filters?.current_status ?? '',
  user_id: props.filters?.user_id ?? '',
  implementing_agency_id: props.filters?.implementing_agency_id ?? '',
  cfp_agency: props.filters?.cfp_agency ?? '',
  evaluating_agency: props.filters?.evaluating_agency ?? '',
  region_id: props.filters?.region_id ?? '',
  sortBy: props.filters?.sortBy ?? 'date_submitted',
  sortDir: props.filters?.sortDir ?? 'desc',
  perPage: props.filters?.perPage ?? 10,
})

// ✅ dropdown options (loaded via simple API calls)
const options = reactive({
  callProposals: [],
  statuses: [],
  leaders: [],
  agencies: [],
  regions: [],
})

// ✅ load libraries
const loadFilters = async () => {
  const { data } = await axios.get('/admin/proposals/filter-options')

  options.callProposals = data.callProposals
  options.statuses = data.statuses
  options.agencies = data.agencies
  options.leaders = data.leaders
  options.regions = data.regions || []
}


loadFilters()

const queryPayload = computed(() => {
  const uiDir = filter.sortDir || 'desc'

  // 🔁 Flip meaning based on your UX requirement
  const apiDir = uiDir === 'desc' ? 'asc' : 'desc'

  return {
    type: props.type,
    page: page.value,

    search: filter.search || undefined,
    call_proposal_id: filter.call_proposal_id || undefined,
    current_status: filter.current_status || undefined,
    user_id: filter.user_id || undefined,
    implementing_agency_id: filter.implementing_agency_id || undefined,
    cfp_agency: filter.cfp_agency || undefined,
    evaluating_agency: filter.evaluating_agency || undefined,
    region_id: filter.region_id || undefined,
    sortBy: filter.sortBy || undefined,
    sortDir: apiDir, // ✅ send flipped value
    perPage: filter.perPage || 10,
  }
})



const applyFilters = () => {
  router.get('/admin/proposals/view', queryPayload.value, {
    preserveScroll: true,
    preserveState: true,
    replace: true,
  })
}

const resetFilters = () => {
  filter.search = ''
  filter.call_proposal_id = ''
  filter.current_status = ''
  filter.user_id = ''
  filter.implementing_agency_id = ''
  filter.cfp_agency = ''
  filter.evaluating_agency = ''
    filter.region_id = ''
  filter.sortBy = 'date_submitted'
  filter.sortDir = 'desc'
  filter.perPage = 10

  applyFilters()
}

// ✅ auto-run when dropdown changes (optional)
// If you want ONLY Apply button, remove this watch.
watch(
  () => [
    filter.call_proposal_id,
    filter.current_status,
    filter.user_id,
    filter.implementing_agency_id,
    filter.cfp_agency,
    filter.evaluating_agency,
    filter.region_id,
    filter.sortBy,
    filter.sortDir,
    filter.perPage,
  ],
  () => applyFilters()
)

const isNewConceptReceived = computed(() => props.type === 'new-concept-received')

function csvEscape(val) {
  if (val === null || val === undefined) return ''
  const s = String(val).replace(/\r?\n/g, ' ') // keep 1 line per row
  // wrap in quotes if it contains comma, quote, or newline
  if (/[",\n]/.test(s)) return `"${s.replace(/"/g, '""')}"`
  return s
}

function buildExportRows(list) {
  return (list || []).map((s) => {
    const isComponent = hasReferenceId(s.reference_id)

    const projectTitle = s.project_title ?? '-'
    const programTitle = isComponent ? (s.program_title ?? '-') : '-'

    let leaderText = ''
    if (isComponent) {
      leaderText =
        `Program Leader: ${s.program_leader_name ?? '-'} | ` +
        `Project Leader: ${s.submitter_name ?? '-'}`
    } else {
      leaderText = `Project Leader: ${s.submitter_name ?? '-'}`
    }

    return [
      s.proposal_code ?? '-',
      projectTitle,
      programTitle,
      s.implementing_agency_title ?? '-',
      s.region_titles ?? '-',
      leaderText,
      s.call_proposal_title ?? '-',
      s.date_submitted ?? '-',
      s.current_status_title ?? '-',
    ]
  })
}

async function exportAllMatchingToExcel() {
  try {
    Swal.fire({
      title: 'Exporting...',
      html: 'Preparing export...',
      allowOutsideClick: false,
      allowEscapeKey: false,
      didOpen: () => Swal.showLoading(),
    })

    // ✅ use the same filters you already send to the table
    const baseParams = { ...queryPayload.value }

    // we will control page/perPage in the loop
    delete baseParams.page

    const PER_PAGE = 1000 // you can set 500 if server is slow
    let currentPage = 1
    let lastPage = 1
    let allRows = []

    while (currentPage <= lastPage) {
      Swal.update({
        html: `Fetching page ${currentPage} of ${lastPage}...`,
      })

      const res = await axios.get('/admin/proposals/view', {
        params: {
          ...baseParams,
          page: currentPage,
          perPage: PER_PAGE,
        },
        // ✅ ensure controller returns JSON paginator
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
        },
      })

      const payload = res.data || {}
      const rows = payload.data || []

      allRows = allRows.concat(rows)
      lastPage = payload.last_page || 1
      currentPage++
    }

    // ✅ keep consistent with your UI: hide component projects (reference_id)
    // ✅ keep consistent with your UI: remove program rows
    allRows = (allRows || []).filter(s => !isProgramProposal(s))

    // ✅ preserve your pure proponent rule
    if (isPureProponent.value) {
      allRows = allRows.filter(s => !hasReferenceId(s.reference_id))
    }
    // ✅ reuse your CSV builder
    const rows = buildExportRows(allRows)

    const headers = [
      'Proposal Code',
      'Project Title',
      'Program Title',
      'Implementing Agency',
      'Region',
      'Proposal Leader',
      'Call for Proposal',
      'Date Submitted',
      'Current Status',
    ]

    const csvLines = [
      headers.map(csvEscape).join(','),
      ...rows.map((r) => r.map(csvEscape).join(',')),
    ]

    const csv = '\ufeff' + csvLines.join('\r\n')
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)

    const d = new Date()
    const yyyy = d.getFullYear()
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const dd = String(d.getDate()).padStart(2, '0')

    const filename = `Submissions_${props.type || 'all'}_${yyyy}-${mm}-${dd}.csv`

    const link = document.createElement('a')
    link.href = url
    link.download = filename
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(url)

    Swal.close()
    Swal.fire('Done', `Exported ${allRows.length} rows.`, 'success')
  } catch (err) {
    Swal.close()
    Swal.fire('Error', err.response?.data?.message || err.message || 'Export failed.', 'error')
  }
}
// 🆕 UI toggles
const showAdvanced = ref(false)
const showActions = ref(false)

function toggleAdvanced() {
  showAdvanced.value = !showAdvanced.value
}

function toggleActions() {
  showActions.value = !showActions.value
}

// 🆕 compact region display
function formatRegionShort(submission) {
  const raw = (submission?.region_titles || '').trim()
  if (!raw) return '-'

  const parts = raw.split(',').map(s => s.trim()).filter(Boolean)
  if (parts.length <= 1) return parts[0] || '-'

  return `${parts[0]} (+${parts.length - 1})`
}

function hasValidId(val) {
  return val !== null && val !== undefined && val !== '' && Number(val) > 0
}

function normalizeProposalCode(code) {
  return String(code || '').trim().toUpperCase()
}

function isConceptRow(submission) {
  return normalizeProposalCode(submission?.proposal_code).startsWith('CP-')
}

function extractIdFromProposalCode(code) {
  const normalized = String(code || '').trim()
  if (!normalized) return null

  const parts = normalized.split('-')
  const lastPart = parts[parts.length - 1]

  return hasValidId(lastPart) ? Number(lastPart) : null
}

function getConceptIdForRoute(submission) {
  if (hasValidId(submission?.concept_id)) {
    return Number(submission.concept_id)
  }

  // fallback: derive from CP proposal code
  if (isConceptRow(submission)) {
    return extractIdFromProposalCode(submission?.proposal_code)
  }

  return null
}

function getSubmissionIdForRoute(submission) {
  if (hasValidId(submission?.submission_id)) {
    return Number(submission.submission_id)
  }

  return null
}

function getMainViewLink(submission) {
  // proposal_code is the source of truth
  if (isConceptRow(submission)) {
    const conceptId = getConceptIdForRoute(submission)
    return conceptId ? `/concept/${conceptId}/view` : '#'
  }

  const submissionId = getSubmissionIdForRoute(submission)
  if (submissionId) {
    return `/submissions/${submissionId}/view`
  }

  return '#'
}

function getProgramViewLink(submission) {
  // if the program title belongs to a concept flow, go to concept route
  if (hasReferenceId(submission?.reference_id)) {
    return isConceptRow(submission)
      ? `/concept/${submission.reference_id}/view`
      : `/submissions/${submission.reference_id}/view`
  }

  if (isConceptRow(submission)) {
    const conceptId = getConceptIdForRoute(submission)
    return conceptId ? `/concept/${conceptId}/view` : '#'
  }

  const submissionId = getSubmissionIdForRoute(submission)
  return submissionId ? `/submissions/${submissionId}/view` : '#'
}
</script>
<template>
  <Head :title="`Submissions: ${statusLabel}`" />

  <div class="w-full px-6"><br /><br />
    <h2 class="text-2xl font-bold mb-4">Submissions: {{ statusLabel }}</h2>

<!-- 💠 Cleaner: Search + Actions + Basic Filters -->
<div class="mb-4 bg-white border rounded p-4 shadow-sm">

  <!-- Row 1: Search + Actions -->
  <div class="flex flex-col lg:flex-row lg:items-center gap-3">

    <!-- Search -->
    <div class="flex gap-2 w-full">
      <input
        v-model="filter.search"
        @keyup.enter="applyFilters"
        type="text"
        placeholder="Search title, code, leader, agency..."
        class="border border-gray-300 rounded px-4 py-2 w-full"
      />

      <button
        @click="applyFilters"
        class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 whitespace-nowrap"
      >
        Apply
      </button>

      <!-- Actions dropdown (instead of crowding buttons) -->
      <div class="relative">
        <button
          @click="toggleActions"
          class="bg-gray-800 text-white px-4 py-2 rounded hover:bg-gray-900 whitespace-nowrap"
        >
          Actions ▾
        </button>

        <div
          v-if="showActions"
          class="absolute right-0 mt-2 w-48 bg-white border rounded shadow-lg z-50"
        >
        <button
          @click="exportAllMatchingToExcel(); showActions=false"
          class="w-full text-left px-4 py-2 hover:bg-gray-100"
        >
          Export to Excel
        </button>

          <button
            @click="resetFilters(); showActions=false"
            class="w-full text-left px-4 py-2 hover:bg-gray-100"
          >
            Reset Filters
          </button>
        </div>
      </div>
    </div>

    <!-- Advanced toggle -->
    <button
      @click="toggleAdvanced"
      class="border border-gray-300 px-4 py-2 rounded hover:bg-gray-100 whitespace-nowrap"
    >
      {{ showAdvanced ? 'Hide Advanced' : 'Advanced Filters' }}
    </button>
  </div>

  <!-- Row 2: BASIC filters (always visible) -->
  <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
    <!-- Call for Proposal -->
    <select v-model="filter.call_proposal_id" class="border border-gray-300 rounded px-3 py-2">
      <option value="">All CFP</option>
      <option v-for="c in options.callProposals" :key="c.call_proposal_id" :value="c.call_proposal_id">
        {{ c.title }}
      </option>
    </select>

    <!-- Status -->
    <select v-model="filter.current_status" class="border border-gray-300 rounded px-3 py-2">
      <option value="">All Status</option>
      <option v-for="s in options.statuses" :key="s.status_id" :value="s.status_id">
        {{ s.title }}
      </option>
    </select>

    <!-- Region -->
    <select v-model="filter.region_id" class="border border-gray-300 rounded px-3 py-2">
      <option value="">All Regions</option>
      <option v-for="r in options.regions" :key="r.region_id" :value="r.region_id">
        {{ r.title }}
      </option>
    </select>
  </div>

  <!-- Row 3: ADVANCED filters (collapsible) -->
  <div v-show="showAdvanced" class="mt-4 grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-3">

    <!-- Leader -->
    <select v-model="filter.user_id" class="border border-gray-300 rounded px-3 py-2">
      <option value="">All Leaders</option>
      <option v-for="u in options.leaders" :key="u.id" :value="u.id">
        {{ u.name }}
      </option>
    </select>

    <!-- Implementing Agency -->
    <select v-model="filter.implementing_agency_id" class="border border-gray-300 rounded px-3 py-2">
      <option value="">All Agencies</option>
      <option v-for="a in options.agencies" :key="a.agency_id" :value="a.agency_id">
        {{ a.title }}
      </option>
    </select>

    <!-- CFP Agency -->
    <select v-model="filter.cfp_agency" class="border border-gray-300 rounded px-3 py-2">
      <option value="">All CFP Agencies</option>
      <option value="0">DOST Central / S4CP</option>
      <option v-for="a in options.agencies" :key="a.agency_id" :value="a.agency_id">
        {{ a.title }}
      </option>
    </select>

    <!-- Sort -->
    <select v-model="filter.sortBy" class="border border-gray-300 rounded px-3 py-2">
      <option value="date_submitted">Sort: Date</option>
      <option value="proposal_code">Proposal Code</option>
      <option value="project_title">Project Title</option>
      <option value="program_title">Program Title</option>
      <option value="submitter_name">Leader</option>
      <option value="implementing_agency">Agency</option>
      <option value="region">Region</option>
      <option value="current_status">Status</option>
    </select>

    <!-- Direction -->
    <select v-model="filter.sortDir" class="border border-gray-300 rounded px-3 py-2">
      <option value="desc">Desc</option>
      <option value="asc">Asc</option>
    </select>

    <!-- Per Page -->
    <select v-model="filter.perPage" class="border border-gray-300 rounded px-3 py-2">
      <option :value="10">10</option>
      <option :value="25">25</option>
      <option :value="50">50</option>
      <option :value="100">100</option>
    </select>

  </div>
</div>

    <div v-if="isLoading" class="text-gray-500">Loading submissions...</div>

    <table class="min-w-full bg-white shadow rounded">
      <thead>
        <tr class="bg-blue-200 text-left text-lg uppercase text-black-600">
          <th class="px-4 py-3">
            <input v-if="canDisapprove && isNewConceptReceived" type="checkbox" v-model="selectAll" @change="toggleSelectAll" />
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('proposal_code')">Proposal Code</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('project_title')">Project Title</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('program_title')">Program Title</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('implementing_agency')">Implementing Agency</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('region')">Region</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('submitter_name')">Proposal Leader</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('call_proposal_title')">Call for Proposal</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('date_submitted')">Date Submitted</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('current_status')">Current Status</th>
          <th class="px-4 py-3">Action</th>
        </tr>
      </thead>

      <tbody>
        <tr
          v-for="submission in displaySubmissions"
          :key="submission.proposal_code ?? `${submission.concept_id ?? 'x'}-${submission.submission_id ?? 'x'}`"
          class="border-t"
        >
          <!-- Checkbox -->
          <td class="px-4 py-2">
            <input
              v-if="canDisapprove && isNewConceptReceived"
              type="checkbox"
              v-model="selectedIds"
              :value="submission.submission_id ?? submission.concept_id"
            />
          </td>

          <!-- Proposal Code -->
          <td class="px-4 py-2 text-lg">
            {{ submission.proposal_code ?? '-' }}
          </td>

          <!-- Project Title -->
          <td class="px-4 py-2 text-blue-600 hover:underline text-lg">
            <Link :href="getMainViewLink(submission)">
              {{ submission.project_title ?? '-' }}
            </Link>
          </td>

          <!-- Program Title -->
          <td class="px-4 py-2 text-blue-600 hover:underline text-lg">
            <template v-if="submission.program_title && submission.program_title !== '-'">
              <Link :href="getProgramViewLink(submission)">
                {{ submission.program_title }}
              </Link>
            </template>
            <span v-else>-</span>
          </td>

          <!-- Implementing Agency -->
          <td class="px-4 py-2 text-lg">
            {{ submission.implementing_agency_title ?? '-' }}
          </td>

          <!-- Region -->
          <td class="px-4 py-2 text-lg">
            {{ submission.region_titles ?? '-' }}
          </td>

          <!-- Proposal Leader -->
          <td class="px-4 py-2 leading-tight whitespace-normal text-lg">
            <template v-if="hasReferenceId(submission.reference_id)">
              <div>
                <strong>Program Leader:</strong>
                {{ submission.program_leader_name ?? '-' }}
              </div>
              <div>
                <strong>Project Leader:</strong>
                {{ submission.submitter_name ?? '-' }}
              </div>
            </template>

            <template v-else>
              <strong>Project Leader:</strong>
              {{ submission.submitter_name ?? '-' }}
            </template>
          </td>

          <!-- Call for Proposal -->
          <td class="px-4 py-2 text-lg">
            {{ submission.call_proposal_title ?? '-' }}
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
              :href="getMainViewLink(submission)"
              class="text-blue-600 hover:underline"
            >
              View
            </Link>
          </td>
        </tr>
      </tbody>
    </table>



<!-- Pagination -->
<div class="mt-4 flex justify-between items-center text-lg">

  <!-- Left side -->
  <div class="text-red-600">
    <span v-if="pagination.total > 0">
      Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }}
    </span>
    <span v-else>No submissions found.</span>
  </div>

  <!-- Right side (buttons grouped) -->
  <div class="flex gap-2">
    <button
      :disabled="page <= 1"
      @click="page--; applyFilters()"
      class="bg-red-600 text-white px-4 py-1 rounded hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed"
    >
      Prev
    </button>

    <button
      :disabled="page >= pagination.last_page"
      @click="page++; applyFilters()"
      class="bg-blue-600 text-white px-4 py-1 rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
    >
      Next
    </button>
  </div>

</div>

  </div>
</template>

