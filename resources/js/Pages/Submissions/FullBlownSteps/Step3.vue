<script setup>
import { ref, watch, computed, onMounted } from "vue";
import axios from "axios";
import CounterpartTable from "./CounterpartTable.vue";
import CounterpartModal from "./CounterpartModal.vue";
import FullblownComponentProject from "./fullblownComponentProject.vue";
import Swal from "sweetalert2";
import { useProposalFormStore } from "@/stores/proposalFormStore";

const proposalFormStore = useProposalFormStore();
const emit = defineEmits(["update:modelValue", "next", "prev"]);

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
    if (data.id) {
        // update logic
    } else {
        // add logic
    }
    modalVisible.value = false;
};
const deleteCounterpart = (id) => {
    // delete logic
};

function handleNext() {
    emit("next");
}
function handlePrev() {
    emit("prev");
}

/* ---------- Program / Project detection ---------- */
/** Use ALL possible fallbacks so drafts render correctly */
const proposalType = computed(() =>
    Number(
        // most reliable when coming from step 1
        proposalFormStore.formData?.step1?.proposal_type ??
            // step2b holds it in some flows
            proposalFormStore.formData?.step2b?.proposal_type ??
            // component edit flows often carry it here
            proposalFormStore.formData?.component?.proposal_type ??
            // endorsed concept fallback
            proposalFormStore.selectedConcept?.concept?.proposal_type ??
            0
    )
);

/** Program types are 1,3,5 */
const isProgram = computed(() => [1, 3, 5].includes(proposalType.value));

/** Robust way to get the concept_id for program component lookup */
const programConceptId = computed(
    () =>
        // endorsed concept (most common when the user picked one)
        proposalFormStore.selectedConcept?.concept?.concept_id ??
        // component form after save/open
        proposalFormStore.formData?.component?.concept_id ??
        // step2b hydration
        proposalFormStore.formData?.step2b?.concept_id ??
        // sometimes stored in a “main” section
        proposalFormStore.formData?.main?.concept_id ??
        null
);

/* ---------- Program rows (for program view) ---------- */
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

async function fetchProgramRowsViaReference() {
    const cid = programConceptId.value;
    if (!cid) {
        programRows.value = [];
        return;
    }
    try {
        isUpdatingProgramRows.value = true;
        const { data } = await axios.get(`/concepts/${cid}/components`);
        programRows.value = data.rows ?? [];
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

/* ---------- Project (non-program) load ---------- */
async function fetchProjectLibBySubmissionId(subId) {
    if (!subId) return;
    const { data } = await axios.get(`/submissions/${subId}/step3`);
    proposalFormStore.updateStep("step3", data.lib);
    proposalFormStore.implementingAgencies = data.implementing_agencies;
}

/* ---------- Lifecycle ---------- */
onMounted(async () => {
    console.time("[STEP3] init");
    isLoadingStep3.value = true;
    try {
        if (isProgram.value) {
            await fetchProgramRowsViaReference();
        } else {
            const subId = proposalFormStore.submissionId;
            if (subId) await fetchProjectLibBySubmissionId(subId);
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
        console.timeEnd("[STEP3] init");
    }
});

/* When proposalType flips to a Program later (e.g., after hydration), refetch */
watch(isProgram, async (now) => {
    if (now) {
        isLoadingStep3.value = true;
        await fetchProgramRowsViaReference();
        isLoadingStep3.value = false;
    }
});

/* If the concept id becomes known later, and we ARE a program, fetch rows */
watch(programConceptId, async (cid) => {
    if (cid && isProgram.value) {
        isLoadingStep3.value = true;
        await fetchProgramRowsViaReference();
        isLoadingStep3.value = false;
    }
});

/* Keep project LIB in sync for non-program drafts */
watch(
    () => proposalFormStore.submissionId,
    async (newVal) => {
        if (newVal && !isProgram.value) {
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
        }
    },
    { immediate: true }
);

/* ---------- Modal/edit handling ---------- */
const showEditModal = ref(false);
const isEditingComponent = ref(false);
const selectedComponentConcept = ref(null);

const editProject = (row, index) => {
    // Make sure the form sees ids
    proposalFormStore.formData.component = {
        ...(proposalFormStore.formData.component || {}),
        concept_id: row.concept_id,
        submission_id: row.submission_id,
    };
    selectedComponentConcept.value = row;

    console.log("[STEP3] Opening edit modal with:", {
        index,
        concept_id: row.concept_id,
        submission_id: row.submission_id,
    });

    showEditModal.value = true;
};

function closeEditModal() {
    showEditModal.value = false;
    selectedComponentConcept.value = null;
    isEditingComponent.value = false;
}

async function handleComponentSaved() {
    showEditModal.value = false;
    selectedComponentConcept.value = null;
    await fetchProgramRowsViaReference();
}

/* ---------- Validation flags ---------- */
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
                </div>

                <div class="rounded shadow relative">
                    <!-- Updating overlay -->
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
                                <th class="text-right p-3 font-semibold">
                                    CONCEPT ESTIMATED BUDGETARY
                                </th>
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
                                :key="row.concept_id"
                                class="border-b"
                            >
                                <td class="p-3">
                                    <div class="font-medium">
                                        {{ row.title || "Untitled" }}
                                    </div>
                                </td>
                                <td class="p-3 text-right">
                                    {{ peso(row.lib_total) }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ peso(row.counterpart_total) }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ peso(row.dost_total) }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ peso(row.lib_total) }}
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
                        type="submit"
                        @click="handleNext"
                        :disabled="
                            isBelowRequiredCounterpart || !allComponentsHaveData
                        "
                        class="px-4 py-2 border rounded text-white"
                        :class="
                            isBelowRequiredCounterpart || !allComponentsHaveData
                                ? 'bg-gray-400 cursor-not-allowed'
                                : 'bg-blue-600 hover:bg-blue-700'
                        "
                    >
                        Next →
                    </button>
                </div>

                <!-- MODAL WRAPPER -->
                <div
                    v-if="showEditModal"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50"
                >
                    <div
                        class="bg-white w-[90vw] max-w-6xl rounded-lg shadow-lg overflow-y-auto max-h-[95vh] relative"
                    >
                        <!-- Close Button -->
                        <button
                            @click="showEditModal = false"
                            class="absolute top-2 right-2 text-gray-500 hover:text-red-600 text-xl"
                        >
                            &times;
                        </button>

                        <!-- FullblownComponentProject form -->
                        <FullblownComponentProject
                            :concept-id="selectedComponentConcept?.concept_id"
                            :submission-id="
                                selectedComponentConcept?.submission_id
                            "
                            :is-editing="true"
                            @close="showEditModal = false"
                            @component-saved="handleComponentSaved"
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
                </div>
            </div>
        </div>
    </div>
</template>
