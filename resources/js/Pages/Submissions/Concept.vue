<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue';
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
  estimatedBudgets: Array
});

const page = usePage();
const conceptId = ref(Number(page.props.concept?.concept_id) || null);

// --- Step state ---
const stepFromUrl = new URLSearchParams(window.location.search).get('step');
const mainStep = ref(stepFromUrl ? Number(stepFromUrl) : 1);
const currentStep = ref(1);
const currentStepInner = ref(1);
watch(mainStep, (step) => {
  if (step === 2) currentStepInner.value = 2; // auto-expand Step 2.2
});

// Keep URL in sync (single watcher, not inside functions)
watch(mainStep, (newStep) => {
  if (conceptId.value) {
    window.history.replaceState({}, '', `/concept/add/${conceptId.value}?step=${newStep}`);
  }
});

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
function formatDate(dt) {
  if (!dt) return "";
  return new Date(dt).toLocaleString();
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

  selectedCallProposal.value = c.call_proposal_id;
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
  }

  if (!leader.value) leader.value = {};
  leader.value.department = c.user_department || '';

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
}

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

const totalSteps = computed(() => {
  const programTypes = [1, 3, 5];
  const selected = Number(selectedProposalType.value);
  return programTypes.includes(selected) ? 5 : 5;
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



function goToStep(stepNumber) {
  const stepErrors = [];
  if (stepNumber >= 2) {
    const missing = [];
    if (!selectedCallProposal.value) missing.push("Call for Proposal");
    if (!selectedProposalType.value) missing.push("Proposal Type");
    if (missing.length) stepErrors.push("Step 1", ...missing);
  }
  if (stepNumber >= 3) {
    const missing = [];
    if (isProgramType.value) {
      if (!programTitle.value.trim()) missing.push("Full Program Title");
      if (!programStartDate.value) missing.push("Start Date");
      if (!programEndDate.value) missing.push("End Date");
      if (!programResearchQuestion.value.trim()) missing.push("Principal Research Questiinstitution_idon");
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
    }
    if (missing.length) stepErrors.push("Step 2", ...missing);
  }

  if (stepErrors.length) {
    showValidationError(stepErrors);
    return;
  }
  currentStep.value = stepNumber;
  showStep2Warning.value = false;
}

async function goToMainStep(step) {
  if (step >= 2) {
    const missing = [];
    if (!selectedCallProposal.value) missing.push("Call for Proposal");
    if (!selectedProposalType.value) missing.push("Proposal Type");
    if (missing.length) {
      showValidationError(["Step 1", ...missing]);
      return;
    }
    const saved = await saveConceptProposal(1);
    if (!saved) return;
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
    }

    if (missing.length) {
      const errorList = ["Step 2", ...missing];
      showValidationError(errorList);
      return;
    }

    const saved = await saveConceptProposal(1);
    if (!saved) return;
  }

  if (step === 5) {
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

  // Always reset inner to 1 by default
  currentStepInner.value = 1;

  // If we’re entering Step 2 via navbar, open the inner section and hydrate with FRESH data
  if (step === 2) {
    currentStepInner.value = 2;          // ← ensure the Step 2.2 panel is actually opened
    await nextTick();                     // ← render DOM for Step 2 first
    const fresh = await fetchConceptIfNeeded();  // ← get the latest concept (or reuse props.concept)
    await hydrateStep2(fresh || props.concept);  // ← populate fields (dates/department/pareas/sites)
  }
}
const isComponentProjectsLoading = ref(false);
async function fetchComponentProjects() {
  if (!conceptId.value) return;
  isComponentProjectsLoading.value = true;
  try {
    const res = await axios.get(`/api/component-projects/${conceptId.value}`);
    componentProjects.value = res.data;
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
    const res = await axios.get(`/api/concept/${conceptId.value}/budget`);
    props.estimatedBudgets = res.data;
  } catch (e) {
    console.error("Failed to load estimated budgets", e);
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
    window.history.replaceState({}, '', `/concept/add/${conceptId.value}?step=${mainStep.value}`);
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
    console.log('[DEBUG] Supplementary response:', supp);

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
    selectedThemes.value = Array.isArray(concept.pareas_id) ? concept.pareas_id[0] : concept.pareas_id ?? '';
  }

  if (concept.program_id && concept.program_type) {
    const categoryName = Object.keys(categoryMap).find(k => categoryMap[k] === concept.program_id);
    const typeName = Object.keys(typeMap).find(k => typeMap[k] === concept.program_type);
    if (categoryName && typeName) {
      selectedProgram.value = { category: categoryName, type: typeName };
    }
  }

  if (d) {
    leader.value.firstName = d.first_name || '';
    leader.value.middleName = d.middle_name || '';
    leader.value.lastName = d.last_name || '';
    leader.value.suffix = d.suffix_name || '';
    leader.value.position = d.designation || '';
    leader.value.organization = d.institution?.title || '';
    if (!leader.value.department) {
      leader.value.department = d.department || '';
    }
    leader.value.phone = d.mobile || '';
    leader.value.email = u.email || '';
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
    const cid = props.concept?.concept_id;
    if (cid) {
      const res = await axios.get(`/api/estimated-budgetary/${cid}`);
      estimatedBudgetary.value = res.data;
    }
  } catch (e) {
    //console.error('Failed to fetch estimated budgetary:', e);
  }
});

watch(mainStep, async (newStep) => {
  if (newStep === 5) {
    const cid = props.concept?.concept_id;

    if (isProgramType.value) {
      // Refetch component projects
      try {
        const { data: projects } = await axios.get(`/api/component-projects/${cid}`);
        componentProjects.value = projects;
      } catch (e) {
        console.error('Failed to fetch component projects:', e);
        componentProjects.value = [];
      }
    } else {
      // Refetch estimated budgetary
      try {
        const { data: budgets } = await axios.get(`/api/estimated-budgetary/${cid}`);
        estimatedBudgetary.value = budgets;
      } catch (e) {
        console.error('Failed to fetch estimated budgetary:', e);
        estimatedBudgetary.value = [];
      }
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

    // STEP 4: upload supplementary files (PDF only)
    if (step === 4) {
      if (!conceptId.value) {
        const ok = await saveConceptProposal(1);
        if (!ok || !conceptId.value) {
          Swal.fire('Error', 'Unable to create the concept record before upload.', 'error');
          return false;
        }
      }
      const validRows = supplementaryFiles.value.filter(e => e?.file && e?.type);
      if (validRows.length === 0) {
        // Swal.fire('Notice', 'Please select at least one PDF and its type.', 'info');
        return true; // nothing to upload is okay
      }

      const fd = new FormData();
      fd.append('step', 4);
      fd.append('concept_id', conceptId.value);
      fd.append('proposal_type', selectedProposalType.value ?? '');
      fd.append('current_status', status);

      let count = 0;
      validRows.forEach((e) => {
        if (e?.file && e?.type) {
          fd.append(`files[${count}]`, e.file);
          fd.append(`types[${count}]`, e.type);
          count++;
        }
      });

      const { data } = await axios.post('/api/concept-proposal/save', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
        onUploadProgress: (p) => {
          if (p.total) uploadProgress.value = Math.round((p.loaded * 100) / p.total);
        },
      });

      if (data?.success) {
        Swal.fire('Uploaded', `${validRows.length} file(s) uploaded successfully.`, 'success');
        if (Array.isArray(data.saved_files)) {
          existingFiles.value = [...data.saved_files, ...existingFiles.value];
        } else {
          await fetchExistingSupplementaryFiles();
        }
        clearQueuedFiles();
        return true;
      }
      showValidationError(['Failed to save Step 4 (supplementary files).']);
      return false;
    }

    // STEPS 1–3 & 5: normal JSON payload
    const payload = {
      step,
      concept_id: conceptId.value,
      submission_id: props.userInfo.submission_id || null, // harmless if unused
      user_id: props.userInfo.id,
      call_proposal_id: selectedCallProposal.value,
      proposal_type: selectedProposalType.value,
      proposal_classification: selectedProposalClassification.value,
      public_title: isProgramType.value ? programTitle.value : projectTitle.value,
      target_start_date: isProgramType.value ? programStartDate.value : projectStartDate.value,
      target_completion_date: isProgramType.value ? programEndDate.value : projectEndDate.value,
      estimated_budgetary_years: libEntries.value.map((entry, index) => ({
        lib_id: entry.lib_id || index + 1,
        eb_amount: parseFloat(entry.estimatedBudget || 0),
      })),
      descriptive_summary: isProgramType.value ? programResearchQuestion.value : descriptiveSummary.value,
      prqa_byProgram: isProgramType.value ? programResearchQuestion.value : null,
      program_id: categoryMap[selectedProgram.value?.category] || null,
      program_type: typeMap[selectedProgram.value?.type] || null,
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

    const { data } = await axios.post('/api/concept-proposal/save', payload);

    if (data?.success) {
      if (!conceptId.value && data.concept_id) {
        conceptId.value = data.concept_id;
      }
      if (conceptId.value) {
        window.history.replaceState({}, '', `/concept/add/${conceptId.value}?step=${step}`);
      }
      return true;
    }

    } catch (error) {
    if (error.response && error.response.status === 422) {
      // Laravel validation error
      showValidationError(error.response.data.errors);
    } else {
      showValidationError('Something went wrong. Please try again.');
    }

    return false;
  }
}

// Step 5 review helpers
const selectedCallProposal = ref(null);
const selectedProposalType = ref('');
const selectedProposalClassification = ref('');
const callProposalId = computed(() => selectedCallProposal.value || null);
const componentProjects = ref(page.props.componentProjects || []);

const callProposals = ref([]);
onMounted(async () => {
  try {
    const res = await axios.get('/api/call-proposals');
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
    5: 'Startup R&D Program', 6: 'Startup R&D Project',
    7: 'TECHNICOM R&D Project'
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
    4: 'Sustainability'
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
    '6': 'Climate, Disaster Resilience, and Human Security',
    '7': 'Energy and Utilities System',
    '8': 'Environment and Natural Resources',
    '9': 'STI Governance'
  };
  const key = String(selectedThemes.value);
  const label = map[key];
  return label || '—';
});

const getCountryName = (id) =>
  countries.value.find(c => c.country_id === id)?.title || `ID ${id}`;
const getRegionName = (id) =>
  regions.value.find(r => r.region_id === id)?.title || `ID ${id}`;
const getProvinceName = (id) => {
  for (const site of sitesOfImplementation.value) {
    const match = site.provinces?.find(p => p.province_id === id);
    if (match) return match.title;
  }
  return `ID ${id}`;
};
const getMunicipalityName = (id) => {
  for (const site of sitesOfImplementation.value) {
    const match = site.municipalities?.find(m => m.municipality_id === id);
    if (match) return match.title;
  }
  return `ID ${id}`;
};
const getBarangayName = (id) => {
  for (const site of sitesOfImplementation.value) {
    const match = site.barangays?.find(b => b.barangay_id === id);
    if (match) return match.title;
  }
  return `ID ${id}`;
};

function toTitleCase(str) {
  return str.toLowerCase().replace(/\b\w/g, char => char.toUpperCase());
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
  if (isNaN(startDate.getTime()) || isNaN(endDate.getTime())) return;
  const yearDiff = endDate.getFullYear() - startDate.getFullYear();
  const years = [];
  for (let i = 0; i < yearDiff; i++) {
    years.push({
      yearLabel: `Year ${i + 1}`,
      yearValue: startDate.getFullYear() + i,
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
async function submitProposal(e) {
  if (e) e.preventDefault();

  // must accept T&C
  if (!acceptedTerms.value) {
    Swal.fire('Terms required', 'Please read and accept the Terms and Conditions before submitting.', 'warning');
    return;
  }

  // your existing validation
  if (!proposalSummary.value.trim()) {
    showValidationError(['Step 5', 'Project Summary is required']);
    return;
  }

  try {
    isSubmitting.value = true;
    const saved = await saveConceptProposal(5);
    if (saved) {
      Swal.fire({
        icon: 'success',
        title: 'Proposal submitted successfully!',
        text: 'Please make sure to accomplish the Client Satisfaction Form (CSF) as part of the process. Your feedback is important!',
        confirmButtonColor: '#3085d6',
        confirmButtonText: 'OK',
      }).then(() => {
        showCSFModal.value = true;
      });
    }
  } finally {
    isSubmitting.value = false;
  }
}

// Summary and computed labels
const estimatedBudgetary = ref([]);
const totalEstimatedBudget = computed(() => {
  return libEntries.value.reduce((sum, entry) => {
    return sum + parseFloat(entry.estimatedBudget || 0);
  }, 0);
});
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
    fd.append('concept_id', conceptId.value);           // ✅ concept-based FK (no submission_id)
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
    //console.error(err);
    Swal.fire('Upload failed', 'Please try again.', 'error');
  } finally {
    isUploading.value = false;
    uploadProgress.value = 0;
  }
}

</script>


<template>
  <Head title="Concept Proposal Submission" />

  <div class="container mx-auto p-6">
    <div class="mb-6">
      <h3 class="text-2xl font-bold text-gray-700">Concept Proposal Submission</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>
    <form @submit.prevent="handleSubmit">
          <!-- Step Navigation Bar -->
          <div class="flex justify-center mb-8 text-medium font-medium rounded-full overflow-hidden border border-gray-300 w-fit mx-auto shadow-sm">
            <button  v-for="step in totalSteps" :key="step" @click="goToMainStep(step)" class="px-5 py-2 transition border-l first:border-l-0 border-gray-300" :class="{ 'bg-blue-600 text-white font-bold': mainStep === step,
                'bg-white text-blue-700 hover:bg-gray-100': mainStep !== step}" >
              Step {{ step }}
            </button>
          </div>

          <!-- Step 1: Introduction -->
          <div  v-if="mainStep === 1"  class="mb-6 border rounded shadow-lg bg-white">
            <div
              class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 border-b border-blue-200 flex justify-between items-center" >
              <span>Step 1: Introduction</span>
              <svg :class="{ 'rotate-180': mainStep === 1 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </div>

            <div v-if="mainStep === 1" class="p-6 space-y-6">
              <div class="bg-yellow-50 border border-yellow-300 p-4 text-medium text-gray-700 rounded">
                <strong class="block text-red-700 mb-2">
                  ⚠ Email inquiries and concerns will be answered during office hours (Monday to Friday, 8:00 AM – 5:00 PM). Submissions will only be accepted until <strong>5:00 PM</strong> on the last day.
                </strong>
              </div>

              <div>
                <h2 class="text-lg font-bold text-blue-700 mb-1">Dear Proponent: </h2>
                <p class="text-medium text-gray-700 leading-relaxed">
                  Thank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form and answering the following questions which will possibly take you at least half an hour. Approved projects are the government's invetsments on you and your institution. Your answers are very important to us as they may indicate your potential contributions to these public investments in research and development. We wish you all the best.
                </p><br></br>
                <p class="text-medium text-gray-700 leading-relaxed">
                  Sincerely,
                </p>
                <p class="text-medium text-gray-700 leading-relaxed">
                  DOST
                </p>
                <!-- <p class="text-medium text-red-700 font-semibold">
                  📘 LINK TO STEP-BY-STEP PROPOSAL SUBMISSION GUIDE:
                  <a href="https://bit.ly/DPMISGuide" class="underline hover:text-blue-600" target="_blank">
                    https://bit.ly/DPMISGuide
                  </a>
                </p> -->
              </div>

              <hr class="border-t border-gray-300 my-4" />

              <div>
                <h3 class="text-base font-semibold text-blue-700 mb-2">Choose Call Proposal</h3>
                <div class="bg-blue-50 border border-blue-200 p-4 text-medium text-gray-800 rounded">
                  <strong class="block text-blue-800 mb-2">Note:</strong>
                  Ensure you select the correct "Call for Proposal". Submissions under the incorrect call will be <strong>DISAPPROVED</strong>. Each call has its own submission period.
                  <a href="#" class="mt-2 inline-block bg-green-700 text-white text-xs px-4 py-1 rounded hover:bg-green-800">
                    Click here for the schedule of call for proposals
                  </a>
                </div>

                <div class="grid grid-cols-1 gap-4 mt-4">
                  <div>
                    <label class="block text-medium font-medium text-gray-700 mb-1">Call for Proposal <span class="text-red-500">*</span></label>
                    <select v-model="selectedCallProposal" class="w-full border rounded p-2 focus:outline-none focus:ring focus:border-blue-300">
                      <option value="">Select Call</option>
                      <option v-for="call in callProposals" :key="call.call_proposal_id" :value="call.call_proposal_id">
                        {{ call.title }}
                      </option>
                    </select>
                  </div>

                  <div>
                    <label class="block text-medium font-medium text-gray-700 mb-1">Type of Proposal <span class="text-red-500">*</span></label>
                    <select v-model="selectedProposalType" class="w-full border rounded p-2 focus:outline-none focus:ring focus:border-blue-300">
                      <optgroup label="R&D">
                        <option value="1">R&D Program (Minimum of 2 component projects required)</option>
                        <option value="2">R&D Project</option>
                      </optgroup>
                      <optgroup label="Non-R&D">
                        <option value="3">Non-R&D Program (Minimum of 2 component projects required)</option>
                        <option value="4">Non-R&D Project</option>
                      </optgroup>
                      <optgroup label="Startup R&D">
                        <option value="5">Startup R&D Program (Minimum of 2 component projects required)</option>
                        <option value="6">Startup R&D Project</option>
                      </optgroup>
                      <optgroup label="TECHNICOM">
                        <option value="7">TECHNICOM R&D Project</option>
                      </optgroup>
                    </select>
                  </div>
                  <!-- <div class="flex justify-end gap-4 pt-6">
                    <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                      Previous Page
                    </button>
                    <button type="button" @click="goToMainStep(4)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"> Save and Next →</button>
                  </div> -->
                </div>
              </div>

              <div class="flex justify-end gap-4 pt-6">
                <button type="button" @click="goToMainStep(2)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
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
                      <input type="date" v-model="programStartDate" class="w-full border rounded p-2" />
                    </div>
                    <div>
                      <label class="block text-xs text-gray-600 mb-1">End Date</label>
                      <input type="date" v-model="programEndDate" class="w-full border rounded p-2" />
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
                      <input type="date" v-model="projectStartDate" class="w-full border rounded p-2" />
                    </div>
                    <div>
                      <label class="block text-xs text-gray-600 mb-1">End Date</label>
                      <input type="date" v-model="projectEndDate" class="w-full border rounded p-2" />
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
                        plugins: 'lists link image table code wordcount',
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
                   <span>IV. {{ isProgramType ? 'PROGRAM LEADER PROFILE' : 'PROJECT LEADER PROFILE' }}</span>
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
                  <div v-for="(site, index) in sitesOfImplementation" :key="index" class="mb-4 border p-4 rounded-md">
                          <template v-if="site">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">

                              <!-- Country -->
                              <div>
                                <label class="text-medium font-medium text-gray-700">
                                  Country <span class="text-red-500">*</span>
                                </label>
                                <select v-model="site.country" class="w-full border rounded p-2">
                                  <option value="">Select Country</option>
                                  <option v-for="country in countries" :key="country.country_id" :value="country.country_id">
                                    {{ country.title }}
                                  </option>
                                </select>
                              </div>

                              <!-- IF Philippines -->
                              <template v-if="site.country == 177">
                                <!-- Region -->
                                <div>
                                  <label>Region <span class="text-red-500">*</span></label>
                                  <select v-model="site.region" @change="onRegionChange(site)" class="w-full border rounded p-2">
                                    <option value="">Select Region</option>
                                    <option v-for="region in regions" :key="region.region_id" :value="region.region_id">
                                      {{ region.title }}
                                    </option>
                                  </select>
                                </div>

                                <!-- Province -->
                                <div>
                                  <label>Province <span class="text-red-500">*</span></label>
                                  <select v-model="site.province" @change="onProvinceChange(site)" class="w-full border rounded p-2">
                                    <option value="">Select Province</option>
                                    <option v-for="province in site.provinces" :key="province.province_id" :value="province.province_id">
                                      {{ province.title }}
                                    </option>
                                  </select>
                                </div>

                                <!-- Municipality -->
                                <div>
                                  <label>Municipality <span class="text-red-500">*</span></label>
                                  <select v-model="site.municipality" @change="onMunicipalityChange(site)" class="w-full border rounded p-2">
                                    <option value="">Select Municipality</option>
                                    <option v-for="muni in site.municipalities" :key="muni.municipality_id" :value="muni.municipality_id">
                                      {{ muni.title }}
                                    </option>
                                  </select>
                                </div>

                                <!-- Barangay -->
                                <div>
                                  <label>Barangay <span class="text-red-500">*</span></label>
                                  <select v-model="site.barangay" class="w-full border rounded p-2">
                                    <option value="">Select Barangay</option>
                                    <option v-for="b in site.barangays" :key="b.barangay_id" :value="b.barangay_id">
                                      {{ b.title }}
                                    </option>
                                  </select>
                                </div>
                              </template>

                              <!-- ELSE: non-Philippines -->
                              <template v-else>
                                <div>
                                  <label>Region <span class="text-red-500">*</span></label>
                                  <input v-model="site.foreign_region" type="text" class="w-full border rounded p-2" placeholder="Enter Region" />
                                </div>
                                <div>
                                  <label>Province <span class="text-red-500">*</span></label>
                                  <input v-model="site.foreign_province" type="text" class="w-full border rounded p-2" placeholder="Enter Province" />
                                </div>
                                <div>
                                  <label>Municipality <span class="text-red-500">*</span></label>
                                  <input v-model="site.foreign_municipality" type="text" class="w-full border rounded p-2" placeholder="Enter Municipality" />
                                </div>
                                <div>
                                  <label>Barangay <span class="text-red-500">*</span></label>
                                  <input v-model="site.foreign_barangay" type="text" class="w-full border rounded p-2" placeholder="Enter District" />
                                </div>
                              </template>
                            </div>
                          </template>
                  </div>


                  <!-- R&D Program -->
                  <div>
                    <label class="block font-medium mb-1">R&D Program<span class="text-red-500">*</span></label>
                    <table class="w-full border text-medium">
                      <thead>
                        <tr class="bg-gray-100">
                          <th class="border px-2 py-1 text-left">Program</th>
                          <th class="border px-2 py-1 text-center" >Basic</th>
                          <th class="border px-2 py-1 text-center">Applied</th>
                        </tr>
                      </thead>
                        <tbody>
                          <tr>
                            <td class="border px-2 py-1">a) Agriculture, Aquatic and Natural Resources</td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Basic' }" v-model="selectedProgram" />
                            </td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Applied' }" v-model="selectedProgram" />
                            </td>
                          </tr>
                          <tr>
                            <td class="border px-2 py-1">b) Health</td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Health', type: 'Basic' }" v-model="selectedProgram" />
                            </td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Health', type: 'Applied' }" v-model="selectedProgram" />
                            </td>
                          </tr>
                          <tr>
                            <td class="border px-2 py-1">c) Industry, Energy and Emerging Technology</td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Basic' }" v-model="selectedProgram" />
                            </td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Applied' }" v-model="selectedProgram" />
                            </td>
                          </tr>
                          <tr>
                            <td class="border px-2 py-1">d) Disaster Risk Reduction and Climate Change Adaptation</td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Basic' }" v-model="selectedProgram" />
                            </td>
                            <td class="border px-2 py-1 text-center">
                              <input type="radio" :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Applied' }" v-model="selectedProgram" />
                            </td>
                          </tr>
                        </tbody>
                    </table>
                  </div>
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
                            <label class="flex items-center gap-2">
                              <input type="radio" v-model="selectedThemes" value="9" />
                              STI Governance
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
                  <span>IV. {{ isProgramType ? 'PROGRAM SUMMARY' : 'PROJECT SUMMARY' }}</span>
                  <svg :class="{ 'rotate-180': currentStepInner === 4 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>
                <div v-if="currentStepInner === 4" class="p-6 space-y-4">
                  <p class="text-medium text-gray-600 italic mb-2">
                    Please briefly describe your proposed research project...
                  </p>
                  <Editor
                    v-model="proposalSummary"
                    :tinymce-script-src="'/tinymce/tinymce.min.js'"
                    :init="{
                      height: 400,
                      menubar: false,
                      branding: false,
                      plugins: 'lists link image table code wordcount',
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
              <button type="button" @click="goToMainStep(3)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">Save and Next →</button>
            </div>
          </div>


          <!-- Step 3: Program – Show ComponentProjects.vue -->
          <div v-if="mainStep === 3 && isProgramType">
            <ComponentProjects :user-info="userInfo" :all-users="allUsers" :call-proposal-id="callProposalId"  :selected-proposal-type="selectedProposalType" :component-projects="componentProjects"  @goToNextStep="goToMainStep(4)" />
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
                  "<strong>{{ libEntries.length }}</strong> LIB".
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
                <div>Total Estimated Budgetery Requirement: ₱{{ totalBudget.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>

              </div>
            </div>
            <div class="flex justify-end gap-4 pt-6">
              <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                Previous Page
              </button>
              <button type="button" @click="goToMainStep(4)"  :disabled="!isSaveAndNextEnabled" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"  :class="isSaveAndNextEnabled ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-400 cursor-not-allowed'"> Save and Next →</button>
            </div>
          </div>
          
          <!-- Step 4: Supplementary Files Upload  -->
          <div v-if="mainStep === 4">
            <div class="w-full px-6 py-4 bg-blue-100 text-blue-800 font-bold text-lg rounded shadow-sm border border-blue-300">
              Step 4: Upload Supplementary Files
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
              <div class="flex justify-between items-start">
                <p class="text-md text-black-600">
                  Please upload any additional documents or supplementary files that support your project.
                  <br />
                  <span class="text-BLACK-500">
                    Note: Submission of supplementary files is not mandatory at this stage of the Concept Proposal. These will be required during the Full-Blown Proposal phase. 
                  </span><br></br><b class="text-red-500">Upload in PDF format only.</b>
                </p>
                <AddnewButton @click="addSupplementaryFile">Add Supplementary File</AddnewButton>
              </div>
            <div v-if="supplementaryFiles.length > 0" class="mt-4 space-y-4">
              <div
                v-for="(entry, index) in supplementaryFiles"
                :key="index"
                class="space-y-2 border p-4 rounded-md bg-gray-50"
              >
                <div>
                  <label class="block text-md font-medium text-black-700 mb-1">Supplementary File Type</label>
                  <select v-model="entry.type" class="block w-full border border-gray-300 rounded-md text-md px-3 py-2">
                    <option disabled value="">Select Supplementary File Type</option>
                    <option v-for="t in fileTypes" :key="t.id" :value="t.title">
                      {{ t.title }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="block text-md font-medium text-black-700 mb-1">Supplementary File</label>
                  <input
                    type="file"
                    accept="application/pdf"
                    @change="(e) => updateFile(index, e)"
                    class="block w-full text-sm border border-gray-300 rounded-md"
                  />
                  <p v-if="entry.file" class="text-xs text-gray-600 mt-1">
                    Selected: {{ entry.file.name }} ({{ formatBytes(entry.file.size) }})
                  </p>
                </div>

                <button @click="removeFile(index)" class="text-red-600 text-xs underline">Remove</button>
              </div>

              <!-- Upload controls (only visible when at least one row exists) -->
              <div class="flex justify-end gap-4 pt-6">
                <button
                  @click="uploadSupplementaryFiles"
                  :disabled="isUploading || supplementaryFiles.length === 0"
                  class="px-4 py-2 bg-blue-600 text-white rounded-md disabled:opacity-50"
                >
                  <span v-if="!isUploading">Upload File</span>
                  <span v-else>Uploading… {{ uploadProgress }}%</span>
                </button>

                <button
                  v-if="!isUploading"
                  @click="clearQueuedFiles"
                  class="px-3 py-2 bg-gray-200 rounded-md text-sm"
                >
                  Clear queued files
                </button>
              </div>
            </div>

            <div class="mt-8">
              <h3 class="font-semibold text-gray-800 mb-2">Uploaded Supplementary Files</h3>

              <div v-if="existingFiles.length === 0" class="text-sm text-gray-500">
                No files uploaded yet.
              </div>

              <div v-else class="border rounded-md overflow-hidden">
                <!-- Header row -->
                <div class="grid grid-cols-12 items-center bg-blue-100 text-gray-700 uppercase text-xs font-semibold px-4 py-2">
                  <div class="col-span-4">Type</div>
                  <div class="col-span-5">File Name</div>
                  <div class="col-span-2">Date</div>
                  <div class="col-span-1 text-center">Action</div>
                </div>

                <!-- List rows -->
                <ul class="divide-y">
                  <li
                    v-for="file in existingFiles"
                    :key="file.concept_file_id"
                    class="grid grid-cols-12 items-center px-4 py-3 bg-white"
                  >
                    <!-- TYPE -->
                    <div class="col-span-4 text-sm">
                      {{ file.type }}
                    </div>

                    <!-- FILE NAME (show original if available) -->
                    <div class="col-span-5 text-sm break-all">
                      {{ file.title_orig || file.title }}
                    </div>

                    <!-- DATE (YYYY-MM-DD look) -->
                    <div class="col-span-2 text-sm">
                      {{ String(file.date_uploaded).slice(0, 10) }}
                    </div>

                    <!-- ACTION: download + delete as round blue icons -->
                    <div class="col-span-1">
                      <div class="flex items-center justify-center gap-2">
                        <!-- Download -->
                       <a :href="`/api/concept/supplementary-files/${file.concept_file_id}/download`" class="p-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white" aria-label="Download" title="Download">
                          <!-- Download icon -->
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 3a1 1 0 0 1 1 1v8.586l2.293-2.293a1 1 0 1 1 1.414 1.414l-4.007 4.007a1.25 1.25 0 0 1-1.768 0L6.925 11.707a1 1 0 0 1 1.414-1.414L10.5 12.454V4a1 1 0 0 1 1-1z"/>
                            <path d="M5 20a2 2 0 0 1-2-2v-2a1 1 0 1 1 2 0v2h14v-2a1 1 0 1 1 2 0v2a2 2 0 0 1-2 2H5z"/>
                          </svg>
                        </a>

                        <!-- Delete -->
                        <button
                          @click="deleteSupplementaryFile(file.concept_file_id)"
                          class="p-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white"
                          aria-label="Delete"
                          title="Delete"
                        >
                          <!-- X icon -->
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M6.225 4.811a1 1 0 0 1 1.414 0L12 9.172l4.361-4.361a1 1 0 1 1 1.414 1.414L13.414 10.586l4.361 4.361a1 1 0 1 1-1.414 1.414L12 12l-4.361 4.361a1 1 0 0 1-1.414-1.414l4.361-4.361-4.361-4.361a1 1 0 0 1 0-1.414z"/>
                          </svg>
                        </button>
                      </div>
                    </div>
                  </li>
                </ul>
              </div>
            </div>

            </div>
            <!-- Navigation Buttons -->
            <div class="flex justify-end gap-4 pt-6">
              <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                Previous Page
              </button>
              <button type="button" @click="goToMainStep(5)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                Save and Next →
              </button>
            </div>
          </div>


          <!-- Step 5 View -->
          <div v-if="mainStep === 5" class="space-y-8">

            <!-- Step Header -->
            <div class="w-full px-6 py-4 bg-blue-100 text-blue-800 font-bold text-lg rounded shadow-sm border border-blue-300">
              Step 5: Final Review and Confirmation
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
                <div><span class="text-lg font-bold">Start Date:</span> <span class="text-lg">{{ (isProgramType ? programStartDate : projectStartDate)?.slice(0, 10) }}</span></div>
                <div><span class="text-lg font-bold">End Date:</span> <span class="text-lg">{{ (isProgramType ? programEndDate : projectEndDate)?.slice(0, 10) }}</span></div>
              </div>

              <div>
                <span class="text-lg font-bold">
                  {{ isProgramType
                      ? 'Principal Research Question to be Addressed by the Program (maximum of 100 words):'
                      : 'Principal Research Question to be Addressed (maximum of 100 words):'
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

                  <div v-if="sitesOfImplementation.length">
                    <div v-for="(site, index) in sitesOfImplementation" :key="index" class="col-span-full">
                      <span class="text-lg font-bold">({{ index + 1 }}) Site of Implementation: </span>
                      <span class="text-lg">
                        <template v-if="site.country == 177">
                          {{ toTitleCase(getBarangayName(site.barangay)) }},
                          {{ toTitleCase(getMunicipalityName(site.municipality)) }},
                          {{ toTitleCase(getProvinceName(site.province)) }},
                          {{ toTitleCase(getRegionName(site.region)) }},
                          {{ toTitleCase(getCountryName(site.country)) }}
                        </template>
                        <template v-else>
                          {{ toTitleCase(site.foreign_barangay) }},
                          {{ toTitleCase(site.foreign_municipality) }},
                          {{ toTitleCase(site.foreign_province) }},
                          {{ toTitleCase(site.foreign_region) }},
                          {{ toTitleCase(getCountryName(site.country)) }}
                        </template>
                      </span>
                    </div>
                  </div>
                  <span v-else class="text-gray-500 italic">
                    No sites of implementation defined.
                  </span>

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
                      <th class="px-4 py-2 border">Project Leader</th> <!-- NEW -->
                      <th class="px-4 py-2 border">Budget (₱)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(proj, i) in componentProjects" :key="i">
                      <td class="px-4 py-2 border">{{ proj.title }}</td>
                      <td class="px-4 py-2 border">{{ proj.startDate?.split('T')[0] }}</td>
                      <td class="px-4 py-2 border">{{ proj.endDate?.split('T')[0] }}</td>
                      <td class="px-4 py-2 border">
                        {{ 
                          proj.full_name
                        }}
                      </td>
                      <td class="px-4 py-2 border">
                        ₱{{ Number(proj.amount ?? 0).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}
                      </td>
                    </tr>
                    <tr class="font-semibold bg-gray-100">
                      <td class="px-4 py-2 border text-right" colspan="4">Program Grand Total</td>
                      <td class="px-4 py-2 border">
                        ₱{{ Number(totalProgramBudget).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="text-gray-600">No component projects added.</div>
            </template>


              <!-- PROJECT: Estimated Budgetary table (your original) -->
              <template v-else>
                <div v-if="props.estimatedBudgets.length" class="overflow-x-auto">
                  <table class="min-w-full border text-sm">
                    <thead class="bg-blue-100">
                      <tr>
                        <th class="border px-4 py-2 text-left">Year</th>
                        <th class="border px-4 py-2 text-left">Amount (₱)</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(entry, index) in props.estimatedBudgets" :key="index">
                        <td class="border px-4 py-2">{{ entry.yearLabel }}</td>
                        <td class="border px-4 py-2">₱{{ parseFloat(entry.estimatedBudget).toLocaleString() }}</td>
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

            <!-- ===== Step 4: Supplementary Files (Review) ===== -->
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
            </section>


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


            <!-- Final Buttons -->
            <div class="flex justify-end gap-4 pt-4">
              <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-100 transition">
                Previous
              </button>
              <button type="submit" @click="submitProposal" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                Submit Final Proposal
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



</template>
