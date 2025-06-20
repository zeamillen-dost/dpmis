<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import AddnewButton from '@/Components/AddnewButton.vue';
import Multiselect from 'vue-multiselect';
import 'vue-multiselect/dist/vue-multiselect.min.css';
import axios from 'axios';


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

const selectedCountry = ref(null);
const selectedRegion = ref(null);
const selectedProvince = ref(null);
const selectedMunicipality = ref(null);
const selectedBarangay = ref(null);

const projectTitle = ref('');
const projectDuration = ref('');
const estimatedBudget = ref('');
const researchQuestion = ref('');
const projectSummary = ref('');
const selectedType = ref(null);
const currentStep = ref(1);
const validationErrors = ref([]);
const showStep2Warning = ref(false);
const mainStep = ref(1); // Controls Main Navigation (1=Intro, 2=Form, 3=Summary)
const currentStepInner = ref(1); // Internal form steps inside Step 2 (1 to 4)
watch(mainStep, (step) => {
  if (step === 2) {
    currentStepInner.value = 2; // auto-expand Step 2.2
  }
});

const props = defineProps({ userInfo: Object });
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
}

function handleSubmit() {
  console.log('Form submitted');
}

const ongoingProjects = ref([{ title: '', agency: '', involvement: '' }]);
function addProjectRow() {
  ongoingProjects.value.push({ title: '', agency: '', involvement: '' });
}

const form = ref({
  institution_id: null,
  agency_role_description: ''
});

const selectedAgency = ref(null);
const onAgencySelected = (agency) => {
  form.value.institution_id = agency?.agency_id || null;
  selectedAgency.value = agency;
};


onMounted(() => {
  axios.get('/api/agencies').then(res => agencies.value = res.data).catch(console.error);
  axios.get('/api/locations/countries').then(res => countries.value = res.data);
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

watch(selectedRegion, (id) => {
  if (!id) return;
  selectedProvince.value = null;
  axios.get(`/api/locations/provinces/${id}`).then(res => provinces.value = res.data);
});

watch(selectedProvince, (id) => {
  if (!id) return;
  selectedMunicipality.value = null;
  axios.get(`/api/locations/municipalities/${id}`).then(res => municipalities.value = res.data);
});

watch(selectedMunicipality, (id) => {
  if (!id) return;
  selectedBarangay.value = null;
  axios.get(`/api/locations/barangays/${id}`).then(res => barangays.value = res.data);
});

function showValidationError(groupedErrors) {
  let formatted = '';

  if (Array.isArray(groupedErrors)) {
    const grouped = {};

    for (let i = 0; i < groupedErrors.length; i++) {
      const line = groupedErrors[i];

      // If it's a string and matches 'Step X'
      if (/^Step \d+/.test(line)) {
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



function useWordLimiter(stateRef, maxWords) {
  const warning = ref(false);
  const wordCount = computed(() =>
    stateRef.value.trim().split(/\s+/).filter(word => word.length > 0).length
  );
  const isFrozen = computed(() => wordCount.value >= maxWords);
  function onInput(event) {
    const input = event.target.value.trim();
    const words = input.split(/\s+/);
    if (words.length > maxWords) {
      stateRef.value = words.slice(0, maxWords).join(' ');
      warning.value = true;
    } else {
      stateRef.value = input;
      warning.value = false;
    }
  }
  function onPaste(event) {
    if (isFrozen.value) {
      event.preventDefault();
      warning.value = true;
    }
  }
  function onKeydown(event) {
    const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Tab'];
    if (isFrozen.value && !allowed.includes(event.key)) {
      event.preventDefault();
      warning.value = true;
    }
  }
  return {
    wordCount,
    warning,
    isFrozen,
    onInput,
    onPaste,
    onKeydown
  };
}

const { wordCount: rqCount, warning: rqWarn, onInput: onInputRQ, onPaste: onPasteRQ, onKeydown: onKeydownRQ } = useWordLimiter(researchQuestion, 100);
const { wordCount: psCount, warning: psWarn, onInput: onInputPS, onPaste: onPastePS, onKeydown: onKeydownPS } = useWordLimiter(projectSummary, 1500);

function goToStep(stepNumber) {
  const stepErrors = [];

  // Step 2.1 – Proposal Type
  // if (stepNumber >= 2) {
  //   const missing = [];
  //   if (!selectedType.value) missing.push("Proposal Type");
  //   if (!selectedProposalClassification.value) missing.push("Proposal Classification");
  //   if (!selectedCallProposal.value) missing.push("Call for Proposal");
  //   if (missing.length) stepErrors.push("Step 2.1", ...missing);
  // }

  // Step 2.2 – Concept Details
  if (stepNumber >= 3) {
    const missing = [];
    if (!projectTitle.value.trim()) missing.push("Project Title");
    if (!projectDuration.value) missing.push("Project Duration");
    if (!estimatedBudget.value.trim()) missing.push("Estimated Budgetary Requirement");
    if (!researchQuestion.value.trim()) missing.push("Research Question");
    if (missing.length) stepErrors.push("Step 2.2", ...missing);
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
    if (missing.length) stepErrors.push("Step 2.3", ...missing);
  }

  // Step 2.4 – Project Profile
  if (stepNumber >= 5) {
    const missing = [];
    if (!form.value.institution_id) missing.push("Institution");
    if (!form.value.agency_role_description.trim()) missing.push("Role/Responsibility");
    if (!selectedCountry.value) missing.push("Country");
    if (selectedCountry.value == 177) {
      if (!selectedRegion.value) missing.push("Region");
      if (!selectedProvince.value) missing.push("Province");
      if (!selectedMunicipality.value) missing.push("Municipality");
    }
    if (!selectedPillar.value) missing.push("DOST Pillar");
    if (!selectedThemes.value) missing.push("Thematic Area");
    if (missing.length) stepErrors.push("Step 2.4", ...missing);
  }

  // Step 5 – Summary
  if (stepNumber >= 6) {
    const missing = [];
    if (!projectSummary.value.trim()) missing.push("Project Summary");
    if (missing.length) stepErrors.push("Step 5", ...missing);
  }

  if (stepErrors.length) {
    showValidationError(stepErrors);
    return;
  }

  currentStep.value = stepNumber;
  showStep2Warning.value = false;
}

function goToMainStep(step) {
  // Validate Step 1 before moving to Step 2 or 3
  if (step >= 2) {
    const missing = [];
    if (!selectedCallProposal.value) missing.push("Call for Proposal");
    if (!selectedProposalType.value) missing.push("Proposal Type");
    if (!selectedProposalClassification.value) missing.push("Proposal Classification");

    if (missing.length) {
      showValidationError(["Step 1", ...missing]);
      return;
    }
  }

  // Only validate Step 2.1–2.4 if moving to Step 3
  if (step === 3) {
    const errorsBeforeStep3 = [];

    // STEP 2.1
    const missing21 = [];
    // if (!selectedType.value) missing21.push("Proposal Type");
    if (!selectedProposalClassification.value) missing21.push("Proposal Classification");
    if (!selectedCallProposal.value) missing21.push("Call for Proposal");
    if (missing21.length) errorsBeforeStep3.push("Step 2.1", ...missing21);

    // STEP 2.2
    const missing22 = [];
    if (!projectTitle.value.trim()) missing22.push("Project Title");
    if (!projectDuration.value) missing22.push("Project Duration");
    if (!estimatedBudget.value.trim()) missing22.push("Estimated Budgetary Requirement");
    if (!researchQuestion.value.trim()) missing22.push("Research Question");
    if (missing22.length) errorsBeforeStep3.push("Step 2.2", ...missing22);

    // STEP 2.3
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
    if (missing23.length) errorsBeforeStep3.push("Step 2.3", ...missing23);

    // STEP 2.4
    const missing24 = [];
    if (!form.value.institution_id) missing24.push("Institution");
    if (!form.value.agency_role_description.trim()) missing24.push("Role/Responsibility");
    if (!selectedCountry.value) missing24.push("Country");
    if (selectedCountry.value == 177) {
      if (!selectedRegion.value) missing24.push("Region");
      if (!selectedProvince.value) missing24.push("Province");
      if (!selectedMunicipality.value) missing24.push("Municipality");
    }
    if (!selectedPillar.value) missing24.push("DOST Pillar");
    if (!selectedThemes.value) missing24.push("Thematic Area");
    if (missing24.length) errorsBeforeStep3.push("Step 2.4", ...missing24);

    if (errorsBeforeStep3.length) {
      showValidationError(errorsBeforeStep3);
      return;
    }
  }

  // ✅ All validations passed
  mainStep.value = step;
  currentStepInner.value = 1;
}

const callProposals = ref([]);
const selectedCallProposal = ref(null);
const selectedProposalType = ref('');
const selectedProposalClassification = ref('');

onMounted(async () => {
  try {
    const res = await axios.get('/api/call-proposals');
    callProposals.value = res.data;
  } catch (err) {
    console.error('Failed to fetch call proposals:', err);
  }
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
          <div class="flex justify-center mb-8 text-sm font-medium rounded-full overflow-hidden border border-gray-300 w-fit mx-auto shadow-sm">
            <button  v-for="step in 3" :key="step" @click="goToMainStep(step)" class="px-5 py-2 transition border-l first:border-l-0 border-gray-300" :class="{ 'bg-blue-600 text-white font-bold': mainStep === step,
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
              <div class="bg-yellow-50 border border-yellow-300 p-4 text-sm text-gray-700 rounded">
                <strong class="block text-red-700 mb-2">
                  ⚠ Email inquiries and concerns will be answered during office hours (Monday to Friday, 8:00 AM – 5:00 PM). Submissions will only be accepted until <strong>5:00 PM</strong> on the last day.
                </strong>
              </div>

              <div>
                <h2 class="text-lg font-bold text-blue-700 mb-1">DOST– Grants-In-Aid</h2>
                <p class="text-sm text-gray-700 leading-relaxed">
                  The Department of Science and Technology (DOST) through its Grants-In-Aid (GIA) Program aims to harness the country’s scientific and technological capabilities to spur and attain sustainable economic growth and development.
                  It supports science and technology (S&T) undertakings that improve productivity and quality of life, promote appropriate technologies, and strengthen participation of various S&T sectors in research and development, technology transfer and utilization, and human resource development.
                </p>
                <p class="text-sm text-gray-700 leading-relaxed">
                  The GIA program funds implementation of programs/projects aligned with DOST priorities and General Appropriations Act (GAA)-classified S&T activities.
                </p>
                <p class="text-sm text-red-700 font-semibold">
                  📘 LINK TO STEP-BY-STEP PROPOSAL SUBMISSION GUIDE:
                  <a href="https://bit.ly/DPMISGuide" class="underline hover:text-blue-600" target="_blank">
                    https://bit.ly/DPMISGuide
                  </a>
                </p>
              </div>

              <hr class="border-t border-gray-300 my-4" />

              <div>
                <h3 class="text-base font-semibold text-blue-700 mb-2">Call for Proposal</h3>
                <div class="bg-blue-50 border border-blue-200 p-4 text-sm text-gray-800 rounded">
                  <strong class="block text-blue-800 mb-2">Note:</strong>
                  Ensure you select the correct "Call for Proposal". Submissions under the incorrect call will be <strong>DISAPPROVED</strong>. Each call has its own submission period.
                  <a href="#" class="mt-2 inline-block bg-green-700 text-white text-xs px-4 py-1 rounded hover:bg-green-800">
                    Click here for the schedule of call for proposals
                  </a>
                </div>

                <div class="grid grid-cols-1 gap-4 mt-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Call for Proposal <span class="text-red-500">*</span></label>
                    <select v-model="selectedCallProposal" class="w-full border rounded p-2 focus:outline-none focus:ring focus:border-blue-300">
                      <option value="">Select Call</option>
                      <option v-for="call in callProposals" :key="call.call_proposal_id" :value="call.call_proposal_id">
                        {{ call.title }}
                      </option>
                    </select>
                  </div>

                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Type of Proposal <span class="text-red-500">*</span></label>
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Proposal Classification <span class="text-red-500">*</span></label>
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
            <div v-if="[2, 4, 6, 7].includes(Number(selectedProposalType))">
                    <div v-if="mainStep === 2">
                      <!-- Step 1 -->
                      <div  v-if="false" class="mb-4 border rounded shadow">
                        <button class="w-full text-left px-6 py-4 bg-blue-100 hover:bg-gray-200 font-semibold text-gray-800 flex justify-between items-center"  @click="currentStepInner = 1">
                          <span>Step 2.1: Choose Your Proposal Type</span>
                          <svg :class="{ 'rotate-180': currentStepInner === 1 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                          </svg>
                        </button>

                        <div v-if="currentStepInner === 1" class="p-6 space-y-4">
                          <p class="text-gray-700">Please select a proposal type:</p>

                          <div class="space-y-2">
                            <label class="flex items-center space-x-2">
                              <input
                                type="radio"
                                value="0"
                                v-model="selectedType"
                                class="text-blue-600 focus:ring-blue-500"
                              />
                              <span>Project Concept Proposal</span>
                            </label>
                            <label class="flex items-center space-x-2">
                              <input
                                type="radio"
                                value="1"
                                v-model="selectedType"
                                class="text-green-600 focus:ring-green-500"
                              />
                              <span>Program Concept Proposal</span>
                            </label>
                          </div>
                        </div>
                      </div>
                      <!-- Step 2 -->
                      <div class="mb-4 border rounded shadow">
                        <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = 2">
                          <span>Step 2.1: Fill Up Concept Proposal Form</span>
                          <svg :class="{ 'rotate-180': currentStepInner === 2 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                          </svg>
                        </button>

                        <div v-if="showStep2Warning && currentStepInner !== 2" class="bg-red-100 text-red-700 p-3 text-sm">
                          ⚠️ Please select a proposal type in Step 1 before proceeding.
                        </div>

                        <div v-if="currentStepInner === 2" class="p-6 space-y-4">

                        
                            <div class="mb-4">
                              <label  class="block text-sm font-medium text-black-700">Project Title<span class="text-red-500">*</span></label>
                              <input v-model="projectTitle" type="text" class="w-full border rounded p-2" />
                            </div>
                            <div class="mb-4">
                              <label class="block text-sm font-medium text-black-700">Project Duration (in months)<span class="text-red-500">*</span></label>
                              <input type="number" min="1" max="60" v-model="projectDuration" class="w-full border rounded p-2" placeholder="e.g. 6"/>
                                <p class="text-sm text-gray-500 mt-1">Enter duration in whole months (e.g. 6, 12, 24)</p>          
                            </div>
                            <div class="mb-4">
                              <label class="block text-sm font-medium text-black-700">Estimated Budgetary Requirement<span class="text-red-500">*</span></label>
                              <textarea  v-model="estimatedBudget" rows="4" class="w-full border rounded p-2"></textarea>
                            </div>
                            <div class="mb-4">
                              <label class="block text-sm font-medium text-black-700">
                                Principal Research Question to be Addressed (maximum of 100 words)<span class="text-red-500">*</span>
                              </label>
                              <textarea v-model="researchQuestion" rows="6" @input="onInputRQ" @paste="onPasteRQ" @keydown="onKeydownRQ" class="w-full border rounded p-2 resize-y"></textarea>
                                <p class="text-sm mt-1" :class="rqCount >= 100 ? 'text-red-600' : 'text-gray-600'">
                                  {{ rqCount }} / 100 words
                                </p>
                                <p v-if="rqWarn" class="text-sm text-red-600">
                                  ⚠️ You’ve reached the 100-word limit.
                                </p>
                            </div>
                        </div>
                      </div>
                      <!-- Step 3: Project Leader Profile -->
                      <div class="mb-4 border rounded shadow">
                        <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = 3">
                          <span>Step 2.2: Project Leader Profile</span>
                          <svg :class="{ 'rotate-180': currentStepInner === 3 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                          </svg>
                        </button>

                        <div v-if="showStep2Warning && currentStepInner !== 2" class="bg-red-100 text-red-700 p-3 text-sm">
                          ⚠️ Please select a proposal type in Step 1 before proceeding.
                        </div>

                      <div v-if="currentStepInner === 3 && leader" class="p-6 space-y-6">
                          <h4 class="text-lg font-semibold text-gray-800">Project Leader Profile</h4>

                          <!-- Name -->
                          <div>
                            <label class="block text-sm font-medium text-black-700 mb-2">Name <span class="text-red-500">*</span></label>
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
                              <label class="block text-sm font-medium text-black-700 mb-1">Position <span class="text-red-500">*</span></label>
                              <input v-model="leader.position" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="Position" readonly/>
                            </div>
                            <div>
                              <label class="block text-sm font-medium text-black-700 mb-1">Organization <span class="text-red-500">*</span></label>
                              <input v-model="leader.organization" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="Organization" readonly/>
                            </div>
                            <div>
                              <label class="block text-sm font-medium text-black-700 mb-1">Department / Division <span class="text-red-500">*</span></label>
                              <input v-model="leader.department" class="border rounded p-2 w-full" placeholder="Department / Division"/>
                            </div>
                          </div>

                          <!-- Contact Details -->
                          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                              <label class="block text-sm font-medium text-black-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                              <input type="number" v-model="leader.phone" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="e.g. 0917XXXXXXX" readonly />
                            </div>
                            <div>
                              <label class="block text-sm font-medium text-black-700 mb-1">Email <span class="text-red-500">*</span></label>
                              <input type="email" v-model="leader.email" class="border rounded p-2 w-full  bg-gray-100 cursor-not-allowed" placeholder="e.g. name@email.com" readonly/>
                            </div>
                          </div>

                          <!-- Ongoing Projects -->
                          <div class="mt-6">
                            <div class="grid grid-cols-3 gap-2 font-semibold text-sm text-gray-600 mb-1">
                              <span>Title of the Project</span>
                              <span>Funding Agency</span>
                              <span>Involvement in the Project</span>
                            </div>

                            <div v-for="(project, index) in ongoingProjects" :key="index" class="grid grid-cols-3 gap-2 mb-2">
                              <input v-model="project.title" class="border rounded p-2  bg-gray-100 cursor-not-allowed" placeholder="Project Title" readonly/>
                              <input v-model="project.agency" class="border rounded p-2  bg-gray-100 cursor-not-allowed" placeholder="Funding Agency" readonly/>
                              <input v-model="project.involvement" class="border rounded p-2  bg-gray-100 cursor-not-allowed" placeholder="Involvement" readonly/>
                            </div>

                          </div>
                        </div>
                      </div>

                      <!-- Step 4: Project Profile -->
                      <div class="mb-4 border rounded shadow">
                          <button class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="currentStepInner = 4">
                            <span>Step 2.3: Project Profile</span>
                            <svg :class="{ 'rotate-180': currentStepInner === 4 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                          </button>
                          <div v-if="showStep2Warning && currentStepInner !== 2" class="bg-red-100 text-red-700 p-3 text-sm">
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
                            <div>
                              <label class="block font-medium mb-1">Site(s) of Implementation<span class="text-red-500">*</span></label>
                              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <!-- Country -->
                                <div>
                                  <label class="block text-sm font-medium text-gray-700">Country <span class="text-red-500">*</span></label>
                                  <select v-model="selectedCountry" class="w-full border rounded p-2">
                                    <option value="">Select Country</option>
                                    <option v-for="country in countries" :key="country.country_id" :value="country.country_id">
                                      {{ country.title }}
                                    </option>
                                  </select>
                                </div>

                                <!-- Region -->
                                <div>
                                  <label class="block text-sm font-medium text-gray-700">Region<span class="text-red-500">*</span></label>
                                  <div v-if="selectedCountry == 177">
                                    <select v-model="selectedRegion" class="w-full border rounded p-2">
                                      <option value="">Select Region</option>
                                      <option v-for="region in regions" :key="region.region_id" :value="region.region_id">
                                        {{ region.title }}
                                      </option>
                                    </select>
                                  </div>
                                  <div v-else>
                                    <input type="text" class="w-full border rounded p-2" placeholder="Enter Region" />
                                  </div>
                                </div>

                                <!-- Province -->
                                <div>
                                  <label class="block text-sm font-medium text-gray-700">Province<span class="text-red-500">*</span></label>
                                  <div v-if="selectedCountry == 177">
                                    <select v-model="selectedProvince" class="w-full border rounded p-2">
                                      <option value="">Select Province</option>
                                      <option v-for="province in provinces" :key="province.province_id" :value="province.province_id">
                                        {{ province.title }}
                                      </option>
                                    </select>
                                  </div>
                                  <div v-else>
                                    <input type="text" class="w-full border rounded p-2" placeholder="Enter Province" />
                                  </div>
                                </div>

                                <!-- Municipality -->
                                <div>
                                  <label class="block text-sm font-medium text-gray-700">Municipality<span class="text-red-500">*</span></label>
                                  <div v-if="selectedCountry == 177">
                                    <select v-model="selectedMunicipality" class="w-full border rounded p-2">
                                      <option value="">Select Municipality</option>
                                      <option v-for="muni in municipalities" :key="muni.municipality_id" :value="muni.municipality_id">
                                        {{ muni.title }}
                                      </option>
                                    </select>
                                  </div>
                                  <div v-else>
                                    <input type="text" class="w-full border rounded p-2" placeholder="Enter Municipality" />
                                  </div>
                                </div>

                                <!-- Barangay -->
                              <div v-if="barangays.length">
                                <label class="block text-sm font-medium text-gray-700">Barangay<span class="text-red-500">*</span>  </label>
                                <select v-model="selectedBarangay" class="w-full border rounded p-2">
                                  <option value="">Select Barangay</option>
                                  <option v-for="b in barangays" :key="b.barangay_id" :value="b.barangay_id">
                                    {{ b.title }}
                                  </option>
                                </select>
                              </div>
                              </div>
                            </div>
                            <!-- R&D Program -->
                            <div>
                              <label class="block font-medium mb-1">R&D Program<span class="text-red-500">*</span></label>
                              <table class="w-full border text-sm">
                                <thead>
                                  <tr class="bg-gray-100">
                                    <th class="border px-2 py-1 text-left">Program</th>
                                    <th class="border px-2 py-1 text-center">Basic</th>
                                    <th class="border px-2 py-1 text-center">Applied</th>
                                  </tr>
                                </thead>
                                <tbody>
                                  <tr>
                                    <td class="border px-2 py-1">a) Agriculture, Aquatic and Natural Resources</td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                  </tr>
                                  <tr>
                                    <td class="border px-2 py-1">b) Health</td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                  </tr>
                                  <tr>
                                    <td class="border px-2 py-1">c) Industry, Energy and Emerging Technology</td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                  </tr>
                                  <tr>
                                    <td class="border px-2 py-1">d) Disaster Risk Reduction and Climate Change Adaptation</td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                    <td class="border px-2 py-1 text-center"><input type="checkbox" /></td>
                                  </tr>
                                </tbody>
                              </table>
                            </div>

                            <!-- DOST Pillars & Thematic Areas -->
                            <div class="mb-4">
                              <label class="block font-medium text-black-700 mb-2">DOST Pillar Pursued <span class="text-red-500">*</span></label>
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
                            <div v-if="selectedPillar" class="mb-4">
                              <label class="block font-medium text-black-700 mb-2">DOST Thematic Areas Covered <span class="text-red-500">*</span></label>
                              
                              <div class="flex flex-wrap gap-4 pl-2">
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
                      <div class="flex justify-end gap-4 pt-6">
                        <button type="button"  @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">  Previous Page</button>
                        <button type="button" @click="goToMainStep(3)" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"> Save and Next →</button>
                      </div>
                    </div>

                    <div v-if="mainStep === 3">
                      <div class="mb-4 border rounded shadow">
                        <button
                          class="w-full text-left px-6 py-4 bg-blue-100 font-semibold text-gray-800 flex justify-between items-center" @click="goToStep(5)">
                          <span>Step 5: Project Summary</span>
                          <svg :class="{ 'rotate-180': mainStep  === 3 }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor"  viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"  d="M19 9l-7 7-7-7"/>
                          </svg>
                        </button>

                        <div v-if="mainStep  === 3" class="p-6 space-y-4">
                          <label class="block font-semibold text-black-700">
                            Project Summary <span class="text-red-500">*</span>
                          </label>
                          <p class="text-sm text-gray-600 italic mb-2">
                                        Please briefly describe your proposed research project ensuring the clarity of the scientific rationale; the deficit, needs, gaps or problems to be addressed; significance of the research and the solutions/benefits that it will offer; and relevance to the Philippine context. Include basis of problem identification (i.e., roadmap, value chain, industry request, etc.). Explicitly identify the objectives of the project and its target accomplishments and outputs. (maximum of 1,500 words)
                          </p>
                          <textarea v-model="projectSummary" @input="onInputPS" @paste="onPastePS" @keydown="onKeydownPS" class="w-full border rounded p-2 resize-y" rows="10" placeholder="Write your project summary here..."></textarea>
                            <p class="text-sm mt-1" :class="psCount >= 1500 ? 'text-red-600' : 'text-gray-600'">
                              {{ psCount }} / 1500 words
                            </p>
                            <p v-if="psWarn" class="text-sm text-red-600">
                              ⚠️ You’ve reached the 1,500-word limit.
                            </p>
                        </div>
                      </div>
                      <div class="flex justify-end gap-4 pt-6">
                        <button type="button"  @click="handlePrevious" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">  Previous Page</button>
                        <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-blue-700"> Submit Proposal </button>
                      </div>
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
