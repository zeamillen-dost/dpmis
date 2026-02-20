<script setup>
import { ref, watch, computed, onMounted } from "vue";
import axios from "axios";
import CounterpartTable from "./CounterpartTable.vue";
import CounterpartModal from "./CounterpartModal.vue";
import FullblownComponentProject from "./fullblownComponentProject.vue";
import Swal from "sweetalert2";
import { useProposalFormStore } from "@/stores/proposalFormStore";
import AddnewButton from "@/Components/AddnewButton.vue";


const proposalFormStore = useProposalFormStore();
const emit = defineEmits(["update:modelValue", "next", "prev"]);

const props = defineProps({
    submissionId: {
        type: Number,
        default: null,
    },
    revisionId: [Number, String],
    isRevisionMode: Boolean,
    isLoadingLib: { type: Boolean, default: false },
});

const isLoadingStep3 = ref(true);
const counterparts = ref([]);
const modalVisible = ref(false);
const selectedCounterpart = ref(null);

const openModal = () => {
    selectedCounterpart.value = null;
    modalVisible.value = true;
};
const editCounterpart = (item) => {
    selectedCounterpart.value = { ...item };
    modalVisible.value = true;
};
const saveCounterpart = (data) => {
    modalVisible.value = false;
};
const deleteCounterpart = (id) => {};

function handleNext() {
    emit("next");
}
function handlePrev() {
    emit("prev");
}

/* ---------- Program / Project detection ---------- */
const proposalType = computed(() =>
    Number(
        proposalFormStore.formData?.step1?.proposal_type ??
            proposalFormStore.formData?.step2b?.proposal_type ??
            proposalFormStore.selectedConcept?.concept?.proposal_type ??
            0
    )
);
const isProgram = computed(() => [1, 3, 5].includes(proposalType.value));

/** Correct concept id resolver (drafts often only have it on the submission) */
const programConceptId = computed(
    () =>
        proposalFormStore.formData?.step1?.concept_proposal ??
        proposalFormStore.selectedConcept?.concept?.concept_id ??
        proposalFormStore.formData?.step2b?.concept_id ??
        proposalFormStore.formData?.component?.concept_id ??
        null
);

const isStandaloneProgram = computed(() => {
  return isProgram.value && !programConceptId.value
})

async function fetchProgramRows() {
  const parentSubmissionId = props.submissionId ?? proposalFormStore.submissionId
  if (!parentSubmissionId) {
    programRows.value = []
    return
  }

  try {
    isUpdatingProgramRows.value = true
    const { data } = await axios.get(`/submissions/${parentSubmissionId}/components`)
    programRows.value = extractRows(data)
  } catch (err) {
    console.error("[fetchProgramRows] Error:", err)
    Swal.fire({
      icon: "error",
      title: "Failed to refresh data",
      text: "Please try again later.",
    })
  } finally {
    isUpdatingProgramRows.value = false
  }
}


/* ---------- Program rows ---------- */
const programRows = ref([]);
const isUpdatingProgramRows = ref(false);

const peso = (v) =>
    `₱${(Number(v) || 0).toLocaleString("en-PH", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;

const grandTotals = computed(() => {
    const tBudget = programRows.value.reduce(
        (s, r) => s + (Number(r.lib_total) || 0),
        0
    );
    const tCounter = programRows.value.reduce(
        (s, r) => s + (Number(r.counterpart_total) || 0),
        0
    );
    const tDost = programRows.value.reduce(
        (s, r) => s + (Number(r.dost_total) || 0),
        0
    );
    return {
        totalBudget: tBudget,
        totalCounterpart: tCounter,
        totalDost: tDost,
    };
});

/* Accept multiple shapes from the backend */
function extractRows(payload) {
    if (Array.isArray(payload)) return payload;
    if (payload?.rows && Array.isArray(payload.rows)) return payload.rows;
    if (payload?.components && Array.isArray(payload.components))
        return payload.components;
    if (payload?.data && Array.isArray(payload.data)) return payload.data;
    return [];
}

/* If we enter directly on Step 3, hydrate proposal_type + concept_id from submission */
async function hydrateProgramMetaFromSubmission() {
    const subId = proposalFormStore.submissionId;
    if (!subId) return;

    try {
        const { data } = await axios.get(`/submissions/${subId}/step3`);
        // keep implementing agencies the way you already do
        if (data?.implementing_agencies) {
            proposalFormStore.implementingAgencies = data.implementing_agencies;
        }
        // read proposal_type + concept_id from the submission object
        const pt = data?.submission?.proposal_type;
        const cid = data?.submission?.concept_id;

        if (pt != null) {
            proposalFormStore.formData.step1 = {
                ...(proposalFormStore.formData.step1 || {}),
                proposal_type: pt,
            };
        }
        if (cid != null) {
            proposalFormStore.formData.step1 = {
                ...(proposalFormStore.formData.step1 || {}),
                concept_proposal: cid, // this drives programConceptId
            };
        }
    } catch (e) {
        console.error("[hydrateProgramMetaFromSubmission] Error:", e);
    }
}

async function fetchProgramRowsViaReference() {
    const cid = programConceptId.value;
    if (!cid) {
        programRows.value = [];
        return;
    }
    try {
        isUpdatingProgramRows.value = true;
        const { data } = await axios.get(`/concepts/${cid}/components`);
        programRows.value = extractRows(data);
    } catch (err) {
        console.error("[fetchProgramRowsViaReference] Error:", err);
        Swal.fire({
            icon: "error",
            title: "Failed to refresh data",
            text: "Please try again later.",
        });
    } finally {
        isUpdatingProgramRows.value = false;
    }
}

/* ---------- Project (non-program) loader ---------- */
async function fetchProjectLibBySubmissionId(subId) {
    if (!subId) return;
    const { data } = await axios.get(`/submissions/${subId}/step3`);
    proposalFormStore.updateStep("step3", data.lib);
    proposalFormStore.implementingAgencies = data.implementing_agencies;
}

/* ---------- Lifecycle ---------- */
onMounted(async () => {
  isLoadingStep3.value = true;
  try {
    if (proposalFormStore.submissionId) {
      await hydrateProgramMetaFromSubmission();
    }

    if (isProgram.value) {
      await fetchProgramRows();
    } else {
      await fetchProjectLibBySubmissionId(proposalFormStore.submissionId);
    }
  } catch (err) {
    console.error("Step3 init error:", err);
    Swal.fire({
      icon: "error",
      title: "Failed to load",
      text: "Something went wrong while loading Line-Item Budget data.",
    });
  } finally {
    isLoadingStep3.value = false;
  }
});


/* When we learn the concept id later (after hydration), refetch components */
watch(
  [isProgram, () => proposalFormStore.submissionId],
  async ([nowProgram, subId], [prevNowProgram, prevSubId]) => {
    if (!nowProgram) return;
    if (!subId) return;

    if (subId !== prevSubId || nowProgram !== prevNowProgram) {
      isLoadingStep3.value = true;
      await fetchProgramRows();
      isLoadingStep3.value = false;
    }
  }
);



/* Keep LIB in sync for non-program drafts */
watch(
    () => proposalFormStore.submissionId,
    async (newVal) => {
        if (!newVal) return;

        // If we don’t yet know concept_id, hydrate first (handles program drafts opened directly)
        if (!programConceptId.value) {
            await hydrateProgramMetaFromSubmission();
        }

        if (!isProgram.value) {
            isLoadingStep3.value = true;
            try {
                await fetchProjectLibBySubmissionId(newVal);
            } catch (err) {
                console.error("Failed to load Step 3 data:", err);
                Swal.fire({
                    icon: "error",
                    title: "Error loading LIB",
                    text: "Please try again later.",
                });
            } finally {
                isLoadingStep3.value = false;
                Swal.close();
            }
        } else {
            // program: once hydrated, ensure we have the components
            await fetchProgramRows();
        }
    },
    { immediate: true }
);

/* ---------- Modal/create handling ---------- */
const showEditModal = ref(false);
const isEditingComponent = ref(false);
const selectedComponentConcept = ref(null);

function openCreateComponentProject() {
    // NEW component project (no concept_id / no submission_id yet)
    isEditingComponent.value = false;
    selectedComponentConcept.value = {
        concept_id: null,
        submission_id: null,
    };
    showEditModal.value = true;
}

const editProject = (row, index) => {
    isEditingComponent.value = true;

    proposalFormStore.formData.component = {
        ...(proposalFormStore.formData.component || {}),
        concept_id: row.concept_id,
        submission_id: row.submission_id,
    };
    selectedComponentConcept.value = row;
    showEditModal.value = true;
};

async function closeEditModal() {
    showEditModal.value = false;
    selectedComponentConcept.value = null;
    isEditingComponent.value = false;

    // Refresh rows after closing (so newly saved component shows up)
    if (isProgram.value) {
        await fetchProgramRows();
    }

}


/* ---------- Validation ---------- */
const isBelowThreshold = ref(false);
const isBelowRequiredCounterpart = computed(() => {
    const { totalCounterpart, totalDost } = grandTotals.value;
    if (totalDost === 0) return false;
    return totalCounterpart < 0.15 * totalDost;
});
watch(
    isBelowRequiredCounterpart,
    (val) => {
        isBelowThreshold.value = val;
    },
    { immediate: true }
);

const allComponentsHaveData = computed(() =>
    programRows.value.every((row) => !!row.submission_id)
);

const hasAtLeastTwoComponents = computed(() => {
  if (!isProgram.value) return true; // non-program should not be blocked here
  return programRows.value.length >= 2;
});

function DoneRevision() {
  const id = props.submissionId ?? proposalFormStore.submissionId;
  if (id) {
    window.location.href = `/submissions/${id}/view`;
  } else {
    Swal.fire({
      icon: "error",
      title: "Missing Submission ID",
      text: "Cannot redirect without a valid submission ID.",
    });
  }
}
const componentKey = computed(() => {
  // Force remount when switching between concept-based and standalone
  return `component-${selectedComponentConcept?.concept_id ?? 'standalone'}-${selectedComponentConcept?.submission_id ?? 'new'}`
})


</script>

<template>
    <div>
        <h2 class="text-lg font-bold mb-2">Step 3: Line-Item Budget</h2>
        <hr />

        <div
            v-show="isLoadingStep3"
            class="flex flex-col items-center justify-center py-20"
        >
            <img src="/loading.gif" alt="Loading..." class="w-20 h-20 mb-4" />
            <p class="text-gray-600 text-lg">Loading your data...</p>
        </div>

        <div v-show="!isLoadingStep3">
            <!-- PROGRAM VIEW -->
            <div v-if="isProgram" class="mt-4">
                <div class="flex justify-between items-center mb-3">
                <h3 class="text-xl font-bold">Component Projects</h3>

                <AddnewButton @click="openCreateComponentProject">
                    Add Component Project
                </AddnewButton>
                </div>
                <div
                v-if="isProgram && programRows.length < 2"
                class="bg-yellow-50 border border-yellow-300 p-4 text-medium text-gray-700 rounded mb-4"
                >
                <strong class="block text-red-700 mb-2">
                    ⚠ Please be advised that the program must contain a
                    <strong> minimum of two (2) component projects</strong>.
                    Failure to comply with this requirement may affect the evaluation and approval process.
                </strong>
                </div>


                <div class="rounded shadow relative">
                    <div
                        v-if="isUpdatingProgramRows"
                        class="absolute inset-0 flex flex-col items-center justify-center bg-white bg-opacity-80 z-10"
                    >
                        <img
                            src="/loading.gif"
                            alt="Updating..."
                            class="w-12 h-12 mb-2"
                        />
                        <p class="text-gray-700 font-medium">
                            Updating component project data...
                        </p>
                    </div>

                    <table class="min-w-full border-collapse">
                        <thead>
                            <tr class="bg-blue-200">
                                <th class="text-left p-3 font-semibold">
                                    PROJECT TITLE
                                </th>
                                <!-- <th class="text-right p-3 font-semibold">
                                    CONCEPT ESTIMATED BUDGETARY
                                </th> -->
                                <th class="text-right p-3 font-semibold">
                                    COUNTERPART FUND
                                </th>
                                <th class="text-right p-3 font-semibold">
                                    DOST FUND
                                </th>
                                <th class="text-right p-3 font-semibold">
                                    TOTAL (LINE-ITEM BUDGET/LIB)
                                </th>
                                <th class="text-center p-3 font-semibold">
                                    ACTION
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(row, index) in programRows"
                                :key="row.concept_id ?? index"
                                class="border-b"
                            >
                                <td class="p-3">
                                    <div class="font-medium">
                                        {{
                                            row.title ||
                                            row.project_title ||
                                            "Untitled"
                                        }}
                                    </div>
                                </td>
                                <!-- <td class="p-3 text-right">
                                    {{
                                        peso(
                                            row.lib_total ?? row.total_lib ?? 0
                                        )
                                    }}
                                </td> -->
                                <td class="p-3 text-right">
                                    {{ peso(row.counterpart_total ?? 0) }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ peso(row.dost_total ?? 0) }}
                                </td>
                                <td class="p-3 text-right">
                                    {{
                                        peso(
                                            row.lib_total ?? row.total_lib ?? 0
                                        )
                                    }}
                                </td>
                                <td class="p-3 text-center">
                                    <button
                                        type="button"
                                        class="px-2 py-1 rounded text-blue-600 hover:underline hover:text-blue-800"
                                        @click="editProject(row, index)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="px-2 py-1 rounded text-red-600 hover:underline hover:text-red-800"
                                        @click="
                                            confirmDeleteComponentProject &&
                                                confirmDeleteComponentProject(
                                                    row
                                                )
                                        "
                                    >
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <!-- <tr v-if="programRows.length === 0">
                                <td colspan="6" class="p-6 text-center text-gray-500">
                                    <div class="flex flex-col items-center gap-3">
                                        <div>No component projects found for this program.</div>

                                        <button
                                            type="button"
                                            class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700"
                                            @click="openCreateComponentProject"
                                        >
                                            + Add Component Project
                                        </button>
                                    </div>
                                </td>
                            </tr> -->

                        </tbody>
                    </table>
                </div>

                <div class="mt-4 space-y-1">
                    <div class="text-right">
                        <span class="font-bold text-xl mr-3"
                            >Total Proposed Budget:</span
                        >
                        <span class="font-bold text-xl">{{
                            peso(grandTotals.totalBudget)
                        }}</span>
                    </div>
                    <div class="text-right">
                        <span class="font-bold text-xl mr-3"
                            >Total Proposed Counterpart Fund:</span
                        >
                        <span class="font-bold text-xl">{{
                            peso(grandTotals.totalCounterpart)
                        }}</span>
                    </div>
                    <div class="text-right">
                        <span class="font-bold text-xl mr-3"
                            >Total Proposed DOST Fund:</span
                        >
                        <span class="font-bold text-xl">{{
                            peso(grandTotals.totalDost)
                        }}</span>
                    </div>
                    <div
                        v-if="isBelowRequiredCounterpart"
                        class="bg-red-100 border-l-4 border-red-500 text-black-800 p-4 mt-4 text-sm"
                    >
                        ⚠️ The total Counterpart Fund must be at least
                        <strong>15%</strong> of the total DOST Fund. Please
                        adjust the amounts before proceeding.
                    </div>
                </div>

                <div class="mt-6 flex justify-between">
                    <button
                        @click="handlePrev"
                        type="button"
                        class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700"
                    >
                        ← Back
                    </button>
                    <a href="/dashboard" class="px-4 py-2 border rounded"
                        >Cancel</a
                    >
                    <button
                        type="button"
                        @click="handleNext"
                        :disabled="isBelowRequiredCounterpart || !allComponentsHaveData || !hasAtLeastTwoComponents"
                        class="px-4 py-2 border rounded text-white"
                        :class="isBelowRequiredCounterpart || !allComponentsHaveData || !hasAtLeastTwoComponents
                            ? 'bg-gray-400 cursor-not-allowed'
                            : 'bg-blue-600 hover:bg-blue-700'
                        "
                        >
                        Next →
                    </button>

                </div>

                <div
                    v-if="showEditModal"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50"
                >
                    <div
                        class="bg-white w-[90vw] max-w-6xl rounded-lg shadow-lg overflow-y-auto max-h-[95vh] relative"
                    >
                        <button
                            @click="closeEditModal"
                            class="absolute top-2 right-2 text-gray-500 hover:text-red-600 text-xl"
                        >
                            &times;
                        </button>

                        <FullblownComponentProject
                            :key="`comp-${selectedComponentConcept?.concept_id ?? 'standalone'}-${selectedComponentConcept?.submission_id ?? 'new'}`"
                            :program-id="props.submissionId ?? proposalFormStore.submissionId"
                            :concept-id="selectedComponentConcept?.concept_id ?? null"
                            :submission-id="selectedComponentConcept?.submission_id ?? null"
                            :is-editing="isEditingComponent"
                            :all-users="allUsers"
                        />
                    </div>
                </div>

            </div>

            <!-- PROJECT VIEW -->
            <div v-else>
                <div class="flex justify-between mb-4">
                    <h3 class="text-xl font-bold mb-4">Counterpart</h3>
                </div>

                <CounterpartTable
                    :items="counterparts"
                    @edit="editCounterpart"
                    @delete="deleteCounterpart"
                    @update:isBelowThreshold="isBelowThreshold = $event"
                />
                <CounterpartModal
                    v-model="modalVisible"
                    :formData="selectedCounterpart"
                    @save="saveCounterpart"
                />

                <div class="mt-6 flex justify-between">
                    <button v-if="!isRevisionMode"
                        @click="handlePrev"
                        type="button"
                        class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700"
                    >
                        ← Back
                    </button>

                    <button
                        v-if="!isRevisionMode"  
                        type="submit"
                        @click="handleNext"
                        :disabled="isBelowThreshold"
                        class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700"
                        :class="
                            isBelowThreshold
                                ? 'bg-gray-400 cursor-not-allowed'
                                : 'bg-blue-600 hover:bg-blue-700'
                        "
                    >
                        Next →
                    </button>
                    <button
                        v-if="isRevisionMode"
                        @click="DoneRevision"
                        class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700"
                    >
                        Done Revision
                    </button>


                </div>
            </div>
        </div>
    </div>
</template>
