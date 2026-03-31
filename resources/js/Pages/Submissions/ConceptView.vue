  <script setup>
import { ref, computed, watch, watchEffect, nextTick, onBeforeUnmount } from 'vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import Exportbutton from '@/Components/ExportButton.vue';
import html2pdf from 'html2pdf.js';
import Swal from 'sweetalert2';
import axios from 'axios';


  defineProps({
  auth: Object,
  errors: Object,
  concept: Object,
  userInfo: Object,
  componentProjects: Array,
  estimatedBudgetary: Array,
  totalProgramBudget: Number,
  countries: Array,
  regions: Array,
  provinces: Array,
  municipalities: Array,
  barangays: Array,
  impersonator_id: [Number, String, null],
})

const getStatuses = async (conceptId) => {
  router.reload({
    only: ['concept'], // only refetch `concept` prop
    preserveScroll: true,
    preserveState: true,
  })
}
  const isExporting = ref(false)

async function exportToPDF() {
  try {
    isExporting.value = true

    await nextTick()
    await new Promise(resolve => requestAnimationFrame(resolve))
    await new Promise(resolve => setTimeout(resolve, 150))

    const element = document.getElementById('printable-concept')
    if (!element) {
      throw new Error('Printable element not found.')
    }

    const opt = {
      margin: 0.5,
      filename: `ConceptProposal-${concept.value?.proposal_code || 'export'}.pdf`,
      image: { type: 'jpeg', quality: 0.98 },
      html2canvas: {
        scale: 2,
        useCORS: true,
        logging: false,
      },
      jsPDF: {
        unit: 'in',
        format: 'letter',
        orientation: 'portrait',
      },
      pagebreak: {
        mode: ['css', 'legacy'],
      },
    }

    await html2pdf().set(opt).from(element).save()
  } catch (error) {
    console.error('Export failed:', error)
    Swal.fire('Export Failed', error.message || 'Unable to export PDF.', 'error')
  } finally {
    isExporting.value = false
  }
}

  const page = usePage();
  const estimatedBudgetary = computed(() => page.props.estimatedBudgetary || []);

  const totalEstimatedBudget = computed(() =>
    estimatedBudgetary.value.reduce((sum, item) => sum + parseFloat(item.eb_amount || 0), 0)
  );
  const concept = computed(() => page.props.concept);
  const userInfo = computed(() => page.props.userInfo);

  // ✅ safe list
const userProjects = computed(() => userInfo.value?.userProjects ?? [])

// ✅ ONGOING ONLY (status = 17 or 'ongoing')
const ongoingUserProjects = computed(() => {
  const today = new Date()
  today.setHours(0, 0, 0, 0)

  return userProjects.value.filter((p) => {
    let raw =
      p?.project_status ??
      p?.project_status_id ??
      p?.status_id ??
      p?.status ??
      p?.project_status_title ??
      p?.status_title ??
      p?.status?.title ??
      null

    if (raw && typeof raw === 'object') {
      raw = raw.status_id ?? raw.id ?? raw.title ?? raw.name ?? null
    }

    if (raw === null || raw === undefined || String(raw).trim() === '') {
      return false
    }

    let isOngoing = false

    const n = Number(raw)
    if (!Number.isNaN(n)) {
      isOngoing = n === 17
    } else {
      isOngoing = String(raw).trim().toLowerCase() === 'ongoing'
    }

    if (!isOngoing) return false

    const endDateRaw =
      p?.project_end_date ??
      p?.end_date ??
      p?.target_completion_date ??
      p?.implementation_end_date ??
      null

    if (!endDateRaw) return true

    const endDate = new Date(endDateRaw)
    if (Number.isNaN(endDate.getTime())) return true

    endDate.setHours(23, 59, 59, 999)

    return endDate >= today
  })
})

  const componentProjects = computed(() => page.props.componentProjects);
  // masterlists
  const countries = computed(() => page.props.countries);
  const regions = computed(() => page.props.regions);
  const provinces = computed(() => page.props.provinces);
  const municipalities = computed(() => page.props.municipalities);
  const barangays = computed(() => page.props.barangays);

  // location helpers
  const getCountryName = (id) =>
    countries.value.find(c => c.country_id === id)?.title || `ID ${id}`;
  const getRegionName = (id) =>
    regions.value.find(r => r.region_id === id)?.title || `ID ${id}`;
  const getProvinceName = (id) =>
    provinces.value.find(p => p.province_id === id)?.title || `ID ${id}`;
  const getMunicipalityName = (id) =>
    municipalities.value.find(m => m.municipality_id === id)?.title || `ID ${id}`;
  const getBarangayName = (id) =>
    barangays.value.find(b => b.barangay_id === id)?.title || `ID ${id}`;

const loggedInUser = computed(() => page.props.auth?.user);
const userRoleIds = computed(() => loggedInUser.value?.roles?.map(r => r.role_id) || []);
//console.log("userRoleIds", userRoleIds.value)  // ← should output [1, 3, ...] if admin/staff

const canForwardToCouncil = computed(() =>
  userRoleIds.value.some(id => [1, 3].includes(id))
);



// console.log('userRoleIds', userRoleIds.value)
// console.log('canForwardToCouncil', canForwardToCouncil.value)

  const totalComponentBudget = computed(() => {
    return componentProjects.value.reduce((sum, proj) => {
      return sum + parseFloat(proj.amount || 0);
    }, 0);
  });
  
estimatedBudgetary
    // console.log("concept" , concept);
    // console.log("Estimated Budgetary:", estimatedBudgetary.value);
const activeTile = ref('details')

function setActiveTile(tile) {
  activeTile.value = tile

  if (tile === 'actions') {
    !isExporting.value && window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  if (tile === 'details') {
    document.getElementById('printable-concept')?.scrollIntoView({ behavior: 'smooth' })
  }

  if (tile === 'budget') {
    document.getElementById('budget-section')?.scrollIntoView({ behavior: 'smooth' })
  }

  if (tile === 'status') {
    document.getElementById('status')?.scrollIntoView({ behavior: 'smooth' })
  }
}

const currentConceptId = ref(null)
  watchEffect(() => {
    if (concept.value?.concept_id) {
      currentConceptId.value = concept.value.concept_id
    }
  })


const categoryMap = { "Agriculture, Aquatic and Natural Resources": 1, "Health": 2, "Industry, Energy and Emerging Technology": 3, "Disaster Risk Reduction and Climate Change Adaptation": 4 }; const typeMap = { "Basic": 1, "Applied": 2 };

const statuses = ref([])

async function fetchStatuses(conceptId) {
  if (!conceptId) return
  try {
    const { data } = await axios.get(`/api/concepts/${conceptId}/statuses`)
    statuses.value = data
  } catch (err) {
    console.error('❌ Failed to load statuses:', err)
  }
}

watchEffect(() => {
  if (concept.value?.concept_id) {
    fetchStatuses(concept.value.concept_id)
  }
})

const formatDateTime = (dateStr) => {
  return new Date(dateStr).toLocaleString('en-PH', {
    timeZone: 'Asia/Manila',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const evaluationLabel = (level) => {
  switch (level) {
    case 1: return 'Project Manager'
    case 2: return 'Technical Panel'
    case 3: return 'PMT/Executive Director'
    case 4: return 'Governing Council'
    case 5: return 'DOST EXECOM'
    default: return ''
  }
}

const latestStatus = computed(() => {
  if (!statuses?.value?.length) return null

  return [...statuses.value]
    .slice()
    .sort((a, b) => {
      const dateDiff = new Date(b.date_created) - new Date(a.date_created)
      if (dateDiff !== 0) return dateDiff

      // if timestamps are equal → use ID as tiebreaker
      return (b.submission_status_id || 0) - (a.submission_status_id || 0)
    })[0]
})

const loading = ref(false)
const selectedCouncil = ref(null)

const DESIGNATED_COUNCIL_MAP = {
  1: 'NRCP',
  2: 'PCAARRD',
  3: 'PCIEERD',
  4: 'PCHRD',
}

const COUNCIL_BUTTON_MAP = {
  NRCP: 4390,
  PCAARRD: 4389,
  PCIEERD: 4388,
  PCHRD: 4387,
  TAPI: 4471,
}

const selectedStatusAction = ref('')

const isForwardQueued = ref(false)
const queuedCouncilName = ref('')
const forwardCountdown = ref(0)

let forwardCountdownTimer = null
let forwardPollTimer = null

function getCouncilNameByAgencyId(agencyId) {
  return Object.keys(COUNCIL_BUTTON_MAP).find(
    key => Number(COUNCIL_BUTTON_MAP[key]) === Number(agencyId)
  ) || 'Council'
}

const isForwardedToCouncil = computed(() => {
  const latestStatusId = Number(latestStatus.value?.status_id ?? 0)
  const currentStatusId = Number(concept.value?.current_status ?? 0)
  const latestStatusText = String(latestStatus.value?.status || '').trim().toLowerCase()
  const conceptStatusText = String(concept.value?.status?.title || '').trim().toLowerCase()

  return (
    latestStatusId === 40 ||
    currentStatusId === 40 ||
    latestStatusText === 'forwarded to council' ||
    conceptStatusText === 'forwarded to council'
  )
})

const formattedForwardCountdown = computed(() => {
  const total = Math.max(0, Number(forwardCountdown.value || 0))
  const minutes = String(Math.floor(total / 60)).padStart(2, '0')
  const seconds = String(total % 60).padStart(2, '0')
  return `${minutes}:${seconds}`
})

const forwardBannerClass = computed(() => {
  if (isForwardedToCouncil.value) {
    return 'border-green-200 bg-green-50 text-green-800'
  }

  return 'border-amber-200 bg-amber-50 text-amber-800'
})

const forwardBannerTitle = computed(() => {
  if (isForwardedToCouncil.value) {
    return `Forwarded to ${queuedCouncilName.value || 'Council'}`
  }

  return `Queued to ${queuedCouncilName.value || 'Council'}`
})

const forwardBannerMessage = computed(() => {
  if (isForwardedToCouncil.value) {
    return 'The proposal was forwarded successfully.'
  }

  if (forwardCountdown.value > 0) {
    return `Sending runs every minute. Auto-checking in ${formattedForwardCountdown.value}.`
  }

  return 'Checking latest forwarding status...'
})

function clearForwardTimers() {
  if (forwardCountdownTimer) {
    clearInterval(forwardCountdownTimer)
    forwardCountdownTimer = null
  }

  if (forwardPollTimer) {
    clearInterval(forwardPollTimer)
    forwardPollTimer = null
  }
}

function startForwardCountdown() {
  if (forwardCountdownTimer) {
    clearInterval(forwardCountdownTimer)
  }

  forwardCountdown.value = 60

  forwardCountdownTimer = setInterval(() => {
    if (isForwardedToCouncil.value) {
      clearForwardTimers()
      isForwardQueued.value = false
      forwardCountdown.value = 0
      return
    }

    if (forwardCountdown.value > 0) {
      forwardCountdown.value--
    }
  }, 1000)
}

function startForwardPolling(conceptId) {
  if (forwardPollTimer) {
    clearInterval(forwardPollTimer)
  }

  forwardPollTimer = setInterval(async () => {
    if (!conceptId) return

    try {
      await fetchStatuses(conceptId)

      if (isForwardedToCouncil.value) {
        clearForwardTimers()
        isForwardQueued.value = false
        forwardCountdown.value = 0

        await getStatuses(conceptId)
      } else if (forwardCountdown.value === 0) {
        forwardCountdown.value = 60
      }
    } catch (err) {
      console.error('❌ Forward polling failed:', err)
    }
  }, 5000)
}

watch(isForwardedToCouncil, async (value) => {
  if (value) {
    clearForwardTimers()
    isForwardQueued.value = false
    forwardCountdown.value = 0
  }
})

onBeforeUnmount(() => {
  clearForwardTimers()
})

const callProposalAgencyId = computed(() => {
  return Number(concept.value?.call_proposal?.agency_id ?? 0)
})

const designatedCouncilCode = computed(() => {
  return DESIGNATED_COUNCIL_MAP[callProposalAgencyId.value] ?? null
})

function selectCouncil(councilCode) {
  selectedCouncil.value = COUNCIL_BUTTON_MAP[councilCode]
}

function cancelForwardSelection() {
  selectedStatusAction.value = ''
  selectedCouncil.value = null
}

watch(selectedStatusAction, async (newValue) => {
  if (newValue !== 'forward') {
    selectedCouncil.value = null
    return
  }

  if (designatedCouncilCode.value && COUNCIL_BUTTON_MAP[designatedCouncilCode.value]) {
    selectedCouncil.value = COUNCIL_BUTTON_MAP[designatedCouncilCode.value]
  } else {
    selectedCouncil.value = null
  }

  // if (callProposalAgencyId.value === 0) {
  //   await Swal.fire(
  //     'Missing Council',
  //     'This call proposal does not have a designated council.',
  //     'error'
  //   )
  // }
})

async function saveForwardRequest() {
  const proposal = concept.value

  if (!proposal?.concept_id) {
    Swal.fire('Missing Concept', 'Concept ID not found.', 'error')
    return
  }

  if (!selectedCouncil.value) {
    Swal.fire('Missing Council', 'Please select a council.', 'warning')
    return
  }

  loading.value = true

  try {
    Swal.fire({
      title: 'Saving...',
      text: 'Queuing concept for API sending. Please wait.',
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      didOpen: () => Swal.showLoading(),
    })

    const chosenCouncilName = getCouncilNameByAgencyId(selectedCouncil.value)

    const { data } = await axios.post('/concepts/queue-api-tmp', {
      concept_id: proposal.concept_id,
      agency_id: selectedCouncil.value,
    })

    Swal.close()

    if (data?.ok) {
      queuedCouncilName.value = chosenCouncilName
      isForwardQueued.value = true

      startForwardCountdown()
      startForwardPolling(proposal.concept_id)

      await Swal.fire(
        'Success',
        data?.message || `Concept queued to ${chosenCouncilName}.`,
        'success'
      )

      selectedStatusAction.value = ''
      selectedCouncil.value = null

      await fetchStatuses(proposal.concept_id)
    } else {
      Swal.fire('Error', data?.message || 'Failed to queue concept.', 'error')
    }
  } catch (err) {
    Swal.close()
    console.error(err)
    Swal.fire(
      'Request Failed',
      err.response?.data?.message || err.message || 'Something went wrong.',
      'error'
    )
  } finally {
    loading.value = false
  }
}

const projectDurationMonths = computed(() => {
  const c = concept.value;

  if (!c?.target_start_date || !c?.target_completion_date) return null;

  const start = new Date(c.target_start_date);
  const end = new Date(c.target_completion_date);

  const years = end.getFullYear() - start.getFullYear();
  const months = end.getMonth() - start.getMonth();

  return years * 12 + months + 1; // inclusive
});

const canManageAdminDecision = computed(() =>
  userRoleIds.value.some(id => [1, 3].includes(id))
)

const isFinalDecisionStatus = computed(() => {
  const current =
    latestStatus.value?.status ||
    concept.value?.status?.title ||
    ''

  return ['withdrawn', 'disapproved'].includes(
    String(current).trim().toLowerCase()
  )
})

async function submitAdminDecision(action) {
  const proposal = concept.value
  if (!proposal?.concept_id) return

  const actionMap = {
    withdrawn: {
      title: 'Withdraw Proposal',
      button: 'Yes, withdraw it',
      loading: 'Withdrawing proposal...',
      success: 'Proposal has been withdrawn.',
      url: '/concepts/withdraw',
      remarksFallback: 'Withdrawn',
    },
    disapproved: {
      title: 'Disapprove Proposal',
      button: 'Yes, disapprove it',
      loading: 'Disapproving proposal...',
      success: 'Proposal has been disapproved.',
      url: '/concepts/disapprove',
      remarksFallback: 'Disapproved',
    },
  }

  const meta = actionMap[action]
  if (!meta) return

  const result = await Swal.fire({
    title: meta.title,
    input: 'textarea',
    inputLabel: 'Remarks',
    inputPlaceholder: 'Enter remarks here...',
    inputAttributes: {
      'aria-label': 'Enter remarks',
    },
    showCancelButton: true,
    confirmButtonText: meta.button,
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    inputValidator: (value) => {
      if (!value || !value.trim()) {
        return 'Remarks is required.'
      }
      return null
    },
  })

  if (!result.isConfirmed) return

  try {
    Swal.fire({
      title: 'Please wait...',
      text: meta.loading,
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      didOpen: () => Swal.showLoading(),
    })

    const { data } = await axios.post(meta.url, {
      ids: [proposal.concept_id],
      remarks: result.value?.trim() || meta.remarksFallback,
    })

    Swal.close()

    if (data?.ok || data?.success) {
      await Swal.fire('Success', meta.success, 'success')

      await router.reload({
        only: ['concept'],
        preserveScroll: true,
        preserveState: false,
      })

      await fetchStatuses(proposal.concept_id)
    } else {
      Swal.fire('Error', data?.message || 'Action failed.', 'error')
    }
  } catch (err) {
    Swal.close()
    console.error(err)
    Swal.fire(
      'Request Failed',
      err.response?.data?.message || err.message || 'Something went wrong.',
      'error'
    )
  }
}

const hasValue = (value) => {
  if (value === null || value === undefined) return false
  if (typeof value === 'string' && value.trim() === '') return false
  return true
}

const submissionDetailsRows = computed(() => {
  const rows = []

  // PROJECT TITLE
  if (![1, 3, 5].includes(concept.value?.proposal_type) && hasValue(concept.value?.public_title)) {
    rows.push({
      label: 'PROJECT TITLE',
      type: 'text',
      value: concept.value.public_title,
    })
  }

  // PROGRAM TITLE
  if ([1, 3, 5].includes(concept.value?.proposal_type)) {
    if (hasValue(concept.value?.public_title)) {
      rows.push({
        label: 'PROGRAM TITLE',
        type: 'text',
        value: concept.value.public_title,
      })
    }
  } else {
    if (hasValue(concept.value?.program?.public_title)) {
      rows.push({
        label: 'PROGRAM TITLE',
        type: 'program-link',
        value: concept.value.program.public_title,
        proposal_code: concept.value.program?.proposal_code,
        concept_id: concept.value.program?.concept_id,
      })
    }
  }

  // PROPOSAL CODE
  if (hasValue(concept.value?.proposal_code)) {
    rows.push({
      label: 'PROPOSAL CODE',
      type: 'text',
      value: concept.value.proposal_code,
    })
  }

  // IMPLEMENTING AGENCY
  const institutionId = concept.value?.user?.user_data?.institution_id
  const institutionTitle = concept.value?.user?.user_data?.institution?.title
  const institutionOther = concept.value?.user?.user_data?.institution_other

  const implementingAgency =
    institutionId == 4386
      ? `Other Agency - ${institutionOther || '—'}`
      : (institutionTitle || '—')

  if (hasValue(implementingAgency) && implementingAgency !== '—') {
    rows.push({
      label: 'IMPLEMENTING AGENCY',
      type: 'text',
      value: implementingAgency,
    })
  }

  // CALL FOR PROPOSAL REFERENCE
  if (hasValue(concept.value?.call_proposal?.title)) {
    rows.push({
      label: 'CALL FOR PROPOSAL REFERENCE',
      type: 'text',
      value: concept.value.call_proposal.title,
    })
  }

  // PROJECT LEADER
  if (
    [2, 4, 6, 7].includes(concept.value?.proposal_type) &&
    concept.value?.user?.user_data &&
    (
      hasValue(concept.value.user.user_data.last_name) ||
      hasValue(concept.value.user.user_data.first_name)
    )
  ) {
    rows.push({
      label: 'PROJECT LEADER',
      type: 'text',
      value: `${concept.value.user.user_data.last_name || ''}, ${concept.value.user.user_data.first_name || ''}`.replace(/^,\s*/, '').trim(),
    })
  }

  // PROGRAM LEADER
  if (
    [1, 3, 5].includes(concept.value?.proposal_type) &&
    concept.value?.user?.user_data &&
    (
      hasValue(concept.value.user.user_data.last_name) ||
      hasValue(concept.value.user.user_data.first_name)
    )
  ) {
    rows.push({
      label: 'PROGRAM LEADER',
      type: 'text',
      value: `${concept.value.user.user_data.last_name || ''}, ${concept.value.user.user_data.first_name || ''}`.replace(/^,\s*/, '').trim(),
    })
  } else if (
    [2, 4, 6, 7].includes(concept.value?.proposal_type) &&
    concept.value?.program?.user?.user_data &&
    (
      hasValue(concept.value.program.user.user_data.last_name) ||
      hasValue(concept.value.program.user.user_data.first_name)
    )
  ) {
    rows.push({
      label: 'PROGRAM LEADER',
      type: 'text',
      value: `${concept.value.program.user.user_data.last_name || ''}, ${concept.value.program.user.user_data.first_name || ''}`.replace(/^,\s*/, '').trim(),
    })
  }

  // DATE SUBMITTED
  if (hasValue(concept.value?.date_submitted)) {
    rows.push({
      label: 'DATE SUBMITTED',
      type: 'text',
      value: concept.value.date_submitted,
    })
  }

  // LAST UPDATE
  // if (hasValue(concept.value?.last_modified)) {
  //   rows.push({
  //     label: 'LAST UPDATE',
  //     type: 'text',
  //     value: concept.value.last_modified,
  //   })
  // }

  // CURRENT STATUS
  if (latestStatus.value || hasValue(concept.value?.status?.title)) {
    rows.push({
      label: 'CURRENT STATUS',
      type: 'status',
    })
  }

  // REMARKS
  if (hasValue(concept.value?.remarks)) {
    rows.push({
      label: 'REMARKS',
      type: 'text',
      value: concept.value.remarks,
    })
  }

  return rows
})


const handleStatusAction = async () => {
  if (!selectedStatusAction.value) return

  try {
    if (selectedStatusAction.value === 'forward') {
      // do nothing here
      // the inline council box will appear and the user will click Save Forward Request
      return
    } else if (selectedStatusAction.value === 'withdrawn') {
      await submitAdminDecision('withdrawn')
      selectedStatusAction.value = ''
    } else if (selectedStatusAction.value === 'disapproved') {
      await submitAdminDecision('disapproved')
      selectedStatusAction.value = ''
    }
  } catch (err) {
    selectedStatusAction.value = ''
    throw err
  }
}

const latestStatusLabel = computed(() => {
  return latestStatus.value?.status || concept.value?.status?.title || '—'
})
  </script>



<template>
<div
  v-if="submissionDetailsRows.length"
  class="max-w-6xl mx-auto mt-6 border rounded shadow text-sm leading-snug"
>
  <h2 class="text-lg font-bold px-4 py-2 bg-blue-100 text-blue-900 border-b">
    SUBMISSION DETAILS
  </h2>

  <table class="w-full text-sm table-auto border-collapse">
    <tbody>
      <tr
        v-for="(row, index) in submissionDetailsRows"
        :key="index"
        class="border-b last:border-b-0"
      >
        <td class="font-semibold px-4 py-2 w-1/3">
          {{ row.label }}
        </td>

        <td class="px-4 py-2">
          <!-- Normal text -->
          <template v-if="row.type === 'text'">
            {{ row.value }}
          </template>

          <!-- Program link -->
          <template v-else-if="row.type === 'program-link'">
            {{ row.value }}
            <template v-if="row.proposal_code">
              <Link
                :href="`/concept/${row.concept_id}/view`"
                class="text-blue-600 hover:underline ml-1"
              >
                ({{ row.proposal_code }})
              </Link>
            </template>
          </template>

          <!-- Current status -->
          <template v-else-if="row.type === 'status'">
            <span
              v-if="latestStatus"
              class="inline-block px-2 py-1 rounded text-black text-sm"
              :style="{ backgroundColor: latestStatus.legend || '#999' }"
            >
              {{ latestStatus.status || latestStatusLabel }}

              <span v-if="latestStatus.date_created">
                , since {{ formatDateTime(latestStatus.date_created) }}
              </span>
            </span>

            <span
              v-else
              class="inline-block px-2 py-1 rounded bg-gray-200 text-black text-sm"
            >
              {{ concept.status?.title }}
              <span v-if="concept.status_updated_at">
                , since {{ formatDateTime(concept.status_updated_at) }}
              </span>
            </span>
          </template>
        </td>
      </tr>
    </tbody>
  </table>
</div>

   
  <!-- Navigation Tiles -->
<div class="max-w-6xl mx-auto mt-4 grid grid-cols-4 border border-gray-300 rounded overflow-hidden text-center text-blue-700 font-medium text-sm shadow-sm">    <!-- DETAILS -->
    <div :class="['py-3 hover:bg-blue-50 cursor-pointer transition', activeTile === 'details' ? 'bg-blue-100 font-bold' : '']" @click="setActiveTile('details')">
      <font-awesome-icon icon="file-alt" class="mr-1 text-xs" />
      Details
    </div>

    <!-- BUDGET -->
    <div :class="['py-3 hover:bg-blue-50 cursor-pointer transition', activeTile === 'budget' ? 'bg-blue-100 font-bold' : '']"@click="setActiveTile('budget')">
      <font-awesome-icon icon="th-list" class="mr-1 text-xs" />
      Estimated Budgetary
    </div>
      <!-- ACTIONS -->
    <div :class="['py-3 hover:bg-blue-50 cursor-pointer transition',activeTile === 'actions' ? 'bg-blue-100 font-bold' : '']" @click="setActiveTile('actions')">
      <font-awesome-icon icon="thumbtack" class="mr-1 text-xs" />
      Actions
    </div>
    <div :class="['py-3 hover:bg-blue-50 cursor-pointer transition',activeTile === 'status' ? 'bg-blue-100 font-bold' : '']" @click="setActiveTile('status')">
      <font-awesome-icon icon="thumbtack" class="mr-1 text-xs" />
      Status
    </div>
  </div>

  <!-- Export Button Aligned to Left -->
  <br/>
<br/>
<!-- ACTION HEADER -->
<div
  v-if="activeTile === 'actions'"
  class="max-w-6xl mx-auto flex justify-end items-center mt-2 mb-6 px-4 gap-4 flex-wrap"
>
  <Exportbutton @click="exportToPDF">
    EXPORT TO PDF
  </Exportbutton>

  <div class="flex items-center gap-2">
    <label for="statusAction" class="font-semibold text-gray-700">
      Status:
    </label>

    <select
      id="statusAction"
      v-model="selectedStatusAction"
      @change="handleStatusAction"
      :disabled="isFinalDecisionStatus || isForwardQueued"
      class="px-4 py-2 rounded border border-gray-300 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 disabled:opacity-50 disabled:cursor-not-allowed"
    >
      <option value="">Select action</option>

      <option
        v-if="canForwardToCouncil"
        value="forward"
      >
        Forward to Council
      </option>

      <option
        v-if="canManageAdminDecision"
        value="withdrawn"
      >
        Withdraw
      </option>

      <option
        v-if="canManageAdminDecision"
        value="disapproved"
      >
        Disapprove
      </option>
    </select>
  </div>
</div>

<!-- FORWARDING BANNER -->
<div
  v-if="activeTile === 'actions' && (isForwardQueued || isForwardedToCouncil)"
  class="max-w-6xl mx-auto px-4 mb-4"
>
  <div
    class="border rounded-lg px-4 py-3 flex items-center gap-3"
    :class="forwardBannerClass"
  >
    <div
      v-if="!isForwardedToCouncil"
      class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"
    ></div>

    <div
      v-else
      class="w-3 h-3 rounded-full bg-green-500"
    ></div>

    <div>
      <p class="font-semibold">
        {{ forwardBannerTitle }}
      </p>
      <p class="text-sm">
        {{ forwardBannerMessage }}
      </p>
    </div>
  </div>
</div>

<!-- COUNCIL PICKER -->
<div
  v-if="activeTile === 'actions' && selectedStatusAction === 'forward'"
  class="max-w-6xl mx-auto px-4 mb-4"
>
  <div class="bg-blue-50 border border-blue-200 rounded-lg p-5 space-y-4">
    <div>
      <h3 class="text-sm font-semibold text-blue-800">
        Forward to Council
      </h3>

      <p class="text-xs text-gray-500 mt-1">
        Please select where this proposal will be sent.
      </p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
      <button
        v-for="council in Object.keys(COUNCIL_BUTTON_MAP)"
        :key="council"
        type="button"
        @click="selectCouncil(council)"
        :class="[
          'px-3 py-2 border rounded text-sm font-medium transition-all duration-200',
          selectedCouncil === COUNCIL_BUTTON_MAP[council]
            ? 'bg-blue-600 text-white border-blue-600'
            : 'bg-white hover:bg-blue-100 border-gray-300 text-gray-700'
        ]"
      >
        {{ council }}
      </button>
    </div>
  </div>
</div>

<!-- NEW: inline council box -->
<div
  v-if="activeTile === 'actions' && (isForwardQueued || isForwardedToCouncil)"
  class="max-w-6xl mx-auto px-4 mb-4"
>
  <div
    class="border rounded-lg px-4 py-3 flex items-center gap-3"
    :class="forwardBannerClass"
  >
    <div
      v-if="!isForwardedToCouncil"
      class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"
    ></div>

    <div
      v-else
      class="w-3 h-3 rounded-full bg-green-500"
    ></div>

    <div>
      <p class="font-semibold">
        {{ forwardBannerTitle }}
      </p>
      <p class="text-sm">
        {{ forwardBannerMessage }}
      </p>
    </div>
  </div>


  <div class="bg-blue-50 border border-blue-200 rounded-lg p-5 space-y-4">
    <div>
      <h3 class="text-sm font-semibold text-blue-800">
        Forward to Council
      </h3>
<!-- 
      <p
        v-if="callProposalAgencyId === 0"
        class="text-sm text-red-600 mt-2"
      >
        This call proposal does not have a designated council.
      </p>

      <p
        v-else
        class="text-sm text-gray-600 mt-2"
      >
        Designated council:
        <span class="font-semibold text-blue-700">
          {{ designatedCouncilCode }}
        </span>
      </p> -->

      <p class="text-xs text-gray-500 mt-1">
        Please select where this proposal will be sent.
      </p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
      <button
        v-for="council in Object.keys(COUNCIL_BUTTON_MAP)"
        :key="council"
        type="button"
        @click="selectCouncil(council)"
        :class="[
          'px-3 py-2 border rounded text-sm font-medium transition-all duration-200',
          selectedCouncil === COUNCIL_BUTTON_MAP[council]
            ? 'bg-blue-600 text-white border-blue-600'
            : 'bg-white hover:bg-blue-100 border-gray-300 text-gray-700'
        ]"
      >
        {{ council }}
      </button>
    </div>

    <div class="flex justify-end gap-3 pt-2">
      <button
        type="button"
        @click="cancelForwardSelection"
        class="px-4 py-2 rounded border border-gray-300 text-gray-700 hover:bg-gray-100"
      >
        Cancel
      </button>

      <button
        type="button"
        @click="saveForwardRequest"
        :disabled="loading || !selectedCouncil"
        class="px-4 py-2 rounded bg-green-600 text-white hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed"
      >
        {{ loading ? 'Saving...' : 'Save Forward Request' }}
      </button>
    </div>
  </div>
</div>

    <!-- Project (2, 4, 6, 7) -->
    <div v-if="activeTile === 'details' && [2, 4, 6, 7].includes(concept.proposal_type)">
      <div class="text-md text-black space-y-10" :class="{ 'max-w-6xl mx-auto mt-10 p-8 border rounded shadow': !isExporting }">
              <!-- I. Concept Proposal Summary -->
          <div>
            <h2 class="font-bold text-lg mb-2">I. CONCEPT PROJECT PROPOSAL SUMMARY INFORMATION</h2>
            <table class="table-auto w-full border border-black">
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2 w-1/3">1. Project Title</td>
                <td class="p-2">{{ concept.public_title }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">2. Project Duration <span class="italic">(in months)</span></td>
                <td class="p-2">
                  <span v-if="projectDurationMonths !== null">
                    {{ projectDurationMonths }} {{ projectDurationMonths === 1 ? 'month' : 'months' }}
                  </span>
                  <span v-else>—</span>
                </td>
              </tr>
              <tr class="border border-black">
              <td class="font-bold border border-black p-2">3. Estimated Budgetary</td>
              <td class="p-2">
                <span>  {{ totalEstimatedBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}</span>
              </td>
            </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">
                      4. Principal Research Question to be Addressed <span class="italic">(maximum of 100 words)</span>
                </td>
                <td class="p-2" v-html="concept.descriptive_summary"></td>
              </tr>
            </table>
          </div>
          <!-- II. Project Leader Profile -->
          <div>
            <h2 class="font-bold text-lg mb-2">II. PROJECT LEADER PROFILE</h2>

            <table class="w-full border border-black table-fixed">
              <!-- Header row -->
              <tr>
                <th class="border border-black p-2 text-left w-[20%]">1) Name</th>
                <th class="border border-black p-2 text-left w-[20%]">2) Position</th>
                <th class="border border-black p-2 text-left w-[20%]">3) Organization</th>
                <th class="border border-black p-2 text-left w-[20%]">4) Department / Division</th>
                <th class="border border-black p-2 text-left w-[20%]">
                  5) Contact Details<br />
                  <span class="italic text-xs">(telephone number, email)</span>
                </th>
              </tr>

              <!-- Values row -->
              <tr>
                <td class="border border-black p-2 break-words">
                  {{ concept.user?.user_data?.first_name }}
                  {{ concept.user?.user_data?.last_name }}
                </td>
                <td class="border border-black p-2 break-words">
                  {{ concept.user?.user_data?.designation ?? '—' }}
                </td>
                <td class="border border-black p-2 break-words">
                  {{
                    concept.user?.user_data?.institution_id == 4386
                      ? `Other Agency - ${concept.user?.user_data?.institution_other || '—'}`
                      : (concept.user?.user_data?.institution?.title || '—')
                  }}
                </td>
                <td class="border border-black p-2 break-words">
                  {{ concept.user_department ?? '—' }}
                </td>
                <td class="border border-black p-2 break-words">
                  {{ concept.user?.user_data?.mobile ?? '—' }}<br />
                  {{ concept.user?.email ?? '—' }}
                </td>
              </tr>

              <!-- Section 6 header -->
              <tr>
                <td colspan="4" class="border border-black p-2 font-bold">
                  6) Other Ongoing Projects Being Handled by the Project Leader:
                </td>
                <td class="border border-black p-2 text-center">
                  {{ ongoingUserProjects.length }}
                </td>
              </tr>

              <!-- Ongoing projects header -->
              <tr class="bg-gray-100">
                <th class="border border-black p-2 text-left">Title of the Project</th>
                <th colspan="2" class="border border-black p-2 text-left">Funding Agency</th>
                <th colspan="2" class="border border-black p-2 text-left">Involvement in the Project</th>
              </tr>

              <!-- No projects -->
              <tr v-if="ongoingUserProjects.length === 0">
                <td colspan="5" class="border border-black p-2 text-center italic">
                  No ongoing projects found
                </td>
              </tr>

              <!-- Project rows -->
              <tr
                v-for="(proj, index) in ongoingUserProjects"
                :key="index"
              >
                <td class="border border-black p-2 break-words">
                  {{ proj.title }}
                </td>
                <td colspan="2" class="border border-black p-2 break-words">
                  {{ proj.funding_agency?.title ?? '—' }}
                </td>
                <td colspan="2" class="border border-black p-2 break-words">
                  {{ proj.proponent_role?.title ?? '—' }}
                </td>
              </tr>
            </table>
          </div>

              <!-- III. Project Profile -->
          <div>
            <h2 class="font-bold text-lg mb-2">III. PROJECT PROFILE</h2>
            <table class="table-auto w-full border border-black">
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2 w-1/3">1. Cooperating Agency/ies (indicate role/responsibility of cooperating agency)</td>
                <td class="p-2">{{ concept.cooperating_agency?.title }}<br />
                    <small class="italic text-gray-600">Role: ({{ concept.user_role_responsibility }})</small>
                </td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">2. Site(s) of Implementation</td>
                <td class="p-2">
                  <span v-if="concept.site_of_implementations && concept.site_of_implementations.length">
                    <strong>Base Station:</strong>
                    {{
                      [
                        getBarangayName(concept.site_of_implementations[0].barangay_id),
                        getMunicipalityName(concept.site_of_implementations[0].municipality_id),
                        getProvinceName(concept.site_of_implementations[0].province_id),
                        getRegionName(concept.site_of_implementations[0].region_id),
                        getCountryName(concept.site_of_implementations[0].country_id)
                      ].filter(Boolean).join(', ')
                    }}
                    <br />
                    <strong>Other implementation site(s):</strong>
                    <ul v-if="concept.site_of_implementations.length > 1" class="list-disc ml-6">
                      <li
                        v-for="(site, index) in concept.site_of_implementations.slice(1)"
                        :key="site.site_id"
                      >
                        {{
                          [
                            getBarangayName(site.barangay_id),
                            getMunicipalityName(site.municipality_id),
                            getProvinceName(site.province_id),
                            getRegionName(site.region_id),
                            getCountryName(site.country_id)
                          ].filter(Boolean).join(', ')
                        }}
                      </li>
                    </ul>
                    <span v-else>None</span>
                  </span>
                  <span v-else>Base Station: —<br />Other implementation site(s): —</span>
                </td>
              </tr>
              <tr class="border border-black align-top">
                <td class="font-bold border-r border-black p-2 w-1/4">
                  3. Type of Project <span class="italic text-xs">(Check one)</span>
                </td>
                <td class="p-2">
                  <ul class="space-y-1">
                    <li>
                      <label>
                        <input
                          type="checkbox"
                          disabled
                          :checked="concept.type_of_project === 1"
                        />
                        Research and Development
                      </label>
                    </li>

                    <li>
                      <label>
                        <input
                          type="checkbox"
                          disabled
                          :checked="concept.type_of_project === 2"
                        />
                        R&amp;D Results Utilization
                      </label>
                    </li>

                    <li>
                      <label>
                        <input
                          type="checkbox"
                          disabled
                          :checked="concept.type_of_project === 3"
                        />
                        Innovative Human Resource Development
                      </label>
                    </li>

                    <li>
                      <label>
                        <input
                          type="checkbox"
                          disabled
                          :checked="concept.type_of_project === 4"
                        />
                        Provision of Quality S&amp;T Service
                      </label>
                    </li>
                  </ul>
                </td>
              </tr>


              <tr>
                <td class="font-bold border border-black p-2" rowspan="5">4. R&D Program</td>
                <td class="border border-black text-center font-bold p-2"> </td>    
                <th class="border border-black text-center p-2">Basic</th>
                <th class="border border-black text-center p-2">Applied</th>
              </tr>

              <tr
                v-for="(label, type) in {
                  1: 'a) Agriculture, Aquatic and Natural Resources',
                  2: 'b) Health',
                  3: 'c) Industry, Energy and Emerging Technology',
                  4: 'd) Disaster Risk Reduction and Climate Change Adaptation'
                }"
                :key="type"
              >
                <td class="border border-black p-2">{{ label }}</td>

                <!-- BASIC -->
                <td class="border border-black text-center">
                  <input
                    type="checkbox"
                    disabled
                    :checked="+concept.program_id === 1 && +concept.program_type === +type"
                  />
                </td>

                <!-- APPLIED -->
                <td class="border border-black text-center">
                  <input
                    type="checkbox"
                    disabled
                    :checked="+concept.program_id === 2 && +concept.program_type === +type"
                  />
                </td>
              </tr>
            </table>
                  <!-- DOST Pillars & Thematic Areas -->
            <div class="grid grid-cols-2 gap-6 mt-4 text-sm">
                <!-- DOST Pillars Pursued -->
                <div>
                  <h3 class="font-bold mb-1">5. DOST Pillars Pursued <span class="italic text-xs">(Check all that apply)</span></h3>
                  <ul>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('1')" /> Human Wellbeing</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('2')" /> Wealth Creation</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('3')" /> Wealth Protection</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('4')" /> Sustainability</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('5')" /> Governance</label></li>
                  </ul>
                </div>

                <!-- DOST Thematic Areas -->
                <div>
                <h3 class="font-bold mb-1">6. DOST Thematic Areas Covered <span class="italic text-xs">(Check all that apply)</span></h3>
                <ul>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('1')" /> Learning, Education, and Culture</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('2')" /> Health and Wellbeing</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('3')" /> Food and Agriculture</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('4')" /> Industrial Solutions and Competitiveness Development</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('5')" /> Transport and Mobility</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('8')" /> Energy and Utilities System</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('6')" /> Environment & Natural Resources</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('7')" /> Climate, Disaster Resilience, and Human Security</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('9')" /> Governance</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Others')" /> Others (please specify)</label></li>
                </ul>
                </div>
            </div>

            <!-- Project Summary -->
            <div class="mt-4">
                <h3 class="font-bold text-sm mb-1">(7) Project Summary</h3>
                <p class="italic text-xs mb-2">
                (Please briefly describe your proposed research project... max of 1,500 words.)
                </p>
                <div class="border border-gray-400 p-4 text-sm" v-html="concept.overall_summary"></div>
            </div>
                        <p class="italic text-xs mt-2">
                <strong>Note:</strong>Use A4 size paper, Arial typeface 10 points.
            </p>
          </div>
                  <!-- Submitted By (Only in Export) -->
          <div v-if="isExporting" class="mt-8">
            <h3 class="font-bold text-sm mb-1">(8) SUBMITTED BY (Project Leader)</h3>
            <table class="table-auto w-full border border-black text-sm">
              <tr class="border border-black">
                <td class="border border-black p-2 w-1/4">Signature</td>
                <td class="border border-black p-2 h-16"></td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Printed Name</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Designation/Title</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.designation }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Date</td>
                <td class="border border-black p-2">{{ new Date().toLocaleDateString('en-PH') }}</td>
              </tr>
            </table>
          </div>
      </div>
    </div>
    <div v-if="activeTile === 'details' && ![2, 4, 6, 7].includes(concept.proposal_type)">
      <div class="text-md text-black space-y-10" :class="{ 'max-w-6xl mx-auto mt-10 p-8 border rounded shadow': !isExporting }">

        <!-- I. CONCEPT PROGRAM PROPOSAL SUMMARY INFORMATION -->
        <div>
          <h2 class="font-bold text-lg mb-2">I. CONCEPT PROGRAM PROPOSAL SUMMARY INFORMATION</h2>
          <table class="table-auto w-full border border-black">
            <tr class="border border-black">
              <td class="font-bold border border-black p-2 w-1/3">1. Full Program Title</td>
              <td class="border border-black p-2">{{ concept.public_title }}</td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">2. Program Duration <span class="italic">(in months)</span></td>
              <td class="p-2">
                <span v-if="projectDurationMonths !== null">
                  {{ projectDurationMonths }} {{ projectDurationMonths === 1 ? 'month' : 'months' }}
                </span>
                <span v-else>—</span>
              </td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">3. Estimated Budgetary</td>
              <td class="p-2">
                <span> {{ totalComponentBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}</span>
              </td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">
                4. Principal Research Question to be Addressed by the Program
                <span class="italic">(100 words only)</span>
              </td>
              <td class="border border-black p-2" v-html="concept.prqa_byProgram"></td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">5. Program Leader</td>
              <td class="border border-black p-2">
                {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
              </td>
            </tr>
          </table>
        </div>
        <!-- II. PROGRAM PROPOSAL -->
        <div>
          <h2 class="font-bold text-lg mb-2">II. PROGRAM PROPOSAL</h2>
          <table class="table-auto w-full border border-black text-sm">
            <thead>
              <tr class="bg-gray-100">
                <th class="border border-black p-2 w-1/2 text-left">1. Title of Component Projects</th>
                <th class="border border-black p-2 text-left">2. Project Leader / Designation and Institutions</th>
                <th class="border border-black p-2 text-left">3. Estimated Amount to be Requested</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(proj, index) in componentProjects" :key="index">
                <td class="border p-2 italic">
                  Project {{ index + 1 }}:
                  <Link :href="`/concept/${proj.concept_id}/view/`" class="text-blue-600 hover:underline">
                    {{ proj.title }}
                  </Link>
                </td>
                <td class="border p-2">
                  {{ proj.leader }}<br />
                  {{ proj.designation }}<br />
                  {{ proj.institution }}
                </td>
                <td class="border p-2 text-right">₱{{ Number(proj.amount).toLocaleString() }}</td>
              </tr>
              <tr v-if="componentProjects?.length === 0">
                <td colspan="3" class="border border-black p-2 text-center text-gray-500 italic">
                  No component projects available.
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Program Summary -->
          <div class="mt-6 border border-black">
            <div class="font-bold p-2 border-b border-black">4. PROGRAM SUMMARY</div>
            <div class="p-4 text-justify leading-relaxed" v-html="concept.overall_summary"></div>
          </div>
            <p class="italic text-xs mt-2">
                <strong>Note:</strong>Use A4 size paper, Arial typeface 10 points.
            </p>
          <div v-if="isExporting" class="mt-8">
            <h3 class="font-bold text-sm mb-1">(7) SUBMITTED BY (Program Leader)</h3>
            <table class="table-auto w-full border border-black text-sm">
              <tr class="border border-black">
                <td class="border border-black p-2 w-1/4">Signature</td>
                <td class="border border-black p-2 h-16"></td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Printed Name</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Designation/Title</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.designation }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Date</td>
                <td class="border border-black p-2">{{ new Date().toLocaleDateString('en-PH') }}</td>
              </tr>
            </table>
          </div>

        </div>
      </div>
    </div>
    <div v-if="activeTile === 'budget'" class="max-w-6xl mx-auto mt-6 p-6 bg-white border rounded shadow space-y-6 text-sm">
      <section>
        <h2 class="font-semibold text-blue-900 text-lg mb-2 uppercase">Budget Overview</h2>

        <!-- Program Type: Show Component Projects Budget -->
        <div v-if="[1, 3, 5].includes(concept.proposal_type)">
          <h3 class="font-semibold text-md mb-2">Estimated Budget per Component Project</h3>

              <table class="min-w-full border text-sm mt-4">
                <thead>
                  <tr class="bg-blue-100">
                    <th class="p-2 w-1/2 text-left">Title of Component Projects</th>
                    <th class="p-2 text-left">Estimated Amount to be Requested</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(proj, index) in componentProjects" :key="index">
                    <td class="border p-2 italic">
                      Project {{ index + 1 }}:
                      <Link :href="`/concept/${proj.concept_id}view/`" class="text-blue-600 hover:underline">
                        {{ proj.title }}
                      </Link>
                    </td>
                    <td class="border p-2 text-right">₱{{ Number(proj.amount).toLocaleString() }}</td>
                  </tr>
                  <tr v-if="componentProjects?.length === 0">
                    <td colspan="3" class="border border-black p-2 text-center text-gray-500 italic">
                      No component projects available.
                    </td>
                  </tr>
                </tbody>
                <tr class="font-semibold bg-gray-100">
                  <td class="border px-4 py-2 text-right">Total:</td>
                  <td class="border px-4 py-2 text-left text-blue-800">
                    {{ totalComponentBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}
                  </td>
                </tr>
              </table>

        </div>

        <!-- Project Type: Show Yearly Breakdown -->
        <div v-else>
          <div v-if="Array.isArray(estimatedBudgetary) && estimatedBudgetary.length" class="overflow-x-auto">
            <table class="min-w-full border text-sm mt-4">
              <thead class="bg-blue-100">
                <tr>
                  <th class="border px-4 py-2 text-left">Year</th>
                  <th class="border px-4 py-2 text-left">Total</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(entry, index) in estimatedBudgetary" :key="index">
                  <td class="border px-4 py-2">Year {{ index + 1 }}</td>
                  <td class="border px-4 py-2">
                    ₱{{ parseFloat(entry.eb_amount).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}
                  </td>
                </tr>
                <tr class="font-semibold bg-gray-100">
                  <td class="border px-4 py-2 text-right">Total:</td>
                  <td class="border px-4 py-2 text-left text-blue-800">
                    {{ totalEstimatedBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="text-gray-600">No estimated budgetary data available.</div>
        </div>
      </section>
    </div>
    <div v-if="activeTile === 'status'" class="max-w-6xl mx-auto mt-6 p-6 bg-white border rounded shadow space-y-6 text-sm">
          <h3 class="text-lg font-semibold text-gray-700 mb-4">Status</h3>
          <table class="w-full text-sm text-left border">
            <thead class="bg-blue-100">
              <tr>
                <th class="px-4 py-2">TRANSITION</th>
                <th class="px-4 py-2">UPDATED BY</th>
                <th class="px-4 py-2">DATE CREATED</th>
                <th class="px-4 py-2">EVALUATION LEVEL</th>
                <th class="px-4 py-2">REMARKS</th>
                <th class="px-4 py-2">STATUS</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="status in statuses" :key="status.submission_status_id" class="border-t">
                <td class="px-4 py-2">{{ status.transition_title || '-' }}</td>
                <td class="px-4 py-2">{{ status.updated_by }}</td>
                <td class="px-4 py-2">{{ formatDateTime(status.date_created) }}</td>
                <td class="px-4 py-2">{{ evaluationLabel(status.evaluation_level) }}</td>
                <td class="px-4 py-2 whitespace-pre-wrap" v-html="status.remarks" />
                <td class="px-4 py-2">
                  <span
                    class="inline-block px-2 py-1 rounded text-black text-s"
                    :style="{ backgroundColor: status.legend || '#999' }"
                  >
                    {{ status.status }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
    </div>
<div class="print-export-holder">
    <div class="avoid-break">
    <!-- Project (2, 4, 6, 7) -->
      <div  v-if="[2, 4, 6, 7].includes(concept.proposal_type)" id="printable-concept">
        <div class="text-md text-black space-y-10" :class="{ 'max-w-6xl mx-auto mt-10 p-8 border rounded shadow': !isExporting }">
          <!-- Export-only message -->
          <div v-if="isExporting" class="mb-6 text-sm leading-relaxed text-justify px-6">
            <br /><br />
            <h2 class="text-center font-bold text-lg uppercase">PROJECT CONCEPT PROPOSAL</h2>
            <p class="italic text-center mb-4">(To be accomplished by the researcher)</p>
            <p><br />Dear Proponent:<br /><br />
              hank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form and answering the following questions which will possibly take you at least half an hour. Approved projects are the government's investments on you and your institution. Your answers are very important to us as they may indicate your potential contributions to these public investments. We wish you all the best.<br /><br />
              Sincerely,<br /><strong>DOST</strong></p>
          </div>
                <!-- I. Concept Proposal Summary -->
            <div>
              <h2 class="font-bold text-lg mb-2">I. CONCEPT PROJECT PROPOSAL SUMMARY INFORMATION</h2>
              <table class="table-auto w-full border border-black">
                <tr class="border border-black">
                  <td class="font-bold border-r border-black p-2 w-1/3">1. Project Title</td>
                  <td class="p-2">{{ concept.public_title }}</td>
                </tr>
                <tr class="border border-black">
                  <td class="font-bold border-r border-black p-2">2. Project Duration <span class="italic">(in months)</span></td>
                 <td class="p-2">
                  <span v-if="projectDurationMonths !== null">
                    {{ projectDurationMonths }} {{ projectDurationMonths === 1 ? 'month' : 'months' }}
                  </span>
                  <span v-else>—</span>
                </td>

                </tr>
                <tr class="border border-black">
                  <td class="font-bold border-r border-black p-2">3. Estimated Budgetary Requirement</td>
                  <td class="p-2"> {{ totalEstimatedBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}</td>
                </tr>
                <tr class="border border-black">
                  <td class="font-bold border-r border-black p-2">
                        4. Principal Research Question to be Addressed <span class="italic">(maximum of 100 words)</span>
                  </td>
                  <td class="p-2" v-html="concept.descriptive_summary"></td>
                </tr>
              </table>
            </div>
            <!-- II. Project Leader Profile -->
            <div>
              <h2 class="font-bold text-lg mb-2">II. PROJECT LEADER PROFILE</h2>

              <table class="w-full border border-black table-fixed">
                <!-- Header row -->
                <tr>
                  <th class="border border-black p-2 text-left w-[20%]">1) Name</th>
                  <th class="border border-black p-2 text-left w-[20%]">2) Position</th>
                  <th class="border border-black p-2 text-left w-[20%]">3) Organization</th>
                  <th class="border border-black p-2 text-left w-[20%]">4) Department / Division</th>
                  <th class="border border-black p-2 text-left w-[20%]">
                    5) Contact Details<br />
                    <span class="italic text-xs">(telephone number, email)</span>
                  </th>
                </tr>

                <!-- Values row -->
                <tr>
                  <td class="border border-black p-2 break-words">
                    {{ concept.user?.user_data?.first_name }}
                    {{ concept.user?.user_data?.last_name }}
                  </td>
                  <td class="border border-black p-2 break-words">
                    {{ concept.user?.user_data?.designation ?? '—' }}
                  </td>
                  <td class="border border-black p-2 break-words">
                    {{
                      concept.user?.user_data?.institution_id == 4386
                        ? `Other Agency - ${concept.user?.user_data?.institution_other || '—'}`
                        : (concept.user?.user_data?.institution?.title || '—')
                    }}
                  </td>
                  <td class="border border-black p-2 break-words">
                    {{ concept.user_department ?? '—' }}
                  </td>
                  <td class="border border-black p-2 break-words">
                    {{ concept.user?.user_data?.mobile ?? '—' }}<br />
                    {{ concept.user?.email ?? '—' }}
                  </td>
                </tr>

                <!-- Section 6 header -->
                <tr>
                  <td colspan="4" class="border border-black p-2 font-bold">
                    6) Other Ongoing Projects Being Handled by the Project Leader:
                  </td>
                  <td class="border border-black p-2 text-center">
                   {{ ongoingUserProjects.length }}
                  </td>
                </tr>

                <!-- Ongoing projects header -->
                <tr class="bg-gray-100">
                  <th class="border border-black p-2 text-left">Title of the Project</th>
                  <th colspan="2" class="border border-black p-2 text-left">Funding Agency</th>
                  <th colspan="2" class="border border-black p-2 text-left">Involvement in the Project</th>
                </tr>

                <!-- No projects -->
                <tr v-if="ongoingUserProjects.length === 0">
                  <td colspan="5" class="border border-black p-2 text-center italic">
                    No ongoing projects found
                  </td>
                </tr>

                <!-- Project rows -->
                <tr v-for="(proj, index) in ongoingUserProjects" :key="index">
                  <td class="border border-black p-2 break-words">
                    {{ proj.title }}
                  </td>
                  <td colspan="2" class="border border-black p-2 break-words">
                    {{ proj.funding_agency?.title ?? '—' }}
                  </td>
                  <td colspan="2" class="border border-black p-2 break-words">
                    {{ proj.proponent_role?.title ?? '—' }}
                  </td>
                </tr>
              </table>
            </div>
                <!-- III. Project Profile -->
            <div>
              <h2 class="font-bold text-lg mb-2">III. PROJECT PROFILE</h2>
              <table class="table-auto w-full border border-black">
                <tr class="border border-black">
                  <td class="font-bold border-r border-black p-2 w-1/3">1. Cooperating Agency/ies (indicate role/responsibility of cooperating agency)</td>
                  <td class="p-2">{{ concept.cooperating_agency?.title }}<br />
                      <small class="italic text-gray-600">Role: ({{ concept.user_role_responsibility }})</small>
                  </td>
                </tr>
                <tr class="border border-black">
                  <td class="font-bold border-r border-black p-2">2. Site(s) of Implementation</td>
                  <td class="p-2">
                    <span v-if="concept.site_of_implementations && concept.site_of_implementations.length">
                      <strong>Base Station:</strong>
                      {{
                        [
                          getBarangayName(concept.site_of_implementations[0].barangay_id),
                          getMunicipalityName(concept.site_of_implementations[0].municipality_id),
                          getProvinceName(concept.site_of_implementations[0].province_id),
                          getRegionName(concept.site_of_implementations[0].region_id),
                          getCountryName(concept.site_of_implementations[0].country_id)
                        ].filter(Boolean).join(', ')
                      }}
                      <br />
                      <strong>Other implementation site(s):</strong>
                      <ul v-if="concept.site_of_implementations.length > 1" class="list-disc ml-6">
                        <li
                          v-for="(site, index) in concept.site_of_implementations.slice(1)"
                          :key="site.site_id"
                        >
                          {{
                            [
                              getBarangayName(site.barangay_id),
                              getMunicipalityName(site.municipality_id),
                              getProvinceName(site.province_id),
                              getRegionName(site.region_id),
                              getCountryName(site.country_id)
                            ].filter(Boolean).join(', ')
                          }}
                        </li>
                      </ul>
                      <span v-else>None</span>
                    </span>
                    <span v-else>Base Station: —<br />Other implementation site(s): —</span>
                  </td>
                </tr>
                <tr class="border border-black align-top">
                  <td class="font-bold border-r border-black p-2 w-1/4">
                    3. Type of Project <span class="italic text-xs">(Check one)</span>
                  </td>
                  <td class="p-2">
                    <ul class="space-y-1">
                      <li>
                        <label>
                          <input
                            type="checkbox"
                            disabled
                            :checked="concept.type_of_project === 1"
                          />
                          Research and Development
                        </label>
                      </li>

                      <li>
                        <label>
                          <input
                            type="checkbox"
                            disabled
                            :checked="concept.type_of_project === 2"
                          />
                          R&amp;D Results Utilization
                        </label>
                      </li>

                      <li>
                        <label>
                          <input
                            type="checkbox"
                            disabled
                            :checked="concept.type_of_project === 3"
                          />
                          Innovative Human Resource Development
                        </label>
                      </li>

                      <li>
                        <label>
                          <input
                            type="checkbox"
                            disabled
                            :checked="concept.type_of_project === 4"
                          />
                          Provision of Quality S&amp;T Service
                        </label>
                      </li>
                    </ul>
                  </td>
                </tr>

                <tr>
                  <td class="font-bold border border-black p-2" rowspan="5">4. R&D Program</td>
                  <td class="border border-black text-center font-bold p-2"> </td>    
                  <th class="border border-black text-center p-2">Basic</th>
                  <th class="border border-black text-center p-2">Applied</th>
                </tr>

                        <!-- Subtopic rows -->
                <tr v-for="(label, type) in {
                      1: 'a) Agriculture, Aquatic and Natural Resources',
                      2: 'b) Health',
                      3: 'c) Industry, Energy and Emerging Technology',
                      4: 'd) Disaster Risk Reduction and Climate Change Adaptation'
                  }"
                  :key="type">
                  <td class="border border-black p-2">{{ label }}</td>
                  <td class="border border-black text-center">
                    <input
                      type="checkbox"
                      disabled
                      :checked="concept.program_type == type && concept.program_id == 1"
                    />
                  </td>
                  <td class="border border-black text-center">
                    <input
                      type="checkbox"
                      disabled
                      :checked="concept.program_type == type && concept.program_id == 2"
                    />
                  </td>

                </tr>
                    </table>
                    <!-- DOST Pillars & Thematic Areas -->
              <div class="grid grid-cols-2 gap-6 mt-4 text-sm">
                  <!-- DOST Pillars Pursued -->
                  <div>
                  <h3 class="font-bold mb-1">5. DOST Pillars Pursued <span class="italic text-xs">(Check all that apply)</span></h3>
                  <ul>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('1')" /> Human Wellbeing</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('2')" /> Wealth Creation</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('3')" /> Wealth Protection</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('4')" /> Sustainability</label></li>
                       <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('5')" /> Governance</label></li>
                  </ul>
                  </div>

                  <!-- DOST Thematic Areas -->
                  <div>
                  <h3 class="font-bold mb-1">6. DOST Thematic Areas Covered <span class="italic text-xs">(Check all that apply)</span></h3>
                  <ul>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('1')" /> Learning, Education, and Culture</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('2')" /> Health and Wellbeing</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('3')" /> Food and Agriculture</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('4')" /> Industrial Solutions and Competitiveness Development</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('5')" /> Transport and Mobility</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('8')" /> Energy and Utilities System</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('6')" /> Environment & Natural Resources</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('7')" /> Climate, Disaster Resilience, and Human Security</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('9')" /> Governance</label></li>
                      <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Others')" /> Others (please specify)</label></li>
                  </ul>
                  </div>
              </div>

              <!-- Project Summary -->
              <div class="mt-4">
                  <h3 class="font-bold text-sm mb-1">(7) Project Summary</h3>
                  <p class="italic text-xs mb-2">
                  (Please briefly describe your proposed research project... max of 1,500 words.)
                  </p>
                  <div class="border border-gray-400 p-4 text-sm" v-html="concept.overall_summary"></div>
              </div>
            </div>
                    <!-- Submitted By (Only in Export) -->
            <div v-if="isExporting" class="mt-8 submitted-container no-split">
              <h3 class="font-bold text-sm mb-1">(8) SUBMITTED BY (Project Leader)</h3>
              <table class="table-auto w-full border border-black text-sm">
                <tr class="border border-black">
                  <td class="border border-black p-2 w-1/4">Signature</td>
                  <td class="border border-black p-2 h-16"></td>
                </tr>
                <tr class="border border-black">
                  <td class="border border-black p-2">Printed Name</td>
                  <td class="border border-black p-2">
                    {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
                  </td>
                </tr>
                <tr class="border border-black">
                  <td class="border border-black p-2">Designation/Title</td>
                  <td class="border border-black p-2">
                    {{ concept.user?.user_data?.designation }}
                  </td>
                </tr>
                <tr class="border border-black">
                  <td class="border border-black p-2">Date</td>
                  <td class="border border-black p-2">{{ new Date().toLocaleDateString('en-PH') }}</td>
                </tr>
              </table>
               <p class="italic text-xs mt-2">
                <strong>Note:</strong> If the project is part of a program, this form should be submitted
                together with the program concept proposal and one (1) curriculum vitae.
                Use A4 size paper, Arial typeface 10 points.
              </p>
            </div>
        </div>
      </div>
      <div v-else id="printable-concept" >
        <div class="text-md text-black space-y-10" :class="{ 'max-w-6xl mx-auto mt-10 p-8 border rounded shadow': !isExporting }">
          <!-- Export-only message -->
          <div v-if="isExporting" class="mb-6 text-sm leading-relaxed text-justify px-6">
            <br /><br />
              <h2 class="text-center font-bold text-lg uppercase leading-tight">PROGRAM CONCEPT PROPOSAL</h2>
              <p class="text-center text-sm leading-tight">(For the Whole Program)</p>
              <p class="text-center text-sm leading-tight">(To be accomplished by the researcher)</p>

            <p>
              <br />
              Dear Proponent:<br /><br />
              Thank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form and answering the following questions which will possibly take you at least half an hour. Approved projects are the government's investments on you and your institution. Your answers are very important to us as they may indicate your potential contributions to these public investments in research and development. We wish you all the best.
              <br /><br />
              Sincerely,<br />
              <strong>DOST</strong>
            </p>
          </div>

          <!-- I. CONCEPT PROGRAM PROPOSAL SUMMARY INFORMATION -->
          <div>
            <h2 class="font-bold text-lg mb-2">I. CONCEPT PROGRAM PROPOSAL SUMMARY INFORMATION</h2>
            <table class="table-auto w-full border border-black">
              <tr class="border border-black">
                <td class="font-bold border border-black p-2 w-1/3">1. Full Program Title</td>
                <td class="border border-black p-2">{{ concept.public_title }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border border-black p-2">2. Program Duration <span class="italic">(in months)</span></td>
                <td class="p-2">
                  <span v-if="projectDurationMonths !== null">
                    {{ projectDurationMonths }} {{ projectDurationMonths === 1 ? 'month' : 'months' }}
                  </span>
                  <span v-else>—</span>
                </td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border border-black p-2">3. Estimated Program Amount to be Requested</td>
                <td class="border border-black p-2">
                  {{ totalComponentBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border border-black p-2">
                  4. Principal Research Question to be Addressed by the Program
                  <span class="italic">(100 words only)</span>
                </td>
                <td class="border border-black p-2" v-html="concept.prqa_byProgram"></td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border border-black p-2">5. Program Leader</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
                </td>
              </tr>
            </table>
          </div> <br /><br /><br /><br />
          <!-- II. PROGRAM PROPOSAL -->
          <div>
            <h2 class="font-bold text-lg mb-2">II. PROGRAM PROPOSAL</h2>
            <table class="table-auto w-full border border-black text-sm">
              <thead>
                <tr class="bg-gray-100">
                  <th class="border border-black p-2 w-1/2 text-left">1. Title of Component Projects</th>
                  <th class="border border-black p-2 text-left">2. Project Leader / Designation and Institutions</th>
                  <th class="border border-black p-2 text-left">3. Estimated Amount to be Requested</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(proj, index) in componentProjects" :key="index">
                  <td class="border p-2 italic">
                    Project {{ index + 1 }}:
                    <Link :href="`/concept/${proj.concept_id}view/`" class="text-blue-600 hover:underline">
                      {{ proj.title }}
                    </Link>
                  </td>
                  <td class="border p-2">
                    {{ proj.leader }}<br />
                    {{ proj.designation }}<br />
                    {{ proj.institution }}
                  </td>
                  <td class="border p-2 text-right">₱{{ Number(proj.amount).toLocaleString() }}</td>
                </tr>
                <tr v-if="componentProjects?.length === 0">
                  <td colspan="3" class="border border-black p-2 text-center text-gray-500 italic">
                    No component projects available.
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Program Summary -->
            <div class="mt-6 border border-black">
              <div class="font-bold p-2 border-b border-black">4. PROGRAM SUMMARY</div>
              <div class="p-4 text-justify leading-relaxed" v-html="concept.overall_summary"></div>
            </div>

            <div v-if="isExporting" class="mt-8 submitted-container no-split">
              <h3 class="font-bold text-sm mb-1">(7) SUBMITTED BY (Program Leader)</h3>
              <table class="table-auto w-full border border-black text-sm">
                <tr class="border border-black">
                  <td class="border border-black p-2 w-1/4">Signature</td>
                  <td class="border border-black p-2 h-16"></td>
                </tr>
                <tr class="border border-black">
                  <td class="border border-black p-2">Printed Name</td>
                  <td class="border border-black p-2">
                    {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
                  </td>
                </tr>
                <tr class="border border-black">
                  <td class="border border-black p-2">Designation/Title</td>
                  <td class="border border-black p-2">
                    {{ concept.user?.user_data?.designation }}
                  </td>
                </tr>
                <tr class="border border-black">
                  <td class="border border-black p-2">Date</td>
                  <td class="border border-black p-2">{{ new Date().toLocaleDateString('en-PH') }}</td>
                </tr>
              </table>
              <p class="italic text-xs mt-2">
                <strong>Note:</strong>Use A4 size paper, Arial typeface 10 points.
              </p>
            </div>

          </div>
        </div>
      </div><br /><br />
    </div>
  </div>

</template>
<style>
.avoid-break {
  page-break-inside: avoid;
  break-inside: avoid;
}

table{
  table-layout: fixed;   /* forces cells to respect width */
  width: 100%;
}

td, th{
  white-space: normal !important;
  word-break: break-word;     /* breaks long words */
  overflow-wrap: anywhere;    /* breaks long emails/strings safely */
  vertical-align: top;
}

/* optional: make long emails look nicer */
.wrap-text{
  white-space: normal !important;
  word-break: break-word;
  overflow-wrap: anywhere;
}

div, section {
  page-break-inside: avoid;
}

.no-split {
  page-break-inside: avoid !important;
  break-inside: avoid !important;

  page-break-before: auto !important;
  page-break-after: auto !important;
}

.submitted-container {
  margin-top: 20px;
}
.print-export-holder {
  position: absolute;
  left: -99999px;
  top: 0;
  width: 1100px;
  background: white;
  z-index: -1;
}
</style>

