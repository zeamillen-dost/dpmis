<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import AddnewButton from '@/Components/AddnewButton.vue';
import Multiselect from 'vue-multiselect';
import 'vue-multiselect/dist/vue-multiselect.min.css';
import axios from 'axios';
import Editor from '@tinymce/tinymce-vue';
import ComponentProjects from './ComponentProjects.vue';
import Swal from 'sweetalert2';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const conceptId = ref(Number(page.props.concept?.concept_id) || null);

// Get current step from query param (e.g. ?step=3)
const stepFromUrl = new URLSearchParams(window.location.search).get('step');
const mainStep = ref(stepFromUrl ? Number(stepFromUrl) : 1);

const descriptiveSummary = ref('') // For Descriptive Summary
const programResearchQuestion = ref('') // For Program Principal Research Question

function computeWordCount(text) {
  return text
    .replace(/<[^>]*>/g, '')
    .trim()
    .split(/\s+/)
    .filter(w => w.length > 0).length;
}

const wordCount = computed(() => computeWordCount(descriptiveSummary.value));
const isOverLimit = computed(() => wordCount.value >= 100);

const wordCountProgram = computed(() => computeWordCount(programResearchQuestion.value));
const isOverLimitProgram = computed(() => wordCountProgram.value >= 100);


const wordCountSummary = computed(() =>
  proposalSummary.value
    .replace(/<[^>]*>/g, '')
    .trim()
    .split(/\s+/)
    .filter(w => w.length > 0).length
);

const isOverLimitSummary = computed(() => wordCountSummary.value >= 1500);

const selectedPillar = ref('');
const selectedThemes = ref('');
watch(selectedPillar, () => {
  selectedThemes.value = '';
});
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
const programSummary = ref('');
const selectedType = ref(null);
const currentStep = ref(1);
const validationErrors = ref([]);
const showStep2Warning = ref(false);
const currentStepInner = ref(1); // Internal form steps inside Step 2 (1 to 4)
watch(mainStep, (step) => {
  if (step === 2) {
    currentStepInner.value = 2; // auto-expand Step 2.2
  }
});

const isProgramType = computed(() =>
  [1, 3, 5].includes(Number(selectedProposalType.value))
);

const programTitle = ref('');
const programStartDate = ref('');
const programEndDate = ref('');
const programAmount = ref(0);
const programLeader = ref('');

const props = defineProps({ userInfo: Object,   allUsers: Array, errors: Object, auth: Object, impersonator_id: [String, Number, null],  concept: Object, });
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

onMounted(() => {
  const c = props.concept;
  if (!c) return;

  selectedCallProposal.value = c.call_proposal_id;
  selectedProposalType.value = String(c.proposal_type);
  selectedProposalClassification.value = String(c.proposal_classification);

  if ([1, 3, 5].includes(Number(c.proposal_type))) {
    programTitle.value = c.public_title || '';
    programStartDate.value = c.target_start_date || '';
    programEndDate.value = c.target_completion_date || '';
    programAmount.value = c.estimated_budgetary || 0;
    programResearchQuestion.value = c.descriptive_summary || '';
  } else {
    projectTitle.value = c.public_title || '';
    projectStartDate.value = c.target_start_date || '';
    projectEndDate.value = c.target_completion_date || '';
    estimatedBudget.value = c.estimated_budgetary || 0;
    descriptiveSummary.value = c.descriptive_summary || '';
  }

  leader.value.department = c.user_department || '';
  form.value.agency_role_description = c.user_role_responsibility || '';
  form.value.institution_id = c.cooperating_agency_id || null;
  selectedPillar.value = c.pillars_id || '';
  selectedThemes.value = c.pareas_id || '';

  // Repopulate sites of implementation
  if (Array.isArray(c.site_of_implementations)) {
    sitesOfImplementation.value = c.site_of_implementations.map(site => ({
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
    }));
  }
});


const agencies = ref([]);
const proponentRoles = ref([]);

onMounted(async () => {
  const u = props.userInfo;
  const d = u?.user_data;

  if (d) {
    leader.value.firstName = d.first_name || '';
    leader.value.middleName = d.middle_name || '';
    leader.value.lastName = d.last_name || '';
    leader.value.suffix = d.suffix_name || '';
    leader.value.position = d.designation || '';
    leader.value.organization = d.institution?.title || '';
    leader.value.department = d.department || '';
    leader.value.phone = d.mobile || '';
    leader.value.email = u.email || '';
  }

  // Fetch both agencies and roles first
  const [agencyRes, roleRes] = await Promise.all([
    axios.get('/api/agencies'),
    axios.get('/api/proponent_roles')
  ]);

  agencies.value = agencyRes.data;
  proponentRoles.value = roleRes.data;

  // Transform user_projects
  ongoingProjects.value = (u.user_projects || []).map(project => ({
    title: project.title || '',
    agency: agencies.value.find(a => a.agency_id === project.funding_agency_id)?.title || `Unknown (${project.funding_agency_id})`,
    involvement: proponentRoles.value.find(r => r.role_id === project.proponent_role_id)?.title || `Unknown (${project.proponent_role_id})`,
  }));
});

function handlePrevious() {
  if (mainStep.value === 3) {
    mainStep.value = 2;
    currentStepInner.value = 2; // open Step 2.2 by default
  } else if (mainStep.value === 2) {
    mainStep.value = 1;
  }
  window.history.replaceState({}, '', `/concept/add/${conceptId.value}?step=${mainStep.value}`);

}

function handleSubmit() {
  console.log('Form submitted');
}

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


onMounted(async () => {
  try {
    const [agencyRes, countryRes] = await Promise.all([
      axios.get('/api/agencies'),
      axios.get('/api/locations/countries')
    ]);
    agencies.value = agencyRes.data;
    countries.value = countryRes.data;
    if (selectedCountry.value === 177) {
      const res = await axios.get(`/api/locations/regions/177`);
      regions.value = res.data;
    }
  } catch (err) {
    console.error('Error on mounted:', err);
  }
});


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

function showValidationError(groupedErrors) {
  let formatted = '';

  if (Array.isArray(groupedErrors)) {
    const grouped = {};

    for (let i = 0; i < groupedErrors.length; i++) {
      const line = groupedErrors[i];

      // If it's a string and matches 'Step X'
      if (/^(Step \d+|[IVXLCDM]+\.)/.test(line)) {
        const stepKey = `${line} Invalid Fields`;
        if (!grouped[stepKey]) grouped[stepKey] = [];
        i++;
        // Loop through following items until next step or end
        while (i < groupedErrors.length && !/^Step \d+/.test(groupedErrors[i])) {
          grouped[stepKey].push(groupedErrors[i]);
          i++;
        }
        i--; // Re-align loop index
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
  } else {
    formatted = `<div>${groupedErrors}</div>`;
  }

  validationErrors.value.push(formatted);
  setTimeout(() => {
    validationErrors.value.shift();
  }, 10000);
}

function goToStep(stepNumber) {
  const stepErrors = [];

  // Step 2.2 – Concept Details
  if (stepNumber >= 3) {
    const missing = [];
    if (!projectTitle.value.trim()) missing.push("Project Title");
    if (!projectStartDate.value) missing.push("Project Start Date");
    if (!projectEndDate.value) missing.push("Project End Date");    
    if (estimatedBudget.value <= 0) {
      missing.push("Estimated Budgetary Requirement");
    }
    if (missing.length) stepErrors.push("I. ", ...missing);
  }

  // Step 2.3 – Leader Profile
  if (stepNumber >= 4) {
    const missing = [];
    const l = leader.value;
    if (!l.firstName) missing.push("First Name");
    if (!l.middleName) missing.push("Middle Name");
    if (!l.lastName) missing.push("Last Name");
    if (!l.position) missing.push("Position");
    if (!l.organization) missing.push("Organization");
    if (!l.department) missing.push("Department");
    if (!l.phone) missing.push("Phone");
    if (!l.email) missing.push("Email");
    if (missing.length) stepErrors.push("II. ", ...missing);
  }

  // Step 2.4 – Project Profile
  if (stepNumber >= 5) {
    const missing = [];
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
    if (missing.length) stepErrors.push("III. ", ...missing);
  }

  // Step 5 – Summary
  if (stepNumber >= 6) {
    const missing = [];
    if (!proposalSummary.value.trim()) missing.push("Project Summary");
    if (missing.length) stepErrors.push("Step 5", ...missing);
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
    if (!selectedProposalClassification.value) missing.push("Proposal Classification");

    if (missing.length) {
      showValidationError(["Step 1", ...missing]);
      return;
    }

    const saved = await saveConceptProposal();
    if (!saved) return;
  }

  if (step === 3) {
    const errorsBeforeStep3 = [];

    // 🔹 Step 2.1
    const missing21 = [];
    if (!selectedProposalClassification.value) missing21.push("Proposal Classification");
    if (!selectedCallProposal.value) missing21.push("Call for Proposal");
    if (missing21.length) errorsBeforeStep3.push("Step 2", ...missing21);

    // 🔹 Step 2.2 – Program vs Project fields
    const missing22 = [];

    if (isProgramType.value) {
      if (!programTitle.value.trim()) missing22.push("Full Program Title");
      if (!programStartDate.value) missing22.push("Start Date");
      if (!programEndDate.value) missing22.push("End Date");
      if (programAmount.value <= 0) missing22.push("Estimated Program Amount");
      if (!programResearchQuestion.value.trim()) missing22.push("Principal Research Question");
      if (!leader.value.firstName.trim()) missing22.push("Program Leader (First Name)");
      if (!leader.value.middleName.trim()) missing22.push("Program Leader (Middle Name)");
      if (!leader.value.lastName.trim()) missing22.push("Program Leader (Last Name)");
    } else {
      if (!projectTitle.value.trim()) missing22.push("Project Title");
      if (!projectStartDate.value) missing22.push("Project Start Date");
      if (!projectEndDate.value) missing22.push("Project End Date");
      if (estimatedBudget.value <= 0) missing22.push("Estimated Budgetary Requirement");
      if (!descriptiveSummary.value.trim()) missing22.push("Principal Research Question");
    }

    if (missing22.length) errorsBeforeStep3.push("Step 2", ...missing22);

    // 🔹 Step 2.3 – Leader Info (for Project only)
    if (!isProgramType.value) {
      const l = leader.value;
      const missing23 = [];
      if (!l.firstName) missing23.push("First Name");
      if (!l.middleName) missing23.push("Middle Name");
      if (!l.lastName) missing23.push("Last Name");
      if (!l.position) missing23.push("Position");
      if (!l.organization) missing23.push("Organization");
      if (!l.department) missing23.push("Department");
      if (!l.phone) missing23.push("Phone");
      if (!l.email) missing23.push("Email");
      if (missing23.length) errorsBeforeStep3.push("II. ", ...missing23);
    }

    // 🔹 Step 2.4 – Project Profile (for Project only)
    if (!isProgramType.value) {
      const missing24 = [];
      if (!form.value.institution_id) missing24.push("Institution");
      if (!form.value.agency_role_description.trim()) missing24.push("Role/Responsibility");
      if (!selectedCountry.value) missing24.push("Country");

      sitesOfImplementation.value.forEach((site, idx) => {
        if (site.country == 177) {
          if (!site.region) missing24.push(`Region (Site ${idx + 1})`);
          if (!site.province) missing24.push(`Province (Site ${idx + 1})`);
          if (!site.municipality) missing24.push(`Municipality (Site ${idx + 1})`);
        }
      });

      if (!selectedPillar.value) missing24.push("DOST Pillar");
      if (!selectedThemes.value) missing24.push("Thematic Area");

      if (missing24.length) errorsBeforeStep3.push("III. ", ...missing24);
    }

    if (errorsBeforeStep3.length) {
      showValidationError(errorsBeforeStep3);
      return;
    }

    const saved = await saveConceptProposal();
    if (!saved) return;
  }
  // ✅ All validations passed → proceed to step
  mainStep.value = step;
  currentStepInner.value = 1;

  watch(mainStep, (newStep) => {
    if (conceptId.value) {
      const newUrl = `/concept/add/${conceptId.value}?step=${newStep}`;
      window.history.replaceState({}, '', newUrl);
    }
  });

}



const callProposals = ref([]);
const selectedCallProposal = ref(null);
const selectedProposalType = ref('');
const selectedProposalClassification = ref('');
const callProposalId = computed(() => selectedCallProposal.value || null);
const componentProjects = ref(page.props.componentProjects || []);

onMounted(async () => {
  try {
    const res = await axios.get('/api/call-proposals');
    callProposals.value = res.data;
  } catch (err) {
    console.error('Failed to fetch call proposals:', err);
  }
});

    // Sites of implementation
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
        country: '',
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
  return programTypes.includes(selected) ? 5 : 4;
});


async function saveConceptProposal() {
  try {
    const payload = {
      concept_id: conceptId.value,
      submission_id: props.userInfo.submission_id || null,
      user_id: props.userInfo.id,
      call_proposal_id: selectedCallProposal.value,
      proposal_type: selectedProposalType.value,
      proposal_classification: selectedProposalClassification.value,
      public_title: isProgramType.value ? programTitle.value : projectTitle.value,
      target_start_date: isProgramType.value ? programStartDate.value : projectStartDate.value,
      target_completion_date: isProgramType.value ? programEndDate.value : projectEndDate.value,
      estimated_budgetary: isProgramType.value ? programAmount.value : estimatedBudget.value,
      descriptive_summary: isProgramType.value ? programResearchQuestion.value : descriptiveSummary.value,
      prqa_byProgram: isProgramType.value ? programResearchQuestion.value : null,
      program_id: categoryMap[selectedProgram.value.category] || null,
      program_type: typeMap[selectedProgram.value.type] || null,
      user_department: leader.value.department,
      user_role_responsibility: form.value.agency_role_description,
      cooperating_agency_id: form.value.institution_id,
      site_of_implementations: sitesOfImplementation.value.map(site => ({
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

    };

    // ✅ Add this only on final step (Step 5)
    if (mainStep.value === 3 && !isProgramType.value) {
      payload.overall_summary = proposalSummary.value;
    }

    const { data } = await axios.post('/api/concept-proposal/save', payload);

   if (data.success) {
      // If concept_id was returned for the first time
      if (!conceptId.value) {
        conceptId.value = data.concept_id;
      }

      window.history.replaceState({}, '', `/concept/add/${conceptId.value}?step=${mainStep.value}`);

      return true;
    }

  } catch (error) {
    showValidationError(['Failed to save. Please try again.']);
    return false;
  }
}


const selectedProgram = ref({
  category: '',   // e.g., "agriculture"
  type: '',       // "Basic" or "Applied"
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

async function submitProposal() {
  if (!proposalSummary.value.trim()) {
    showValidationError(['Step 5', 'Project Summary is required']);
    return;
  }

  const saved = await saveConceptProposal();

  if (saved) {
    Swal.fire({
      icon: 'success',
      title: 'Success!',
      text: 'Proposal submitted successfully.',
      confirmButtonColor: '#3085d6',
      confirmButtonText: 'OK',
    }).then(() => {
      // Redirect or close modal
      window.location.href = '/dashboard'; // or router push if using Vue Router
    });

  }
}

const summaryData = ref(null);
onMounted(async () => {
  if (props.userInfo.submission_id) {
    const { data } = await axios.get(`/api/concept-proposal/details/${props.userInfo.submission_id}`);
    summaryData.value = data;
  }
});

const selectedCallProposalTitle = computed(() => {
  return callProposals.value.find(c => c.call_proposal_id === selectedCallProposal.value)?.title || '—';
});

const selectedProposalTypeLabel = computed(() => {
  const map = {
    1: 'R&D Program', 2: 'R&D Project',
    3: 'Non-R&D Program', 4: 'Non-R&D Project',
    5: 'Startup R&D Program', 6: 'Startup R&D Project',
    7: 'TECHNICOM R&D Project'
  };
  return map[selectedProposalType.value] || '—';
});

const selectedProposalClassificationLabel = computed(() => {
  const map = {
    1: 'New proposal',
    2: 'Resubmitted proposal',
    3: 'Directed proposal'
  };
  return map[selectedProposalClassification.value] || '—';
});

const cooperatingAgencyName = computed(() => {
  return agencies.value.find(a => a.agency_id === form.value.institution_id)?.title || '—';
});

const selectedProgramLabel = computed(() => {
  if (!selectedProgram.value?.category || !selectedProgram.value?.type) return '—';
  return `${selectedProgram.value.category} (${selectedProgram.value.type})`;
});

const selectedPillarLabel = computed(() => {
  const map = {
    human: 'Human Wellbeing',
    wealth: 'Wealth Creation',
    protection: 'Wealth Protection',
    sustainability: 'Sustainability'
  };
  return map[selectedPillar.value] || '—';
});

const selectedThemeLabel = computed(() => {
  return selectedThemes.value || '—';
});

const getCountryName = (id) => {
  return countries.value.find(c => c.country_id === id)?.title || `ID ${id}`;
};

const getRegionName = (id) => {
  return regions.value.find(r => r.region_id === id)?.title || `ID ${id}`;
};

// For province, municipality, barangay — loop through all site-level arrays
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
  return str
    .toLowerCase()
    .replace(/\b\w/g, char => char.toUpperCase());
}

function formatCurrency(value) {
  if (!value) return '₱0.00';
  return '₱' + Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

const isSaveAndNextVisible = computed(() => {
  return isProgramType && Array.isArray(componentProjects.value) && componentProjects.value.length >= 2 && mainStep === 3;
});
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

                  <div>
                    <label class="block text-medium font-medium text-gray-700 mb-1">Proposal Classification <span class="text-red-500">*</span></label>
                    <select v-model="selectedProposalClassification" class="w-full border rounded p-2 focus:outline-none focus:ring focus:border-blue-300">
                      <option value="1">New proposal</option>
                      <option value="2">Resubmitted proposal</option>
                      <option value="3">Directed proposal</option>
                    </select>
                  </div>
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
                      <!-- I. -->
            <div class="mb-4 border rounded shadow">
              <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = currentStepInner === 2 ? null : 2">
                <span>I. CONCEPT PROJECT PROPOSAL SUMMARY INFORMATION</span>
                <svg :class="{ 'rotate-180': currentStepInner === 2 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>
              <div v-if="showStep2Warning && currentStepInner !== 2" class="bg-red-100 text-red-700 p-3 text-medium">
                ⚠️ Please select a proposal type in Step 1 before proceeding.
              </div>
                <div v-if="currentStepInner === 2" class="p-6 space-y-4">
                  <!-- Program Concept Proposal Summary -->
                  <template v-if="isProgramType" class="p-6 space-y-4">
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
                      <label class="block text-medium font-medium text-black-700">Estimated Program Amount to be Requested <span class="text-red-500">*</span></label>
                      <input type="number" v-model="programAmount" class="w-full border rounded p-2" min="0" step="any" />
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

                                if (remaining <= 0) {
                                  e.preventDefault();
                                  return;
                                }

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
                      <div>
                        <label class="block text-medium font-medium text-black-700 mb-2">Program Leader <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                          <input v-model="leader.firstName" class="border rounded p-2 bg-gray-100 cursor-not-allowed" placeholder="First Name" readonly  />
                          <input v-model="leader.middleName" class="border rounded p-2 bg-gray-100 cursor-not-allowed" placeholder="Middle Name" readonly/>
                          <input v-model="leader.lastName" class="border rounded p-2  bg-gray-100 cursor-not-allowed" placeholder="Last Name" readonly />
                          <input v-model="leader.suffix" class="border rounded p-2  bg-gray-100 cursor-not-allowed" placeholder="Suffix (e.g. Jr., III)" readonly />
                        </div>
                      </div>
                  </template>

                  <template v-else>
                    <div class="mb-4">
                      <label  class="block text-medium font-medium text-black-700">Project Title<span class="text-red-500">*</span></label>
                      <input v-model="projectTitle" type="text" class="w-full border rounded p-2" />
                    </div>
                    <div class="mb-4">
                      <label class="block text-medium font-medium text-black-700">Project Duration<span class="text-red-500">*</span></label>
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
                    </div>
                    <div class="mb-4">
                      <label class="block text-medium font-medium text-black-700">Estimated Budgetary Requirement<span class="text-red-500">*</span></label>
                      <input type="number" v-model="estimatedBudget" class="w-full border rounded p-2" min="0" step="any" />
                    </div>
                    <div class="mb-4">
                      <label class="block text-medium font-medium text-black-700">
                        Descriptive Summary (maximum of 100 words)<span class="text-red-500">*</span>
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
                            // Handle PASTE
                            editor.on('Paste', (e) => {
                              const pastedText = (e.clipboardData || e.originalEvent.clipboardData).getData('text/plain');
                              const words = pastedText.trim().split(/\s+/).filter(word => word.length > 0);

                              // Count existing words already in the editor
                              const existingText = editor.getContent({ format: 'text' });
                              const existingWords = existingText.trim().split(/\s+/).filter(w => w.length > 0);

                              const remaining = 100 - existingWords.length;

                              if (remaining <= 0) {
                                e.preventDefault(); // reject paste entirely
                                return;
                              }

                              const allowedWords = words.slice(0, remaining).join(' ');
                              e.preventDefault();
                              editor.insertContent(`<p>${allowedWords}</p>`);
                            });

                            // Handle INPUT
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
            <template v-if="!isProgramType">
                        <!-- II. -->
              <div class="mb-4 border rounded shadow">
                <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = currentStepInner === 3 ? null : 3">
                            <span>II. PROJECT LEADER PROFILE</span>
                            <svg :class="{ 'rotate-180': currentStepInner === 3 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                </button>

                <div v-if="showStep2Warning && currentStepInner !== 2" class="bg-red-100 text-red-700 p-3 text-medium">
                            ⚠️ Please select a proposal type in Step 1 before proceeding.
                </div>

                <div v-if="currentStepInner === 3 && leader" class="p-6 space-y-6">
                  <h4 class="text-lg font-semibold text-gray-800">Project Leader Profile</h4>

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
                      <label class="block text-medium font-medium text-black-700 mb-1">Department / Division <span class="text-red-500">*</span></label>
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
                        <!-- III.-->
              <div class="mb-4 border rounded shadow">
                <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = currentStepInner === 4 ? null : 4">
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
                                  <input v-model="site.foreign_barangay" type="text" class="w-full border rounded p-2" placeholder="Put N/A if not applicable" />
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
                                      <input type="radio" value="human" v-model="selectedPillar" /> Human Wellbeing
                                    </label>
                                    <label class="flex items-center gap-2">
                                      <input type="radio" value="wealth" v-model="selectedPillar" /> Wealth Creation
                                    </label>
                                    <label class="flex items-center gap-2">
                                      <input type="radio" value="protection" v-model="selectedPillar" /> Wealth Protection
                                    </label>
                                    <label class="flex items-center gap-2">
                                      <input type="radio" value="sustainability" v-model="selectedPillar" /> Sustainability
                                    </label>
                                  </div>
                    </div>

                    <!-- Thematic Areas Covered -->
                    <div class="flex-1" v-if="selectedPillar">
                                  <label class="block font-medium text-black-700 mb-2">
                                    DOST Thematic Areas Covered <span class="text-red-500">*</span>
                                  </label>

                                  <div class="grid grid-cols-1 gap-y-2 pl-2">
                                    <template v-if="selectedPillar === 'human'">
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Learning, Education, and Culture" />
                                        Learning, Education, and Culture
                                      </label>
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Health and Wellbeing" />
                                        Health and Wellbeing
                                      </label>
                                    </template>

                                    <template v-else-if="selectedPillar === 'wealth'">
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Food and Agriculture" />
                                        Food and Agriculture
                                      </label>
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Industrial Solutions and Competitiveness" />
                                        Industrial Solutions and Competitiveness
                                      </label>
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Transport and Mobility" />
                                        Transport and Mobility
                                      </label>
                                    </template>

                                    <template v-else-if="selectedPillar === 'protection'">
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Environment and Natural Resources" />
                                        Environment and Natural Resources
                                      </label>
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Climate, Disaster Resilience, and Human Security" />
                                        Climate, Disaster Resilience, and Human Security
                                      </label>
                                    </template>

                                    <template v-else-if="selectedPillar === 'sustainability'">
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="Energy and Utilities System" />
                                        Energy and Utilities System
                                      </label>
                                      <label class="flex items-center gap-2">
                                        <input type="radio" v-model="selectedThemes" value="STI Governance" />
                                        STI Governance
                                      </label>
                                    </template>
                                  </div>
                    </div>
                  </div>

                </div>
              </div>
            </template>
              <div class="flex justify-end gap-4 pt-6">
                <button type="button"  @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">  Previous Page</button>
                <button type="button" @click="goToMainStep(3)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"> Save and Next →</button>
              </div>
          </div>

          <!-- Step 3: Program – Show ComponentProjects.vue -->
          <div v-if="mainStep === 3 && isProgramType">
            <ComponentProjects :user-info="userInfo" :all-users="allUsers" :call-proposal-id="callProposalId"  :selected-proposal-type="selectedProposalType" :component-projects="componentProjects"  @goToNextStep="goToMainStep(4)" />
          </div>

          <!-- Step 3: Project – Show Project Summary -->
          <div v-if="mainStep === 3 && !isProgramType">
            <div class="mb-4 border rounded shadow">
              <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="goToStep(5)">
                <span>Step 3: Project Summary</span>
                <svg :class="{ 'rotate-180': mainStep === 3 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>

              <div class="p-6 space-y-4">
                <label class="block font-semibold text-black-700">
                  Project Summary <span class="text-red-500">*</span>
                </label>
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

            <div class="flex justify-end gap-4 pt-6">
              <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                Previous Page
              </button>
              <button type="button" @click="goToMainStep(4)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"> Save and Next →</button>
            </div>
          </div>
          
          <!-- Step 4 View -->
          <div v-if="mainStep === 4" class="space-y-8">
            <!-- Conditional: Program vs Not -->
            <template v-if="isProgramType">
              <!-- ✅ Step 4: Program Summary -->
              <div class="mt-8 border rounded shadow">
                <div class="px-6 py-4 bg-blue-100 font-semibold text-gray-800">
                  Step 4: Program Summary
                </div>

                <div class="p-6 space-y-4">
                  <label class="block font-semibold text-black-700">
                    Program Summary <span class="text-red-500">*</span>
                  </label>
                  <p class="text-medium text-gray-600 italic mb-2">
                    Please briefly describe your proposed program. Max 1500 words.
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

              <!-- Buttons (Program) -->
              <div class="flex justify-end gap-4 pt-6">
                <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                  Previous Page
                </button>
                <button type="button" @click="goToMainStep(5)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                  Save and Next →
                </button>
              </div>
            </template>

            <template v-else>
              <!--  Step 4: Review and Submit -->
              <div class="w-full px-6 py-4 bg-blue-100 text-blue-800 font-bold text-lg rounded shadow-sm border border-blue-300">
                Step 4: Review and Submit
              </div>

                <!-- Section Card Component -->
                <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
                  <h2 class="text-xl font-semibold text-blue-800 border-b pb-2">Step 1: Introduction</h2>
                  <div class="text-black-700 text-sm">
                    <div><span class="text-lg font-bold">Call for Proposal:</span> <span class="text-lg">{{ selectedCallProposalTitle }}</span></div>
                    <div><span class="text-lg font-bold">Proposal Type:</span> <span class="text-lg">{{ selectedProposalTypeLabel }}</span></div>
                    <div><span class="text-lg font-bold">Proposal Classification:</span> <span class="text-lg">{{ selectedProposalClassificationLabel }}</span></div>
                  </div>
                </section>

                <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
                  <h2 class="text-xl font-semibold text-blue-800 border-b pb-2">Step 2: Concept Project Proposal Summary</h2>
                  <div class=" gap-10 text-black-700 text-sm">
                    <div><span class="text-lg font-bold">Public Title:</span> <span class="text-lg">{{ isProgramType ? programTitle : projectTitle }}</span></div>
                    <div><span class="text-lg font-bold">Start Date:</span> <span class="text-lg">{{ isProgramType ? programStartDate : projectStartDate }}</span></div>
                    <div><span class="text-lg font-bold">End Date:</span> <span class="text-lg">{{ isProgramType ? programEndDate : projectEndDate }}</span></div>
                    <div><span class="text-lg font-bold">Estimated Budget:</span> <span class="text-lg">{{ formatCurrency(isProgramType ? programAmount : estimatedBudget) }}</span></div>
                  </div>
                  <div>
                    <span class="text-lg font-bold">Descriptive Summary:</span>
                    <div class="p-4 bg-gray-50 border rounded-md text-lg leading-relaxed text-black-700" v-html="isProgramType ? programResearchQuestion : descriptiveSummary" />
                  </div>

                  <!-- Project Leader -->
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
                    <div><span class="text-lg font-bold">Cooperating Agency:</span> <span class="text-lg">{{ cooperatingAgencyName }}</span></div>
                    <div><span class="text-lg font-bold">Role / Responsibility:</span> <span class="text-lg">{{ form.agency_role_description }}</span></div>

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



                    <div><span class="text-lg font-bold">R&D Program:</span> <span class="text-lg">{{ selectedProgramLabel }}</span></div>
                    <div><span class="text-lg font-bold">DOST Pillars:</span> <span class="text-lg">{{ selectedPillarLabel }}</span></div>
                    <div><span class="text-lg font-bold">DOST Thematic Areas Covered:</span> <span class="text-lg">{{ selectedThemeLabel }}</span></div>
                  </div>
                </section>

                <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
                  <h2 class="text-xl font-semibold text-blue-800 border-b pb-2 mb-4">Step 3: Project Summary</h2>
                  <div class="p-4 bg-gray-50 border rounded-md text-lg leading-relaxed text-black-700" v-html="proposalSummary" />
                </section>

                <!-- Buttons -->
                <div class="flex justify-end gap-4 pt-4">
                  <button type="button" @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-100 transition">
                    Previous
                  </button>
                  <button type="submit" @click="submitProposal" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                    Submit Proposal
                  </button>
                </div>
            </template>    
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
                <div><span class="text-lg font-bold">Proposal Classification:</span> <span class="text-lg">{{ selectedProposalClassificationLabel }}</span></div>
              </div>
            </section>

            <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
              <h2 class="text-xl font-semibold text-blue-800 border-b pb-2">Step 2: Concept Project Proposal Summary</h2>
              <div class="gap-10 text-black-700 text-sm">
                <div><span class="text-lg font-bold">Public Title:</span> <span class="text-lg">{{ isProgramType ? programTitle : projectTitle }}</span></div>
                <div><span class="text-lg font-bold">Start Date:</span> <span class="text-lg">{{ isProgramType ? programStartDate : projectStartDate }}</span></div>
                <div><span class="text-lg font-bold">End Date:</span> <span class="text-lg">{{ isProgramType ? programEndDate : projectEndDate }}</span></div>
                <div><span class="text-lg font-bold">Estimated Budget:</span> <span class="text-lg">{{ formatCurrency(isProgramType ? programAmount : estimatedBudget) }}</span></div>
              </div>
              <div>
                <span class="text-lg font-bold">Principal Research Question to be Addressed by the Program:</span>
                <div class="p-4 bg-gray-50 border rounded-md text-lg leading-relaxed text-black-700" v-html="isProgramType ? programResearchQuestion : descriptiveSummary" />
              </div>

              <!-- Project Leader -->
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
                <!-- <div><span class="text-lg font-bold">DOST Pillars:</span> <span class="text-lg">{{ selectedPillarLabel }}</span></div>
                <div><span class="text-lg font-bold">DOST Thematic Areas Covered:</span> <span class="text-lg">{{ selectedThemeLabel }}</span></div> -->
              </div>
            </section>

            <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
              <h2 class="text-xl font-semibold text-blue-800 border-b pb-2 mb-4">Step 3: Component Projects</h2>
              <table class="w-full text-sm border mt-4">
              <thead class="bg-blue-100 text-left">
                <tr>
                  <th class="px-4 py-2 border">Project Title</th>
                  <th class="px-4 py-2 border">Start Date</th>
                  <th class="px-4 py-2 border">End Date</th>
                  <th class="px-4 py-2 border">Budget (₱)</th>
                </tr>
              </thead>
              <tbody>
                 <tr v-for="(proj, i) in componentProjects" :key="i">
                  <td class="px-4 py-2 border">{{ proj.title }}</td>
                  <td class="px-4 py-2 border">{{ proj.startDate?.split('T')[0] }}</td>
                  <td class="px-4 py-2 border">{{ proj.endDate?.split('T')[0] }}</td>
                  <td class="px-4 py-2 border">₱{{ proj.amount?.toLocaleString() }}</td>
                </tr>
              </tbody>
            </table>
            </section>


            <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
              <h2 class="text-xl font-semibold text-blue-800 border-b pb-2 mb-4">Step 4: {{ isProgramType ? 'Program Summary' : 'Project Summary' }}</h2>
              <div class="p-4 bg-gray-50 border rounded-md text-lg leading-relaxed text-black-700" v-html="proposalSummary" />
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




    </form>
    <!-- Toast Notifications -->
    <div class="fixed bottom-[5rem] right-4 z-50 space-y-2">
      <transition-group name="toast" tag="div">
        <div v-for="(error, index) in validationErrors":key="index" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded shadow-md w-80">
            <span class="block" v-html="error"></span>
        </div>
      </transition-group>
    </div>
  </div>



</template>
