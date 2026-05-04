<script setup>
import { ref, computed, watch, reactive,onMounted  } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import ForwardProposalButton from '@/Components/ForwardProposalButton.vue';
import Exportbutton from '@/Components/ExportButton.vue';
import TinyEditor from '@/Components/TinyEditor.vue'
import SendEmailModal from './SendEmailModal.vue';
import Modal from '@/Components/Modal.vue'
import Swal from 'sweetalert2';
import ORSView from '@/Pages/Submissions/ORSView.vue'
import RevisionDiffModal from "../Submissions/FullBlownSteps/RevisionDiffModal.vue";
import EquipmentTab from '@/Pages/User/FullblownTabs/EquipmentTab.vue'
import FinancialReportTab from '@/Pages/User/FullblownTabs/FinancialReportTab.vue'
import OrsDvTab from '@/Pages/User/FullblownTabs/OrsDvTab.vue'
import ProgressReportTab from '@/Pages/User/FullblownTabs/ProgressReportTab.vue'
import WorkplanReportTab from "@/Pages/User/FullblownTabs/WorkplanReportTab.vue";
import axios from 'axios';
import AddnewButton from '@/Components/AddnewButton.vue';

const props = defineProps({
  projectProposalStaff: Array
})


const page = usePage();
const submission = computed(() => page.props.submission);
const isRDProject = computed(() => Number(submission.value?.proposal_type) === 2);
const isNonRDProject = computed(() => Number(submission.value?.proposal_type) === 4);
const isProgram = computed(() => [1, 3].includes(Number(submission.value?.proposal_type)));

//console.log("submission data: ", submission);
const budget_summary = computed(() => page.props.budget_summary || [])
const files = ref([]);
const messages = computed(() => page.props.messages || []);
const projectTeamMembers = computed(() => page.props.projectTeamMembers || []);
const statuses = computed(() => page.props.statuses || [])

const selectedAction = ref('')
const actionDate = ref(new Date().toISOString().substr(0, 10)) // Default to today
const remarks = ref('')
const sendNotification = ref(true)
const transition_id = ref('')
const date_actual = ref(new Date().toISOString().substr(0, 10))
const notify = ref(true)
const projectProposalStaffList = ref([])
const showStaffDropdown = ref(false)
// Declare the refs first
const pillars = ref([]);
const priorityAreas = ref([]);
const socioeconomic = ref([]);
const portfolios = ref([]);
const hnrda = ref([]);
const hnrdaItems = ref([]);
const sdgs = ref([]);
const grantTypes = ref([]);
const agencies = ref([]);
const dynamicFieldsHtml = ref('')
const availableActions = ref([])

watch(
  () => page.props.files,
  (newFiles) => {
    files.value = Array.isArray(newFiles) ? [...newFiles] : [];
  },
  { immediate: true, deep: true }
);

// ✅ 1. Create reusable function
async function fetchAvailableActions() {
  try {
    const currentSubmissionId = submission.value?.submission_id;

    if (!currentSubmissionId) {
      console.warn('⚠️ No submission_id found in props.');
      return;
    }

    const res = await axios.get(`/api/available-actions`, {
      params: { submission_id: currentSubmissionId },
    });

    if (res.data?.ok) {
      availableActions.value = Array.isArray(res.data.actions) ? res.data.actions : [];
      console.log('✅ Available actions loaded:', availableActions.value);
    } else {
      availableActions.value = [];
      console.warn('⚠️ Failed to load actions:', res.data?.message || res.data);
    }
  } catch (err) {
    availableActions.value = [];
    console.error('❌ Error fetching actions:', err);
  }
}


// ✅ 2. Run on mounted
onMounted(fetchAvailableActions);
onMounted(async () => {
  await fetchSupplementaryTypes();
});



// Now assign values from props
pillars.value        = page.props.pillars || []
priorityAreas.value  = page.props.priorityAreas || []
socioeconomic.value  = page.props.socioeconomic || []
portfolios.value     = page.props.portfolios || []
hnrda.value          = page.props.hnrda || []
hnrdaItems.value     = page.props.hnrdaItems || []
sdgs.value           = page.props.sdgs || []
grantTypes.value     = page.props.grantTypes || []
agencies.value       = page.props.agencies || []


// Active tab tracking
const activeTab = ref('DETAILS');
// All tab labels
const allTabs = [
  { name: 'ACTIONS', icon: 'fa-solid fa-bolt' },
  { name: 'DETAILS', icon: 'fa-solid fa-info-circle' },
  { name: 'LINE-ITEM BUDGET', icon: 'fa-solid fa-coins' },
  { name: 'FILES', icon: 'fa-solid fa-file-alt' },
  { name: 'MESSAGES', icon: 'fa-solid fa-envelope' },
  { name: 'PROJECT TEAM', icon: 'fa-solid fa-users' },
  { name: 'STATUS', icon: 'fa-solid fa-flag' },
  // { name: 'ORS/DV', icon: 'fa-solid fa-receipt' },
  // { name: 'FINANCIAL REPORT', icon: 'fa-solid fa-chart-line' },
  // { name: 'EQUIPMENT', icon: 'fa-solid fa-tools' },
  // { name: 'PROGRESS REPORT', icon: 'fa-chart-line' },
  // { name: 'WORKPLAN REPORT', icon: 'fa-calendar-check' },
  
];


const tabs = computed(() => {
  return allTabs.filter(tab => {
    if (tab.name === 'ACTIONS') {
      return userRoleIds.value.includes(1) || userRoleIds.value.includes(3);
    }
    return true;
  });
});



const loggedInUser = computed(() => page.props.auth?.user);

// Check role IDs
const userRoleIds = computed(() => loggedInUser.value?.roles?.map(r => r.role_id) || []);

//console.log("userrole_id" , userRoleIds)
const canForwardToCouncil = computed(() => userRoleIds.value.some(id => [1, 3, 8].includes(id)));
// Modal trigger (optional)
const showCouncilModal = ref(false);

// PDF export function
function exportToPDF() {
  let printRoute = ''

  if (isRDProject.value) {
    printRoute = '/submissions/export/detailed_rd_project'
  } else if (isNonRDProject.value) {
    printRoute = '/submissions/export/detailed_nonrd_project'
  } else if (isProgram.value) {
    printRoute = '/submissions/export/detailed_rd_program'
  } else {
    Swal.fire(
      'Template not available',
      'This print template is currently configured for RD Project, Non-R&D Project, and Program only.',
      'info'
    )
    return
  }
const programEquipments = computed(() => page.props.programEquipments || [])  
  const payload = {
    submission: submission.value,
    pillars: pillars.value,
    priorityAreas: priorityAreas.value,
    hnrda: hnrda.value,
    hnrdaItems: hnrdaItems.value,
    sdgs: sdgs.value,
    grantTypes: grantTypes.value,
    agencies: agencies.value,
    sites: displaySites.value,
    projectTeamMembers: projectTeamMembers.value,
    projectBudgetRows: projectBudgetRows.value,
    libBudgetRows: libBudgetRows.value,
    libBudgetTotals: libBudgetTotals.value,
    componentProjects: componentProjects.value,
      programEquipments: programEquipments.value,

  }

  const form = document.createElement('form')
  form.method = 'POST'
  form.action = printRoute
  form.target = '_blank'
  form.style.display = 'none'

  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
  if (!csrf) {
    Swal.fire('Export failed', 'CSRF token not found.', 'error')
    return
  }

  const csrfInput = document.createElement('input')
  csrfInput.type = 'hidden'
  csrfInput.name = '_token'
  csrfInput.value = csrf
  form.appendChild(csrfInput)

  const payloadInput = document.createElement('input')
  payloadInput.type = 'hidden'
  payloadInput.name = 'payload'
  payloadInput.value = JSON.stringify(payload)
  form.appendChild(payloadInput)

  document.body.appendChild(form)
  form.submit()
  form.remove()
}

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
const sitesOfImplementation = ref(page.props.sites || []);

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
    site_id: s.site_id ?? Math.random(), // stable-ish key
  }))
)
const selectedStaff = ref('')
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
const getPillar = id => getTitleById(parseIdsFlexible(id)[0], pillars.value, 'pillars_id', 'title')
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
function getPortfolioTitles(ids) {
  const arr = normalizeList(portfolios.value)
  const key =
    (arr[0] && (arr[0].portfolio_id != null ? 'portfolio_id'
              : arr[0].id != null ? 'id'
              : 'portfolio_id')) || 'portfolio_id'
  return getTitlesByIds(ids, arr, key, 'title')
}
function getHNRDAItem(id) {
  const arr = hnrdaItems.value // skip normalizeList
  const matchId = String(id)

  const result = arr.find(item => String(item.hnrda_item_id) === matchId)
  return result || null
}

function getPriority(id) {
  const numericId = Number(id)
  return priorityAreas.value.find(area => Number(area.pareas_id) === numericId)?.title || 'N/A'
}

function getHNRDATitle(id) {
  const numericId = Number(id)
  return hnrda.value.find(h => Number(h.hnrda_id) === numericId)?.title || 'N/A'
}
const details = computed(() => submission.value?.details || {});
const six = computed(() => submission.value?.details?.six_ps || {});

const hasPublications = computed(() =>
  !!(
    six.value?.pub_isoscopus_enabled ||
    six.value?.pub_highimpact_enabled ||
    six.value?.pub_industry_enabled
  )
)

const hasPatents = computed(() =>
  !!(
    six.value?.pat_volume_enabled ||
    six.value?.pat_success_enabled ||
    six.value?.pat_globalPat_enabled ||
    six.value?.pat_um_enabled ||
    six.value?.pat_citations_enabled ||
    six.value?.pat_percentCited_enabled ||
    six.value?.pat_umFiled_enabled ||
    six.value?.pat_umGranted_enabled ||
    six.value?.pat_ipFiled_enabled ||
    six.value?.pat_granted_enabled
  )
)

const hasProductsProcesses = computed(() =>
  !!(
    six.value?.prod_rdIdeation_enabled ||
    six.value?.prod_investment_enabled ||
    six.value?.prod_rdTechtransfer_enabled ||
    six.value?.prod_rdExtension_enabled ||
    six.value?.prod_integrated_enabled ||
    six.value?.prod_canvasDev_enabled ||
    six.value?.prod_rdCommercialized_enabled ||
    six.value?.prod_trl1 ||
    six.value?.prod_trl2 ||
    six.value?.prod_trl3 ||
    six.value?.prod_trl4 ||
    six.value?.prod_trl5 ||
    six.value?.prod_trl6 ||
    six.value?.prod_trl7 ||
    six.value?.prod_trl8 ||
    six.value?.prod_trl9
  )
)

const hasPeopleServices = computed(() =>
  !!(
    six.value?.ppl_gradStudies_enabled ||
    six.value?.ppl_profDev_enabled ||
    six.value?.ppl_policies_enabled ||
    six.value?.ppl_stMsmes_enabled ||
    six.value?.ppl_stiJobs_enabled ||
    six.value?.ppl_stStartups_enabled ||
    six.value?.ppl_extension_enabled
  )
)

const hasPlacesPartnerships = computed(() =>
  !!(
    six.value?.pp_projects_enabled ||
    six.value?.pp_incubatees_enabled ||
    six.value?.pp_investment_enabled ||
    six.value?.pp_pesoValue_enabled ||
    six.value?.pp_privateS_enabled ||
    six.value?.pp_industryCollab_enabled ||
    six.value?.pp_commCollab_enabled ||
    six.value?.pp_grants_enabled ||
    six.value?.pp_umCommercialized_enabled
  )
)

const hasPolicies = computed(() =>
  !!six.value?.pol_policies_enabled
)

const hasAnySixPs = computed(() =>
  hasPublications.value ||
  hasPatents.value ||
  hasProductsProcesses.value ||
  hasPeopleServices.value ||
  hasPlacesPartnerships.value ||
  hasPolicies.value
)

const formatCurrency = (value) => {
  if (!value) return '0.00'
  return new Intl.NumberFormat('en-PH', {
    style: 'decimal',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }).format(value)
}
const expandedYears = ref([])

function toggleYear(index) {
  if (expandedYears.value.includes(index)) {
    expandedYears.value = expandedYears.value.filter(i => i !== index)
  } else {
    expandedYears.value.push(index)
  }
}

const overallTotals = computed(() => {
  return page.props.budget_overall_totals ?? {
    dost: 0,
    counterpart: 0,
    total: 0,
  }
})

function formatDate(date) {
  if (!date) return '—';
  const options = {
    year: 'numeric',
    month: 'short',
    day: '2-digit',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  };
  return new Date(date).toLocaleString('en-US', options);
}

const expandedIndex = ref(null)

const toggleMessage = (i) => {
  expandedIndex.value = expandedIndex.value === i ? null : i
}

const showDropdown = ref(false)
const canSendToProponent = computed(() =>
  userRoleIds.value.some(id => [1, 3, 8].includes(id))
)

const sendEmail = (type) => {
  showDropdown.value = false
  console.log('Send email to:', type)
}

const showEmailModal = ref(false)
const selectedUserEmail = ref('')

const openEmailModal = async (type, userId = null) => {
  if (userId) {
    try {
      const response = await axios.get(`/user/${userId}`)
      selectedUserEmail.value = response.data.email || ''
    } catch (err) {
      console.error('❌ Failed to load user:', err)
      selectedUserEmail.value = ''
    }
  } else {
    selectedUserEmail.value = ''
  }

  showEmailModal.value = true
}

const closeEmailModal = () => {
  showEmailModal.value = false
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

const canEdit = (status) => {
  // Allow roles 1 (Admin) and 3 (Staff)
  const allowedRoles = [1, 3, 8]
  // Only editable if not closed (optional)
  return userRoleIds.value.some(id => allowedRoles.includes(id))
}



const showEditModal = ref(false)
const selectedStatusId = ref(null)

const editForm = reactive({
  date_actual: '',
  remarks: ''
})

const openEditModal = (status) => {
  selectedStatusId.value = status.submission_status_id
  editForm.date_actual = status.date_actual?.substring(0, 10) ?? ''
  editForm.remarks = status.remarks ?? ''
  showEditModal.value = true
}

const updateStatus = async () => {
  try {
    // ✅ require council if forwarding to council
    if (showCouncilBox.value && !selectedCouncil.value) {
      Swal.fire('Missing Council', 'Please select a council first.', 'warning')
      return
    }

    const { data } = await axios.post('/api/action/save', {
      submission_id: submission.value.submission_id,
      transition_id: selectedAction.value,
      date_actual: date_actual.value,
      agency_id: showCouncilBox.value ? selectedCouncil.value : null, // ✅ only pass when needed
      remarks: remarks.value,
      notify: notify.value,
    })

    Swal.fire({
      icon: 'success',
      title: 'Saved!',
      text: '',
    })

    await refreshStatuses()
    await refreshSubmissionHeader()
    await fetchAvailableActions()

  } catch (e) {
    console.error('❌ Error:', e)
    Swal.fire({
      icon: 'error',
      title: 'Failed!',
      text: 'Could not save status.',
    })
  }
}


// Refresh statuses tab data
async function refreshStatuses() {
  try {
    const res = await axios.get(`/api/submissions/${submission.value.submission_id}/statuses`)
    if (Array.isArray(res.data)) {
      page.props.statuses = res.data
     // console.log('🔄 Status tab refreshed:', res.data)
    }
  } catch (err) {
    console.error('❌ Failed to refresh statuses:', err)
  }
}

// Refresh submission header (for Current Status and date)
async function refreshSubmissionHeader() {
  try {
    const res = await axios.get(`/api/submissions/${submission.value.submission_id}/header`)
    if (res.data) {
      Object.assign(submission.value, res.data)
    //  console.log('🔄 Header refreshed:', res.data)
    }
  } catch (err) {
    console.error('❌ Failed to refresh submission header:', err)
  }
}


watch(
  () => statuses.value,
  async (newVal, oldVal) => {
    if (newVal.length && newVal !== oldVal) {
      ///console.log('🌀 Detected status change — refreshing header...')
      await refreshSubmissionHeader()
    }
  },
  { deep: true }
)

// 1️⃣ Declare the ref first
const selectedCouncil = ref(null)

// 2️⃣ Define your static council map
const COUNCIL_MAP = {
  NRCP: 4390,
  PCAARRD: 4389,
  PCIEERD: 4388,
  PCHRD: 4387,
  TAPI: 4471
}

// 3️⃣ When a button is clicked, assign the mapped agency_id
function selectCouncil(councilCode) {
  selectedCouncil.value = COUNCIL_MAP[councilCode]
 // console.log('✅ Selected Council:', councilCode, '→ Agency ID:', selectedCouncil.value)
}

const loading = ref(false)
const selectedIds = ref([]) // simulated for now — single submission

// --- Simulated token fetch (your existing function) ---
async function getCouncilToken(code) {
  const { data } = await axios.get(`/councils/${code}/oauth-token`)
  if (!data?.ok) throw new Error(data?.message || 'Token request failed.')
  return data
}

// --- Inline forward simulation (no real submit yet) ---
const forward = async () => {
  if (!selectedCouncil.value) {
    Swal.fire('Missing Council', 'Please select a council.', 'warning')
    return
  }

  if (!selectedAction.value) {
    Swal.fire('Missing Action', 'Please select an action first.', 'warning')
    return
  }

  // temporarily use submission_id as the single proposal
  selectedIds.value = [submission.value.submission_id]

  loading.value = true
  try {
    // 🧠 Optional: fetch council token first (for debug info only)
    const tokenInfo = await getCouncilToken(selectedCouncil.value)
    console.log('✅ TOKEN OK:', JSON.stringify(tokenInfo, null, 2))

    const { data } = await axios.post('/api/action/save', {
      submission_id: submission.value.submission_id,
      transition_id: selectedAction.value, // should be 79
      date_actual: date_actual.value,
      agency_id: selectedCouncil.value, // pass selected council
      remarks: remarks.value,
      notify: notify.value,
    })

    console.log('🧾 Laravel response:', data)

    // If Laravel returned dd(), it will break here (intentional debug dump)
    Swal.fire({
      icon: 'info',
      title: 'Simulated Forward (Laravel)',
      text: 'Check your Laravel terminal / browser JSON for debug payload.',
    })
  } catch (err) {
    console.error('❌ Forward Error:', err)
    Swal.fire('Error', err.response?.data?.message || err.message || 'Something went wrong.', 'error')
  } finally {
    loading.value = false
  }
}

const showReviseButton = computed(() => 
  [11, 52].includes(Number(submission.value?.current_status))
);

async function goToRevisionPage() {
  const id = submission.value?.submission_id;
  if (!id) return;

  try {
    // 🔄 Show loading dialog
    Swal.fire({
      title: 'Creating Revise Template...',
      text: 'Please wait while the revision is being generated.',
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    // 🔧 Send request
    const { data } = await axios.post(`/api/submissions/revise/create`, {
      submission_id: id,
    });

    // ✅ Close the loading Swal
    Swal.close();

    // ✅ Redirect if revision was created
    if (data.revision_id) {
      router.visit(`/submissions/revise/${id}?step=2&revision_id=${data.revision_id}`);
    }
  } catch (err) {
    console.error("Failed to create revision:", err);
    Swal.fire({
      icon: 'error',
      title: 'Failed to create revision',
      text: 'Something went wrong while creating the revise copy.',
    });
  }
}


const submitFinalProposal = async () => {
  try {
    const { isConfirmed } = await Swal.fire({
      title: 'Final Submission?',
      text: 'Are you sure you want to submit your final proposal?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, Submit',
      cancelButtonText: 'Cancel'
    });

    if (!isConfirmed) return;

    const id = submission.value?.submission_id;

    if (!id) {
      Swal.fire({
        icon: 'error',
        title: 'Submission Failed',
        text: 'No submission ID found.',
      });
      return;
    }

    const response = await axios.post(`/api/submissions/revise/${id}/submit-final`);

    Swal.fire({
      icon: 'success',
      title: 'Submitted!',
      text: response?.data?.message || 'Your proposal has been submitted successfully.',
      timer: 2000,
      showConfirmButton: false
    });

    window.location.href = `/submissions/${id}/view`;

  } catch (error) {
    console.error('Final submission failed', error);

    Swal.fire({
      icon: 'error',
      title: 'Submission Failed',
      text: error?.response?.data?.error || error?.response?.data?.message || 'There was an error submitting your proposal.',
    });
  }
};

const showRevisionModal = ref(false)
const selectedRevision = ref(null)
const isLoading = ref(false)
const comparisonData = ref({})

const openRevisionModal = async (revisionId) => {
  const allRevisions = submission.value?.revisions || []
  selectedRevision.value = allRevisions.find(r => r.revision_id === revisionId)

  showRevisionModal.value = true
  isLoading.value = true

  try {
    const response = await axios.get(`/api/submissions/revisions/${revisionId}/compare`)
    comparisonData.value = response.data
  } catch (err) {
    console.error('Error fetching revision comparison:', err)
  }

  isLoading.value = false
}

const submissionId = computed(() => submission.value?.submission_id)

// use whatever field you already have for agency_id:
// (most systems store it as implementing_agency or implementing_agency_id)
const implementingAgencyId = computed(() =>
  submission.value?.implementing_agency_id ??
  submission.value?.implementing_agency ??
  submission.value?.agency_id ??
  null
)


// Find the currently selected action object
const selectedActionObj = computed(() => {
  return (availableActions.value || []).find(a =>
    Number(a.transition_id) === Number(selectedAction.value)
  ) || null
})

// Show council buttons when the selected action is a council-related transition
// (Forwarded to council = outgoing_status_id 40)
// (Referred to council for review = outgoing_status_id 37)
const showCouncilBox = computed(() => {
  const a = selectedActionObj.value
  if (!a) return false

  const out = Number(a.outgoing_status_id)
  const t = String(a.title || '').toLowerCase()

  return out === 40 || out === 37 || t.includes('council')
})

const supplementaryFiles = ref([]);
const supplementaryTypes = ref([]);
const isUploadingSupplementary = ref(false);
const supplementaryUploadProgress = ref(0);

const supplementaryTypeTitleById = computed(() => {
  const map = new Map();
  for (const t of supplementaryTypes.value || []) {
    map.set(String(t.id), t.title);
  }
  return map;
});

async function fetchSupplementaryTypes() {
  try {
    const { data } = await axios.get('/supplementaries');
    supplementaryTypes.value = Array.isArray(data) ? data : [];
  } catch (error) {
    console.error('[FILES] Failed to load supplementary types:', error);
    supplementaryTypes.value = [];
  }
}

function addSupplementaryFileRow() {
  supplementaryFiles.value.push({
    type: '',
    file: null,
  });
}

function removeSupplementaryFileRow(index) {
  supplementaryFiles.value.splice(index, 1);
}

function clearSupplementaryQueue() {
  supplementaryFiles.value = [];
}

function updateSupplementaryFile(index, event) {
  const file = event.target.files?.[0] || null;
  if (!file) return;

  if (file.type !== 'application/pdf') {
    Swal.fire('Invalid file', 'Only PDF files are allowed.', 'warning');
    event.target.value = '';
    return;
  }

  const MAX_SIZE = 10 * 1024 * 1024; // 10 MB
  if (file.size > MAX_SIZE) {
    Swal.fire('File too large', 'Maximum file size is 10 MB.', 'warning');
    event.target.value = '';
    return;
  }

  supplementaryFiles.value[index].file = file;
}

function formatBytes(bytes, decimals = 2) {
  if (!+bytes) return '0 Bytes';
  const k = 1024;
  const sizes = ['Bytes', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(decimals)) + ' ' + sizes[i];
}

async function refreshSubmissionSupplementaryFiles() {
  try {
    if (!submissionId.value) return;

    // make sure types are loaded so we can map upload_type -> title
    if (!supplementaryTypes.value.length) {
      await fetchSupplementaryTypes();
    }

    const { data } = await axios.get(`/submissions/${submissionId.value}/step6`);
    const raw = Array.isArray(data)
      ? data
      : (Array.isArray(data?.files) ? data.files : []);

    const mappedSubmissionFiles = raw.map(f => ({
      file_id: f.file_id ?? f.id ?? null,
      category: 'Supplementary File',
      type_title:
        supplementaryTypeTitleById.value.get(String(f.upload_type ?? '')) ||
        f.type_title ||
        f.type ||
        '—',
      file_name:
        f.title_orig ??
        f.title ??
        f.filename ??
        f.name ??
        f.submission_file_name ??
        '—',
      sf_date_uploaded:
        f.date_uploaded ??
        f.created_at ??
        f.uploaded_at ??
        '',
      revision: f.revision ?? 0,
      submission_id: f.submission_id ?? submissionId.value,
      submission_file_name:
        f.submission_file_name ??
        f.file_name ??
        f.title_orig ??
        f.title ??
        f.filename ??
        f.name ??
        '',
      concept_title: null,
      concept_id: null,
    }));

    // preserve concept files already loaded from props
    const conceptFiles = (files.value || []).filter(file => !!file.concept_title);

    const merged = [...conceptFiles, ...mappedSubmissionFiles];

    const seen = new Set();
    files.value = merged.filter(file => {
      const key =
        file.file_id != null
          ? `id:${file.file_id}`
          : `${file.file_name}|${file.sf_date_uploaded}|${file.submission_file_name}`;
      if (seen.has(key)) return false;
      seen.add(key);
      return true;
    });
  } catch (error) {
    console.error('[FILES] Failed to refresh supplementary files:', error);
  }
}

async function uploadSupplementaryFilesFromDetails() {
  if (!submissionId.value) {
    Swal.fire('Missing submission', 'No submission ID found.', 'error');
    return;
  }

  if (!supplementaryFiles.value.length) {
    Swal.fire('No files selected', 'Please add at least one supplementary file.', 'warning');
    return;
  }

  const hasIncomplete = supplementaryFiles.value.some(row => !row.type || !row.file);
  if (hasIncomplete) {
    Swal.fire('Incomplete entry', 'Please select a file type and PDF file for all rows.', 'warning');
    return;
  }

  const formData = new FormData();

  supplementaryFiles.value.forEach((item, index) => {
    formData.append(`files[${index}]`, item.file);
    formData.append(`types[${index}]`, item.type);
  });

  formData.append('submission_id', parseInt(submissionId.value) || 0);

  isUploadingSupplementary.value = true;

  try {
    const res = await axios.post('/submissions/step6/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      onUploadProgress: (e) => {
        if (e.lengthComputable) {
          supplementaryUploadProgress.value = Math.round((e.loaded * 100) / e.total);
        }
      }
    });

    if (res?.data?.success) {
      Swal.fire('Success', 'Supplementary file(s) uploaded successfully.', 'success');
      clearSupplementaryQueue();
      await refreshSubmissionSupplementaryFiles();
    } else {
      Swal.fire('Error', 'Upload failed.', 'error');
    }
  } catch (error) {
    console.error('[FILES] Upload error:', error);
    Swal.fire('Error', 'Upload failed.', 'error');
  } finally {
    isUploadingSupplementary.value = false;
    supplementaryUploadProgress.value = 0;
  }
}

function resolveSubmissionFileName(file) {
  return (
    file.submission_file_name ??
    file.file_name ??
    file.title_orig ??
    file.title ??
    file.filename ??
    file.name ??
    ''
  )
}

function resolveSubmissionFileId(file) {
  return (
    file.submission_id ??
    submissionId.value ??
    submission.value?.submission_id ??
    ''
  )
}

function resolveFileUrl(file) {
  if (file.concept_title) {
    const conceptId = file.concept_id ?? ''
    const conceptFileName = file.concept_title ?? file.file_name ?? ''

    if (!conceptId || !conceptFileName) return '#'

    return `/storage/concept_files/concept_${conceptId}/${encodeURIComponent(conceptFileName)}`
  }

  const sid = resolveSubmissionFileId(file)
  const fileName = resolveSubmissionFileName(file)

  if (!sid || !fileName) return '#'

  return `/storage/submissions/${sid}/supplementary/${encodeURIComponent(fileName)}`
}

const hasConceptProposal = computed(() =>
  !!submission.value?.concept_id
)

const hasText = (value) => {
  return value !== null && value !== undefined && String(value).trim() !== ''
}

function hasMeaningfulText(value) {
  const s = String(value ?? '').trim()
  return s !== '' && s !== '-' && s !== '—' && s.toLowerCase() !== '-none-'
}

function hasMeaningfulHtml(value) {
  if (value === null || value === undefined) return false

  const html = String(value).trim()
  if (!html) return false

  const temp = document.createElement('div')
  temp.innerHTML = html

  const hasMedia = !!temp.querySelector('img, video, iframe, embed, object, table')

  const textOnly = (temp.textContent || '')
    .replace(/\u00A0/g, ' ')
    .trim()

  return hasMedia || textOnly !== ''
}

const isProgramSubmission = computed(() =>
  [1, 3, 5].includes(Number(submission.value?.proposal_type))
)

const hasProjectTitle = computed(() =>
  hasMeaningfulText(submission.value?.public_title)
)

const hasRealProgramTitle = computed(() =>
  hasMeaningfulText(submission.value?.program_title)
)

const isComponentSubmission = computed(() =>
  !isProgramSubmission.value && hasRealProgramTitle.value
)

const programProposalCode = computed(() =>
  submission.value?.program_proposal_code ??
  ''
)

const showProjectTitleRow = computed(() =>
  !isProgramSubmission.value && hasProjectTitle.value
)

const showProgramTitleRow = computed(() => {
  if (isProgramSubmission.value) return true

  return (
    isComponentSubmission.value &&
    (
      (submission.value?.reference_id && Number(submission.value.reference_id) > 0) ||
      hasMeaningfulText(submission.value?.program_proposal_code)
    )
  )
})
const displayProgramTitle = computed(() => {
  if (isProgramSubmission.value) {
    return submission.value?.public_title || '—'
  }

  if (isComponentSubmission.value) {
    return submission.value?.program_title || '—'
  }

  return '-None-'
})

const programSubmissionId = computed(() => {
  if (submission.value?.reference_id && Number(submission.value.reference_id) > 0) {
    return Number(submission.value.reference_id)
  }

  const code = String(programProposalCode.value || '').trim()
  const match = code.match(/-(\d+)$/)

  return match ? Number(match[1]) : null
})

function goToProgramSubmission() {
  if (!programSubmissionId.value) {
    Swal.fire(
      'Missing Submission ID',
      'No program submission_id found.',
      'warning'
    )
    return
  }

  router.visit(`/submissions/${programSubmissionId.value}/view`)
}
const leaderLabel = computed(() =>
  isProgramSubmission.value ? 'Program Leader' : 'Project Leader'
)

const componentProjects = computed(() => page.props.componentProjects || [])
function getComponentSubmissionId(component) {
  // ✅ first priority: actual submission_id from backend
  if (component?.submission_id && Number(component.submission_id) > 0) {
    return Number(component.submission_id)
  }

  // ✅ fallback: extract last number from proposal_code
  const code = String(component?.proposal_code || '').trim()
  const match = code.match(/-(\d+)$/)

  return match ? Number(match[1]) : null
}

function goToComponentView(component) {
  const submissionId = getComponentSubmissionId(component)

  if (!submissionId) {
    Swal.fire(
      'Missing Submission ID',
      'No submission_id found for this component project.',
      'warning'
    )
    return
  }

  router.visit(`/submissions/${submissionId}/view`)
}
const conceptId = computed(() => {
  return submission.value?.concept_id && Number(submission.value.concept_id) > 0
    ? Number(submission.value.concept_id)
    : null
})

function goToConceptView() {
  if (!conceptId.value) {
    Swal.fire(
      'Missing Concept ID',
      'No concept_id found for this submission.',
      'warning'
    )
    return
  }

  router.visit(`/concept/${conceptId.value}/view`)
}

const libBudgetRows = ref([]);
const libBudgetTotals = ref({
  counterpart_total: 0,
  dost_total: 0,
  grand_total: 0,
});

const projectBudgetRows = ref([]);

const fetchLibBudget = async () => {
  try {
    const currentSubmissionId = submission.value?.submission_id;
    if (!currentSubmissionId) return;

    const { data } = await axios.get(`/submissions/${currentSubmissionId}/lib-budget`);

    if (data.type === 'program') {
      libBudgetRows.value = Array.isArray(data.rows) ? data.rows : [];
      libBudgetTotals.value = data.totals || {
        counterpart_total: 0,
        dost_total: 0,
        grand_total: 0,
      };

      projectBudgetRows.value = [];
      expandedYears.value = [];
    } else {
      projectBudgetRows.value = Array.isArray(data.budget) ? data.budget : [];
      libBudgetRows.value = [];
      libBudgetTotals.value = data.totals || {
        counterpart_total: 0,
        dost_total: 0,
        grand_total: 0,
      };

      expandedYears.value = projectBudgetRows.value.map((_, index) => index);
    }
  } catch (error) {
    console.error('Failed to fetch LIB budget:', error);

    libBudgetRows.value = [];
    projectBudgetRows.value = [];
    libBudgetTotals.value = {
      counterpart_total: 0,
      dost_total: 0,
      grand_total: 0,
    };
    expandedYears.value = [];
  }
};

onMounted(() => {
  fetchLibBudget();
});


</script>

<template>
  <div class="max-w-9xl mx-auto mt-6 px-4 space-y-6">

    <!-- Submission Header -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
      <div class="bg-blue-600 text-white px-6 py-3 text-lg font-semibold uppercase">
        Submission Details
      </div>

      <div class="px-6 py-4 text-sm">
        <table class="w-full text-sm">
          <tbody>
            <tr v-if="showProjectTitleRow" class="border-t">
              <td class="font-medium py-2 w-56">Project Title</td>
              <td>{{ submission.public_title || '—' }}</td>
            </tr>

            <tr v-if="showProgramTitleRow" class="border-t">
              <td class="font-medium py-2 w-56">Program Title</td>
              <td>
                <span>{{ displayProgramTitle }}</span>

                <button
                  v-if="isComponentSubmission && programProposalCode"
                  type="button"
                  @click="goToProgramSubmission"
                  class="ml-1 text-blue-600 hover:text-blue-800 hover:underline"
                >
                  ({{ programProposalCode }})
                </button>
              </td>
            </tr>
            <tr class="border-t">
              <td class="font-medium py-2">Proposal Code</td>
              <td>{{ submission.proposal_code || '—' }}</td>
            </tr>
            <tr v-if="hasConceptProposal" class="border-t">
              <td class="font-medium py-2">Concept Proposal Title</td>
              <td>
                <span>{{ submission.concept_proposal_title || '—' }}</span>

                <button
                  v-if="submission.concept_proposal_code && conceptId"
                  type="button"
                  @click="goToConceptView"
                  class="ml-1 text-blue-600 hover:text-blue-800 hover:underline"
                >
                  ({{ submission.concept_proposal_code }})
                </button>
              </td>
            </tr>
            <tr v-if="isProgramSubmission && componentProjects.length" class="border-t align-top">
  <td class="font-medium py-2 w-56">Component Projects</td>
  <td>
    <div class="text-sm italic text-gray-600 mb-2">
      Note: For updating the program, refer to individual components.
    </div>

    <div class="overflow-auto border border-gray-300 rounded">
      <table class="min-w-full text-sm">
        <thead class="bg-blue-100 uppercase text-[11px] tracking-wide text-left">
          <tr>
            <th class="border px-2 py-2 w-14">#</th>
            <th class="border px-2 py-2">Title</th>
            <th class="border px-2 py-2">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(component, index) in componentProjects"
            :key="component.submission_id ?? index"
            class="odd:bg-gray-50"
          >
            <td class="border px-2 py-2 text-center font-medium">
              {{ index + 1 }}
            </td>
            <td class="border px-2 py-2">
              <button
                type="button"
                @click="goToComponentView(component)"
                class="text-blue-600 hover:text-blue-800 hover:underline text-left"
              >
                {{ component.title || '—' }}
              </button>
            </td>
            <td class="border px-2 py-2">
              <div
                class="inline-block px-2 py-1 rounded"
                :style="{ backgroundColor: component.legend || '#E5E7EB', color: '#000' }"
              >
                {{ component.status_title || '—' }}
              </div>
              <div v-if="component.date_status_modified" class="text-xs text-gray-600 mt-1">
                Since: {{ component.date_status_modified }}
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </td>
</tr>
            <tr class="border-t">
              <td class="font-medium py-2">Implementing Agency</td>
              <td>{{ submission.implementing_agency_title || '—' }}</td>
            </tr>
            <tr class="border-t">
              <td class="font-medium py-2">Call for Proposal</td>
              <td>{{ submission.call_proposal_title || '—' }}</td>
            </tr>
            <tr class="border-t">
              <td class="font-medium py-2">{{ leaderLabel }}</td>
              <td>{{ submission.project_leader || '—' }}</td>
            </tr>
            <tr class="border-t">
              <td class="font-medium py-2">Date Submitted</td>
              <td>{{ submission.date_submitted || '—' }}</td>
            </tr>
            <tr class="border-t">
              <td class="font-medium py-2">Current Status</td>
              <td
                class="py-2 px-3 font-medium rounded text-white"
                :style="{
                  backgroundColor: submission.legend || '#f0f0f0',
                  color: '#000'
                }"
              >
                {{ submission.status_title || '—' }}
                <span v-if="submission.date_status_modified">
                  , since {{ submission.date_status_modified }}
                </span>
              </td>
            </tr>
            <tr v-if="showReviseButton" class="border-t">
            <td class="font-medium py-2">Action</td>
            <td class="flex gap-4">
              <button
                @click="goToRevisionPage"
                class="bg-yellow-500 hover:bg-red-600 text-white font-semibold px-4 py-2 rounded shadow transition"
              >
                REVISE
              </button>

              <button
                @click="submitFinalProposal"
                class="bg-green-600 hover:bg-blue-700 text-white font-semibold px-4 py-2 rounded shadow transition"
              >
                SUBMIT FINAL SUBMISSION
              </button>
            </td>
          </tr>




          </tbody>
        </table>
      </div>
    </div>

    <!--  Tab Navigation -->
    <div class="bg-white shadow rounded-lg overflow-x-auto">
      <div class="flex flex-wrap px-4 py-2 gap-2 text-xs font-semibold text-blue-700 whitespace-nowrap">
        <template v-for="tab in tabs" :key="tab.name">
          <button
            class="flex items-center gap-1 px-4 py-2 border rounded transition-all duration-200"
            :class="activeTab === tab.name
              ? 'bg-blue-700 text-white shadow'
              : 'bg-white hover:bg-blue-100 border-blue-300'"
            @click="activeTab = tab.name"
          >
            <font-awesome-icon :icon="tab.icon" class="w-4 h-4" />
            {{ tab.name }}
          </button>
        </template>
      </div>
    </div>


    <!--  Tab Content -->
    <div class="bg-white shadow rounded-lg p-6">
      <h3 class="text-blue-700 font-semibold mb-2 uppercase tracking-wide text-sm">
        {{ activeTab }}
      </h3>
        <!-- ACTION TAB -->
        <div v-if="activeTab === 'ACTIONS' && canForwardToCouncil" class="max-w-5xl mx-auto mt-4 px-4">
            <div class="bg-white border p-6 rounded-lg space-y-6">

                <!-- Action Select -->
                <div class="space-y-4">
                <div>
                    <label for="action-select" class="block text-sm font-semibold text-red-600 mb-1">
                    Available Action(s)
                    </label>
                    <select
                    id="action-select"
                    v-model="selectedAction"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm px-3 py-2"
                    >
                    <option value="">Select an Action</option>
                    <option
                        v-for="action in availableActions"
                        :key="action.transition_id"
                        :value="action.transition_id"
                    >
                        {{ action.title }}
                    </option>
                    </select>
                </div>
                <!-- 🆕 Inline Council Forwarding Box -->
                <div  v-if="showCouncilBox" class="mt-4 border border-blue-200 bg-blue-50 p-4 rounded-md transition-all duration-300">

                  <h3 class="text-sm font-semibold text-blue-800 mb-2">
                    Forward to Council
                  </h3>

                  <p class="text-xs text-gray-600 mb-3">
                    Please select which council to forward this proposal to:
                  </p>

                  <!-- Council Buttons -->
                  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3">
                    <button
                      v-for="council in Object.keys(COUNCIL_MAP)"
                      :key="council"
                      @click="selectCouncil(council)"
                      :class="[
                        'px-3 py-2 border rounded text-sm font-medium transition-all duration-200',
                        selectedCouncil === COUNCIL_MAP[council]
                          ? 'bg-blue-600 text-white border-blue-600'
                          : 'bg-white hover:bg-blue-100 border-gray-300 text-gray-700'
                      ]"
                    >
                      {{ council }}
                    </button>
                  </div>

                  <!-- Preview + Forward button -->
                  <div class="mt-4 flex justify-center items-center">
                    <button
                      @click="forward()"
                      class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-md transition"
                    >
                      Simulate Forward
                    </button>
                  </div>

                </div>



                <!--  Project Proposal Staff Dropdown -->
                <div v-if="showStaffDropdown">
                    <label for="staff-select" class="block text-sm font-medium text-gray-700 mb-1">
                    Project Proposal Staff
                    </label>
                    <select
                    id="staff-select"
                    v-model="selectedStaff"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm px-3 py-2"
                    >
                    <option value="">Select Project Proposal Staff</option>
                    <option
                        v-for="staff in projectProposalStaffList"
                        :key="staff.senior_id"
                        :value="staff.senior_id"
                    >
                        {{ staff.title }} — {{ staff.officer_title }} (Assigned: {{ staff.assigned_count }})
                    </option>
                    </select>
                </div>
                </div>

                <!-- Dynamic Action Form (Joomla: #definedfields) -->
                <div id="definedfields" v-html="dynamicFieldsHtml" class="mt-4 space-y-3 border-t pt-4"></div>

                <!-- Date Picker -->
                <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Actual Date (YYYY-MM-DD) <span class="text-red-600">*</span>
                </label>
                <input  type="date" v-model="date_actual" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring focus:ring-blue-200"/>
                </div>

                <!-- Remarks -->
                <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Remarks <span class="text-red-600">*</span>
                </label>
                <TinyEditor v-model="remarks" />
                </div>

                <!-- Send Notification -->
                <div class="flex items-center space-x-2">
                <input  type="checkbox" v-model="notify" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"  id="notify"/>
                <label for="notify" class="text-sm text-gray-700">
                    Yes, send system generated notification.
                </label>
                </div>

                <!-- Buttons -->
                <div class="flex justify-end gap-4 mt-4">
                <ForwardProposalButton
                  v-if="canForwardToCouncil"
                  @click="updateStatus"
                  :disabled="!selectedAction || (showCouncilBox && !selectedCouncil)"
                >
                  Save
                </ForwardProposalButton>


                </div>

            </div>
        </div>
        <!-- DETAILS TAB -->
        <div v-else-if="activeTab === 'DETAILS'" class="max-w-7xl mx-auto mt-4 px-4">
            <div class="bg-white border border-gray-300 shadow rounded-xl p-6 space-y-6">
              <section v-if="submission && submission.details" class="space-y-6">
                  <!-- SECTION: PROPOSAL INFO -->
                  <!-- EXPORT BUTTON -->
                  <div class="flex justify-end pt-4">
                      <Exportbutton @click="exportToPDF">EXPORT TO PDF</Exportbutton>
                  </div>
                  <div>
                      <h2 class="text-lg font-bold text-blue-800 mb-2">Proposal Information</h2>
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3 text-sm">
                      <div v-if="showProjectTitleRow">
                        <strong>Project Title:</strong> {{ submission.public_title || '—' }}
                      </div>

                      <div v-if="showProgramTitleRow">
                        <strong>Program Title:</strong> {{ displayProgramTitle }}
                      </div>
                      <div><strong>Call for Proposal:</strong> {{ submission.call_proposal_title || '—' }}</div>
                      <div><strong>Type of Proposal:</strong> {{ proposalTypes[submission.proposal_type] || '—' }}</div>
                      <div><strong>Proposal Classification:</strong> {{ proposalClassifications[submission.proposal_classification] || '—' }}</div>
                      <div><strong>Start Date:</strong> {{ submission.details?.target_start_date?.split(' ')[0] || '—' }}</div>
                      <div><strong>End Date:</strong> {{ submission.details?.target_completion_date?.split(' ')[0] || '—' }}</div>
                      
                      
                      <div><strong>{{ leaderLabel }}:</strong> {{ submission.project_leader || '—' }}</div>
                      <div><strong>Proposal Code:</strong> {{ submission.proposal_code || '—' }}</div>
                      <div><strong>Date Submitted:</strong> {{ submission.date_submitted || '—' }}</div>
                       <template v-if="hasConceptProposal">
                        <div><strong>Concept Proposal Title:</strong> {{ submission.concept_proposal_title || '—' }}</div>
                        <div><strong>Concept Proposal Code:</strong> {{ submission.concept_proposal_code || '—' }}</div>
                      </template>
                      </div>
                  </div>

                  <!-- SECTION: AGENCIES -->
                  <div>
                      <h2 class="text-lg font-bold text-blue-800 mb-2">Agencies Involved</h2>
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3 text-sm">
                      <div><strong>Implementing Agency:</strong> {{ submission.implementing_agency_title || '—' }}</div>
                      <div><strong>Co-implementing Agency(ies):</strong> {{ (submission.details?.co_implementing_agency_titles || []).join(', ') || '—' }}</div>
                      <div><strong>Cooperating Agencies:</strong> {{ (submission.details?.cooperating_agency_titles || []).join(', ') || '—' }}</div>
                      </div>
                  </div>

                  <!-- SECTION: SITES OF IMPLEMENTATION -->
                  <div v-if="displaySites.length">
                      <h2 class="text-lg font-bold text-blue-800 mb-2">Site(s) of Implementation</h2>
                      <div class="overflow-auto">
                      <table class="min-w-full text-sm border border-gray-300">
                          <thead class="bg-blue-100 uppercase text-[11px] tracking-wide text-left">
                          <tr>
                              <th class="border px-2 py-2">Site #</th>
                              <th class="border px-2 py-2">Barangay</th>
                              <th class="border px-2 py-2">Municipality / City</th>
                              <th class="border px-2 py-2">District</th>
                              <th class="border px-2 py-2">Province</th>
                              <th class="border px-2 py-2">Region</th>
                              <th class="border px-2 py-2">Country</th>
                          </tr>
                          </thead>
                          <tbody>
                          <tr v-for="(site, idx) in displaySites" :key="site.site_id || idx" class="odd:bg-gray-50">
                              <td class="border px-2 py-2 font-medium">Site {{ idx + 1 }}</td>
                              <td class="border px-2 py-2">{{ site.barangay || '—' }}</td>
                              <td class="border px-2 py-2">{{ site.municipality || '—' }}</td>
                              <td class="border px-2 py-2">{{ site.district || '—' }}</td>
                              <td class="border px-2 py-2">{{ site.province || '—' }}</td>
                              <td class="border px-2 py-2">{{ site.region || '—' }}</td>
                              <td class="border px-2 py-2">{{ site.country || '—' }}</td>
                          </tr>
                          </tbody>
                      </table>
                      </div>
                  </div>

                  <!-- SECTION: CLASSIFICATIONS -->
                  <div>
                      <h2 class="text-lg font-bold text-blue-800 mb-2">Classifications</h2>
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3 text-sm">
                          <div><strong>Type of Research:</strong> {{ getGrantType(submission.details?.research_type) }}</div>
                          <div><strong>DOST Pillars:</strong> {{ getPillar(submission.details?.pillars_id) }}</div>
                          <div><strong>Priority Areas:</strong> {{ getPriority(submission.details?.pareas_id) }}</div>
                          <div><strong>8-Point Socioeconomic Agenda:</strong> {{ getSocioEconomicTitles(submission.details?.socioE_ids).join(', ') || '—' }}</div>
                          <div><strong>DOST Portfolio:</strong> {{ getPortfolioTitles(submission.details?.portfolio_ids).join(', ') || '—' }}</div>
                          <div><strong>HNRDA:</strong> {{ getHNRDATitle(submission.details?.hnrda_id) || '—' }}</div>
                          <div><strong>HNRDA Item:</strong> {{ getHNRDAItem(submission.details?.hnrda_item_id)?.title || '—' }}</div>
                          <div><strong>SDGs Addressed:</strong> {{ getSDGTitles(submission.details?.sdg_ids).join(', ') || '—' }}</div>
                      </div>
                  </div>

                  <!-- SECTION: RICH TEXT FIELDS -->
                  <div class="space-y-6 text-sm leading-relaxed">
                      <h2 class="text-lg font-bold text-blue-800 mb-2">Proposal Informations</h2>
                      <div class="grid grid-cols-1  gap-x-8 gap-y-3 text-sm">

                          <div v-if="hasMeaningfulHtml(submission.details?.executive_summary)">
                            <strong>Executive Summary:</strong>
                            <div v-html="submission.details?.executive_summary" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.introduction)">
                            <strong>Introduction:</strong>
                            <div v-html="submission.details?.introduction" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.rationale)">
                            <strong>Rationale / Significance:</strong>
                            <div v-html="submission.details?.rationale" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.scientific_framework)">
                            <strong>Scientific Basis / Technical Framework:</strong>
                            <div v-html="submission.details?.scientific_framework" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.objectives)">
                            <strong>General Objectives:</strong>
                            <div v-html="submission.details?.objectives" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.specific_objectives)">
                            <strong>Specific Objectives:</strong>
                            <div v-html="submission.details?.specific_objectives" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.literature)">
                            <strong>Review of Literature:</strong>
                            <div v-html="submission.details?.literature" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.methodology)">
                            <strong>Methodology:</strong>
                            <div v-html="submission.details?.methodology" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.expected_outcome)">
                            <strong>Expected Outcomes:</strong>
                            <div v-html="submission.details?.expected_outcome" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.social_impact)">
                            <strong>Social Impact:</strong>
                            <div v-html="submission.details?.social_impact" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.economic_impact)">
                            <strong>Economic Impact:</strong>
                            <div v-html="submission.details?.economic_impact" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.beneficiaries)">
                            <strong>Target Beneficiaries:</strong>
                            <div v-html="submission.details?.beneficiaries" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.sustainability)">
                            <strong>Sustainability Plan:</strong>
                            <div v-html="submission.details?.sustainability" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulText(submission.details?.gad_score)">
                            <strong>GAD Score:</strong> {{ submission.details?.gad_score }}
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.limitations)">
                            <strong>Limitations:</strong>
                            <div v-html="submission.details?.limitations" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.risks_assumptions)">
                            <strong>Risks and Assumptions:</strong>
                            <div v-html="submission.details?.risks_assumptions" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.literature_cited)">
                            <strong>Literature Cited:</strong>
                            <div v-html="submission.details?.literature_cited" class="mt-1"></div>
                          </div>

                          <div v-if="hasMeaningfulHtml(submission.details?.discussions)">
                            <strong>Discussion of Related Projects by Leader:</strong>
                            <div v-html="submission.details?.discussions" class="mt-1"></div>
                          </div>

                          <!-- SECTION: EXPECTED OUTPUTS (6Ps) -->
                          <template v-if="hasAnySixPs">
                            <h2 class="text-lg font-bold text-blue-800 mb-2">Expected Outputs (6Ps)</h2>

                            <!-- Publications -->
                            <div v-if="hasPublications">
                              <strong>Publications</strong>
                              <ul class="list-disc list-inside ml-4 text-black-700">
                                <li v-if="six.pub_isoscopus_enabled">
                                  Number of ISI/SCOPUS Publications: {{ six.pub_isoscopus ?? '—' }}
                                </li>
                                <li v-if="six.pub_highimpact_enabled">
                                  High Impact Factor Publications: {{ six.pub_highimpact ?? '—' }}
                                </li>
                                <li v-if="six.pub_industry_enabled">
                                  Industry Article Citation Impact: {{ six.pub_industry ?? '—' }}
                                </li>
                              </ul>
                            </div>

                            <!-- Patents -->
                            <div v-if="hasPatents">
                              <strong>Patents</strong>
                              <ul class="list-disc list-inside ml-4 text-black-700">
                                <li v-if="six.pat_volume_enabled">
                                  Total Patent Volume: {{ six.pat_volume ?? '—' }}
                                </li>
                                <li v-if="six.pat_success_enabled">
                                  Total Patent Success: {{ six.pat_success ?? '—' }}
                                </li>
                                <li v-if="six.pat_globalPat_enabled">
                                  Global Patents: {{ six.pat_globalPat ?? '—' }}
                                </li>
                                <li v-if="six.pat_um_enabled">
                                  Utility Models (filed/granted): {{ six.pat_um ?? '—' }}
                                </li>
                                <li v-if="six.pat_citations_enabled">
                                  Patent Citations: {{ six.pat_citations ?? '—' }}
                                </li>
                                <li v-if="six.pat_percentCited_enabled">
                                  Percent of Patents Cited: {{ six.pat_percentCited ?? '—' }}%
                                </li>
                                <li v-if="six.pat_umFiled_enabled">
                                  Utility Models Filed: {{ six.pat_umFiled ?? '—' }}
                                </li>
                                <li v-if="six.pat_umGranted_enabled">
                                  Utility Models Granted: {{ six.pat_umGranted ?? '—' }}
                                </li>
                                <li v-if="six.pat_ipFiled_enabled">
                                  IP Patents Filed: {{ six.pat_ipFiled ?? '—' }}
                                </li>
                                <li v-if="six.pat_granted_enabled">
                                  Patents Granted: {{ six.pat_granted ?? '—' }}
                                </li>
                              </ul>
                            </div>

                            <!-- Products / Processes -->
                            <div v-if="hasProductsProcesses">
                              <strong>Products / Processes</strong>
                              <ul class="list-disc list-inside ml-4 text-black-700">
                                <li v-if="six.prod_rdIdeation_enabled">
                                  R&D Ideation: <span v-html="six.prod_rdIdeation"></span>
                                </li>
                                <template v-for="n in 9" :key="'trl' + n">
                                  <li v-if="six[`prod_trl${n}`]">
                                    TRL {{ n }} Progress: {{ six[`prod_trl${n}`] ?? '—' }}
                                  </li>
                                </template>

                                <li v-if="six.prod_investment_enabled">
                                  Investment & Market Readiness: {{ six.prod_investment ?? '—' }}
                                </li>
                                <li v-if="six.prod_rdTechtransfer_enabled">
                                  R&D Tech Transfer: {{ six.prod_rdTechtransfer ?? '—' }}
                                </li>
                                <li v-if="six.prod_rdExtension_enabled">
                                  R&D Extension: {{ six.prod_rdExtension ?? '—' }}
                                </li>
                                <li v-if="six.prod_integrated_enabled">
                                  Integrated Market/Customer Info: {{ six.prod_integrated ?? '—' }}
                                </li>
                                <li v-if="six.prod_canvasDev_enabled">
                                  Business Canvas Developed: {{ six.prod_canvasDev ?? '—' }}
                                </li>
                                <li v-if="six.prod_rdCommercialized_enabled">
                                  R&D Product Commercialized: {{ six.prod_rdCommercialized ?? '—' }}
                                </li>
                              </ul>
                            </div>

                            <!-- People Services -->
                            <div v-if="hasPeopleServices">
                              <strong>People Services</strong>
                              <ul class="list-disc list-inside ml-4 text-black-700">
                                <li v-if="six.ppl_gradStudies_enabled">
                                  Faculty Supported for Graduate Studies: {{ six.ppl_gradStudies ?? '—' }}
                                </li>
                                <li v-if="six.ppl_profDev_enabled">
                                  Faculty/Staff Supported for Professional Development: {{ six.ppl_profDev ?? '—' }}
                                </li>
                                <li v-if="six.ppl_policies_enabled">
                                  Policies or Recommendations Developed: {{ six.ppl_policies ?? '—' }}
                                </li>
                                <li v-if="six.ppl_stMsmes_enabled">
                                  S&T MSMEs Assisted: {{ six.ppl_stMsmes ?? '—' }}
                                </li>
                                <li v-if="six.ppl_stiJobs_enabled">
                                  STI Jobs Created: {{ six.ppl_stiJobs ?? '—' }}
                                </li>
                                <li v-if="six.ppl_stStartups_enabled">
                                  S&T Startups/Enterprises Created: {{ six.ppl_stStartups ?? '—' }}
                                </li>
                                <li v-if="six.ppl_extension_enabled">
                                  Extension Beneficiaries / Materials Produced: {{ six.ppl_extension ?? '—' }}
                                </li>
                              </ul>
                            </div>

                            <!-- Places / Partnerships -->
                            <div v-if="hasPlacesPartnerships">
                              <strong>Places / Partnerships</strong>
                              <ul class="list-disc list-inside ml-4 text-black-700">
                                <li v-if="six.pp_projects_enabled">
                                  Projects Conducted with Industry: {{ six.pp_projects ?? '—' }}
                                </li>
                                <li v-if="six.pp_incubatees_enabled">
                                  Incubatees Assisted by TBI: {{ six.pp_incubatees ?? '—' }}
                                </li>
                                <li v-if="six.pp_investment_enabled">
                                  Total Investment / Grants (TBI Startups): {{ six.pp_investment ?? '—' }}
                                </li>
                                <li v-if="six.pp_pesoValue_enabled">
                                  Peso Value of Industry-Sponsored Research: {{ six.pp_pesoValue ?? '—' }}
                                </li>
                                <li v-if="six.pp_privateS_enabled">
                                  Private Sector Funders: {{ six.pp_privateS ?? '—' }}
                                </li>
                                <li v-if="six.pp_industryCollab_enabled">
                                  Industry Collaborators: {{ six.pp_industryCollab ?? '—' }}
                                </li>
                                <li v-if="six.pp_commCollab_enabled">
                                  Community Collaborators: {{ six.pp_commCollab ?? '—' }}
                                </li>
                                <li v-if="six.pp_grants_enabled">
                                  Private Sector Grants / Contracts: {{ six.pp_grants ?? '—' }}
                                </li>
                                <li v-if="six.pp_umCommercialized_enabled">
                                  Utility Models Commercialized: {{ six.pp_umCommercialized ?? '—' }}
                                </li>
                              </ul>
                            </div>

                            <!-- Policies -->
                            <div v-if="hasPolicies">
                              <strong>Policies</strong>
                              <ul class="list-disc list-inside ml-4 text-black-700">
                                <li v-if="six.pol_policies_enabled">
                                  Policies / Bills Developed or Passed: {{ six.pol_policies ?? '—' }}
                                </li>
                              </ul>
                            </div>
                          </template>

                        </div>
                  </div>
                              <!-- SECTION: REVISION HISTORY -->
                  <div v-if="submission.revisions && submission.revisions.length">
                    <h2 class="text-lg font-bold text-blue-800 mb-2 mt-8">Revision History</h2>
                    <div class="overflow-auto">
                      <table class="min-w-full text-sm border border-gray-300 shadow-md">
                        <thead class="bg-blue-100 uppercase text-[11px] tracking-wide text-left text-gray-700">
                          <tr>
                            <th class="border px-4 py-2">Revision ID</th>
                            <th class="border px-4 py-2">Title</th>
                            <th class="border px-4 py-2">Date Submitted</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr v-for="revision in submission.revisions" :key="revision.revision_id" class="hover:bg-gray-50">
                            <!-- CLICK ON REVISION ID -->
                            <td class="border px-4 py-2 text-blue-700 cursor-pointer hover:underline" @click="openRevisionModal(revision.revision_id)">
                              {{ revision.revision_id }}
                            </td>
                            <!-- CLICK ON TITLE -->
                            <td class="border px-4 py-2  text-blue-700 cursor-pointer hover:underline" @click="openRevisionModal(revision.revision_id)">
                              {{ revision.public_title || '—' }}
                            </td>
                            <!-- DATE (non clickable) -->
                            <td class="border px-4 py-2">
                              {{ revision.date_submitted || '—' }}
                            </td>

                          </tr>
                        </tbody>

                      </table>
                    </div>
                  </div>
              </section>
            </div>
        </div>
        <!-- LIB TAB -->
        <div v-else-if="activeTab === 'LINE-ITEM BUDGET'" class="max-w-7xl mx-auto mt-4 px-4">

        <!-- ✅ PROGRAM VIEW = consolidated component project LIB -->
        <template v-if="isProgramSubmission">
            <div class="mb-6">
                <table class="w-full border-collapse border border-gray-300 text-sm">
                    <thead>
                        <tr class="bg-blue-200">
                            <th class="border px-3 py-2 text-left">PROJECT TITLE</th>
                            <th class="border px-3 py-2 text-right">COUNTERPART FUND</th>
                            <th class="border px-3 py-2 text-right">DOST FUND</th>
                            <th class="border px-3 py-2 text-right">TOTAL (LINE-ITEM BUDGET/LIB)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!libBudgetRows.length">
                            <td colspan="4" class="border px-3 py-4 text-center text-gray-500">
                                No LIB data found for component projects.
                            </td>
                        </tr>

                        <tr v-for="row in libBudgetRows" :key="row.submission_id">
                            <td class="border px-3 py-2 text-left">{{ row.project_title }}</td>
                            <td class="border px-3 py-2 text-right">{{ formatCurrency(row.counterpart_total) }}</td>
                            <td class="border px-3 py-2 text-right">{{ formatCurrency(row.dost_total) }}</td>
                            <td class="border px-3 py-2 text-right">{{ formatCurrency(row.lib_total) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="text-right font-bold mt-4 space-y-1">
                    <div>Total Proposed Budget: {{ formatCurrency(libBudgetTotals.grand_total) }}</div>
                    <div>Total Proposed Counterpart Fund: {{ formatCurrency(libBudgetTotals.counterpart_total) }}</div>
                    <div>Total Proposed DOST Fund: {{ formatCurrency(libBudgetTotals.dost_total) }}</div>
                </div>
            </div>
        </template>

        <!-- ✅ PROJECT VIEW = existing own yearly LIB -->
        <template v-else>
          <div
            v-for="(budget, index) in projectBudgetRows"
            :key="budget.year"
            class="mb-4 border border-gray-300 rounded overflow-hidden"
          >
            <button
              @click="toggleYear(index)"
              class="w-full flex justify-between items-center px-4 py-3 bg-blue-600 hover:bg-blue-900 font-semibold text-blue-100"
            >
              <span>Year {{ index + 1 }}</span>
              <svg
                :class="{ 'rotate-180': expandedYears.includes(index) }"
                class="w-5 h-5 transition-transform"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <transition name="fade">
              <div v-show="expandedYears.includes(index)" class="p-4">
                <div v-for="(cat, id) in budget.categories" :key="id" class="mb-6">
                  <h3 class="text-lg font-semibold text-blue-700 mb-2">{{ cat.title }}</h3>

<table class="w-full border-collapse table-fixed">
  <colgroup>
    <col style="width: 40%;" />

    <col
      v-for="agency in budget.counterpart_columns"
      :key="'col-counterpart-' + agency.agency_id"
    />

    <col
      v-for="agency in budget.dost_columns"
      :key="'col-dost-' + agency.agency_id"
    />
  </colgroup>

  <thead class="bg-blue-200">
    <tr>
      <th
        class="border px-3 py-2 text-left align-middle whitespace-normal break-words"
        :rowspan="budget.dost_columns?.length ? 2 : 1"
      >
        <div class="whitespace-normal break-words leading-snug">
          Item Description
        </div>
      </th>

      <th
        v-for="agency in budget.counterpart_columns"
        :key="'counterpart-' + agency.agency_id"
        class="border px-3 py-2 text-center align-middle whitespace-normal break-words"
        :rowspan="budget.dost_columns?.length ? 2 : 1"
      >
        <div class="whitespace-normal break-words leading-snug">
          {{ getAgencyTitle(agency.agency_id) }}
        </div>
      </th>

      <th
        v-if="budget.dost_columns?.length"
        class="border px-3 py-2 text-center align-middle whitespace-normal break-words"
        :colspan="budget.dost_columns.length"
      >
        <div class="whitespace-normal break-words leading-snug">
          DOST
        </div>
      </th>
    </tr>

    <tr v-if="budget.dost_columns?.length">
      <th
        v-for="agency in budget.dost_columns"
        :key="'dost-' + agency.agency_id"
        class="border px-3 py-2 text-center align-middle whitespace-normal break-words"
      >
        <div class="whitespace-normal break-words leading-snug">
          {{ getAgencyTitle(agency.agency_id) }}
        </div>
      </th>
    </tr>
  </thead>

  <tbody>
    <tr v-for="item in cat.items" :key="item.lib_item_id">
      <td class="border px-3 py-2 text-sm text-gray-800 align-top whitespace-normal break-words">
        <div class="whitespace-normal break-words leading-snug" v-html="item.resolved_title"></div>
      </td>

      <!-- Counterpart columns -->
      <td
        v-for="agency in budget.counterpart_columns"
        :key="`${item.lib_item_id}-counterpart-${agency.agency_id}`"
        class="border px-3 py-2 text-right align-top whitespace-normal break-words"
      >
        <span
          v-if="
            item.fund_group === 'counterpart' &&
            Number(item.column_agency_id) === Number(agency.agency_id)
          "
        >
          {{ formatCurrency(item.amount) }}
        </span>
        <span v-else>–</span>
      </td>

      <!-- DOST columns -->
      <td
        v-for="agency in budget.dost_columns"
        :key="`${item.lib_item_id}-dost-${agency.agency_id}`"
        class="border px-3 py-2 text-right align-top whitespace-normal break-words"
      >
        <span
          v-if="
            item.fund_group === 'dost' &&
            Number(item.column_agency_id) === Number(agency.agency_id)
          "
        >
          {{ formatCurrency(item.amount) }}
        </span>
        <span v-else>–</span>
      </td>
    </tr>
  </tbody>
</table>
                </div>
              </div>
            </transition>
          </div>

          <div class="text-right font-bold mt-4 space-y-1">
            <div>Overall Total Proposed DOST Fund: {{ formatCurrency(libBudgetTotals.dost_total) }}</div>
            <div>Overall Total Proposed Counterpart Fund: {{ formatCurrency(libBudgetTotals.counterpart_total) }}</div>
            <div>Overall Total Proposed Budget: {{ formatCurrency(libBudgetTotals.grand_total) }}</div>
          </div>
        </template>

    <!-- REVISION HISTORY -->
    <div v-if="submission.revisions && submission.revisions.length">
        <h2 class="text-lg font-bold text-blue-800 mb-2 mt-8">Revision History</h2>
        <div class="overflow-auto">
            <table class="min-w-full text-sm border border-gray-300 shadow-md">
                <thead class="bg-blue-100 uppercase text-[11px] tracking-wide text-left text-gray-700">
                    <tr>
                        <th class="border px-4 py-2">Revision ID</th>
                        <th class="border px-4 py-2">Title</th>
                        <th class="border px-4 py-2">Date Submitted</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="revision in submission.revisions" :key="revision.revision_id" class="hover:bg-gray-50">
                        <td class="border px-4 py-2 text-blue-700 cursor-pointer hover:underline" @click="openRevisionModal(revision.revision_id)">
                            {{ revision.revision_id }}
                        </td>
                        <td class="border px-4 py-2 text-blue-700 cursor-pointer hover:underline" @click="openRevisionModal(revision.revision_id)">
                            {{ revision.public_title || '—' }}
                        </td>
                        <td class="border px-4 py-2">
                            {{ revision.date_submitted || '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
        <div v-else-if="activeTab === 'FILES'" class="max-w-7xl mx-auto mt-4 px-4 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800">Files</h3>
                <AddnewButton @click="addSupplementaryFileRow">
                  New Supplementary File
                </AddnewButton>
            </div>

            <!-- Upload Queue -->
            <div v-if="supplementaryFiles.length > 0" class="bg-white border border-gray-300 shadow rounded-xl p-4 space-y-4">
              <div
                v-for="(entry, index) in supplementaryFiles"
                :key="index"
                class="space-y-3 border p-4 rounded-md bg-gray-50"
              >
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">
                    Supplementary File Type
                  </label>
                  <select
                    v-model="entry.type"
                    class="block w-full border border-gray-300 rounded-md text-sm px-3 py-2"
                  >
                    <option disabled value="">Select Supplementary File Type</option>
                    <option v-for="t in supplementaryTypes" :key="t.id" :value="t.id">
                      {{ t.title }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">
                    Supplementary File
                  </label>
                  <input
                    type="file"
                    accept="application/pdf"
                    @change="(e) => updateSupplementaryFile(index, e)"
                    class="block w-full text-sm border border-gray-300 rounded-md"
                  />
                  <p class="text-xs text-gray-600 mt-1">
                    Only <span class="font-semibold">PDF</span> files are allowed.
                    <span class="font-semibold text-red-600">Maximum size: 10 MB</span>.
                  </p>
                  <p v-if="entry.file" class="text-xs text-gray-600 mt-1">
                    Selected: {{ entry.file.name }} ({{ formatBytes(entry.file.size) }})
                  </p>
                </div>

                <button
                  @click="removeSupplementaryFileRow(index)"
                  class="text-red-600 text-xs underline"
                >
                  Remove
                </button>
              </div>

              <div class="flex justify-end gap-3">
                <button
                  @click="uploadSupplementaryFilesFromDetails"
                  :disabled="isUploadingSupplementary || supplementaryFiles.length === 0"
                  class="px-4 py-2 bg-blue-600 text-white rounded-md disabled:opacity-50"
                >
                  <span v-if="!isUploadingSupplementary">Upload File</span>
                  <span v-else>Uploading… {{ supplementaryUploadProgress }}%</span>
                </button>

                <button
                  v-if="!isUploadingSupplementary"
                  @click="clearSupplementaryQueue"
                  class="px-3 py-2 bg-gray-200 rounded-md text-sm"
                >
                  Clear queued files
                </button>
              </div>
            </div>

            <!-- Existing Files Table -->
            <div class="overflow-auto">
                <table class="min-w-full border border-gray-300 text-sm">
                  <thead class="bg-blue-100 uppercase text-xs text-left tracking-wide">
                      <tr>
                        <th class="border px-3 py-2">Category</th>
                        <th class="border px-3 py-2">Type</th>
                        <th class="border px-3 py-2">File Name</th>
                        <th class="border px-3 py-2">Date Uploaded</th>
                        <th class="border px-3 py-2">Revision</th>
                        <th class="border px-3 py-2">Action</th>
                      </tr>
                  </thead>
                  <tbody>
                      <tr
                        v-for="file in files"
                        :key="file.file_id ?? `${file.file_name}-${file.submission_file_name}`"
                        class="odd:bg-gray-50"
                      >
                        <td class="border px-3 py-2">{{ file.category || 'Supplementary File' }}</td>
                        <td class="border px-3 py-2">{{ file.type_title || '—' }}</td>
                        <td class="border px-3 py-2">{{ file.file_name }}</td>
                        <td class="border px-3 py-2">
                            {{ formatDate(file.cf_date_uploaded ?? file.sf_date_uploaded) }}
                        </td>
                        <td class="border px-3 py-2">{{ file.revision ?? 0 }}</td>
                        <td class="border px-3 py-2 space-x-2 text-center">
                          <a
                            :href="`/submissions/file/${file.file_id}/view`"
                            target="_blank"
                            class="text-blue-600 hover:text-blue-800"
                          >
                            <font-awesome-icon icon="fa-solid fa-eye" />
                          </a>

                          <a
                            :href="`/submissions/file/${file.file_id}/download`"
                            class="text-green-600 hover:text-green-800"
                          >
                            <font-awesome-icon icon="fa-solid fa-download" />
                          </a>
                        </td>
                      </tr>

                      <tr v-if="!files.length">
                        <td colspan="6" class="border px-3 py-4 text-center text-gray-500">
                          No files uploaded yet.
                        </td>
                      </tr>
                  </tbody>
                </table>
            </div>
        </div>
        <div v-else-if="activeTab === 'MESSAGES'" class="max-w-7xl mx-auto mt-4 px-4">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold">Messages</h3>

            <div class="relative inline-block text-left">
              <button @click="showDropdown = !showDropdown" type="button" class="btn-blue inline-flex justify-center items-center">
                <font-awesome-icon icon="fa-solid fa-envelope" class="mr-2" />
                Send Email
                <svg class="ml-2 -mr-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.08 1.04l-4.25 4.25a.75.75 0 01-1.08 0L5.25 8.27a.75.75 0 01-.02-1.06z" clip-rule="evenodd" />
                </svg>
              </button>

              <div v-if="showDropdown" class="origin-top-right absolute right-0 mt-2 w-72 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-50">
                <div class="py-1">
                  <!-- Monitoring Staff: no pre-filled email -->
                  <button class="block w-full px-4 py-2 text-sm text-left text-gray-700 hover:bg-gray-100"
                    @click="openEmailModal('monitoring')">
                    <font-awesome-icon icon="fa-solid fa-envelope" class="mr-2" />
                    Send Email to Project Monitoring Staff
                  </button>

                  <!-- Proponent -->
                  <button v-if="canSendToProponent"
                    class="block w-full px-4 py-2 text-sm text-left text-gray-700 hover:bg-gray-100"
                    @click="openEmailModal('proponent', submission.user_id)">
                    <font-awesome-icon icon="fa-solid fa-envelope" class="mr-2" />
                    Send Email to Proponent (Uploader)
                  </button>

                  <!-- Project Leader -->
                  <button v-if="canSendToProponent"
                    class="block w-full px-4 py-2 text-sm text-left text-gray-700 hover:bg-gray-100"
                    @click="openEmailModal('leader', submission.user_id)">
                    <font-awesome-icon icon="fa-solid fa-envelope" class="mr-2" />
                    Send Email to Project Leader
                  </button>
                </div>
              </div>
            </div>

          </div>

          <table class="table-auto w-full border text-sm">
            <thead class="bg-blue-100 text-left">
              <tr>
                <th class="px-2 py-1 w-1/6">DATE</th>
                <th class="px-2 py-1">SUBJECT</th>
                <th class="px-2 py-1 w-1/5">SENDER NAME</th>
                <th class="px-2 py-1 w-1/5">RECEIVER</th>
                <th class="px-2 py-1 w-1">ACTION</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="(msg, i) in messages" :key="i">
                <!-- Row for subject -->
                <tr class="border-t">
                  <td class="px-2 py-1">{{ formatDate(msg.date_created) }}</td>
                  <td class="px-2 py-1">{{ msg.subject }}</td>
                  <td class="px-2 py-1">{{ msg.sender_name }}</td>
                  <td class="px-2 py-1">{{ msg.receiver_role }}</td>
                  <td class="px-2 py-1 text-center">
                    <button
                      class="text-green-700 hover:text-blue-600"
                      @click="toggleMessage(i)"
                    >
                      <font-awesome-icon icon="fa-folder-open" />
                    </button>
                  </td>
                </tr>

                <!-- Expanded row for body -->
                <tr v-if="expandedIndex === i" class="bg-gray-100 border-t">
                  <td colspan="5" class="px-4 py-3 text-sm">
                    <p><strong>Subject:</strong> {{ msg.subject }}</p>
                    <p><strong>Sender:</strong> {{ msg.sender_name }}</p>
                    <p><strong>Date:</strong> {{ formatDate(msg.date_created) }}</p>
                    <p><strong>Receiver:</strong> {{ msg.receiver_role }}</p>
                    <p class="mt-2 whitespace-pre-wrap" v-html="msg.body"></p>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
        <SendEmailModal v-if="showEmailModal" :userEmail="selectedUserEmail" @close="closeEmailModal" />
          <!-- PROJECT TEAM TAB -->
        <div v-else-if="activeTab === 'PROJECT TEAM'" class="max-w-7xl mx-auto mt-4 px-4">
          <h2 class="text-base md:text-lg lg:text-xl font-semibold text-blue-600 mb-4">Project Team Members</h2>

          <div class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border">
              <thead class="bg-blue-100 text-black-700 uppercase text-xs">
                <tr>
                  <th class="px-4 py-3">NAME</th>
                  <th class="px-4 py-3">CONTACT DETAILS</th>
                  <th class="px-4 py-3">EXPERTISE</th>
                  <th class="px-4 py-3">ROLE</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(member, index) in projectTeamMembers" :key="index" class="bg-white border-b hover:bg-gray-50">
                  <td class="px-4 py-3">{{ member.name }}</td>
                  <td class="px-4 py-3">{{ member.email }}</td>
                  <td class="px-4 py-3">{{ member.expertise }}</td>
                  <td class="px-4 py-3">{{ member.role }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="flex justify-end mt-4">
            <button v-if="canSendToProponent" @click="openAddModal" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold py-2 px-3 rounded-full shadow">
              <i class="fas fa-plus mr-1"></i> Add New Team Member
            </button>
          </div>
        </div>
        <div v-else-if="activeTab === 'STATUS'" class="max-w-7xl mx-auto mt-4 px-4">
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
                <th class="px-4 py-2">ACTION</th>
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
                <td class="px-4 py-2">
                  <button class="text-blue-600 hover:underline" v-if="canEdit(status) && canSendToProponent" @click="openEditModal(status)">
                    Edit
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else-if="activeTab === 'EQUIPMENT'" class="max-w-7xl mx-auto mt-4 px-4">
          <EquipmentTab
            :submission-id="submissionId"
            :implementing-agency-id="implementingAgencyId"
            :user-role-ids="userRoleIds"
          />
        </div>
        <div v-else-if="activeTab === 'FINANCIAL REPORT'" class="max-w-7xl mx-auto mt-4 px-4">
          <FinancialReportTab
            :submission-id="submissionId"
            :implementing-agency-id="implementingAgencyId ?? 0"
            :user-role-ids="userRoleIds"
          />
        </div>
        <!-- Edit Status Modal -->
        <Modal :show="showEditModal" @close="showEditModal = false">

          <template #title>Edit Status</template>

          <div class="space-y-4 px-4 py-2">
            <div>
              <label class="block font-medium">Actual Date *</label>
              <input
                type="date"
                v-model="editForm.date_actual"
                class="border p-2 w-full"
              />
            </div>

            <div>
              <label class="block font-medium">Remarks *</label>
              <textarea
                v-model="editForm.remarks"
                rows="5"
                class="border p-2 w-full"
              ></textarea>
            </div>

            <!--  Save / Cancel buttons inside default slot -->
            <div class="flex justify-end space-x-2 pt-4 border-t mt-4">
              <button
                @click="updateStatus"
                class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
              >
                Save
              </button>
              <button
                @click="showEditModal = false"
                class="text-gray-600 hover:underline"
              >
                Cancel
              </button>
            </div>
          </div>

        </Modal>
        <div v-if="activeTab === 'ORS/DV'" class="max-w-5xl mx-auto mt-4 px-4">
          <OrsDvTab
            :submission-id="submissionId"
            :implementing-agency-id="submissionData?.implementing_agency_id ?? 0"
            :user-role-ids="userRoleIds"
          />
        </div>
        <div v-if="activeTab === 'PROGRESS REPORT'" class="mt-4 w-full px-2 sm:px-4 lg:px-6">
          <ProgressReportTab
            :submission-id="submissionId"
            :implementing-agency-id="submissionData?.implementing_agency_id ?? 0"
            :user-role-ids="userRoleIds"
          />
        </div>

        <div v-if="activeTab === 'WORKPLAN REPORT'" class="mt-4 w-full px-2 sm:px-4 lg:px-6">
          <WorkplanReportTab
            :submission-id="submissionId"
            :implementing-agency-id="submissionData?.implementing_agency_id ?? 0"
            :user-role-ids="userRoleIds"
          />
        </div>









    </div>

    <RevisionDiffModal
      :show="showRevisionModal"
      :diff="comparisonData.diff || {}"
      :libDiff="comparisonData.lib_diff || []"
      @close="showRevisionModal = false"
    >
      <template #title>
        Revision Comparison: {{ selectedRevision?.public_title || 'Untitled' }}
      </template>
    </RevisionDiffModal>
  </div>
</template>