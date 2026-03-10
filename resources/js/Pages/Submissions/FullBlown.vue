<script setup>
import { ref, onMounted, watch, computed, watchEffect } from "vue";
import { router } from "@inertiajs/vue3";

import StepIntro from "./FullBlownSteps/StepIntro.vue";
import Step1 from "./FullBlownSteps/Step1.vue";
import Step2b from "./FullBlownSteps/Step2b.vue";
import Step3 from "./FullBlownSteps/Step3.vue";
// import Step4 from './FullBlownSteps/Step4.vue'
import Step5 from "./FullBlownSteps/Step5.vue";
import Step6 from "./FullBlownSteps/Step6.vue";
import Step7 from "./FullBlownSteps/Step7.vue";
import AlertBox from "@/Components/AlertBox.vue";
import axios from "axios";
import { useProposalFormStore } from "@/stores/proposalFormStore";
import { storeToRefs } from "pinia";
import Swal from "sweetalert2";

import { usePage } from "@inertiajs/vue3";

const page = usePage();

// Extract ?step= query from URL
const urlParams = new URLSearchParams(window.location.search);
// detect if URL is in revise mode
const isRevisionMode = window.location.pathname.includes('/submissions/revise');
const revisionId = urlParams.get("revision_id");
const stepParam = Number(urlParams.get("step")) || 1;

const props = defineProps({
    submission_id: 0,
    submission_progress: 0,
    cfp: Object,
    agencies: Object,
    country: Object,
    dostPillars: Object,
    hnrda: Object,
    hnrdaItems: Object,
    municipality: Object,
    portfolio: Object,
    priorityAreas: Object,
    province: Object,
    region: Object,
    sdg: Object,
    socioeconomic: Object,
    psTypes: Object,
    psPositions: Object,
    mooe: Object,
    mooeSubcategories: Object,
    mooeItems: Object,
});

const proposalFormStore = useProposalFormStore();
const submissionId = ref(proposalFormStore.submissionId);
watch(
    () => proposalFormStore.submissionId,
    (newVal) => {
        submissionId.value = newVal;
    }
);
const { formData, currentStep } = storeToRefs(proposalFormStore);

const steps = isRevisionMode
  ? [
      { key: "step2b", label: ["Step 2", "Project Details"], component: Step2b, props: {
          agencies: props.agencies,
          hnrda: props.hnrda,
          hnrdaItems: props.hnrdaItems,
          priorityAreas: props.priorityAreas,
          sdg: props.sdg,
          dostPillars: props.dostPillars,
          priorityAreas: props.priorityAreas,
          socioeconomic: props.socioeconomic,
          portfolio: props.portfolio,
      }},
      { key: "step3", label: ["Step 3", "Line-Item Budget"], component: Step3 },
    ]
  : [
      { key: "step1", label: ["Step 1", "Introduction"], component: Step1 },
      {
        key: "step2b",
        label: ["Step 2", "Project Details"],
        component: Step2b,
        props: {
          agencies: props.agencies,
          hnrda: props.hnrda,
          hnrdaItems: props.hnrdaItems,
          priorityAreas: props.priorityAreas,
          sdg: props.sdg,
          dostPillars: props.dostPillars,
          priorityAreas: props.priorityAreas,
          socioeconomic: props.socioeconomic,
          portfolio: props.portfolio,
        },
      },
      { key: "step3", label: ["Step 3", "Line-Item Budget"], component: Step3 },
      { key: "step5", label: ["Step 4", "Team Members"], component: Step5 },
      { key: "step6", label: ["Step 5", "Supplementary Files"], component: Step6 },
      { key: "step7", label: ["Step 6", "Review & Submit"], component: Step7 },
    ];


async function goToStep(index) {
    const current = currentStep.value;

    // Allow backward navigation freely
    if (index <= current) {
        currentStep.value = index;
        return;
    }

    // Validate current step before moving forward
    const isValid = await validateStep(current);
    if (isValid) {
        currentStep.value = index;
    }
}

async function validateStep(stepIndex) {
    const stepKey = steps[stepIndex]?.key;
    const data = proposalFormStore.formData[stepKey];

    switch (stepKey) {
        case "step1":
            if (
                !data.concept_proposal ||
                !data.call_for_proposal ||
                !data.proposal_type ||
                !data.proposal_classification
            ) {
                Swal.fire({
                    icon: "warning",
                    title: "Step 1 Required",
                    text: "Please complete all required fields before moving to Step 2.",
                });
                return false;
            }
            break;

        case "step2b":
            if (
                !data.public_title ||
                !data.description ||
                !data.implementing_agency_id
                // add more required fields here if needed
            ) {
                Swal.fire({
                    icon: "warning",
                    title: "Step 2 Required",
                    text: "Please fill out Project Title, Description, and Implementing Agency.",
                });
                return false;
            }
            break;

        case "step3":
            if (!proposalFormStore.formData.step3.length) {
                Swal.fire({
                    icon: "warning",
                    title: "Step 3 Required",
                    text: "Please input at least one LIB entry before continuing.",
                });
                return false;
            }
            break;

        case "step4":
            // Optional: Validate team members, etc.
            break;

        case "step5":
            // Optional: Validate supplementary files
            break;

        // Add more cases for other steps if needed

        default:
            break;
    }

    return true;
}

function seedLibrariesFromProps() {
    proposalFormStore.setLibraries({
        cfp: props.cfp,
        agencies: props.agencies,
        country: props.country,
        dostPillars: props.dostPillars,
        hnrda: props.hnrda,
        hnrdaItems: props.hnrdaItems,
        municipality: props.municipality,
        portfolio: props.portfolio,
        priorityAreas: props.priorityAreas,
        province: props.province,
        region: props.region,
        sdg: props.sdg,
        socioeconomic: props.socioeconomic,
        psTypes: props.psTypes,
        psPositions: props.psPositions,
        mooe: props.mooe,
        mooeSubcategories: props.mooeSubcategories,
        mooeItems: props.mooeItems,
    });
}
onMounted(() => {
    proposalFormStore.submissionId = props.submission_id;
    seedLibrariesFromProps();
    if (isRevisionMode) {
  proposalFormStore.currentStep = 0; // index 0 = Step2 in this reduced array
}

    // ✅ Load saved submission data if available
    if (props.submission && props.submission.concept_proposal) {
        const concept = props.submission.concept_proposal;
        proposalFormStore.updateStep("step1", {
            concept_proposal: concept.concept_id,
            call_for_proposal: concept.call_proposal_id,
            proposal_type: concept.proposal_type,
            proposal_classification: concept.proposal_classification,
        });

        // Hydrate selectedConcept for Step2b
        proposalFormStore.selectedConcept = {
            concept: concept,
            userInfo: concept.user ?? {},
            componentProjects: concept.component_projects ?? [],
            estimatedBudgetary: concept.estimated_budgetary ?? [],
        };
    }

    // 👇 Ensure correct step on reload
    const urlParams = new URLSearchParams(window.location.search);
    const stepParam = Number(urlParams.get("step")) || 1;
    proposalFormStore.currentStep = stepParam - 1;
});

watch(
    () => [
        props.psTypes,
        props.psPositions,
        props.mooe,
        props.mooeSubcategories,
        props.mooeItems,
        props.agencies,
        props.country,
        props.region,
        props.province,
        props.municipality,
    ],
    seedLibrariesFromProps,
    { immediate: false, deep: false }
);

watch(
    () => props.submission_id,
    async (newVal) => {
        proposalFormStore.submissionId = newVal;
        if (props.submission_id > 0) {
            proposalFormStore.currentStep = props.submission_progress - 1;
        } else {
            proposalFormStore.currentStep = 0;
        }
    },
    { immediate: true }
);

onMounted(async () => {
    proposalFormStore.submissionId = props.submission_id;
    seedLibrariesFromProps();

     await loadFullblownCfp();

    if (props.submission_id > 0) {
        // 🧪 Load step1 only ONCE when opening a saved submission
        try {
            const { data } = await axios.get(
                `/submissions/${props.submission_id}/step1`
            );
            proposalFormStore.updateStep("step1", data);

            const conceptId = data?.concept_id || data?.concept_proposal;
            if (conceptId) {
                await proposalFormStore.chooseConceptById(conceptId);

                const concept = proposalFormStore.selectedConcept;

                if (concept) {
                    proposalFormStore.updateStep("step1", {
                        ...proposalFormStore.formData.step1,
                        concept_proposal: concept.concept_id,
                        call_for_proposal: concept.call_proposal_id,
                        proposal_type: concept.proposal_type,
                        proposal_classification:
                            concept.proposal_classification,
                    });
                } else {
                    // console.warn(
                    //     "⚠️ No selectedConcept found for conceptId:",
                    //     conceptId
                    // );
                }
            }
        } catch (err) {
            console.error("Failed to load Step 1:", err);
        }
    }
});

const currentStepProps = computed(() => {
    const baseProps = steps[currentStep.value].props || {};

    return {
        ...baseProps,
        revisionId,
        submissionId: submissionId.value, // ✅ inject from pinia
        isRevisionMode,
        onNext: () => proposalFormStore.goToStep(currentStep.value + 1),
        onPrev: () => proposalFormStore.goToStep(currentStep.value - 1),
    };
});

watchEffect(() => {
  const id = proposalFormStore.submissionId;
  const step = proposalFormStore.currentStep + 1;

  let newUrl = "";

  if (id) {
    if (isRevisionMode) {
    const currentParams = new URLSearchParams(window.location.search);
    const revisionId = currentParams.get("revision_id");
    newUrl = `/submissions/revise/${id}?step=${step}` + (revisionId ? `&revision_id=${revisionId}` : "");
    } else {
    newUrl = `/submissions/create/${id}?step=${step}`;
    }

  } else {
    newUrl = isRevisionMode
      ? `/submissions/revise?step=${step}`
      : `/submissions/create?step=${step}`;
  }

  const current = window.location.pathname + window.location.search;
  if (current !== newUrl) {
    window.history.replaceState({}, "", newUrl);
  }
});

async function loadFullblownCfp() {
  const { data } = await axios.get('/api/call-proposals', {
    params: { is_fullblown: 1 }
  })

  // supports array response OR paginated { data: [] }
  const list = Array.isArray(data) ? data : (data?.data || [])

  // override ONLY cfp in pinia (select stays unchanged in Step1)
  proposalFormStore.setLibraries({ cfp: list })
}


</script>

<template>
    <div class="container mx-auto p-2">
        <div>
            <h3 class="text-2xl font-bold text-black-700">
                Full-blown Proposal Submission
            </h3>

            <hr class="border-t border-gray-300 my-4" />

            <AlertBox type="error" margin="mb-2">

                <!-- Memorandum Notice -->
                <p class="text-sm text-black-600 mb-2">
                    In line with <strong>Memorandum Circular No. 114, s. 2026</strong> issued by the Office of the President,
                    the Department of Science and Technology will implement a
                    <strong>Compressed Four-Day Workweek starting March 9, 2026.</strong>
                </p>

                <!-- Email Schedule -->
                <div class="bg-yellow-100 p-3 rounded-md text-center mb-2">
                    <p class="font-semibold text-black-700">
                        📧 Email inquiries and concerns will be accommodated during office hours:
                    </p>

                    <p class="text-red-600 font-bold text-lg">
                        7:00 AM – 7:00 PM | Monday to Thursday ONLY
                    </p>
                </div>

                <!-- Deadline -->
                <p class="text-red-600 font-semibold text-center">
                    Proposals will only be accepted until <strong>5:00 PM</strong> on the last day of submission.
                </p>

            </AlertBox>
        </div>

        <div class="flex flex-wrap w-full gap-2 mb-1">
            <button
                v-for="(step, index) in steps"
                :key="index"
                class="flex-1 px-3 py-1 rounded border text-center whitespace-pre-line text-xs"
                :class="{
                    'bg-blue-600 text-white': currentStep === index,
                    'bg-gray-200 cursor-default': index > currentStep,
                    'hover:bg-blue-300': index < currentStep,
                }"
                :disabled="index > currentStep"
                @click="index <= currentStep ? goToStep(index) : null"
            >
                <span v-for="(line, i) in step.label" :key="i">
                    {{ line }}<br v-if="i < step.label.length - 1" />
                </span>
            </button>
        </div>

        <template v-if="steps[currentStep] && steps[currentStep].component">
            <component
                :is="steps[currentStep].component"
                v-model="formData[steps[currentStep].key]"
                @next="proposalFormStore.goToStep(currentStep + 1)"
                @prev="proposalFormStore.goToStep(currentStep - 1)"
                v-bind="{
                ...steps[currentStep].props,
                submissionId: submissionId,
                isRevisionMode,
                }"
            />
        </template>

        <!-- 📝 Center note when no step selected -->
        <template v-else-if="isRevisionMode">
            <div class="flex items-center justify-center h-[60vh]">
                <div class="text-center">
                <h2 class="text-xl font-semibold text-gray-700 mb-3 flex justify-center items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 20h9M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4 12.5-12.5z"/>
                    </svg>
                    <span>Revision Required</span>
                </h2>
                <p class="text-gray-600 leading-relaxed max-w-lg mx-auto">
                    Please select the section you intend to revise.  
                    You may update details under 
                    <span class="font-semibold text-blue-700">Step&nbsp;2: Project Details</span>  
                    or  
                    <span class="font-semibold text-blue-700">Step&nbsp;3: Line-Item Budget</span>.
                </p>
                </div>
            </div>
        </template>


    </div>
</template>
