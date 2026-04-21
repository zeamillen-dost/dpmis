<script setup>
import { ref, onMounted, computed } from 'vue'
import axios from 'axios'
import { useProposalFormStore } from '@/stores/proposalFormStore'
import { storeToRefs } from 'pinia'
import CSFModal from '@/Components/CSFModal.vue';
import Swal from 'sweetalert2';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({})
  },
  submissionId: {
    type: [String, Number],
    default: null
  }
})
const page = usePage();
const preloadGif = new Image()
preloadGif.src = '/loading.gif'
const emit = defineEmits(['next', 'prev'])
const userId = computed(() => page.props?.auth?.user?.id ?? null)

const proposalFormStore = useProposalFormStore()
const submissionId = computed(() => props.submissionId ?? proposalFormStore.submissionId ?? null)
const { selectedConcept } = storeToRefs(proposalFormStore)
const showCSFModal = ref(false);
const csfQuestions = ref([]);

const step1 = ref(null)
const step2 = ref(null)
const step3 = ref(null)
const step6 = ref([])

const conceptId = computed(() => {
  return (
    selectedConcept.value?.concept?.concept_id ||
    step1.value?.concept_id ||
    step1.value?.concept_proposal ||
    step2.value?.concept_id || // backup from step2b
    null
  );
});

const agencies = ref([])
const grantTypes = ref([])
const pillars = ref([])
const priorityAreas = ref([])
const socioeconomic = ref([])
const portfolios = ref([])
const hnrdaItems = ref([])
const hnrda = ref([])
const nuhra = ref([])
const sdgs = ref([])

const proposalTypes = {
  1: 'R&D Program (Minimum of 2 component projects required)',
  2: 'R&D Project',
  3: 'Non-R&D Program (Minimum of 2 component projects required)',
  4: 'Non-R&D Project',
  5: 'Startup R&D Program (Minimum of 2 component projects required)',
  6: 'Startup R&D Project',
  7: 'TECHNICOM R&D Project'
}

const proposalClassifications = {
  1: 'New proposal',
  2: 'Resubmitted proposal',
  3: 'Directed proposal'
}

/* ---------------- utils ---------------- */
function normalizeList(x) {
  // return an array no matter how the API wraps it
  if (Array.isArray(x)) return x
  if (!x || typeof x !== 'object') return []
  // common wrappers
  if (Array.isArray(x.data)) return x.data
  if (x.data && Array.isArray(x.data.data)) return x.data.data
  for (const k of [
    'result','results','items','list','records','rows',
    // sometimes named by resource
    'agencies','pillars','priorityareas','sdgs','portfolio','socioeconomic','hnrdaItems'
  ]) {
    if (Array.isArray(x[k])) return x[k]
  }
  // last resort: first array-valued property
  for (const v of Object.values(x)) {
    if (Array.isArray(v)) return v
    if (v && typeof v === 'object' && Array.isArray(v.data)) return v.data
  }
  return []
}
function parseIdsFlexible(val) {
  if (val == null || val === '') return []
  if (Array.isArray(val)) return val.map(String)
  if (typeof val === 'number') return [String(val)]

  if (typeof val === 'string') {
    let s = val.trim()
    try {
      let maybe = JSON.parse(s)
      if (typeof maybe === 'string') {
        s = maybe
        maybe = JSON.parse(s)
      }

      if (Array.isArray(maybe)) return maybe.map(String)
      if (maybe != null) return [String(maybe)]
    } catch (_) {}

    return s
      .replace(/^\[|\]$/g, '')
      .split(',')
      .map(v => v.replace(/"/g, '').trim())
      .filter(Boolean)
  }

  return [String(val)]
}

function hasPlainValue(value) {
  if (value === null || value === undefined) return false
  const cleaned = String(value).trim()
  return cleaned !== '' && cleaned !== 'N/A' && cleaned !== '—'
}

function hasHtmlValue(value) {
  if (value === null || value === undefined) return false

  const cleaned = String(value)
    .replace(/<[^>]*>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/\s+/g, ' ')
    .trim()

  return cleaned !== ''
}

async function loadRequiredAgencies() {
  if (!step2.value) return

  const ids = new Set()

  if (step2.value.implementing_agency_id) {
    ids.add(String(step2.value.implementing_agency_id))
  }

  parseIdsFlexible(step2.value.co_implementing_agency_ids).forEach(x => ids.add(String(x)))

  const coopRaw =
    step2.value.cooperating_agencies ??
    step2.value.cooperating_agency_ids ??
    step2.value.cooperating_agency_id

  parseIdsFlexible(coopRaw).forEach(x => ids.add(String(x)))

  const finalIds = [...ids].filter(Boolean)

  if (!finalIds.length) {
    agencies.value = []
    return
  }

  // ✅ force ids[]=425&ids[]=27
  const params = new URLSearchParams()
  finalIds.forEach(id => params.append('ids[]', id))

  const { data } = await axios.get('/libraries/api/agencies/by-ids', { params })

  agencies.value = Array.isArray(data) ? data : normalizeList(data)

  console.log('[S7] agencies loaded:', agencies.value.map(a => a.agency_id))
}

/* ---------------- steps ---------------- */
async function loadSteps() {
  try {
    const [s1, s2, s3, s6, teamRes] = await Promise.all([
      axios.get(`/submissions/${submissionId.value}/step1`),
      axios.get(`/submissions/${submissionId.value}/step2b`),
      axios.get(`/submissions/${submissionId.value}/step3`),
      axios.get(`/submissions/${submissionId.value}/step6`),
      axios.get(`/submissions/${submissionId.value}/team-members`)
    ])

    step1.value = s1.data
    step2.value = s2.data
    step3.value = s3.data
    step6.value = s6.data
    team.value = teamRes.data?.members || []
  } catch (e) {
    console.warn('Failed to load one or more steps:', e)
  }
}

/* ---------------- libraries ---------------- */
async function loadLibraries() {
  try {
    const [g, p, pa, se, po, hi, h, nuhraRes, s] = await Promise.all([
      axios.get('/libraries/research-grant-types'),
      axios.get('/libraries/dost-pillars'),
      axios.get('/libraries/priority-areas'),
      axios.get('/libraries/socioeconomic'),
      axios.get('/libraries/portfolio'),
      axios.get('/libraries/hnrda-item'),
      axios.get('/libraries/hnrda'),
      axios.get('/libraries/nuhra'),
      axios.get('/libraries/sdgs'),
    ])

    grantTypes.value    = normalizeList(g.data)
    pillars.value       = normalizeList(p.data)
    priorityAreas.value = normalizeList(pa.data)
    socioeconomic.value = normalizeList(se.data)
    portfolios.value    = normalizeList(po.data)
    hnrdaItems.value    = normalizeList(hi.data)
    hnrda.value         = normalizeList(h.data)
    nuhra.value         = normalizeList(nuhraRes.data)
    sdgs.value          = normalizeList(s.data)
  } catch (error) {
    console.warn('Failed to load libraries:', error)
  }
}

async function loadSupplementaryTypes() {
  try {
    const { data } = await axios.get('/supplementaries')
    supplementaryTypes.value = Array.isArray(data) ? data : []
  } catch (e) {
    console.warn('[S7] Failed to load supplementary types:', e)
    supplementaryTypes.value = []
  }
}

function getSupplementaryTypeLabel(file) {
  const typeId = String(file?.upload_type ?? '').trim()
  const match = supplementaryTypes.value.find(t => String(t.id) === typeId)
  return match?.title || file?.type || '—'
}

function normalizeSupplementaryFiles(payload) {
  const raw = Array.isArray(payload)
    ? payload
    : Array.isArray(payload?.files)
      ? payload.files
      : []

  return raw.map(file => ({
    ...file,
    type_label: getSupplementaryTypeLabel(file),
    display_name: file.title_orig || file.title || file.file_name || '—',
    display_date: (file.date_uploaded || file.created_at || '').slice(0, 10) || '—',
    revision: file.revision ?? 0,
  }))
}

async function fetchSubmissionSupplementaryFiles(targetSubmissionId) {
  if (!targetSubmissionId) return []

  try {
    const { data } = await axios.get(`/submissions/${targetSubmissionId}/step6`)
    return normalizeSupplementaryFiles(data)
  } catch (e) {
    console.warn(`[S7] Failed to load supplementary files for submission ${targetSubmissionId}:`, e)
    return []
  }
}

async function fetchReviewSupplementaryFiles() {
  if (!submissionId.value) return

  // PROGRAM: show per component project
  if (isProgram.value) {
    try {
      const { data } = await axios.get(`/submissions/${submissionId.value}/components`)
      componentProjects.value = Array.isArray(data?.rows) ? data.rows : []

      const grouped = {}

      await Promise.all(
        componentProjects.value.map(async (project) => {
          grouped[project.submission_id] = await fetchSubmissionSupplementaryFiles(project.submission_id)
        })
      )

      componentFilesBySubmission.value = grouped
      files.value = []
    } catch (e) {
      console.warn('[S7] Failed to load program component files:', e)
      componentProjects.value = []
      componentFilesBySubmission.value = {}
      files.value = []
    }

    return
  }

  // PROJECT: show files from this submission only
  files.value = await fetchSubmissionSupplementaryFiles(submissionId.value)
  componentProjects.value = []
  componentFilesBySubmission.value = {}
}

const sitesOfImplementation = ref([])
const isLoadingSites = ref(false)

async function fetchSitesOfImplementation() {
  const sid = submissionId.value;
  const cid = conceptId.value;

  if (!sid) {
    console.warn(`[S7] Missing submissionId`);
    return;
  }

  const safeCid = cid || 0;

  isLoadingSites.value = true;
  try {
    const { data } = await axios.get(`/submissions/${sid}/concepts/${safeCid}/sites-with-names`);

    if (data.ok) {
      sitesOfImplementation.value = data.sites || [];
    } else {
      console.warn('[S7] Failed to load sites:', data.message);
    }
  } catch (error) {
    console.error('[S7] Error fetching sites of implementation:', error);
  } finally {
    isLoadingSites.value = false;
  }
}

const displaySites = computed(() =>
  (sitesOfImplementation.value || []).map(s => ({
    barangay:
      s.disp_barangay ??
      s.barangay_name ??
      s.foreign_barangay ??
      '—',
    municipality:
      s.disp_municipality ??
      s.municipality_name ??
      s.foreign_municipality ??
      '—',
    district:
      s.disp_district ??
      s.foreign_district ??
      '—',
    province:
      s.disp_province ??
      s.province_name ??
      s.foreign_province ??
      '—',
    region:
      s.disp_region ??
      s.region_name ??
      s.foreign_region ??
      '—',
    country:
      s.disp_country ??
      s.country_name ??
      '—',
    site_id: s.site_id ?? Math.random(),
  }))
)

const files = ref([])
const team = ref([]);

const supplementaryTypes = ref([])
const componentProjects = ref([])
const componentFilesBySubmission = ref({})

/* ---------------- helpers ---------------- */
function getTitleById(id, list, key = 'id', label = 'title') {
  const arr = normalizeList(list)
  if (!arr.length || id == null || id === '') return 'N/A'
  const hit = arr.find(item => String(item[key]) === String(id))
  return hit?.[label] ?? 'N/A'
}
function getTitlesByIds(ids, list, key = 'id', label = 'title') {
  const arr = normalizeList(list)
  const wanted = parseIdsFlexible(ids)
  if (!arr.length || !wanted.length) return []
  return arr.filter(item => wanted.includes(String(item[key]))).map(item => item[label])
}

// keyed lookups based on your samples
const getAgencyTitle   = id  => getTitleById(id, agencies.value,      'agency_id', 'title')
const getGrantType     = id  => getTitleById(id, grantTypes.value,    'research_grant_type_id', 'title')
const getPillar        = id  => getTitleById(id, pillars.value,       'pillars_id', 'title')
const getPriority = id => getTitleById(id, priorityAreas.value, 'pareas_id', 'title')
const getSDGTitles     = ids => getTitlesByIds(ids, sdgs.value,       'sdg_id', 'title')
function getSocioEconomicTitles(ids) {
  const arr = normalizeList(socioeconomic.value)
  const key =
    (arr[0] && (arr[0].socioE_id != null ? 'socioE_id'
              : arr[0].se_id != null ? 'se_id'
              : arr[0].socioeconomic_id != null ? 'socioeconomic_id'
              : 'id')) || 'id'
  return getTitlesByIds(ids, arr, key, 'title')
}
const priorityAreaLabel = computed(() => {
  if (!priorityAreas.value.length || !step2.value?.pareas_id) return 'N/A'
  return getTitleById(step2.value.pareas_id, priorityAreas.value, 'pareas_id', 'title')
})

function getPortfolioTitles(ids) {
  const arr = normalizeList(portfolios.value)
  const key =
    (arr[0] && (arr[0].portfolio_id != null ? 'portfolio_id'
              : arr[0].id != null ? 'id'
              : 'portfolio_id')) || 'portfolio_id'
  return getTitlesByIds(ids, arr, key, 'title')
}
function getHNRDAItem(id) {
  const arr = hnrdaItems.value
  const matchId = String(id)

  const result = arr.find(item => String(item.hnrda_item_id) === matchId)
  return result || null
}

const getHNRDATitle = id => getTitleById(id, hnrda.value, 'value', 'title')
const isCallClosed = ref(false)
const callClosedMessage = ref('')
const acceptedTerms = ref(false);

/* ---------------- nav ---------------- */

async function fetchCallStatus() {
  if (!submissionId.value) return

  try {
    await axios.get(`/submissions/${submissionId.value}/can-submit`)
    isCallClosed.value = false
    callClosedMessage.value = ''
  } catch (error) {
    if (error?.response?.status === 403) {
      isCallClosed.value = true
      callClosedMessage.value =
        error?.response?.data?.message ||
        error?.response?.data?.details ||
        'The Call for Proposal is already closed.'
      return
    }

    console.error('[Step 7] Failed to check call status:', error)
  }
}

const handleNext = async () => {
  if (isSubmitting.value) return

  if (isCallClosed.value) {
    await Swal.fire({
      icon: 'warning',
      title: 'Submission is no longer allowed',
      text: callClosedMessage.value || 'The Call for Proposal is already closed.',
      confirmButtonColor: '#d33',
    })
    return
  }

  if (!acceptedTerms.value) {
    return Swal.fire(
      'Terms required',
      'Please read and accept the Terms and Conditions before submitting.',
      'warning'
    )
  }

  isSubmitting.value = true

  try {
    await axios.patch(`/submissions/${submissionId.value}`, { step: 7 })

    await Swal.fire({
      icon: 'success',
      title: 'Accomplish the Client Satisfaction Form (CSF) as part of the process!',
      confirmButtonColor: '#3085d6',
      confirmButtonText: 'OK',
    })

    showCSFModal.value = true
  } catch (error) {
    console.error('[Step 7] Submission failed:', error)

    const backendMsg =
      error?.response?.data?.details ||
      error?.response?.data?.message ||
      'The Call for Proposal is already closed.'

    if (
      error?.response?.status === 403 ||
      String(backendMsg).toLowerCase().includes('already closed')
    ) {
      isCallClosed.value = true
      callClosedMessage.value = backendMsg

      await Swal.fire({
        icon: 'warning',
        title: 'Submission is no longer allowed',
        text: backendMsg,
        confirmButtonColor: '#d33',
      })
      return
    }

    await Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'Failed to submit proposal. Please try again later.',
      confirmButtonColor: '#d33',
    })
  } finally {
    isSubmitting.value = false
  }
}

const isSubmitting = ref(false)

const handlePrev = () => emit('prev')

onMounted(async () => {
  try {
    const res = await axios.get('/api/csf/questions');
    csfQuestions.value = res.data.map(q => ({ text: q.question, response: '', comment: '' }));
  } catch (e) {
  }
})

const isLoadingStep7 = ref(true)
onMounted(async () => {
  isLoadingStep7.value = true

  await loadLibraries()
  await loadSupplementaryTypes()
  await loadSteps()
  await loadRequiredAgencies()

  await Promise.all([
    fetchSitesOfImplementation(),
    fetchEquipments(),
    fetchCallStatus(),
    fetchLineItemBudget(),
    fetchReviewSupplementaryFiles(),
  ])

  isLoadingStep7.value = false
})

// --- Proposal-type gates (mirrors Step2b rules) ---
const proposalType = computed(() => Number(step1.value?.proposal_type ?? selectedConcept.value?.concept?.proposal_type ?? 0))
const isProgram      = computed(() => [1, 3, 5].includes(proposalType.value))
const isRDProject    = computed(() => proposalType.value === 2)
const isNonRDProject = computed(() => proposalType.value === 4)
const isStartupProj  = computed(() => proposalType.value === 6)

const lineItemBudget = ref([])
const isLoadingBudget = ref(false)

async function fetchLineItemBudget() {
  if (!submissionId.value) return

  isLoadingBudget.value = true

  try {
    const res = await axios.get(`/submissions/${submissionId.value}/lib-budget`)
    const payload = res.data || {}

    if (isProgram.value) {
      const rows = Array.isArray(payload.rows)
        ? payload.rows
        : Array.isArray(payload.budget)
          ? payload.budget
          : Array.isArray(payload)
            ? payload
            : []

      lineItemBudget.value = rows.map((row, index) => ({
        ...row,
        submission_id: row.submission_id ?? index,
        title: row.title ?? row.project_title ?? 'Untitled Project',
        counterpart_total: Number(row.counterpart_total || 0),
        dost_total: Number(row.dost_total || 0),
        lib_total: Number(row.lib_total || 0),
        reference_id: row.reference_id ?? 1,
      }))
    } else {
      const rows = Array.isArray(payload.rows)
        ? payload.rows
        : Array.isArray(payload.budget)
          ? payload.budget
          : Array.isArray(payload)
            ? payload
            : []

      lineItemBudget.value = rows.map((row, index) => ({
        year: row.year ?? row.cyear ?? index + 1,
        counterpart: Number(row.counterpart || row.counterpart_total || 0),
        dost: Number(row.dost || row.dost_total || 0),
        total: Number(row.total || row.lib_total || 0),
      }))
    }

    console.log('[S7] LIB response:', payload)
    console.log('[S7] lineItemBudget mapped:', lineItemBudget.value)
  } catch (e) {
    console.error('[S7] Error fetching budget:', e)
    lineItemBudget.value = []
  } finally {
    isLoadingBudget.value = false
  }
}

// Dynamic labels/headings like Step2b
const detailsHeader = computed(() => isProgram.value ? 'Step 2: Program Details' : 'Step 2: Project Details')
const titleLabel    = computed(() => isProgram.value ? 'Program Title' : 'Project Title')

function total(key) {
  return lineItemBudget.value
    .filter(r => r.lib_total > 0)
    .reduce((sum, r) => sum + (r[key] || 0), 0)
    .toLocaleString(undefined, { minimumFractionDigits: 2 });
}

const equipmentList = ref([])
const isLoadingEquipments = ref(false)

async function fetchEquipments() {
  if (!submissionId.value) return
  isLoadingEquipments.value = true
  try {
    const { data } = await axios.get(`/submissions/${submissionId.value}/equipments`)
    if (data.ok) {
      equipmentList.value = data.equipments || []
    }
  } catch (err) {
    console.warn('[S7] Failed to fetch equipments', err)
  } finally {
    isLoadingEquipments.value = false
  }
}

function getResearchType(value) {
  if (!value) return '—';
  switch (Number(value)) {
    case 1:
      return 'Basic Research';
    case 2:
      return 'Applied Research';
    default:
      return '—';
  }
}
// Filter only program-level LIB rows (exclude component projects)
const filteredLineItemBudget = computed(() => {
  if (!lineItemBudget.value || !lineItemBudget.value.length) return []
  return lineItemBudget.value.filter(row => !!row.reference_id && row.lib_total > 0)
})

async function ensureAgencyLoaded(id) {
  if (!id) return
  const exists = agencies.value.some(a => String(a.agency_id) === String(id))
  if (exists) return

  const { data } = await axios.get(`/libraries/api/agencies/${id}`)
  if (data?.ok && data.agency) {
    agencies.value.push(data.agency)
  }
}

function parseWeirdJsonString(val) {
  if (val == null || val === '') return null

  if (Array.isArray(val)) return val

  if (typeof val === 'string') {
    let s = val.trim()

    for (let i = 0; i < 3; i++) {
      try {
        const parsed = JSON.parse(s)
        if (typeof parsed === 'string') {
          s = parsed
          continue
        }
        return parsed
      } catch (_) {
        break
      }
    }

    return s
  }

  return val
}
const cooperatingAgencyTitles = computed(() => {
  const raw =
    step2.value?.cooperating_agencies ??
    step2.value?.cooperating_agency_ids ??
    step2.value?.cooperating_agency_id

  const ids = parseIdsFlexible(raw)

  return ids
    .map(id => getAgencyTitle(id))
    .filter(t => t && t !== 'N/A')
})

const coImplementingAgencyTitles = computed(() =>
  getTitlesByIds(step2.value?.co_implementing_agency_ids, agencies.value, 'agency_id', 'title')
)

const socioEconomicTitles = computed(() =>
  getSocioEconomicTitles(step2.value?.socioE_ids)
)

const portfolioTitles = computed(() =>
  getPortfolioTitles(step2.value?.portfolio_ids)
)

const sdgTitles = computed(() =>
  getSDGTitles(step2.value?.sdg_ids)
)
</script>

<template>
  <div class="space-y-8">
    <h2 class="text-lg font-bold">Step 6: Review & Submit</h2>
    <hr/>
    <div v-show="isLoadingStep7" class="flex flex-col justify-center items-center py-12">
      <img src="/loading.gif" alt="Loading..." class="h-28 w-28 mb-2" />
      <span class="text-gray-600 text-sm">Generating your final data...</span>
    </div>

    <div v-show="!isLoadingStep7">
      <!-- STEP 1 -->
      <section v-if="step1" class="text-sm space-y-1 mb-8 ">
        <h3 class="font-semibold text-blue-800 text-lg ">Step 1: Introduction</h3>
        <div><strong>Call for Proposal:</strong> {{ step1.call_proposal_title }}</div>
        <div><strong>Type of Proposal:</strong> {{ proposalTypes[step1.proposal_type] }}</div>
        <div><strong>Proposal Classification:</strong> {{ proposalClassifications[step1.proposal_classification] }}</div>
      </section>

      <!-- STEP 2 -->
      <section v-if="step2" class="text-sm space-y-1 mb-8">
        <h3 class="font-semibold text-blue-800 text-lg">{{ detailsHeader }}</h3>

        <div v-if="hasPlainValue(step2.public_title)"><strong>{{ titleLabel }}:</strong> {{ step2.public_title }}</div>
        <div v-if="hasPlainValue(step2.target_start_date)"><strong>Start Date:</strong>  {{ step2.target_start_date?.split(' ')[0] }}</div>
        <div v-if="hasPlainValue(step2.target_completion_date)"><strong>End Date:</strong> {{ step2.target_completion_date?.split(' ')[0] }}</div>
        <div v-if="hasPlainValue(getAgencyTitle(step2.implementing_agency_id)) && getAgencyTitle(step2.implementing_agency_id) !== 'N/A'">
          <strong>Implementing Agency:</strong> {{ getAgencyTitle(step2.implementing_agency_id) }}
        </div>

        <div v-if="coImplementingAgencyTitles.length">
          <strong>Co-implementing Agencies:</strong>
          {{ coImplementingAgencyTitles.join(', ') }}
        </div>

        <div v-if="cooperatingAgencyTitles.length">
          <strong>Cooperating Agency:</strong>
          {{ cooperatingAgencyTitles.join(', ') }}
        </div>

        <template v-if="!isProgram">
          <div class="mt-2">
            <strong>Site(s) of Implementation:</strong>
            <table class="table-auto border w-full text-xs mt-1">
              <thead class="bg-blue-300">
                <tr>
                  <th class="border px-2 py-1">Site #</th>
                  <th class="border px-2 py-1">Barangay</th>
                  <th class="border px-2 py-1">Municipality</th>
                  <th class="border px-2 py-1">Province</th>
                  <th class="border px-2 py-1">Region</th>
                  <th class="border px-2 py-1">Country</th>
                </tr>
              </thead>

              <tbody v-if="displaySites.length">
                <tr v-for="(site, idx) in displaySites" :key="site.site_id || idx">
                  <td class="border px-2 py-1">Site {{ idx + 1 }}</td>
                  <td class="border px-2 py-1">{{ site.barangay }}</td>
                  <td class="border px-2 py-1">{{ site.municipality }}</td>
                  <td class="border px-2 py-1">{{ site.province }}</td>
                  <td class="border px-2 py-1">{{ site.region }}</td>
                  <td class="border px-2 py-1">{{ site.country }}</td>
                </tr>
              </tbody>

              <tbody v-else>
                <tr>
                  <td class="border px-2 py-2 text-center" colspan="7">
                    No sites provided.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>

        <template v-if="!isProgram">
          <div v-if="hasPlainValue(getResearchType(step2.research_type)) && getResearchType(step2.research_type) !== '—'">
            <strong>Type of Research:</strong> {{ getResearchType(step2.research_type) }}
          </div>
        </template>

        <div v-if="hasPlainValue(getPillar(step2.pillars_id)) && getPillar(step2.pillars_id) !== 'N/A'">
          <strong>DOST Pillars:</strong> {{ getPillar(step2.pillars_id) }}
        </div>

        <div v-if="hasPlainValue(getPriority(step2.pareas_id)) && getPriority(step2.pareas_id) !== 'N/A'">
          <strong>Priority Areas:</strong> {{ getPriority(step2.pareas_id) }}
        </div>

        <div v-if="socioEconomicTitles.length">
          <strong>8-Point Agenda:</strong> {{ socioEconomicTitles.join(', ') }}
        </div>

        <div v-if="portfolioTitles.length">
          <strong>Portfolio:</strong> {{ portfolioTitles.join(', ') }}
        </div>

        <template v-if="!isProgram">
          <div v-if="hasPlainValue(getHNRDATitle(step2.hnrda_id)) && getHNRDATitle(step2.hnrda_id) !== 'N/A'">
            <strong>HNRDA:</strong> {{ getHNRDATitle(step2.hnrda_id) }}
          </div>

          <div v-if="hasPlainValue(getHNRDAItem(step2.hnrda_item_id)?.title)">
            <strong>HNRDA Item:</strong> {{ getHNRDAItem(step2.hnrda_item_id)?.title }}
          </div>
        </template>

        <div v-if="sdgTitles.length">
          <strong>SDG Addressed:</strong> {{ sdgTitles.join(', ') }}
        </div>

        <!-- Rich Text -->
        <div v-if="hasHtmlValue(step2.executive_summary)" class="mb-4">
          <strong>Executive Summary:</strong>
          <div v-html="step2.executive_summary"></div>
        </div>

        <template v-if="!isProgram">
          <div v-if="hasHtmlValue(step2.introduction)" class="mb-4">
            <strong>Introduction:</strong>
            <div v-html="step2.introduction"></div>
          </div>

          <div v-if="hasHtmlValue(step2.rationale)" class="mb-4">
            <strong>Rationale / Significance:</strong>
            <div v-html="step2.rationale"></div>
          </div>

          <div v-if="hasHtmlValue(step2.scientific_framework)" class="mb-4">
            <strong>Scientific Basis / Framework:</strong>
            <div v-html="step2.scientific_framework"></div>
          </div>

          <div v-if="hasHtmlValue(step2.objectives)" class="mb-4">
            <strong>General Objectives:</strong>
            <div v-html="step2.objectives"></div>
          </div>

          <div v-if="hasHtmlValue(step2.specific_objectives)" class="mb-4">
            <strong>Specific Objectives:</strong>
            <div v-html="step2.specific_objectives"></div>
          </div>

          <div v-if="hasHtmlValue(step2.literature)" class="mb-4">
            <strong>Review of Literature:</strong>
            <div v-html="step2.literature"></div>
          </div>
        </template>

        <div v-if="hasHtmlValue(step2.methodology)" class="mb-4">
          <strong>Methodology:</strong>
          <div v-html="step2.methodology"></div>
        </div>

        <template v-if="!isProgram">
          <div v-if="hasHtmlValue(step2.expected_outcome)" class="mb-4">
            <strong>Expected Outcomes:</strong>
            <div v-html="step2.expected_outcome"></div>
          </div>

          <div v-if="hasHtmlValue(step2.social_impact)" class="mb-4">
            <strong>Social Impact:</strong>
            <div v-html="step2.social_impact"></div>
          </div>

          <div v-if="hasHtmlValue(step2.economic_impact)" class="mb-4">
            <strong>Economic Impact:</strong>
            <div v-html="step2.economic_impact"></div>
          </div>

          <div v-if="hasHtmlValue(step2.beneficiaries)" class="mb-4">
            <strong>Target Beneficiaries:</strong>
            <div v-html="step2.beneficiaries"></div>
          </div>

          <div v-if="hasHtmlValue(step2.sustainability)" class="mb-4">
            <strong>Sustainability Plan:</strong>
            <div v-html="step2.sustainability"></div>
          </div>
        </template>

        <div v-if="hasPlainValue(step2.gad_score)" class="mb-4">
          <strong>GAD Score:</strong> {{ step2.gad_score }}
        </div>

        <template v-if="!isProgram">
          <div v-if="hasHtmlValue(step2.limitations)" class="mb-4">
            <strong>Limitations of the Project:</strong>
            <div v-html="step2.limitations"></div>
          </div>

          <div v-if="hasHtmlValue(step2.risks_assumptions)" class="mb-4">
            <strong>Risks and Assumptions:</strong>
            <div v-html="step2.risks_assumptions"></div>
          </div>

          <div v-if="hasHtmlValue(step2.literature_cited)" class="mb-4">
            <strong>Literature Cited:</strong>
            <div v-html="step2.literature_cited"></div>
          </div>

          <!-- New Section: Expected Outputs (6Ps) -->
          <h3 class="font-semibold text-md text-black-800 mb-2">Expected Outputs (6Ps)</h3>

          <div class="space-y-4">
            <!-- Publications -->
            <div>
              <strong>Publications</strong>
              <ul class="list-disc list-inside ml-4 text-black-700">
                <li v-if="step2.six_ps?.pub_isoscopus_enabled">
                  Number of ISI/SCOPUS Publications: {{ step2.six_ps?.pub_isoscopus ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pub_highimpact_enabled">
                  High Impact Factor Publications: {{ step2.six_ps?.pub_highimpact ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pub_industry_enabled">
                  Industry Article Citation Impact: {{ step2.six_ps?.pub_industry ?? '—' }}
                </li>
              </ul>
            </div>

            <!-- Patents -->
            <div>
              <strong>Patents</strong>
              <ul class="list-disc list-inside ml-4 text-black-700">
                <li v-if="step2.six_ps?.pat_volume_enabled">
                  Total Patent Volume: {{ step2.six_ps?.pat_volume ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_success_enabled">
                  Total Patent Success: {{ step2.six_ps?.pat_success ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_globalPat_enabled">
                  Global Patents: {{ step2.six_ps?.pat_globalPat ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_um_enabled">
                  Utility Models (Filed/Granted): {{ step2.six_ps?.pat_um ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_citations_enabled">
                  Patent Citations: {{ step2.six_ps?.pat_citations ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_percentCited_enabled">
                  Percent of Patents Cited: {{ step2.six_ps?.pat_percentCited ?? '—' }}%
                </li>
                <li v-if="step2.six_ps?.pat_umFiled_enabled">
                  Utility Models Filed: {{ step2.six_ps?.pat_umFiled ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_umGranted_enabled">
                  Utility Models Granted: {{ step2.six_ps?.pat_umGranted ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_ipFiled_enabled">
                  IP Patents Filed: {{ step2.six_ps?.pat_ipFiled ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pat_granted_enabled">
                  Patents Granted: {{ step2.six_ps?.pat_granted ?? '—' }}
                </li>
              </ul>
            </div>

            <!-- Products / Processes -->
            <div>
              <strong>Products / Processes</strong>
              <ul class="list-disc list-inside ml-4 text-black-700">
                <li v-if="step2.six_ps?.prod_rdIdeation_enabled">
                  R&D Ideation: <span v-html="step2.six_ps?.prod_rdIdeation"></span>
                </li>
                <li v-for="n in 9" :key="'trl' + n" v-if="step2.six_ps?.[`prod_trl${n}`]">
                  TRL {{ n }} Progress: {{ step2.six_ps?.[`prod_trl${n}`] ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.prod_investment_enabled">
                  Investment and Market Readiness: {{ step2.six_ps?.prod_investment ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.prod_rdTechtransfer_enabled">
                  Tech Transfer Modalities: {{ step2.six_ps?.prod_rdTechtransfer ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.prod_rdExtension_enabled">
                  R&D Extension: {{ step2.six_ps?.prod_rdExtension ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.prod_integrated_enabled">
                  Integrated Market/Customer Info: {{ step2.six_ps?.prod_integrated ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.prod_canvasDev_enabled">
                  Business Canvas Developed: {{ step2.six_ps?.prod_canvasDev ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.prod_rdCommercialized_enabled">
                  Product Commercialized: {{ step2.six_ps?.prod_rdCommercialized ?? '—' }}
                </li>
              </ul>
            </div>

            <!-- People Services -->
            <div>
              <strong>People Services</strong>
              <ul class="list-disc list-inside ml-4 text-black-700">
                <li v-if="step2.six_ps?.ppl_gradStudies_enabled">
                  Faculty Supported for Graduate Studies: {{ step2.six_ps?.ppl_gradStudies ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.ppl_profDev_enabled">
                  Faculty/Research Staff Supported for CPD: {{ step2.six_ps?.ppl_profDev ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.ppl_policies_enabled">
                  Policies/Recommendations Developed: {{ step2.six_ps?.ppl_policies ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.ppl_stMsmes_enabled">
                  S&T MSMEs Assisted: {{ step2.six_ps?.ppl_stMsmes ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.ppl_stiJobs_enabled">
                  STI Jobs Created: {{ step2.six_ps?.ppl_stiJobs ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.ppl_stStartups_enabled">
                  S&T Startups/Enterprises Created: {{ step2.six_ps?.ppl_stStartups ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.ppl_extension_enabled">
                  Extension Beneficiaries/Materials Produced: {{ step2.six_ps?.ppl_extension ?? '—' }}
                </li>
              </ul>
            </div>

            <!-- Places / Partnerships -->
            <div>
              <strong>Places / Partnerships</strong>
              <ul class="list-disc list-inside ml-4 text-black-700">
                <li v-if="step2.six_ps?.pp_projects_enabled">
                  Projects Conducted with Industry: {{ step2.six_ps?.pp_projects ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_incubatees_enabled">
                  Incubatees Assisted by TBI: {{ step2.six_ps?.pp_incubatees ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_investment_enabled">
                  Investment/Grants (TBI Startups): {{ step2.six_ps?.pp_investment ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_pesoValue_enabled">
                  Peso Value of Industry-Sponsored Research: {{ step2.six_ps?.pp_pesoValue ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_privateS_enabled">
                  Private Sector Funders: {{ step2.six_ps?.pp_privateS ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_industryCollab_enabled">
                  Industry Collaborators: {{ step2.six_ps?.pp_industryCollab ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_commCollab_enabled">
                  Community Collaborators: {{ step2.six_ps?.pp_commCollab ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_grants_enabled">
                  Private Sector Grants/Contracts: {{ step2.six_ps?.pp_grants ?? '—' }}
                </li>
                <li v-if="step2.six_ps?.pp_umCommercialized_enabled">
                  Utility Models Commercialized/Adopted: {{ step2.six_ps?.pp_umCommercialized ?? '—' }}
                </li>
              </ul>
            </div>

            <!-- Policies -->
            <div>
              <strong>Policies</strong>
              <ul class="list-disc list-inside ml-4 text-black-700">
                <li v-if="step2.six_ps?.pol_policies_enabled">
                  Policies, Recommendations, or Bills: {{ step2.six_ps?.pol_policies ?? '—' }}
                </li>
              </ul>
            </div>
          </div>
        </template>

        <template v-if="isProgram">
          <div v-if="hasHtmlValue(step2.discussion)" class="mb-4">
            <strong>Discussion on the results of related DOST-GIA funded Programs/projects previously handled by the same Program Leader (if any):</strong>
            <div v-html="step2.discussion"></div>
          </div>

          <div><strong> Summary of Equipment Relevant to the Program: </strong></div>

          <div class="mt-2">
            <table class="table-auto border w-full text-xs mt-1">
              <thead class="bg-blue-300">
                <tr>
                  <th class="border px-2 py-1 text-center">Name of Equipment</th>
                  <th class="border px-2 py-1 text-center">Existing in Agency</th>
                  <th class="border px-2 py-1 text-center">Existing in Collaborating Agency</th>
                  <th class="border px-2 py-1 text-center">To Be Purchased</th>
                  <th class="border px-2 py-1 text-center">Justification</th>
                </tr>
              </thead>
              <tbody v-if="equipmentList.length">
                <tr v-for="eq in equipmentList" :key="eq.equipment_id">
                  <td class="border px-2 py-1">{{ eq.equipment_name }}</td>
                  <td class="border px-2 py-1 text-center">{{ eq.num_existing_equipment }}</td>
                  <td class="border px-2 py-1 text-center">{{ eq.num_existing_equipment_collaborating }}</td>
                  <td class="border px-2 py-1 text-center">{{ eq.num_to_purchased }}</td>
                  <td class="border px-2 py-1">{{ eq.justification }}</td>
                </tr>
              </tbody>
              <tbody v-else>
                <tr>
                  <td colspan="5" class="border px-2 py-2 text-center">No equipment data available.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
      </section>

      <!-- STEP 3: Line Item Budget -->
      <section v-if="step3" class="text-lg space-y-1 mb-8">
        <h3 class="font-semibold text-blue-800" v-if="isProgram">
          Step 3: Component Project & Line Item Budget Summary
        </h3>
        <h3 class="font-semibold text-blue-800" v-else>
          Step 3: Line Item Budget
        </h3>

        <!-- PROGRAM VIEW -->
        <template v-if="isProgram">
          <div class="mt-4">
            <table class="min-w-full border-collapse text-xs border">
              <thead class="bg-blue-300">
                <tr>
                  <th class="border px-2 py-1 text-left">Project Title</th>
                  <th class="border px-2 py-1 text-right">Counterpart Fund</th>
                  <th class="border px-2 py-1 text-right">DOST Fund</th>
                  <th class="border px-2 py-1 text-right">Total (LIB)</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in filteredLineItemBudget" :key="row.submission_id" class="border-t">
                  <td class="border px-2 py-1">{{ row.title || 'Untitled Project' }}</td>
                  <td class="border px-2 py-1 text-right">₱{{ row.counterpart_total.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                  <td class="border px-2 py-1 text-right">₱{{ row.dost_total.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                  <td class="border px-2 py-1 text-right">₱{{ row.lib_total.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                </tr>
                <tr v-if="filteredLineItemBudget.length === 0">
                  <td colspan="4" class="p-2 text-center text-gray-500">No LIB data found for component projects.</td>
                </tr>
              </tbody>
            </table>

            <!-- Program Totals -->
            <div v-if="filteredLineItemBudget.length" class="text-sm font-semibold mt-2 flex flex-col items-end space-y-1">
              <div>Total Proposed Budget: ₱{{ total('lib_total') }}</div>
              <div>Total Proposed Counterpart Fund: ₱{{ total('counterpart_total') }}</div>
              <div>Total Proposed DOST Fund: ₱{{ total('dost_total') }}</div>
            </div>
          </div>
        </template>

        <!-- PROJECT VIEW -->
        <template v-else>
          <div class="mt-2">
            <strong>LIB Budget Summary (per Year):</strong>
            <table class="table-auto border w-full text-xs mt-1">
              <thead class="bg-blue-300">
                <tr>
                  <th class="border px-2 py-1">YEAR</th>
                  <th class="border px-2 py-1 text-right">COUNTERPART FUND</th>
                  <th class="border px-2 py-1 text-right">DOST FUND</th>
                  <th class="border px-2 py-1 text-right">TOTAL</th>
                </tr>
              </thead>
              <tbody v-if="lineItemBudget.length">
                <tr v-for="row in lineItemBudget" :key="row.year">
                  <td class="border px-2 py-1">Year {{ row.year }}</td>
                  <td class="border px-2 py-1 text-right">₱{{ row.counterpart.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                  <td class="border px-2 py-1 text-right">₱{{ row.dost.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                  <td class="border px-2 py-1 text-right">₱{{ row.total.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                </tr>
              </tbody>
              <tbody v-else>
                <tr>
                  <td colspan="4" class="border px-2 py-2 text-center">No budget data found.</td>
                </tr>
              </tbody>
            </table>

            <div v-if="lineItemBudget.length" class="text-sm font-semibold mt-2 flex flex-col items-end space-y-1">
              <div>Total Proposed Budget: ₱{{ lineItemBudget.reduce((t, r) => t + r.total, 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>
              <div>Total Proposed Counterpart Fund: ₱{{ lineItemBudget.reduce((t, r) => t + r.counterpart, 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>
              <div>Total Proposed DOST Fund: ₱{{ lineItemBudget.reduce((t, r) => t + r.dost, 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>
            </div>
          </div>
        </template>
      </section>

      <section v-if="team.length" class="text-sm space-y-2 mb-8">
        <h3 class="font-semibold text-blue-800 text-lg">Step 4: Team Members</h3>
        <table class="w-full text-left border text-sm">
          <thead class="bg-blue-300 font-semibold">
            <tr>
              <th class="p-2 border">Name</th>
              <th class="p-2 border">Contact Details</th>
              <th class="p-2 border">Role</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(m, i) in team" :key="i">
              <td class="p-2 border">{{ m.name }}</td>
              <td class="p-2 border">{{ m.contact }}</td>
              <td class="p-2 border">{{ m.role }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <!-- STEP 6: Supplementary Files -->
      <section v-if="isProgram || files.length" class="text-sm space-y-2 mb-8">
        <h3 class="font-semibold text-blue-800 text-lg">Step 5: Supplementary Files</h3>

        <!-- PROGRAM VIEW: files per component project -->
        <template v-if="isProgram">
          <div v-if="componentProjects.length === 0" class="text-sm text-gray-500 italic">
            No component projects found.
          </div>

          <div
            v-for="project in componentProjects"
            :key="project.submission_id"
            class="mb-6 border rounded shadow-sm overflow-hidden"
          >
            <div class="bg-green-100 px-4 py-2 font-semibold text-gray-800">
              <span class="font-semibold">Component Project Title:</span>
              {{ project.title || 'Untitled Project' }}
            </div>

            <table class="w-full text-left border-t text-sm">
              <thead class="bg-blue-300 font-semibold">
                <tr>
                  <th class="p-2 border">TYPE</th>
                  <th class="p-2 border">FILE NAME</th>
                  <th class="p-2 border">DATE UPLOADED</th>
                  <th class="p-2 border">REVISION</th>
                </tr>
              </thead>
              <tbody v-if="(componentFilesBySubmission[project.submission_id] || []).length">
                <tr
                  v-for="file in componentFilesBySubmission[project.submission_id]"
                  :key="file.file_id"
                >
                  <td class="p-2 border">{{ file.type_label || '—' }}</td>
                  <td class="p-2 border">{{ file.display_name || '—' }}</td>
                  <td class="p-2 border">{{ file.display_date || '—' }}</td>
                  <td class="p-2 border text-center">{{ file.revision ?? 0 }}</td>
                </tr>
              </tbody>
              <tbody v-else>
                <tr>
                  <td colspan="4" class="p-2 border text-center text-gray-500 italic">
                    No supplementary files uploaded for this component project.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>

        <!-- PROJECT VIEW: single submission files -->
        <template v-else>
          <table class="w-full text-left border shadow text-sm">
            <thead class="bg-blue-300 font-semibold">
              <tr>
                <th class="p-2 border">TYPE</th>
                <th class="p-2 border">FILE NAME</th>
                <th class="p-2 border">DATE UPLOADED</th>
                <th class="p-2 border">REVISION</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="file in files" :key="file.file_id">
                <td class="p-2 border">{{ file.type_label || '—' }}</td>
                <td class="p-2 border">{{ file.display_name || '—' }}</td>
                <td class="p-2 border">{{ file.display_date || '—' }}</td>
                <td class="p-2 border text-center">{{ file.revision ?? 0 }}</td>
              </tr>
            </tbody>
          </table>
        </template>
      </section>
    </div>

    <!-- Terms & Conditions -->
    <section id="termsSection" class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
      <h2 class="text-xl font-semibold text-blue-800 border-b pb-2">Confirm Terms and Conditions</h2>

      <!-- Scrollable content box -->
      <div class="max-h-64 overflow-y-auto p-4 bg-gray-50 border rounded text-md leading-relaxed space-y-4">
        <p class="font-semibold">DOST Terms and Conditions</p>
        <p>1) I agree to provide soft copies of the proposal and supplementary files of my research for paperless review, and submit all the required documents or reports as requested by the DOST.</p>
        <p>2) I understand that this submission and all it contains will be forwarded to Technical Reviewers for review and that communications regarding this research proposal will be strictly between me, the DOST and the assigned Technical Reviewers.</p>
        <p>3) I understand that my research will be indexed in DOST Project Management Information System, and will be treated with confidentiality at all times.</p>
        <p>4) I understand that DOST may make available the general information and brief description or abstract of my research to the general public once the research is approved or completed. In no case however, shall public disclosure about the research be made, by me or by DOST, which would constitute a prejudicial disclosure or compromise the full protection of intellectual property/ies, or include disclosure of confidential information.</p>
      </div>

      <!-- Centered checkbox + label -->
      <div class="flex justify-center">
        <label class="inline-flex items-start gap-3 mx-auto w-fit">
          <input
            type="checkbox"
            v-model="acceptedTerms"
            class="mt-1 h-4 w-4 border-gray-300 rounded"
            aria-describedby="termsHelp"
          />
          <span class="text-md text-left">
            <span class="font-semibold">
              Accept Terms and Conditions <span class="text-red-500">*</span>
            </span><br />
            Yes, I understand and accept all the above Terms and Conditions.
          </span>
        </label>
      </div>
    </section>

    <!-- Footer Buttons -->
    <div class="mt-6 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <button
          @click="handlePrev"
          type="button"
          class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-red-700"
        >
          ← Back
        </button>

        <a
          href="/dashboard"
          class="px-4 py-2 border rounded bg-white hover:bg-gray-50"
        >
          Cancel
        </a>
      </div>

      <div class="flex items-center gap-3">
        <div
          v-if="isCallClosed"
          class="rounded border border-red-300 bg-red-50 px-4 py-2 text-red-700"
        >
          {{ callClosedMessage }}
        </div>

        <button
          type="submit"
          @click="handleNext"
          :disabled="isSubmitting || isCallClosed"
          class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2 min-w-[140px] justify-center"
        >
          <svg
            v-if="isSubmitting"
            class="animate-spin h-4 w-4 text-white"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
          >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
          </svg>

          <span v-if="isSubmitting">Submitting...</span>
          <span v-else-if="isCallClosed">Call Closed</span>
          <span v-else>Submit →</span>
        </button>
      </div>
    </div>
  </div>

  <CSFModal
    :show="showCSFModal"
    :questions="csfQuestions"
    @close="showCSFModal = false"
    :concept-id="conceptId"
    :submission-id="submissionId"
    :user-id="userId"
    :auth-user="page.props.auth?.user"
    :auth-user-data="page.props.auth?.user?.user_data"
  />
</template>