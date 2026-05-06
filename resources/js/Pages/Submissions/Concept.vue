<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AddnewButton from '@/Components/AddnewButton.vue';
import Multiselect from 'vue-multiselect';
import 'vue-multiselect/dist/vue-multiselect.min.css';
import axios from 'axios';
import Editor from '@tinymce/tinymce-vue';
import ComponentProjects from './ComponentProjects.vue';
import Swal from 'sweetalert2';
import CSFModal from '@/Components/CSFModal.vue';

const props = defineProps({
  userInfo: Object,
  allUsers: Array,
  errors: Object,
  auth: Object,
  impersonator_id: [String, Number, null],
  concept: Object,
  estimatedBudgets: Array,
  componentProjects: Array
});

const page = usePage();
const basePath = computed(() => {
  // If you opened the page via /concept/edit/... keep it edit
  return page.url.startsWith('/concept/edit') ? '/concept/edit' : '/concept/add';
});

function syncUrl(step) {
  if (!conceptId.value) return;
  window.history.replaceState({}, '', `${basePath.value}/${conceptId.value}?step=${step}`);
}
const conceptId = ref(Number(page.props.concept?.concept_id) || null);

// --- Step state ---
// --- Step state ---
const stepFromUrl = new URLSearchParams(window.location.search).get('step');

const dbLastStep = computed(() => {
  const s = Number(props.concept?.last_step || 0);
  return s >= 1 && s <= 4 ? s : 0;
});

const mainStep = ref(
  stepFromUrl
    ? Number(stepFromUrl)
    : (dbLastStep.value || 1)
);

const currentStep = ref(1);
const currentStepInner = ref(1);
watch(mainStep, (step) => {
  if (step === 2) currentStepInner.value = 2; // auto-expand Step 2.2
});

// Keep URL in sync (single watcher, not inside functions)
watch(mainStep, (newStep) => {
  syncUrl(newStep);
});

const estimatedBudgetsLocal = ref([...props.estimatedBudgets]);
// --- Text helpers ---
function computeWordCount(text) {
  return text.replace(/<[^>]*>/g, '').trim().split(/\s+/).filter(w => w.length > 0).length;
}
function toDateInput(v) { return v ? String(v).slice(0, 10) : ''; }
function normalizePareasId(pareas) {
  // SINGLE-select version
  if (Array.isArray(pareas)) return String(pareas[0] ?? '');
  if (typeof pareas === 'number') return String(pareas);
  if (typeof pareas === 'string') {
    const parts = pareas.split(',').map(s => s.trim()).filter(Boolean);
    return String(parts[0] ?? '');
  }
  return '';
}
function formatBytes(bytes) {
  if (!bytes && bytes !== 0) return "";
  const k = 1024, sizes = ["B", "KB", "MB", "GB", "TB"];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return `${(bytes / Math.pow(k, i)).toFixed(2)} ${sizes[i]}`;
}
function formatDate(dateString) {
  if (!dateString) return '—';
  return new Date(dateString).toISOString().slice(0, 10); // YYYY-MM-DD
}

// --- Step 1/2 fields ---
const selectedPillar = ref('');
const selectedThemes = ref('');
const hasMounted = ref(false);
onMounted(() => { hasMounted.value = true; });
watch(selectedPillar, () => { if (hasMounted.value) selectedThemes.value = ''; });

const countries = ref([]);
const regions = ref([]);
const provinces = ref([]);
const municipalities = ref([]);
const barangays = ref([]);

const selectedCountry = ref(177);
const selectedRegion = ref('');
const selectedProvince = ref('');
const selectedMunicipality = ref('');
const selectedBarangay = ref('');

const projectTitle = ref('');
const projectStartDate = ref('');
const projectEndDate = ref('');
const estimatedBudget = ref(0);
const proposalSummary = ref('');

const validationErrors = ref([]);
const showStep2Warning = ref(false);

const isProgramType = computed(() =>
  [1, 3, 5].includes(Number(selectedProposalType.value))
);

const programTitle = ref('');
const programStartDate = ref('');
const programEndDate = ref('');
const programAmount = ref(0);
const programLeader = ref('');

const leader = ref({
  firstName: '',
  middleName: '',
  lastName: '',
  suffix: '',
  position: '',
  organization: '',
  department: '',
  phone: '',
  email: '',
});

function hydrateLeaderFromUser(user, keepDepartment = true) {
  const d = user?.user_data;
  if (!d) return;

  leader.value.firstName = d.first_name || '';
  leader.value.middleName = d.middle_name || '';
  leader.value.lastName = d.last_name || '';
  leader.value.suffix = d.suffix_name || '';
  leader.value.position = d.designation || '';
  leader.value.organization = d.institution?.title || '';
  leader.value.phone = d.mobile || '';
  leader.value.email = user?.email || '';

  // keep department from concept if you already set it
  if (!keepDepartment) {
    leader.value.department = d.department || '';
  } else {
    leader.value.department = leader.value.department || d.department || '';
  }
}

watch(
  () => props.concept?.last_step,
  (s) => {
    // if user already has ?step= in URL, don't override
    const urlStep = new URLSearchParams(window.location.search).get('step');
    if (urlStep) return;

    const last = Number(s || 0);
    if (last >= 1 && last <= 4) {
      mainStep.value = last;
      currentStepInner.value = last === 2 ? 2 : 1;
      syncUrl(last);
    }
  },
  { immediate: true }
);

// ✅ IMPORTANT: run on first load AND when Inertia updates props without remounting
watch(
  () => props.userInfo,
  (u) => hydrateLeaderFromUser(u),
  { immediate: true, deep: true }
);


const descriptiveSummary = ref(''); // For Descriptive Summary
const programResearchQuestion = ref(''); // For Program Principal Research Question

const wordCount = computed(() => computeWordCount(descriptiveSummary.value));
const isOverLimit = computed(() => wordCount.value >= 100);
const wordCountProgram = computed(() => computeWordCount(programResearchQuestion.value));
const isOverLimitProgram = computed(() => wordCountProgram.value >= 100);
const wordCountSummary = computed(() =>
  proposalSummary.value.replace(/<[^>]*>/g, '').trim().split(/\s+/).filter(w => w.length > 0).length
);
const isOverLimitSummary = computed(() => wordCountSummary.value >= 1500);

// --- Hydrate Step 2 from concept ---
async function hydrateStep2(c) {
  if (!c) return;
// console.log('🧩 Project Type from backend:', c.project_type);
// console.log('[Hydrate] Concept Payload:', c);

  // ✅ call proposal
  if (isComponentConcept.value) {
    // lock to parent call if component
    lockComponentCallProposalIfNeeded();
  } else {
    selectedCallProposal.value = c.call_proposal_id;
  }

  selectedProposalType.value = String(c.proposal_type);
  selectedProposalClassification.value = String(c.proposal_classification);

  if ([1, 3, 5].includes(Number(c.proposal_type))) {
    // PROGRAM
    programTitle.value       = c.public_title || '';
    programStartDate.value   = toDateInput(c.target_start_date);
    programEndDate.value     = toDateInput(c.target_completion_date);
    programAmount.value      = c.estimated_budgetary || 0;
    programResearchQuestion.value = c.prqa_byProgram || '';
  } else {
    // PROJECT
    projectTitle.value       = c.public_title || '';
    projectStartDate.value   = toDateInput(c.target_start_date);
    projectEndDate.value     = toDateInput(c.target_completion_date);
    estimatedBudget.value    = c.estimated_budgetary || 0;
    descriptiveSummary.value = c.descriptive_summary || '';
   selectedProjectType.value = c.type_of_project  || null;
  }

  if (!leader.value) leader.value = {};
  leader.value.department = c.user_department || '';
  hydrateLeaderFromUser(c?.user || props.userInfo, true);



  if (!form.value) form.value = {};
  form.value.agency_role_description = c.user_role_responsibility || '';
  form.value.institution_id          = c.cooperating_agency_id || null;
  syncSelectedAgencyFromId();

  selectedPillar.value = c.pillars_id || '';
  selectedThemes.value = normalizePareasId(c.pareas_id);

  // Repopulate sites of implementation
  if (Array.isArray(c.site_of_implementations) && c.site_of_implementations.length > 0) {
    const seen = new Set();
    sitesOfImplementation.value = [];

    for (const site of c.site_of_implementations) {
      const siteKey = JSON.stringify({
        country: site.country_id,
        region: site.region_id,
        province: site.province_id,
        municipality: site.municipality_id,
        barangay: site.barangay_id,
        foreign_region: site.foreign_region,
        foreign_province: site.foreign_province,
        foreign_municipality: site.foreign_municipality,
        foreign_barangay: site.foreign_barangay,
        foreign_district: site.foreign_district,
      });

      if (seen.has(siteKey)) continue;
      seen.add(siteKey);

      const siteEntry = {
        country: site.country_id,
        region: site.region_id,
        province: site.province_id,
        municipality: site.municipality_id,
        barangay: site.barangay_id,
        foreign_region: site.foreign_region,
        foreign_province: site.foreign_province,
        foreign_municipality: site.foreign_municipality,
        foreign_barangay: site.foreign_barangay,
        foreign_district: site.foreign_district,
        provinces: [],
        municipalities: [],
        barangays: [],
      };

      // fetch dependent data if PH
      if (siteEntry.country === 177 && siteEntry.region) {
        const [provinceRes, municipalityRes, barangayRes] = await Promise.all([
          axios.get(`/api/locations/provinces/${siteEntry.region}`),
          siteEntry.province ? axios.get(`/api/locations/municipalities/${siteEntry.province}`) : Promise.resolve({ data: [] }),
          siteEntry.municipality ? axios.get(`/api/locations/barangays/${siteEntry.municipality}`) : Promise.resolve({ data: [] }),
        ]);

        siteEntry.provinces = provinceRes.data;
        siteEntry.municipalities = municipalityRes.data;
        siteEntry.barangays = barangayRes.data;
      }

      sitesOfImplementation.value.push(siteEntry);
    }
  }

  if (props.estimatedBudgets?.length) {
    libEntries.value = props.estimatedBudgets.map((item) => ({
      ...item,
      estimatedBudget: parseFloat(item.estimatedBudget || 0),
    }));
  } else {
    calculateYears();
  }
  lockComponentCallProposalIfNeeded();
}

watch(
  () => props.concept?.concept_id,
  async (newId, oldId) => {
    if (!newId) return;

    conceptId.value = Number(newId);

    await nextTick();
    await hydrateStep2(props.concept);
  },
  { immediate: true }
);


// --- Agencies / roles / other refs ---
const agencies = ref([]);
const proponentRoles = ref([]);
const projectSummary = ref('');

// Step 5 assets
const ongoingProjects = ref([{ title: '', agency: '', involvement: '' }]);
function addProjectRow() {
  ongoingProjects.value.push({ title: '', agency: '', involvement: '' });
}

const form = ref({
  concept_id: props.concept?.concept_id ?? null,
  public_title: props.concept?.public_title ?? '',
  target_start_date: props.concept?.target_start_date ?? '',
  target_completion_date: props.concept?.target_completion_date ?? '',
  estimated_budgetary: props.concept?.estimated_budgetary ?? '',
  institution_id: props.concept?.cooperating_agency_id ?? null,
  agency_role_description: props.concept?.user_role_responsibility ?? '',
});

const selectedAgency = ref(null);
const onAgencySelected = (agency) => {
  form.value.institution_id = agency?.agency_id || null;
  selectedAgency.value = agency;
};

// Sites of implementation (default one row)
const sitesOfImplementation = ref([
  {
    country: 177,
    region: '',
    province: '',
    municipality: '',
    selectedProgrambarangay: '',
    regions: [],
    provinces: [],
    municipalities: [],
    barangays: [],
    foreign_region: '',
    foreign_province: '',
    foreign_municipality: '',
    foreign_barangay: '',
    foreign_district: '',
  }
]);

function addSite() {
  sitesOfImplementation.value.push({
    country: 177,
    region: '',
    province: '',
    municipality: '',
    barangay: '',
    provinces: [],
    municipalities: [],
    barangays: [],
    foreign_region: '',
    foreign_province: '',
    foreign_municipality: '',
    foreign_barangay: '',
    foreign_district: '',
  });
}

function removeSite(index) {
  // prevent deleting the last remaining site
  if (sitesOfImplementation.value.length <= 1) {
    Swal.fire(
      'Not allowed',
      'You must have at least one Site of Implementation.',
      'warning'
    );
    return;
  }

  sitesOfImplementation.value.splice(index, 1);
}

const totalSteps = computed(() => {
  const programTypes = [1, 3, 5];
  const selected = Number(selectedProposalType.value);
  return programTypes.includes(selected) ? 4 : 4;
});

function showValidationError(groupedErrors) {
  validationErrors.value = [];

  let formatted = '';

  const fieldLabels = {
    public_title: "Project Title",
    target_start_date: "Start Date",
    target_completion_date: "End Date",
    prqa_byProgram: "Principal Research Question",
    descriptive_summary: "Principal Research Question",
    institution_id: "Institution",
    agency_role_description: "Role/Responsibility",
    pillars_id: "DOST Pillar",
    pareas_id: "Thematic Area",
    'site_of_implementations.0.region': "Region (Site 1)",
    'site_of_implementations.0.province': "Province (Site 1)",
    'site_of_implementations.0.municipality': "Municipality (Site 1)",
  };

  if (Array.isArray(groupedErrors)) {
    // Frontend-style error array: ["Step X", "Field A", "Field B"]
    const grouped = {};
    for (let i = 0; i < groupedErrors.length; i++) {
      const line = groupedErrors[i];
      if (/^(Step \d+|[IVXLCDM]+\.)/.test(line)) {
        const stepKey = `${line} Invalid Fields`;
        if (!grouped[stepKey]) grouped[stepKey] = [];
        i++;
        while (i < groupedErrors.length && !/^Step \d+/.test(groupedErrors[i])) {
          grouped[stepKey].push(groupedErrors[i]);
          i++;
        }
        i--;
      }
    }
    formatted = Object.entries(grouped).map(([step, fields]) => {
      return `
        <div><strong>${step}:</strong></div>
        <ul class="list-disc list-inside ml-4">
          ${fields.map(f => `<li>${f}</li>`).join('')}
        </ul>
      `;
    }).join('<br>');
  } else if (typeof groupedErrors === 'object' && groupedErrors !== null) {
    // Laravel backend-style error object: { field: [msg1, msg2] }
    const fieldNames = Object.keys(groupedErrors).map((field) => {
      return fieldLabels[field] || field;
    });

    const grouped = {
      'Step 2 Invalid Fields': fieldNames
    };

    formatted = Object.entries(grouped).map(([step, fields]) => {
      return `
        <div><strong>${step}:</strong></div>
        <ul class="list-disc list-inside ml-4">
          ${fields.map(f => `<li>${f}</li>`).join('')}
        </ul>
      `;
    }).join('<br>');
  } else {
    // Fallback for string error
    formatted = `<div>${groupedErrors}</div>`;
  }

  validationErrors.value.push(formatted);

  setTimeout(() => {
    validationErrors.value.shift();
  }, 5000);
}

async function goToMainStep(step) {

  if (step < mainStep.value) {
    mainStep.value = step;
    currentStepInner.value = step === 2 ? 2 : 1;
    return;
  }

  if (isProgramType.value && step === 4) {
    await fetchComponentProjects();
    await nextTick(); // ensure reactivity has updated componentProjects

    if (!componentProjects.value || componentProjects.value.length < 2) {
      await Swal.fire({
        icon: 'warning',
        title: 'Incomplete Requirement',
        text: 'Please add at least two (2) component projects before proceeding to Step 4.',
        confirmButtonColor: '#6c63ff',
      });
      return; // stop navigation
    }
  }

  
  if (step > mainStep.value + 1) {
    // Optionally show error if they try to skip
    showValidationError([
      `You must complete Step ${mainStep.value} first before proceeding to Step ${step}.`
    ]);
    return;
  }

  if (step >= 2) {
    const missing = [];
    if (!selectedCallProposal.value) missing.push("Call for Proposal");
    if (!selectedProposalType.value) missing.push("Proposal Type");
    if (missing.length) {
      showValidationError(["Step 1", ...missing]);
      return;
    }

    // ✅ Only save Step 1 if concept does not exist yet
    // (prevents re-touching call proposal/proposal type on edit)
    if (!conceptId.value) {
      const saved = await saveConceptProposal(1);
      if (!saved) return;
    }
  }


  if (step >= 3 ) {
    const errorsBeforeStep3 = [];
    const missing = [];

    if (isProgramType.value) {
      if (!programTitle.value.trim()) missing.push("Full Program Title");
      if (!programStartDate.value) missing.push("Start Date");
      if (!programEndDate.value) missing.push("End Date");
      if (!programResearchQuestion.value.trim()) missing.push("Principal Research Question");
      if (!proposalSummary.value.trim()) missing.push("Program Summary");
    } else {
      if (!projectTitle.value.trim()) missing.push("Project Title");
      if (!projectStartDate.value) missing.push("Project Start Date");
      if (!projectEndDate.value) missing.push("Project End Date");
      if (!descriptiveSummary.value.trim()) missing.push("Principal Research Question");
      if (!form.value.institution_id) missing.push("Institution");
      if (!form.value.agency_role_description.trim()) missing.push("Role/Responsibility");
      if (!selectedCountry.value) missing.push("Country");
      sitesOfImplementation.value.forEach((site, idx) => {
        if (site.country == 177) {
          if (!site.region) missing.push(`Region (Site ${idx + 1})`);
          if (!site.province) missing.push(`Province (Site ${idx + 1})`);
          if (!site.municipality) missing.push(`Municipality (Site ${idx + 1})`);
        }
      });
      if (!selectedPillar.value) missing.push("DOST Pillar");
      if (!selectedThemes.value) missing.push("Thematic Area");
      if (!proposalSummary.value.trim()) missing.push("Project Summary");
      if (!selectedProjectType.value) missing.push("Type of Project");
      if (!selectedProgram.value) missing.push("R&D Program");
    }

    if (missing.length) {
      const errorList = ["Step 2", ...missing];
      showValidationError(errorList);
      return;
    }

    const saved = await saveConceptProposal(1);
    if (!saved) return;
  }

  if (step === 4) {
    const ok = await saveConceptProposal(4);
    if (!ok) return;

    if (isProgramType.value) {
      // Program = get component projects
      await fetchComponentProjects();
    } else {
      // Project = get budget entries
      await fetchEstimatedBudgets();
    }
  }

  // Switch step first
  mainStep.value = step;
  currentStepInner.value = step === 2 ? 2 : 1;
  // Always reset inner to 1 by default
  // currentStepInner.value = 1;

  // If we’re entering Step 2 via navbar, open the inner section and hydrate with FRESH data
  if (step === 2) {
    currentStepInner.value = 2;          // ← ensure the Step 2.2 panel is actually opened
    await nextTick();                     // ← render DOM for Step 2 first
    const fresh = await fetchConceptIfNeeded();  // ← get the latest concept (or reuse props.concept)
    await hydrateStep2(fresh || props.concept);  // ← populate fields (dates/department/pareas/sites)
    hydrateLeaderFromUser(props.userInfo);

  }
}
const isComponentProjectsLoading = ref(false);

const normalizeProject = (p) => ({
  concept_id: p.concept_id ?? p.id ?? null,
  user_id: p.user_id,
  public_title: p.public_title,
  startDate: p.target_start_date,
  endDate: p.target_completion_date,
  estimatedBudgetary: Array.isArray(p.estimatedBudgetary)
    ? p.estimatedBudgetary
    : (Array.isArray(p.estimated_budgetary) ? p.estimated_budgetary : []),
  computedAmount: p.computedAmount ?? p.computed_amount ?? null,
  ...p, // preserve other fields
});

async function fetchComponentProjects() {
  if (!conceptId.value) return;
  isComponentProjectsLoading.value = true;
  try {
    const { data } = await axios.get(`/api/concept/${conceptId.value}/component-projects`);
    componentProjects.value = Array.isArray(data)
      ? data.map(normalizeProject)
      : Array.isArray(data.projects)
        ? data.projects.map(normalizeProject)
        : [];
  } catch (e) {
    console.error("Failed to load component projects", e);
    componentProjects.value = [];
  } finally {
    isComponentProjectsLoading.value = false;
  }
}

async function fetchEstimatedBudgets() {
  if (!conceptId.value) return;
  try {
    const res = await axios.get(`/api/estimated-budgetary/${conceptId.value}`);
    estimatedBudgetsLocal.value = res.data.map((item, i) => ({
      ...item,
      yearLabel: `Year ${i + 1}`,
      estimatedBudget: parseFloat(item.eb_amount || 0),
    }));
  } catch (e) {
    console.error("Failed to load estimated budgets", e);
    estimatedBudgetsLocal.value = [];
  }
}




async function handlePrevious() {
  if (mainStep.value > 1) {
    mainStep.value = mainStep.value - 1;
  }
  if (mainStep.value === 2) {
    currentStepInner.value = 2;
    await nextTick();
    await hydrateStep2(props.concept);
  }
  if (conceptId.value) {
   syncUrl(mainStep.value);
  }
}

function handleSubmit() {
  //console.log('Form submitted');
}

// Dropdowns and locations
onMounted(async () => {
  try {
    const [{ data: supp }, { data: agenciesData }, { data: countriesData }] = await Promise.all([
      axios.get("/api/supplementaries/all"),
      axios.get('/api/agencies'),
      axios.get('/api/locations/countries')
    ]);
    //console.log('[DEBUG] Supplementary response:', supp);

    fileTypes.value = Array.isArray(supp?.data) ? supp.data : [];
    agencies.value = agenciesData;
    countries.value = countriesData;
    syncSelectedAgencyFromId();
    if (selectedCountry.value === 177) {
      const { data: regionsData } = await axios.get(`/api/locations/regions/177`);
      regions.value = regionsData;
    }
  } catch (err) {
    //console.error('Error loading dropdowns:', err);
  }

  // Step 2 hydration on initial mount (reload case)
  await hydrateStep2(props.concept);

  // Step 5 prefill
  const u = props.userInfo;
  const d = u?.user_data;
  const concept = props.concept || {};

  proposalSummary.value = concept.overall_summary || '';
  if (!selectedThemes.value) {
    selectedThemes.value = Array.isArray(concept.pareas_id) ? concept.pareas_id[0] : concept.pareas_id ?? 'program_type';
  }

  if (concept.program_id && concept.program_type) {
    const categoryName = Object.keys(categoryMap).find(k => categoryMap[k] === concept.program_type); // ✅ 1..4
    const typeName = Object.keys(typeMap).find(k => typeMap[k] === concept.program_id);               // ✅ 1..2
    if (categoryName && typeName) {
      selectedProgram.value = { category: categoryName, type: typeName };
    }
  }


  // Roles + ongoing projects transform
  try {
    const { data: roles } = await axios.get('/api/proponent_roles');
    proponentRoles.value = roles;
    ongoingProjects.value = (u.user_projects || []).map(project => ({
      title: project.title || '',
      agency: agencies.value.find(a => a.agency_id === project.funding_agency_id)?.title || `Unknown (${project.funding_agency_id})`,
      involvement: proponentRoles.value.find(r => r.role_id === project.proponent_role_id)?.title || `Unknown (${project.proponent_role_id})`,
    }));
  } catch (e) {
    //console.error('Failed loading roles/projects:', e);
  }

  // Supplementary files list
  await fetchExistingSupplementaryFiles();

  // CSF questions
  try {
    const res = await axios.get('/api/csf/questions');
    csfQuestions.value = res.data.map(q => ({ text: q.question, response: '', comment: '' }));
  } catch (e) {
    //console.error('Failed loading CSF questions:', e);
  }

  // Estimated budgetary
  try {
   const cid = props.concept?.concept_id || conceptId.value;
   // console.log("CID", cid);
    if (cid) {
      const res = await axios.get(`/api/estimated-budgetary/${cid}`);
      estimatedBudgetary.value = res.data;
    }
  } catch (e) {
    //console.error('Failed to fetch estimated budgetary:', e);
  }
});

watch(mainStep, async (newStep) => {
  if (newStep === 4) {
   const cid = props.concept?.concept_id || conceptId.value;
//console.log("CID watch", cid);
    if (isProgramType.value) {
      await fetchComponentProjects();
    } else {
      await fetchEstimatedBudgets();
    }
  }
});


// Country dependent lists
watch(selectedCountry, (id) => {
  selectedRegion.value = null;
  selectedProvince.value = null;
  selectedMunicipality.value = null;
  selectedBarangay.value = null;

  if (!id) return;
  axios.get(`/api/locations/regions/${id}`).then(res => {
    regions.value = res.data;
    provinces.value = [];
    municipalities.value = [];
    barangays.value = [];
  });
});

watch(
  () => props.concept?.concept_id,
  async (newId, oldId) => {
    if (!newId) return;

    // only re-hydrate when changing draft OR when leader is still empty
    if (newId === oldId && (leader.value.firstName || leader.value.lastName)) return;

    await nextTick();
    await hydrateStep2(props.concept);
  },
  { immediate: true }
);


async function onRegionChange(site) {
  site.province = '';
  site.municipality = '';
  site.barangay = '';
  site.provinces = [];
  site.municipalities = [];
  site.barangays = [];
  if (site.region) {
    const res = await axios.get(`/api/locations/provinces/${site.region}`);
    site.provinces = res.data;
  }
}
async function onProvinceChange(site) {
  site.municipality = '';
  site.barangay = '';
  site.municipalities = [];
  site.barangays = [];
  if (site.province) {
    const res = await axios.get(`/api/locations/municipalities/${site.province}`);
    site.municipalities = res.data;
  }
}
async function onMunicipalityChange(site) {
  site.barangay = '';
  site.barangays = [];
  if (site.municipality) {
    const res = await axios.get(`/api/locations/barangays/${site.municipality}`);
    site.barangays = res.data;
  }
}

// Save API
async function saveConceptProposal(status = 1) {
  try {
    const step = mainStep.value;

    // Build the full JSON payload for saving the concept (Steps 1–5)
    const payload = {
      step,
      concept_id: conceptId.value,
      submission_id: props.userInfo.submission_id || null,
      user_id: props.userInfo.id,
      call_proposal_id: isComponentConcept.value
      ? (lockedCallProposalId.value || selectedCallProposal.value)
      : selectedCallProposal.value,

      proposal_type: selectedProposalType.value,
      proposal_classification: selectedProposalClassification.value,
      public_title: isProgramType.value ? programTitle.value : projectTitle.value,
      target_start_date: isProgramType.value ? programStartDate.value : projectStartDate.value,
      target_completion_date: isProgramType.value ? programEndDate.value : projectEndDate.value,
      type_of_project: selectedProjectType.value,
      estimated_budgetary_years: libEntries.value.map((entry, index) => ({
        lib_id: entry.lib_id || null,
        year: entry.year ?? (index + 1), // ✅ send explicit year for year_no
        eb_amount: parseFloat(entry.estimatedBudget || 0),
      })),

      descriptive_summary: isProgramType.value ? programResearchQuestion.value : descriptiveSummary.value,
      prqa_byProgram: isProgramType.value ? programResearchQuestion.value : null,
      program_id: typeMap[selectedProgram.value?.type] || null,              // ✅ 1..2
      program_type: categoryMap[selectedProgram.value?.category] || null,    // ✅ 1..4

      user_department: leader.value?.department,
      user_role_responsibility: form.value?.agency_role_description,
      cooperating_agency_id: form.value?.institution_id,
      site_of_implementations: sitesOfImplementation.value.map((site) => ({
        site: null,
        country_id: site.country,
        region_id: site.country == 177 ? site.region : null,
        province_id: site.country == 177 ? site.province : null,
        municipality_id: site.country == 177 ? site.municipality : null,
        barangay_id: site.country == 177 ? site.barangay : null,
        foreign_region: site.country != 177 ? site.foreign_region : null,
        foreign_province: site.country != 177 ? site.foreign_province : null,
        foreign_municipality: site.country != 177 ? site.foreign_municipality : null,
        foreign_barangay: site.country != 177 ? site.foreign_barangay : null,
        foreign_district: site.country != 177 ? site.foreign_district : null,
      })),
      pillars_id: selectedPillar.value,
      pareas_id: selectedThemes.value,
      overall_summary: proposalSummary.value,
      current_status: status,
    };

    if (step === 3 && !isProgramType.value) {
      payload.overall_summary = proposalSummary.value;
    }

    // Save main concept proposal
    const { data } = await axios.post('/api/concept-proposal/save', payload);

    if (data?.success) {
      if (!conceptId.value && data.concept_id) {
        conceptId.value = data.concept_id;
      }
      if (conceptId.value) {
       syncUrl(step);
      }
    } else {
      return false;
    }

    // STEP 4 — Upload Supplementary Files after concept save
    if (step === 4 && supplementaryFiles.value.length > 0) {
      const fd = new FormData();
      fd.append('step', 4);
      fd.append('concept_id', conceptId.value);
      fd.append('proposal_type', selectedProposalType.value ?? '');
      fd.append('current_status', status);

      supplementaryFiles.value.forEach((e, index) => {
        if (e?.file && e?.type) {
          fd.append(`files[${index}]`, e.file);
          fd.append(`types[${index}]`, e.type);
        }
      });

      const uploadResponse = await axios.post('/api/concept-proposal/save', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
        onUploadProgress: (p) => {
          if (p.total) uploadProgress.value = Math.round((p.loaded * 100) / p.total);
        },
      });

      if (uploadResponse.data?.success) {
        Swal.fire('Uploaded', `${supplementaryFiles.value.length} file(s) uploaded successfully.`, 'success');
        existingFiles.value = [...(uploadResponse.data.saved_files ?? []), ...existingFiles.value];
        clearQueuedFiles();
      } else {
        showValidationError(['Failed to upload supplementary files.']);
        return false;
      }
    }

    return true;
  } catch (error) {
    // 🔒 CALL CLOSED — authoritative backend stop
    if (error.response?.status === 403) {
      isCallClosed.value = true

      await Swal.fire(
        'Call Closed',
        error.response.data?.message || 'This Call for Proposal is already closed.',
        'warning'
      )

      return false
    }

    // ❌ validation errors
    if (error.response?.status === 422) {
      showValidationError(error.response.data.errors)
    } else {
      showValidationError('Something went wrong. Please try again.')
    }

    return false
  }

}


// Step 5 review helpers
const selectedCallProposal = ref(null);
// ✅ detect component (child of a program)
const isComponentConcept = computed(() => !!props.concept?.reference_id);

// ✅ parent call id passed via URL (?parent_call_id=123) OR (?call_proposal_id=123)
const parentCallIdFromUrl = computed(() => {
  const q = new URLSearchParams(window.location.search);
  return Number(q.get('parent_call_id') || q.get('call_proposal_id') || 0) || null;
});

// ✅ single source of truth for component's call proposal
const lockedCallProposalId = computed(() => {
  if (!isComponentConcept.value) return null;
  // priority: URL → backend field (if you later add it) → current selected
  return parentCallIdFromUrl.value
    || Number(props.concept?.parent_call_proposal_id || 0) || null;
});

// ✅ apply locking (call this after hydrate + after callProposals loaded)
function lockComponentCallProposalIfNeeded() {
  if (!isComponentConcept.value) return;
  if (!lockedCallProposalId.value) return;

  selectedCallProposal.value = lockedCallProposalId.value;  // lock UI
}

const selectedProposalType = ref('');
const selectedProposalClassification = ref('');
const callProposalId = computed(() => selectedCallProposal.value || null);
const componentProjects = ref(props.componentProjects || [])


const callProposals = ref([]);
onMounted(async () => {
  try {
    const res = await axios.get('/api/call-proposals', { params: { is_fullblown: 0 } }) // concept
    callProposals.value = res.data;
  } catch (err) {
    //console.error('Failed to fetch call proposals:', err);
  }
});

const wordCountProgramSummary = computed(() => computeWordCount(proposalSummary.value));

const selectedProgram = ref({
  category: '',
  type: '',
});
const categoryMap = {
  "Agriculture, Aquatic and Natural Resources": 1,
  "Health": 2,
  "Industry, Energy and Emerging Technology": 3,
  "Disaster Risk Reduction and Climate Change Adaptation": 4
};
const typeMap = {
  "Basic": 1,
  "Applied": 2
};
const emit = defineEmits(['close']);

const questions = ref([
  { text: 'Responsiveness to queries/concerns', response: '', comment: '' },
  { text: 'Quality of transaction of product/service', response: '', comment: '' },
  { text: 'Accessibility of products/services', response: '', comment: '' },
  { text: 'Clarity of processes', response: '', comment: '' },
  { text: 'Cost of product/services', response: '', comment: '' },
  { text: 'Fairness and Trustworthiness of the delivery of transactions', response: '', comment: '' },
  { text: 'Knowledge or capability in delivering product/service', response: '', comment: '' },
  { text: 'Timeliness on the completion of transaction', response: '', comment: '' },
  { text: 'Overall rating', response: '', comment: '' },
]);

const showCSFModal = ref(false);
const csfQuestions = ref([]);

const summaryData = ref(null);
onMounted(async () => {
  if (props.userInfo.submission_id) {
    const { data } = await axios.get(`/api/concept-proposal/details/${props.userInfo.submission_id}`);
    summaryData.value = data;
  }
});

// const selectedCallProposalTitle = computed(() =>
//   callProposals.value.find(c => c.call_proposal_id === selectedCallProposal.value)?.title || '—'
// );

const selectedProposalTypeLabel = computed(() => {
  const map = {
    1: 'R&D Program', 2: 'R&D Project',
    3: 'Non-R&D Program', 4: 'Non-R&D Project',
    // 5: 'Startup R&D Program', 6: 'Startup R&D Project',
    // 7: 'TECHNICOM R&D Project'
  };
  return map[selectedProposalType.value] || '—';
});

const cooperatingAgencyName = computed(() =>
  agencies.value.find(a => a.agency_id === form.value.institution_id)?.title || '—'
);

const selectedProgramLabel = computed(() => {
  if (!selectedProgram.value?.category || !selectedProgram.value?.type) return '—';
  return `${selectedProgram.value.category} (${selectedProgram.value.type})`;
});

const selectedPillarLabel = computed(() => {
  const map = {
    1: 'Human Wellbeing',
    2: 'Wealth Creation',
    3: 'Wealth Protection',
    4: 'Sustainability',
    5: 'Governance'
  };
  return map[selectedPillar.value] || '—';
});

const selectedThemeLabel = computed(() => {
  const map = {
    '1': 'Learning, Education, and Culture',
    '2': 'Health and Wellbeing',
    '3': 'Food and Agriculture',
    '4': 'Industrial Solutions and Competitiveness Development',
    '5': 'Transport and Mobility',
    '7': 'Climate, Disaster Resilience, and Human Security',
    '8': 'Energy and Utilities System',
    '6': 'Environment and Natural Resources',
    '9': 'Governance'
  };
  const key = String(selectedThemes.value);
  const label = map[key];
  return label || '—';
});

const getCountryName = (id) =>
  id
    ? countries.value.find(c => c.country_id === id)?.title || `Unknown`
    : '';
const getRegionName = (id) =>
  id
    ? regions.value.find(r => r.region_id === id)?.title || `Unknown`
    : '';
const getProvinceName = (id) => {
  if (!id) return '';
  for (const site of sitesOfImplementation.value) {
    const match = site.provinces?.find(p => p.province_id === id);
    if (match) return match.title;
  }
  return 'Unknown';
};
const getMunicipalityName = (id) => {
  if (!id) return '';
  for (const site of sitesOfImplementation.value) {
    const match = site.municipalities?.find(m => m.municipality_id === id);
    if (match) return match.title;
  }
  return 'Unknown';
};
const getBarangayName = (id) => {
  if (!id) return '';
  for (const site of sitesOfImplementation.value) {
    const match = site.barangays?.find(b => b.barangay_id === id);
    if (match) return match.title;
  }
  return 'Unknown';
};


function toTitleCase(str) {
  if (!str) return ''; // handles null, undefined, empty string
  return String(str)
    .toLowerCase()
    .replace(/\b\w/g, char => char.toUpperCase());
}
function formatCurrency(value) {
  if (!value) return '₱0.00';
  return '₱' + Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// LIB years & totals
const libEntries = ref([]);
const calculateYears = () => {
  const startDate = new Date(projectStartDate.value);
  const endDate = new Date(projectEndDate.value);
  if (isNaN(startDate) || isNaN(endDate) || endDate <= startDate) return;

  // Calculate full difference in days
  const timeDiff = endDate.getTime() - startDate.getTime();
  const daysDiff = Math.ceil(timeDiff / (1000 * 60 * 60 * 24)); // ms → days

  // Determine year count based on total days
  const yearCount = Math.ceil(daysDiff / 365); // 1 LIB per 365 days

  const years = [];
  for (let i = 0; i < yearCount; i++) {
    years.push({
      yearLabel: `Year ${i + 1}`,
      yearValue: startDate.getFullYear() + i,
      estimatedBudget: 0,
      counterpart_fund: 0,
      dost_fund: 0,
    });
  }

  libEntries.value = years;
};



watch([projectStartDate, projectEndDate], calculateYears, { immediate: true });

const totalBudget = computed(() =>
  libEntries.value.reduce((sum, lib) => sum + parseFloat(lib.estimatedBudget || 0), 0)
);
const isSaveAndNextEnabled = computed(() =>
  libEntries.value.length &&
  libEntries.value.every(entry => parseFloat(entry.estimatedBudget || 0) > 0)
);

// LIB modal
const isModalOpen = ref(false);
const editingIndex = ref(null);
const modalData = ref({});
const handleEdit = (index) => {
  editingIndex.value = index;
  modalData.value = { ...libEntries.value[index] };
  isModalOpen.value = true;
};
const saveEstimatedBudget = () => {
  if (editingIndex.value !== null) {
    libEntries.value[editingIndex.value] = {
      ...libEntries.value[editingIndex.value],
      estimatedBudget: parseFloat(modalData.value.estimatedBudget || 0)
    };
  }
  isModalOpen.value = false;
};

// Supplementary files
const supplementaryFiles = ref([]); // [{ type: "", file: File|null }]
const fileTypes = ref([]);          // fetched options
const existingFiles = ref([]);
const isUploading = ref(false);
const uploadProgress = ref(0);

function addSupplementaryFile() {
  supplementaryFiles.value.push({ type: "", file: null });
}
function removeFile(index) {
  supplementaryFiles.value.splice(index, 1);
}
function clearQueuedFiles() {
  supplementaryFiles.value = [];
}
function updateFile(index, event) {
  const file = event.target.files?.[0] || null;
  if (file && file.type !== 'application/pdf') {
    Swal.fire('Invalid file', 'Only PDF files are allowed.', 'warning');
    event.target.value = '';
    return;
  }
  supplementaryFiles.value[index].file = file;
}

async function fetchExistingSupplementaryFiles() {
  try {
    const cid = conceptId.value || props?.userInfo?.concept_id;
    if (!cid) return;
    const { data } = await axios.get(`/api/concept/${cid}/supplementary-files`);
    existingFiles.value = Array.isArray(data?.files) ? data.files : [];
  } catch (e) {
    //console.error("Failed to fetch supplementary files", e);
    existingFiles.value = [];
  }
}
  watch(() => mainStep.value, (step) => { if (step === 4) fetchExistingSupplementaryFiles(); });
  watch(() => [conceptId.value, props?.userInfo?.concept_id], () => {
    if (mainStep.value === 4) fetchExistingSupplementaryFiles();
  });

const acceptedTerms = ref(false);
const isSubmitting = ref(false);
const hasSubmittedFinal = ref(false);

async function submitProposal() {
  if (isSubmitting.value || hasSubmittedFinal.value || isCallClosed.value) return;

  if (!acceptedTerms.value) {
    return Swal.fire(
      'Terms required',
      'Please read and accept the Terms and Conditions before submitting.',
      'warning'
    );
  }

  if (!proposalSummary.value.trim()) {
    return showValidationError(['Step 4', 'Project Summary is required']);
  }

  try {
    isSubmitting.value = true;

    const saved = await saveConceptProposal(4);

    if (!saved) {
      isSubmitting.value = false;
      return;
    }

    // ✅ permanently block another click in this page session
    hasSubmittedFinal.value = true;

    await Swal.fire({
      icon: 'success',
      title: 'Accomplish the Client Satisfaction Form (CSF) as part of the process!',
      confirmButtonColor: '#3085d6',
      confirmButtonText: 'OK',
    });

    showCSFModal.value = true;

  } catch (err) {
    console.error(err);
    isSubmitting.value = false;
  }
}


// Summary and computed labels
const estimatedBudgetary = ref([]);
const totalEstimatedBudget = computed(() =>
  estimatedBudgetsLocal.value.reduce(
    (sum, item) => sum + parseFloat(item.estimatedBudget || 0),
    0
  )
);

const totalProgramBudget = computed(() => {
  const list = Array.isArray(componentProjects?.value ?? componentProjects)
    ? (componentProjects.value ?? componentProjects)
    : [];
  return list.reduce((sum, p) => sum + (Number(p?.amount) || 0), 0);
});

// Call proposals title, etc.
const selectedCallProposalTitle = computed(() => {
  return callProposals.value.find(c => c.call_proposal_id === selectedCallProposal.value)?.title || '—';
});

async function fetchConceptIfNeeded() {
  if (!conceptId.value) return null;
  try {
    const { data } = await axios.get(`/api/concept/${conceptId.value}`);
    return data;
  } catch (error) {
    console.error('Failed to fetch concept', error);
    return null;
  }
}


function syncSelectedAgencyFromId() {
  if (!form.value?.institution_id || !Array.isArray(agencies.value)) {
    selectedAgency.value = null;
    return;
  }
  const id = Number(form.value.institution_id);
  selectedAgency.value =
    agencies.value.find(a => Number(a.agency_id) === id) || null;
}

watch(
  () => [agencies.value, form.value?.institution_id],
  () => syncSelectedAgencyFromId(),
  { deep: true }
);

async function uploadSupplementaryFiles() {
  try {
    // Ensure we have a concept to attach files to
    if (!conceptId.value) {
      const ok = await saveConceptProposal(1); // creates the concept row (Step 1)
      if (!ok || !conceptId.value) {
        Swal.fire('Error', 'Unable to create the concept record before upload.', 'error');
        return;
      }
    }

    // Keep only rows that have BOTH a file and a selected type
    const validRows = supplementaryFiles.value.filter(e => e?.file && e?.type);
    if (validRows.length === 0) {
      Swal.fire('Notice', 'Please select at least one PDF and its type.', 'info');
      return;
    }

    const fd = new FormData();
    fd.append('step', 4);                               // controller routes to Step 4 handler
    fd.append('concept_id', conceptId.value);           //  concept-based FK (no submission_id)
    fd.append('proposal_type', selectedProposalType.value ?? '');

    validRows.forEach((e, idx) => {
      fd.append(`files[${idx}]`, e.file);
      fd.append(`types[${idx}]`, e.type);               // sending the type label (or id if you changed)
    });

    isUploading.value = true;
    uploadProgress.value = 0;

    const { data } = await axios.post('/api/concept-proposal/save', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
      onUploadProgress: (p) => {
        if (p.total) uploadProgress.value = Math.round((p.loaded * 100) / p.total);
      },
    });

    if (data?.success) {
      Swal.fire('Uploaded', `${validRows.length} file(s) uploaded successfully.`, 'success');

      // If backend returns the new rows, prepend them; else refetch
      if (Array.isArray(data.saved_files)) {
        existingFiles.value = [...data.saved_files, ...existingFiles.value];
      } else {
        await fetchExistingSupplementaryFiles();
      }

      // Clear the queue inputs
      clearQueuedFiles();
    } else {
      Swal.fire('Upload failed', data?.message || 'Please try again.', 'error');
    }
    } catch (err) {
      let msg = 'Please try again.';

      if (err.response?.data?.message) {
        const errors = err.response.data.message;

        // Flatten Laravel's validation errors into a single readable string
        if (typeof errors === 'object') {
          msg = Object.values(errors).flat().join('\n');
        } else {
          msg = errors;
        }

        // Replace technical wording with simpler text
        msg = msg.replace(/The files\.\d+ field must be a file of type: pdf\./gi, 'The file type should be PDF.');
      }

      Swal.fire('Upload failed', msg, 'error');
    }finally {
    isUploading.value = false;
    uploadProgress.value = 0;
  }
}

const selectedProjectType = ref(null)
const projectTypes = [
  { id: 1, label: 'Research and Development' },
  { id: 2, label: 'R&D Results Utilization' },
  { id: 3, label: 'Innovative Human Resource Development' },
  { id: 4, label: 'Provision of Quality S&T Service' }
]
const isProgramSelectionDisabled = computed(() =>
  [3, 4].includes(Number(selectedProposalType.value))
)

const selectedProjectTypeLabel = computed(() => {
  if (!selectedProjectType.value) return '';
  // If selectedProjectType is an integer → map to label
  const typeMap = {
    1: 'Research and Development',
    2: 'R&D Results Utilization',
    3: 'Innovative Human Resource Development',
    4: 'Provision of Quality S&T Service'
  };
  return typeMap[selectedProjectType.value] || selectedProjectType.value;
});

async function onCountryChange(site) {
  site.region = site.province = site.municipality = site.barangay = '';
  site.regions = site.provinces = site.municipalities = site.barangays = [];

  // Clear all foreign text fields when switching to PH or another country
  site.foreign_region = site.foreign_province = site.foreign_municipality = site.foreign_barangay = site.foreign_district = '';

  // Only fetch Philippine regions if PH selected
  if (site.country === 177) {
    const { data } = await axios.get(`/api/locations/regions/${site.country}`);
    site.regions = data;
  }
}

watch(projectStartDate, (newStart) => {
  if (projectEndDate.value && projectEndDate.value < newStart) {
    projectEndDate.value = newStart; // auto-adjust
  }
});

watch(programStartDate, (newStart) => {
  if (programEndDate.value && programEndDate.value < newStart) {
    programEndDate.value = newStart; // auto-adjust
  }
});

function validateEndDate() {
  if (projectEndDate.value && projectStartDate.value) {
    if (projectEndDate.value < projectStartDate.value) {
      projectEndDate.value = projectStartDate.value;
    }
  }
}

function validateProgramEndDate() {
  if (programEndDate.value && programStartDate.value) {
    if (programEndDate.value < programStartDate.value) {
      programEndDate.value = programStartDate.value;
    }
  }
}

const isCallClosed = ref(false)
const callEndDate = ref(null)

let callCheckInterval = null

onMounted(() => {
  checkCallStatus()
  callCheckInterval = setInterval(checkCallStatus, 30000)
})

onUnmounted(() => {
  if (callCheckInterval) clearInterval(callCheckInterval)
})

async function checkCallStatus() {
  if (!selectedCallProposal.value) return

  try {
    const { data } = await axios.get(
      `/call-proposals/${selectedCallProposal.value}/status`
    )

    isCallClosed.value = !data.is_open
    callEndDate.value = data.end_date

  } catch (e) {
    console.error('Failed to check call status', e)
  }
}

const startDateRef = ref(null);
const endDateRef = ref(null);

const openPicker = (inputRef) => {
    inputRef?.showPicker?.();
};

const blockTyping = (e) => {
    e.preventDefault();
};
</script>


<template>
  <Head title="Concept Proposal Submission" />

  <div class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <!-- Page Header -->
      <div class="mb-6 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="bg-gradient-to-r from-blue-700 to-sky-700 px-6 py-7 text-white sm:px-8">
          <p class="text-sm font-bold uppercase tracking-[0.22em] text-blue-100">
            DPMIS
          </p>

          <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">
            Concept Proposal Submission
          </h1>

          <p class="mt-3 max-w-4xl text-sm leading-7 text-blue-100 sm:text-base">
            Complete the required information step by step. Please review all entries before submitting your proposal.
          </p>
        </div>

        <div class="border-t border-blue-100 bg-blue-50 px-6 py-4 sm:px-8">
          <p class="text-sm leading-6 text-blue-900">
            Fill out each section carefully. Required fields are marked with
            <span class="font-black text-red-600">*</span>.
          </p>
        </div>
      </div>

      <form @submit.prevent="handleSubmit">
          <!-- Step Navigation Bar -->
<div class="mb-8 rounded-2xl bg-white px-5 py-6 shadow-sm ring-1 ring-slate-200">
  <div class="mx-auto max-w-5xl">
    <!-- Step Labels -->
    <div
      class="mb-3 grid gap-3"
      :class="{
        'grid-cols-1': totalSteps === 1,
        'grid-cols-2': totalSteps === 2,
        'grid-cols-3': totalSteps === 3,
        'grid-cols-4': totalSteps === 4
      }"
    >
      <button
        v-for="step in totalSteps"
        :key="`label-${step}`"
        type="button"
        @click="goToMainStep(step)"
        class="text-center text-xs font-bold transition sm:text-sm"
        :class="{
          'text-blue-700': mainStep === step,
          'text-slate-700': mainStep > step,
          'text-slate-400': mainStep < step
        }"
      >
        <span v-if="step === 1">Introduction</span>
        <span v-else-if="step === 2">Proposal Details</span>
        <span v-else-if="step === 3">
          {{ isProgramType ? 'Component Projects' : 'Budget Details' }}
        </span>
        <span v-else>Review & Submit</span>
      </button>
    </div>

    <!-- Step Circles with Centered Line -->
    <div class="relative py-2">
      <!-- Base line -->
      <div
        class="absolute top-1/2 h-1 -translate-y-1/2 rounded-full bg-slate-200"
        :style="{
          left: `${50 / totalSteps}%`,
          right: `${50 / totalSteps}%`
        }"
      ></div>

      <!-- Active progress line -->
      <div
        class="absolute top-1/2 h-1 -translate-y-1/2 rounded-full bg-blue-700 transition-all duration-300"
        :style="{
          left: `${50 / totalSteps}%`,
          width: totalSteps > 1
            ? `${((mainStep - 1) / (totalSteps - 1)) * (100 - (100 / totalSteps))}%`
            : '0%'
        }"
      ></div>

      <div
        class="relative grid gap-3"
        :class="{
          'grid-cols-1': totalSteps === 1,
          'grid-cols-2': totalSteps === 2,
          'grid-cols-3': totalSteps === 3,
          'grid-cols-4': totalSteps === 4
        }"
      >
        <button
          v-for="step in totalSteps"
          :key="`circle-${step}`"
          type="button"
          @click="goToMainStep(step)"
          class="relative z-10 flex justify-center"
        >
          <span
            class="flex h-11 w-11 items-center justify-center rounded-full border-2 text-sm font-black transition-all duration-300"
            :class="{
              'border-blue-700 bg-blue-700 text-white shadow-lg shadow-blue-700/20': mainStep === step,
              'border-blue-700 bg-blue-50 text-blue-700': mainStep > step,
              'border-slate-300 bg-white text-slate-400': mainStep < step
            }"
          >
            <span v-if="mainStep > step">✓</span>
            <span v-else>{{ step }}</span>
          </span>
        </button>
      </div>
    </div>
  </div>
</div>

          <!-- Step 1: Introduction -->
          <div v-if="mainStep === 1" class="mb-8 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 bg-white px-6 py-5">
              <div>
                <p class="text-xs font-black uppercase tracking-[0.18em] text-blue-700">
                  Step 1
                </p>

                <h2 class="mt-1 text-xl font-black text-slate-900">
                  Introduction
                </h2>
              </div>
              <svg :class="{ 'rotate-180': mainStep === 1 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </div>

            <div v-if="mainStep === 1" class="space-y-6 p-6 sm:p-8">
              <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">

                <!-- Memorandum Notice -->
                <p class="text-sm text-gray-600">
                  In line with <strong>Memorandum Circular No. 114, s. 2026</strong> issued by the Office of the President,
                  the Department of Science and Technology will implement a
                  <strong>Compressed Four-Day Workweek starting March 9, 2026.</strong>
                </p>

                <!-- Email Schedule Highlight -->
                <div class="mt-5 inline-block rounded-xl bg-white px-5 py-4 shadow-sm ring-1 ring-amber-200">
                  <p class="font-semibold text-gray-800">
                    📧 Email inquiries and concerns will be accommodated during office hours:
                  </p>

                  <p class="text-lg font-bold text-red-600">
                    7:00 AM – 7:00 PM | Monday to Thursday ONLY
                  </p>
                </div>

                <!-- Proposal Deadline -->
                <p class="mt-4 font-semibold text-red-600">
                  Proposals will only be accepted until 5:00 PM on the last day of submission.
                </p>

              </div>

              <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                <h2 class="mb-2 text-lg font-black text-blue-700">Dear Proponent:</h2>
                <p class="text-sm leading-7 text-slate-700">
                  Thank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form and answering the following questions which will possibly take you at least half an hour. Approved projects are the government's invetsments on you and your institution. Your answers are very important to us as they may indicate your potential contributions to these public investments in research and development. We wish you all the best.
                </p><br></br>
                <p class="text-sm leading-7 text-slate-700">
                  Sincerely,
                </p>
                <p class="text-sm leading-7 text-slate-700">
                  DOST
                </p>
                <!-- <p class="text-medium text-red-700 font-semibold">
                  📘 LINK TO STEP-BY-STEP PROPOSAL SUBMISSION GUIDE:
                  <a href="https://bit.ly/DPMISGuide" class="underline hover:text-blue-600" target="_blank">
                    https://bit.ly/DPMISGuide
                  </a>
                </p> -->
              </div>

              <hr class="my-4 border-t border-slate-200" />

              <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-3 text-lg font-black text-slate-900">Choose Call Proposal</h3>
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-7 text-blue-900">
                  <strong class="block text-blue-800 mb-2">Note:</strong>
                  Ensure you select the correct "Call for Proposal". Submissions under the incorrect call will be <strong>DISAPPROVED</strong>. Each call has its own submission period.
                  <a href="#" class="mt-3 inline-flex rounded-lg bg-blue-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-blue-800">
                    Click here for the schedule of call for proposals
                  </a>
                </div>

                <div class="grid grid-cols-1 gap-4 mt-4">
                  <div>
                    <label class="mb-2 block text-sm font-bold text-slate-700">Call for Proposal <span class="text-red-500">*</span></label>
                    <select
                      v-model="selectedCallProposal"
                      class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-800 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-100"
                      :disabled="isComponentConcept"
                      :class="{ 'cursor-not-allowed bg-slate-100 text-slate-500': isComponentConcept }"
                    >
                      <option value="">Select Call</option>
                      <option v-for="call in callProposals" :key="call.call_proposal_id" :value="call.call_proposal_id">
                        {{ call.title }}
                      </option>
                    </select>
                    <p v-if="isComponentConcept" class="text-xs text-gray-500 mt-1">
                      Call for Proposal is locked to the parent Program.
                    </p>

                  </div>

                  <div>
                    <label class="mb-2 block text-sm font-bold text-slate-700">Type of Proposal <span class="text-red-500">*</span></label>
                    <select v-model="selectedProposalType" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-800 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-100">
                      <optgroup label="R&D">
                        <option value="1">R&D Program (Minimum of 2 component projects required)</option>
                        <option value="2">R&D Project</option>
                      </optgroup>
                      <optgroup label="Non-R&D">
                        <option value="3">Non-R&D Program (Minimum of 2 component projects required)</option>
                        <option value="4">Non-R&D Project</option>
                      </optgroup>
                      <!-- <optgroup label="Startup R&D">
                        <option value="5">Startup R&D Program (Minimum of 2 component projects required)</option>
                        <option value="6">Startup R&D Project</option>
                      </optgroup>
                      <optgroup label="TECHNICOM">
                        <option value="7">TECHNICOM R&D Project</option>
                      </optgroup> -->
                    </select>
                  </div>
                  <!-- <div class="flex justify-end gap-4 pt-6">
                    <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                      Previous Page
                    </button>
                    <button type="button" @click="goToMainStep(4)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">  Save and Next →</button>
                  </div> -->
                </div>
              </div>

              <div class="flex justify-end gap-4 pt-6">
                <button
                  type="button"
                  @click="goToMainStep(2)"
                  class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-7 py-3 text-sm font-black text-white shadow-lg shadow-blue-700/20 transition hover:-translate-y-0.5 hover:bg-blue-800"
                >
                  Save and Next →
                </button>
              </div>
            </div>
          </div>
          
          <div v-if="mainStep === 2">
            <!-- I. PROGRAM/PROJECT SUMMARY INFORMATION -->
            <div class="mb-4 border rounded shadow">
              <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = currentStepInner === 2 ? null : 2">
                <span>I. {{ isProgramType ? 'CONCEPT PROGRAM' : 'CONCEPT PROJECT' }} PROPOSAL SUMMARY INFORMATION</span>
                <svg :class="{ 'rotate-180': currentStepInner === 2 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>
              <div v-if="currentStepInner === 2" class="p-6 space-y-4">
                <template v-if="isProgramType">
                  <!-- PROGRAM MODE -->
                  <div>
                    <label class="block text-medium font-medium text-black-700">Full Program Title <span class="text-red-500">*</span></label>
                    <input v-model="programTitle" type="text" class="w-full border rounded p-2" />
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div>
                          <label class="block text-xs text-gray-600 mb-1">Start Date</label>
                          <div class="relative">
                              <input
                                  ref="startDateRef"
                                  type="date"
                                  v-model="programStartDate"
                                  @keydown="blockTyping"
                                  @keypress="blockTyping"
                                  @beforeinput="blockTyping"
                                  @paste.prevent
                                  @drop.prevent
                                  class="w-full border rounded p-2 pr-10 cursor-pointer"
                              />

                              <button
                                  type="button"
                                  @click="openPicker(startDateRef)"
                                  class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                              >
                              </button>
                          </div>
                      </div>

                      <div>
                          <label class="block text-xs text-gray-600 mb-1">End Date</label>
                          <div class="relative">
                              <input
                                  ref="endDateRef"
                                  type="date"
                                  v-model="programEndDate"
                                  :min="programStartDate"
                                  @input="validateProgramEndDate"
                                  @keydown="blockTyping"
                                  @keypress="blockTyping"
                                  @beforeinput="blockTyping"
                                  @paste.prevent
                                  @drop.prevent
                                  class="w-full border rounded p-2 pr-10 cursor-pointer"
                              />

                              <button
                                  type="button"
                                  @click="openPicker(endDateRef)"
                                  class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                              >
                              </button>
                          </div>
                      </div>
                  </div>
                  <div>
                    <label class="block text-medium font-medium text-black-700">Principal Research Question to be Addressed by the Program (100 words only)<span class="text-red-500">*</span></label>
                    <Editor
                      v-model="programResearchQuestion"
                      :tinymce-script-src="'/tinymce/tinymce.min.js'"
                      :init="{
                        height: 300,
                        menubar: false,
                        plugins: 'lists link image table code wordcount', 
                        paste_as_text: true, 
                        contextmenu: false, 
                        toolbar: 'undo redo | bold italic underline | bullist numlist | link | removeformat',
                        branding: false,
                        setup(editor) {
                          editor.on('Paste', (e) => {
                            const pastedText = (e.clipboardData || e.originalEvent.clipboardData).getData('text/plain');
                            const words = pastedText.trim().split(/\s+/).filter(word => word.length > 0);
                            const existingText = editor.getContent({ format: 'text' });
                            const existingWords = existingText.trim().split(/\s+/).filter(w => w.length > 0);
                            const remaining = 100 - existingWords.length;
                            if (remaining <= 0) { e.preventDefault(); return; }
                            const allowedWords = words.slice(0, remaining).join(' ');
                            e.preventDefault();
                            editor.insertContent(`<p>${allowedWords}</p>`);
                          });
                          editor.on('input', () => {
                            const text = editor.getContent({ format: 'text' });
                            const words = text.trim().split(/\s+/).filter(word => word.length > 0);
                            if (words.length > 100) {
                              const trimmed = words.slice(0, 100).join(' ');
                              editor.setContent(`<p>${trimmed.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>`);
                            }
                          });
                        }
                      }"
                    />
                    <p class="text-medium mt-1" :class="isOverLimitProgram ? 'text-red-600' : 'text-gray-600'">
                      {{ wordCountProgram }} / 100 words
                    </p>
                    <p v-if="isOverLimitProgram" class="text-medium text-red-600">
                      ⚠️ You’ve reached the 100-word limit.
                    </p>
                  </div>
                </template>

                <template v-else>
                  <!-- PROJECT MODE -->
                  <div>
                    <label class="block text-medium font-medium text-black-700">Project Title<span class="text-red-500">*</span></label>
                    <input v-model="projectTitle" type="text" class="w-full border rounded p-2" />
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div>
                          <label class="block text-xs text-gray-600 mb-1">Start Date</label>
                          <div class="relative">
                              <input
                                  ref="projectStartDateRef"
                                  type="date"
                                  v-model="projectStartDate"
                                  @keydown="blockTyping"
                                  @keypress="blockTyping"
                                  @beforeinput="blockTyping"
                                  @paste.prevent
                                  @drop.prevent
                                  class="w-full border rounded p-2 pr-10 cursor-pointer"
                              />

                              <button
                                  type="button"
                                  @click="openPicker(projectStartDateRef)"
                                  class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                              >
                                  <!-- <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                      <path
                                          stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M8 7V3m8 4V3m-9 8h10m-13 9h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v11a2 2 0 002 2z"
                                      />
                                  </svg> -->
                              </button>
                          </div>
                      </div>

                      <div>
                          <label class="block text-xs text-gray-600 mb-1">End Date</label>
                          <div class="relative">
                              <input
                                  ref="projectEndDateRef"
                                  type="date"
                                  v-model="projectEndDate"
                                  :min="projectStartDate"
                                  @input="validateEndDate"
                                  @keydown="blockTyping"
                                  @keypress="blockTyping"
                                  @beforeinput="blockTyping"
                                  @paste.prevent
                                  @drop.prevent
                                  class="w-full border rounded p-2 pr-10 cursor-pointer"
                              />

                              <button
                                  type="button"
                                  @click="openPicker(projectEndDateRef)"
                                  class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                              >
                                  <!-- <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                      <path
                                          stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M8 7V3m8 4V3m-9 8h10m-13 9h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v11a2 2 0 002 2z"
                                      />
                                  </svg> -->
                              </button>
                          </div>
                      </div>
                  </div>

                  <div>
                    <label class="block text-medium font-medium text-black-700">
                      Principal Research Question to be Addressed (maximum of 100 words)<span class="text-red-500">*</span>
                    </label>
                    <Editor
                      v-model="descriptiveSummary"
                      :tinymce-script-src="'/tinymce/tinymce.min.js'"
                      :init="{
                        height: 300,
                        menubar: false,
                        plugins: 'lists link table code wordcount paste autoresize',
                        paste_as_text: true,
                        contextmenu: false,
                        toolbar: 'undo redo | bold italic underline | bullist numlist | link | removeformat',
                        //contextmenu: false,
                        
                        branding: false,
                        setup(editor) {
                          editor.on('Paste', (e) => {
                            const pastedText = (e.clipboardData || e.originalEvent.clipboardData).getData('text/plain');
                            const words = pastedText.trim().split(/\s+/).filter(word => word.length > 0);
                            const existingText = editor.getContent({ format: 'text' });
                            const existingWords = existingText.trim().split(/\s+/).filter(w => w.length > 0);
                            const remaining = 100 - existingWords.length;
                            if (remaining <= 0) { e.preventDefault(); return; }
                            const allowedWords = words.slice(0, remaining).join(' ');
                            e.preventDefault();
                            editor.insertContent(`<p>${allowedWords}</p>`);
                          });
                          editor.on('input', () => {
                            const text = editor.getContent({ format: 'text' });
                            const words = text.trim().split(/\s+/).filter(word => word.length > 0);
                            if (words.length > 100) {
                              const trimmed = words.slice(0, 100).join(' ');
                              editor.setContent(`<p>${trimmed.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>`);
                            }
                          });
                        }
                      }"
                    />
                    <p class="text-medium mt-1" :class="isOverLimit ? 'text-red-600' : 'text-gray-600'">
                      {{ wordCount }} / 100 words
                    </p>
                    <p v-if="isOverLimit" class="text-medium text-red-600">
                      ⚠️ You’ve reached the 100-word limit.
                    </p>
                  </div>
                </template>
              </div>
            </div>

            <!-- II. PROJECT LEADER PROFILE -->
            <div class="mb-4 border rounded shadow">
                <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = currentStepInner === 3 ? null : 3">
                   <span>II. {{ isProgramType ? 'PROGRAM LEADER PROFILE' : 'PROJECT LEADER PROFILE' }}</span>
                  <svg :class="{ 'rotate-180': currentStepInner === 3 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>
                <div v-if="currentStepInner === 3 && leader" class="p-6 space-y-6">
                  <!-- Name -->
                  <div>
                    <label class="block text-medium font-medium text-black-700 mb-2">Name <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                      <input v-model="leader.firstName" class="border rounded p-2 bg-gray-100 cursor-not-allowed" placeholder="First Name" readonly  />
                      <input v-model="leader.middleName" class="border rounded p-2 bg-gray-100 cursor-not-allowed" placeholder="Middle Name" readonly/>
                      <input v-model="leader.lastName" class="border rounded p-2  bg-gray-100 cursor-not-allowed" placeholder="Last Name" readonly />
                      <input v-model="leader.suffix" class="border rounded p-2  bg-gray-100 cursor-not-allowed" placeholder="Suffix (e.g. Jr., III)" readonly />
                    </div>
                  </div>

                  <!-- Position, Organization, Department/Division -->
                  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                      <label class="block text-medium font-medium text-black-700 mb-1">Position <span class="text-red-500">*</span></label>
                      <input v-model="leader.position" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="Position" readonly/>
                    </div>
                    <div>
                      <label class="block text-medium font-medium text-black-700 mb-1">Organization <span class="text-red-500">*</span></label>
                      <input v-model="leader.organization" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="Organization" readonly/>
                    </div>
                    <div>
                      <label class="block text-medium font-medium text-black-700 mb-1">Department / Division </label>
                      <input v-model="leader.department" class="border rounded p-2 w-full" placeholder="Department / Division"/>
                    </div>
                  </div>

                  <!-- Contact Details -->
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <label class="block text-medium font-medium text-black-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                      <input type="number" v-model="leader.phone" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="e.g. 0917XXXXXXX" readonly />
                    </div>
                    <div>
                      <label class="block text-medium font-medium text-black-700 mb-1">Email <span class="text-red-500">*</span></label>
                      <input type="email" v-model="leader.email" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="e.g. name@email.com" readonly/>
                    </div>
                  </div>

                            <!-- Ongoing Projects -->
                  <div class="mt-6">
                  
                    <table class="min-w-full border border-gray-300 text-medium">
                      <thead class="bg-blue-100 text-left">
                        <tr>
                          <th class="border border-gray-300 px-3 py-2">Title of the Project</th>
                          <th class="border border-gray-300 px-3 py-2">Funding Agency</th>
                          <th class="border border-gray-300 px-3 py-2">Involvement in the Project</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-for="(project, index) in ongoingProjects" :key="index" class="bg-white">
                          <td class="border border-gray-300 px-3 py-2">{{ project.title }}</td>
                          <td class="border border-gray-300 px-3 py-2">{{ project.agency }}</td>
                          <td class="border border-gray-300 px-3 py-2">{{ project.involvement }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
            </div>

             <!-- III. PROJECT PROFILE-->
            <template v-if="!isProgramType">
              <div class="mb-4 border rounded shadow">
                <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center"
                        @click="currentStepInner = currentStepInner === 4 ? null : 4">
                  <span>III. PROJECT PROFILE</span>
                  <svg :class="{ 'rotate-180': currentStepInner === 4 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>

                <div v-if="showStep2Warning && currentStepInner !== 2" class="bg-red-100 text-red-700 p-3 text-medium">
                  ⚠️ Please select a proposal type in Step 1 before proceeding.
                </div>
                <div v-if="currentStepInner === 4" class="p-6 space-y-4">
                  <!-- Cooperating Agencies -->
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                      <div>
                        <label class="block font-medium mb-1">Cooperating Agency/ies <span class="text-red-500">*</span></label>
                        <Multiselect id="institution_id" name="institution_id" class="w-full" :options="agencies" :searchable="true" :close-on-select="true" :clear-on-select="false":preserve-search="true" placeholder="Select Primary Institution" label="title" track-by="agency_id" :model-value="selectedAgency" @update:modelValue="onAgencySelected"/>
                      </div>

                      <div>
                        <label class="block font-medium mb-1">Role/Responsibility<span class="text-red-500">*</span></label>
                        <textarea rows="2" class="w-full border rounded p-2" placeholder="Include role/responsibility"v-model="form.agency_role_description"></textarea>
                      </div>
                  </div>
                                        <!-- Site of Implementation -->
                  <div class="flex justify-between items-center mb-1">
                    <label class=" font-medium">
                        Site(s) of Implementation <span class="text-red-500">*</span>
                    </label>
                    <AddnewButton label="New Site(s) of Implementation" @click="addSite">
                        Another Site of Implementation
                    </AddnewButton>
                  </div>
                  <div
                    v-for="(site, index) in sitesOfImplementation"
                    :key="index"
                    class="mb-4 border p-4 rounded-md"
                  >
                    <!-- row header with site label + remove button -->
                    <div class="flex items-center justify-between mb-3">
                      <span class="font-semibold text-gray-700">
                        Site {{ index + 1 }}
                      </span>

                      <button
                        v-if="sitesOfImplementation.length > 1"
                        type="button"
                        class="text-xs font-semibold text-red-600 hover:underline"
                        @click="removeSite(index)"
                      >
                        Remove Site
                      </button>
                    </div>

                    <template v-if="site">
                      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
                        <!-- Country -->
                        <div>
                          <label class="text-medium font-medium text-gray-700">
                            Country <span class="text-red-500">*</span>
                          </label>
                          <select
                            v-model.number="site.country"
                            @change="onCountryChange(site)"
                            class="w-full border rounded p-2"
                          >
                            <option value="">Select Country</option>
                            <option
                              v-for="country in countries"
                              :key="country.country_id"
                              :value="country.country_id"
                            >
                              {{ country.title }}
                            </option>
                          </select>
                        </div>

                        <!-- Region -->
                        <div>
                          <label>Region <span class="text-red-500">*</span></label>
                          <select
                            v-model="site.region"
                            @change="onRegionChange(site)"
                            class="w-full border rounded p-2"
                            :disabled="site.country !== 177"
                            :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                          >
                            <option value="">Select Region</option>
                            <option v-for="region in regions" :key="region.region_id" :value="region.region_id">
                              {{ region.title }}
                            </option>
                          </select>
                        </div>

                        <!-- Province -->
                        <div>
                          <label>Province <span class="text-red-500">*</span></label>
                          <select
                            v-model="site.province"
                            @change="onProvinceChange(site)"
                            class="w-full border rounded p-2"
                            :disabled="site.country !== 177"
                            :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                          >
                            <option value="">Select Province</option>
                            <option
                              v-for="province in site.provinces"
                              :key="province.province_id"
                              :value="province.province_id"
                            >
                              {{ province.title }}
                            </option>
                          </select>
                        </div>

                        <!-- Municipality -->
                        <div>
                          <label>Municipality <span class="text-red-500">*</span></label>
                          <select
                            v-model="site.municipality"
                            @change="onMunicipalityChange(site)"
                            class="w-full border rounded p-2"
                            :disabled="site.country !== 177"
                            :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                          >
                            <option value="">Select Municipality</option>
                            <option
                              v-for="muni in site.municipalities"
                              :key="muni.municipality_id"
                              :value="muni.municipality_id"
                            >
                              {{ muni.title }}
                            </option>
                          </select>
                        </div>

                        <!-- Barangay -->
                        <div>
                          <label>Barangay <span class="text-red-500">*</span></label>
                          <select
                            v-model="site.barangay"
                            class="w-full border rounded p-2"
                            :disabled="site.country !== 177"
                            :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                          >
                            <option value="">Select Barangay</option>
                            <option v-for="b in site.barangays" :key="b.barangay_id" :value="b.barangay_id">
                              {{ b.title }}
                            </option>
                          </select>
                        </div>
                      </div>
                    </template>
                  </div>


                  <!-- STEP 3: Type of Project -->
                  <div class="mb-6">
                    <label class="block font-medium mb-1 text-gray-800">
                      <span class="underline font-semibold">Type of Project</span>
                      <span class="text-red-500">*</span>
                    </label>
                    <table class="w-full border text-sm">
                      <tbody>
                        <tr v-for="(type, index) in projectTypes" :key="index">
                          <td class="border px-2 py-1">
                            <label class="flex items-center gap-2">
                              <input
                                type="radio"
                                 :value="type.id"
                                v-model="selectedProjectType"
                                :disabled="(
                                  [1, 2].includes(Number(selectedProposalType)) && type.label !== 'Research and Development'
                                ) || (
                                  [3, 4].includes(Number(selectedProposalType)) && type.label === 'Research and Development'
                                )"
                              />
                              <span
                                :class="[
                                  'font-xl',
                                  ([1, 2].includes(Number(selectedProposalType)) && type.label !== 'Research and Development') ||
                                  ([3, 4].includes(Number(selectedProposalType)) && type.label === 'Research and Development')
                                    ? 'opacity-40 cursor-not-allowed'
                                    : ''
                                ]"
                              >
                                {{ type.label }}
                              </span>
                            </label>
                          </td>
                          <td class="border px-2 py-1 text-blue-600 text-sm text-right pr-4">
                            <span v-if="type.note">{{ type.note }}</span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>



                  <!-- Step 4 R&D Program -->
                  <div>
                    <label class="block font-medium mb-1">
                      R&D Program<span class="text-red-500">*</span>
                    </label>
                    <table class="w-full border text-medium">
                      <thead>
                        <tr class="bg-gray-100">
                          <th class="border px-2 py-1 text-left">Program</th>
                          <th class="border px-2 py-1 text-center">Basic</th>
                          <th class="border px-2 py-1 text-center">Applied</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                          <td class="border px-2 py-1">a) Agriculture, Aquatic and Natural Resources</td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Basic' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Applied' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                        </tr>

                        <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                          <td class="border px-2 py-1">b) Health</td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Health', type: 'Basic' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Health', type: 'Applied' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                        </tr>

                        <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                          <td class="border px-2 py-1">c) Industry, Energy and Emerging Technology</td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Basic' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Applied' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                        </tr>

                        <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                          <td class="border px-2 py-1">d) Disaster Risk Reduction and Climate Change Adaptation</td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Basic' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                          <td class="border px-2 py-1 text-center">
                            <input type="radio"
                              :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Applied' }"
                              v-model="selectedProgram"
                              :disabled="isProgramSelectionDisabled"
                            />
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>


                  <!-- Step 5 Pillars and Thematic  -->
                  <div class="flex flex-col md:flex-row gap-8 mb-4">
                      <!-- DOST Pillar Pursued -->
                    <div class="flex-1">
                      <label class="block font-medium text-black-700 mb-2">
                        DOST Pillar Pursued <span class="text-red-500">*</span>
                      </label>
                      <div class="space-y-2 pl-2">
                        <label class="flex items-center gap-2">
                          <input type="radio" value="1" v-model="selectedPillar" /> Human Wellbeing
                        </label>
                        <label class="flex items-center gap-2">
                          <input type="radio" value="2" v-model="selectedPillar" /> Wealth Creation
                        </label>
                        <label class="flex items-center gap-2">
                          <input type="radio" value="3" v-model="selectedPillar" /> Wealth Protection
                        </label>
                        <label class="flex items-center gap-2">
                          <input type="radio" value="4" v-model="selectedPillar" /> Sustainability
                        </label>
                        <label class="flex items-center gap-2">
                          <input type="radio" value="5" v-model="selectedPillar" /> Governance
                        </label>
                      </div>
                    </div>

                      <!-- Thematic Areas Covered -->
                    <div class="flex-1" v-if="selectedPillar">
                      <label class="block font-medium text-black-700 mb-2"> DOST Thematic Areas Covered <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-1 gap-y-2 pl-2">
                          <template v-if="selectedPillar === '1'">
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="1" />
                              Learning, Education, and Culture
                            </label>
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="2" />
                              Health and Wellbeing
                            </label>
                          </template>

                          <template v-else-if="selectedPillar === '2'">
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="3" />
                              Food and Agriculture
                            </label>
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="4" />
                              Industrial Solutions and Competitiveness
                            </label>
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="5" />
                              Transport and Mobility
                            </label>
                          </template>

                          <template v-else-if="selectedPillar === '3'">
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="6" />
                              Environment and Natural Resources
                            </label>
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="7" />
                              Climate, Disaster Resilience, and Human Security
                            </label>
                          </template>

                          <template v-else-if="selectedPillar === '4'">
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="8" />
                              Energy and Utilities System
                            </label>
                          </template>
                          <template v-else-if="selectedPillar === '5'">
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="9" />
                                Governance
                            </label>
                          </template>
                        </div>
                      </div>
                  </div>
                </div>
            </div>
            </template>

            <!-- IV. PROGRAM SUMMARY -->
            <div class="mb-4 border rounded shadow">
                <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = currentStepInner === 4 ? null : 4">
                  <span>{{ isProgramType ? 'III. PROGRAM SUMMARY' : 'IV. PROJECT SUMMARY' }}</span>
                  <svg :class="{ 'rotate-180': currentStepInner === 4 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>
                <div v-if="currentStepInner === 4" class="p-6 space-y-4">
                  <p class="text-medium text-gray-600 italic mb-2">
                   (Please briefly describe your proposed project ensuring the clarity of the scientific rationale; the deficit, needs, gaps or problems to be addressed; significance and the solutions/benefits that it will offer; and relevance to the Philippine context. Include basis of problem identification (i.e., roadmap, value chain, industry request, etc.). Explicitly identify the objectives of the project and its target accomplishments and outputs. (Maximum of 1,500 words).
                  </p>
                  <Editor
                    v-model="proposalSummary"
                    :tinymce-script-src="'/tinymce/tinymce.min.js'"
                    :init="{
                      height: 400,
                      menubar: false,
                      branding: false,
                      plugins: 'lists link image table code wordcount',
                        paste_as_text: true,
                        contextmenu: false,
                        toolbar: 'undo redo | bold italic underline | bullist numlist | link | removeformat',
                      setup(editor) {
                        editor.on('Paste', (e) => {
                          const pastedText = (e.clipboardData || e.originalEvent.clipboardData).getData('text/plain');
                          const words = pastedText.trim().split(/\s+/).filter(word => word.length > 0);
                          const existingWords = editor.getContent({ format: 'text' }).trim().split(/\s+/).filter(w => w.length > 0);
                          const remaining = 1500 - existingWords.length;
                          if (remaining <= 0) e.preventDefault();
                          else {
                            const allowedWords = words.slice(0, remaining).join(' ');
                            e.preventDefault();
                            editor.insertContent(`<p>${allowedWords}</p>`);
                          }
                        });
                        editor.on('input', () => {
                          const words = editor.getContent({ format: 'text' }).trim().split(/\s+/).filter(w => w.length > 0);
                          if (words.length > 1500) {
                            editor.setContent(`<p>${words.slice(0, 1500).join(' ')}</p>`);
                          }
                        });
                      }
                    }"
                  />
                  <p class="text-medium mt-1" :class="isOverLimitSummary ? 'text-red-600' : 'text-gray-600'">
                    {{ wordCountSummary }} / 1500 words
                  </p>
                  <p v-if="isOverLimitSummary" class="text-medium text-red-600">
                    ⚠️ You’ve reached the 1500-word limit.
                  </p>
                </div>
            </div>

            <!-- Navigation Buttons -->
            <div class="flex justify-end gap-4 pt-6">
              <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">Previous Page</button>
              <button type="button" @click="goToMainStep(3)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"> Save and Next →</button>
            </div>
          </div>


                    <!-- Step 3: Program – Show ComponentProjects.vue -->
          <div v-if="mainStep === 3 && isProgramType">
            <ComponentProjects
              :user-info="userInfo"
              :all-users="allUsers"
              :call-proposal-id="callProposalId"
              :selected-proposal-type="Number(selectedProposalType)"
              :component-projects="componentProjects"
              :concept="concept"
              :reference-id="concept?.concept_id"
              :program-id="concept?.concept_id"
              @goToNextStep="goToMainStep(4)"
            />
          </div>


          <!-- Step 3: LIB -->
          <div v-if="mainStep === 3 && !isProgramType">
            <div class="border rounded shadow mb-4">
              <div class="bg-blue-100 px-6 py-4 font-semibold text-gray-800 text-lg">
                Step 3: Estimated Budgetary
              </div>

              <div class="bg-blue-50 px-6 py-4 text-sm text-gray-700 border-b">
                The "Save and Next" button will only be enabled once you have inputted the Yearly LIBs aligned with your project duration.
                <div class="text-red-600 mt-2 font-semibold">
                  Reminder: Your project duration is
                  <span class="underline">{{ new Date(projectStartDate).toLocaleDateString() }}</span> to
                  <span class="underline">{{ new Date(projectEndDate).toLocaleDateString() }}</span> — you're only ALLOWED to put
                  "<strong>{{ libEntries.length }}</strong> Estimated Budgetary".
                </div>
              </div>

              <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                  <thead class="bg-blue-100 text-gray-800 font-semibold">
                    <tr>
                      <th class="p-3">YEAR</th>
                      <th class="p-3 text-right">TOTAL</th>
                      <th class="p-3 text-center">ACTION</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(lib, index) in libEntries" :key="index" class="border-t">
                      <td class="p-3">{{ lib.yearLabel }}</td>
                      <td class="p-3 text-right">₱{{ parseFloat(lib.estimatedBudget || 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                      <td class="p-3 text-center space-x-2">
                        <button @click="handleEdit(index)" class="text-blue-600 hover:underline">✏️ Edit</button>

                        
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="text-right mt-4 pr-6 font-bold text-lg">
                <div>Total Estimated Budgetary Requirement: ₱{{ totalBudget.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>

              </div>
            </div>
            <div class="flex justify-end gap-4 pt-6">
              <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                Previous Page
              </button>
              <button type="button" @click="goToMainStep(4)"  :disabled="!isSaveAndNextEnabled" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"  :class="isSaveAndNextEnabled ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-400 cursor-not-allowed'">  Save and Next →</button>
            </div>
          </div>


          <!-- Step 5 View -->
          <div v-if="mainStep === 4" class="space-y-8">

            <!-- Step Header -->
            <div class="w-full px-6 py-4 bg-blue-100 text-blue-800 font-bold text-lg rounded shadow-sm border border-blue-300">
              Step 4: Final Review and Confirmation
            </div>

            <!-- Section Card Component -->
            <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
              <h2 class="text-xl font-semibold text-blue-800 border-b pb-2">Step 1: Introduction</h2>
              <div class="text-black-700 text-sm">
                <div><span class="text-lg font-bold">Call for Proposal:</span> <span class="text-lg">{{ selectedCallProposalTitle }}</span></div>
                <div><span class="text-lg font-bold">Proposal Type:</span> <span class="text-lg">{{ selectedProposalTypeLabel }}</span></div>
                <div><span class="text-lg font-bold">Proposal Classification:</span> <span class="text-lg">New Proposal</span></div>
              </div>
            </section>

            <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
              <h2 class="text-xl font-semibold text-blue-800 border-b pb-2">Step 2: Concept Project Proposal Summary</h2>

              <div class="gap-10 text-black-700 text-sm">
                <div><span class="text-lg font-bold">Public Title:</span> <span class="text-lg">{{ isProgramType ? programTitle : projectTitle }}</span></div>
                <div><span class="text-lg font-bold">Start Date:</span> <span class="text-lg">{{ formatDate(isProgramType ? programStartDate : projectStartDate)}}</span></div>
                <div><span class="text-lg font-bold">End Date:</span> <span class="text-lg">{{ formatDate(isProgramType ? programEndDate : projectEndDate) }}</span></div>
              </div>

              <div>
                <span class="text-lg font-bold">
                  {{ isProgramType
                      ? 'Principal Question to be Addressed by the Program (maximum of 100 words):'
                      : 'Principal Question to be Addressed (maximum of 100 words):'
                  }}
                </span>
                <div class="p-4 bg-gray-50 border rounded-md text-lg leading-relaxed text-black-700"
                    v-html="isProgramType ? programResearchQuestion : descriptiveSummary" />
              </div>

              <!-- Project/Program Leader -->
              <div class="text-black-700 text-sm mt-4">
                <div><span class="text-lg font-bold">Name:</span> <span class="text-lg">{{ leader.firstName }} {{ leader.middleName }} {{ leader.lastName }} {{ leader.suffix }}</span></div>
                <div><span class="text-lg font-bold">Position:</span> <span class="text-lg">{{ leader.position }}</span></div>
                <div><span class="text-lg font-bold">Department:</span> <span class="text-lg">{{ leader.department }}</span></div>
                <div><span class="text-lg font-bold">Organization:</span> <span class="text-lg">{{ leader.organization }}</span></div>
                <div><span class="text-lg font-bold">Phone:</span> <span class="text-lg">{{ leader.phone }}</span></div>
                <div><span class="text-lg font-bold">Email:</span> <span class="text-lg">{{ leader.email }}</span></div>
              </div>

              <!-- Additional Info -->
              <div class="text-black-700 text-sm mt-4">
                <!-- Hide these for PROGRAM -->
                <template v-if="!isProgramType">
                  <div><span class="text-lg font-bold">Cooperating Agency:</span> <span class="text-lg">{{ cooperatingAgencyName }}</span></div>
                  <div><span class="text-lg font-bold">Role / Responsibility:</span> <span class="text-lg">{{ form.agency_role_description }}</span></div>

                  <div class="mt-2 text-lg" >
                    <strong>Site(s) of Implementation:</strong>
                    <table class="table-auto border w-full mt-1">
                      <thead class="bg-blue-100">
                        <tr>
                          <th class="border px-2 py-1">Site #</th>
                          <th class="border px-2 py-1">Barangay</th>
                          <th class="border px-2 py-1">Municipality</th>
                          <th class="border px-2 py-1">Province</th>
                          <th class="border px-2 py-1">Region</th>
                          <th class="border px-2 py-1">Country</th>
                        </tr>
                      </thead>

                      <tbody v-if="sitesOfImplementation.length">
                        <tr v-for="(site, index) in sitesOfImplementation" :key="index">
                          <td class="border px-2 py-1 text-center font-semibold">
                            Site {{ index + 1 }}
                          </td>

                          <!-- If Philippine site -->
                          <template v-if="site.country == 177">
                            <td class="border px-2 py-1">
                              {{ toTitleCase(getBarangayName(site.barangay)) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(getMunicipalityName(site.municipality)) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(getProvinceName(site.province)) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(getRegionName(site.region)) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(getCountryName(site.country)) }}
                            </td>
                          </template>

                          <!-- If foreign site -->
                          <template v-else>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(site.foreign_barangay) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(site.foreign_municipality) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(site.foreign_province) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(site.foreign_region) }}
                            </td>
                            <td class="border px-2 py-1">
                              {{ toTitleCase(getCountryName(site.country)) }}
                            </td>
                          </template>
                        </tr>
                      </tbody>

                      <tbody v-else>
                        <tr>
                          <td class="border px-2 py-2 text-center text-gray-500 italic" colspan="6">
                            No sites provided.
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  
                  <div v-if="!isProgramType">
                    <span class="text-lg font-bold">Type of Project: </span>
                    <span class="text-lg"> {{ selectedProjectTypeLabel }}</span>
                  </div>
                  <!-- R&D Program shown only for Project per your request -->
                  <div><span class="text-lg font-bold">R&amp;D Program:</span> <span class="text-lg">{{ selectedProgramLabel }}</span></div>

                  <div><span class="text-lg font-bold">DOST Pillars:</span> <span class="text-lg">{{ selectedPillarLabel }}</span></div>
                  <div><span class="text-lg font-bold">DOST Thematic Areas Covered:</span> <span class="text-lg">{{ selectedThemeLabel }}</span></div>
                </template>

                <br />
                <div>
                  <span class="text-lg font-bold">{{ isProgramType ? 'Program Summary:' : 'Project Summary:' }}</span>
                </div>
                <div class="p-4 bg-gray-50 border rounded-md text-lg leading-relaxed text-black-700" v-html="proposalSummary" />
              </div>
            </section>

            <!-- ===== Step 3 (conditional heading & content) ===== -->
            <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
              <h2 class="text-xl font-semibold text-blue-800 border-b pb-2 mb-4">
                {{ isProgramType ? 'Step 3: Program Component Projects Summary' : 'Step 3: Estimated Budgetary' }}
              </h2>

            <!-- PROGRAM: Component projects table -->
            <template v-if="isProgramType">
              <div v-if="isComponentProjectsLoading" class="text-gray-500 italic">Loading...</div>
              <div v-if="componentProjects?.length" class="overflow-x-auto">
                <table class="w-full text-sm border mt-2">
                  <thead class="bg-blue-100 text-left">
                    <tr>
                      <th class="px-4 py-2 border">Project Title</th>
                      <th class="px-4 py-2 border">Start Date</th>
                      <th class="px-4 py-2 border">End Date</th>
                      <th class="px-4 py-2 border">Project Leader</th>
                      <th class="px-4 py-2 border">Budget (₱)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(proj, i) in componentProjects" :key="i">
                      <td class="px-4 py-2 border">{{ proj.title }}</td>

                      <!-- Clean date: show YYYY-MM-DD -->
                      <td class="px-4 py-2 border">{{ proj.startDate ? proj.startDate.slice(0, 10) : '—' }}</td>
                      <td class="px-4 py-2 border">{{ proj.endDate ? proj.endDate.slice(0, 10) : '—' }}</td>

                      <td class="px-4 py-2 border">{{ proj.full_name }}</td>

                      <!-- Budget: sum of estimatedBudgetary -->
                      <td class="px-4 py-2 border">
                        ₱{{
                          proj.estimatedBudgetary && proj.estimatedBudgetary.length
                            ? proj.estimatedBudgetary.reduce((sum, item) => sum + parseFloat(item.eb_amount || 0), 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })
                            : '0.00'
                        }}
                      </td>
                    </tr>

                    <!-- Program Grand Total -->
                    <tr class="font-semibold bg-gray-100">
                      <td class="px-4 py-2 border text-right" colspan="4">Program Grand Total</td>
                      <td class="px-4 py-2 border">
                        ₱{{
                          componentProjects.reduce((sum, proj) => {
                            const projTotal = proj.estimatedBudgetary?.reduce((s, item) => s + parseFloat(item.eb_amount || 0), 0) || 0;
                            return sum + projTotal;
                          }, 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })
                        }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="text-gray-600">No component projects added.</div>
            </template>



              <!-- PROJECT: Estimated Budgetary table (your original) -->
              <template v-else>
                <div v-if="estimatedBudgetsLocal.length" class="overflow-x-auto">
                  <table class="min-w-full border text-sm">
                    <thead class="bg-blue-100">
                      <tr>
                        <th class="border px-4 py-2 text-left">Year</th>
                        <th class="border px-4 py-2 text-left">Amount (₱)</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(entry, index) in estimatedBudgetsLocal" :key="index">
                        <td class="border px-4 py-2">{{ entry.yearLabel }}</td>
                        <td class="border px-4 py-2">
                          ₱{{ parseFloat(entry.estimatedBudget).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}
                        </td>
                      </tr>
                      <tr class="font-semibold bg-gray-100">
                        <td class="border px-4 py-2 text-right">Total Amount</td>
                        <td class="border px-4 py-2">
                          ₱{{ totalEstimatedBudget.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <div v-else class="text-gray-600">No estimated budgetary data available.</div>
              </template>

            </section>

            <!-- ===== Step 4: Supplementary Files (Review) =====
            <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
              <h2 class="text-xl font-semibold text-blue-800 border-b pb-2 mb-4">
                Step 4: Supplementary Files
              </h2>

              <div v-if="existingFiles.length === 0" class="text-sm text-gray-500">
                No supplementary files uploaded.
              </div>

              <div v-else class="overflow-x-auto">
                <table class="min-w-full border text-sm">
                  <thead class="bg-blue-100">
                    <tr>
                      <th class="border px-4 py-2 text-left">Type</th>
                      <th class="border px-4 py-2 text-left">File Name</th>
                      <th class="border px-4 py-2 text-left">Date</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="file in existingFiles" :key="file.concept_file_id">
                      <td class="border px-4 py-2">{{ file.type }}</td>
                      <td class="border px-4 py-2 break-all">{{ file.title_orig || file.title }}</td>
                      <td class="border px-4 py-2">{{ String(file.date_uploaded).slice(0,10) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </section> -->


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

            <!-- Call Closed Banner -->
            <div v-if="isCallClosed" class="bg-red-100 text-red-800 p-3 rounded mb-4">
              ⚠️ This Call for Proposal has already ended. Submissions are no longer accepted.
            </div>
            <!-- Final Buttons -->
            <div class="flex justify-end gap-4 pt-4">
              <button
                type="button"
                @click="handlePrevious"
                class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-100 transition"
              >
                Previous
              </button>

              <button
                type="button"
                @click="submitProposal"
                :disabled="isSubmitting || hasSubmittedFinal || isCallClosed"
                class="px-6 py-2 rounded transition"
                :class="[
                  isSubmitting || hasSubmittedFinal || isCallClosed
                    ? 'bg-gray-400 cursor-not-allowed'
                    : 'bg-green-600 hover:bg-green-700 text-white'
                ]"
              >
                <span v-if="isSubmitting">Submitting...</span>
                <span v-else-if="hasSubmittedFinal">Already Submitted</span>
                <span v-else-if="isCallClosed">Call Closed</span>
                <span v-else>Submit Final Proposal</span>
              </button>
            </div>
          </div>



          <!-- Step 6 (CSF Modal - hidden, triggered after proposal submission) -->

          <CSFModal :show="showCSFModal" :questions="csfQuestions" @close="showCSFModal = false"  :concept-id="conceptId"/>
    </form>
    <!-- Toast Notifications -->
    <div class="fixed bottom-[5rem] right-4 z-50 space-y-2">
      <transition-group name="toast" tag="div">
        <div v-for="(error, index) in validationErrors":key="index" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded shadow-md w-80">
            <span class="block" v-html="error"></span>
        </div>
      </transition-group>
    </div>
        <!-- Edit LIB Modal -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <h2 class="text-lg font-bold mb-4">{{ modalData.yearLabel }} – Edit Funds</h2>
        
        <div class="mb-4">
          <label class="block font-medium mb-1">Estimated Budgetary Requirement</label>
          <input type="number" v-model.number="modalData.estimatedBudget" min="0" step="any"
            class="w-full border p-2 rounded" />
        </div>
        
        <div class="flex justify-end gap-2 mt-4">
          <button @click="isModalOpen = false" class="px-4 py-2 border rounded text-gray-600">Cancel</button>
          <button @click="saveEstimatedBudget" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
        </div>
      </div>
    </div>

  </div>
  </div>

</template>
