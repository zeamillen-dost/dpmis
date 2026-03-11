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
  submissionId: { type: Number, default: null },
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
const saveCounterpart = () => {
  modalVisible.value = false;
};
const deleteCounterpart = () => {};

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

const programConceptId = computed(
  () =>
    proposalFormStore.formData?.step1?.concept_proposal ??
    proposalFormStore.selectedConcept?.concept?.concept_id ??
    proposalFormStore.formData?.step2b?.concept_id ??
    proposalFormStore.formData?.component?.concept_id ??
    null
);

async function fetchProgramRows() {
  const parentSubmissionId = props.submissionId ?? proposalFormStore.submissionId;
  if (!parentSubmissionId) {
    programRows.value = [];
    componentMissingMap.value = {};
    return;
  }

  try {
    isUpdatingProgramRows.value = true;
    const { data } = await axios.get(`/submissions/${parentSubmissionId}/components`);
    programRows.value = extractRows(data);

    // ✅ IMPORTANT: refresh missing-year validation after refreshing rows
    await refreshComponentYearValidation();
  } catch (err) {
    console.error("[fetchProgramRows] Error:", err);
    Swal.fire({
      icon: "error",
      title: "Failed to refresh data",
      text: "Please try again later.",
    });
  } finally {
    isUpdatingProgramRows.value = false;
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
  const tBudget = programRows.value.reduce((s, r) => s + (Number(r.lib_total) || 0), 0);
  const tCounter = programRows.value.reduce((s, r) => s + (Number(r.counterpart_total) || 0), 0);
  const tDost = programRows.value.reduce((s, r) => s + (Number(r.dost_total) || 0), 0);
  return { totalBudget: tBudget, totalCounterpart: tCounter, totalDost: tDost };
});

function extractRows(payload) {
  if (Array.isArray(payload)) return payload;
  if (payload?.rows && Array.isArray(payload.rows)) return payload.rows;
  if (payload?.components && Array.isArray(payload.components)) return payload.components;
  if (payload?.data && Array.isArray(payload.data)) return payload.data;
  return [];
}

/* If we enter directly on Step 3, hydrate proposal_type + concept_id from submission */
async function hydrateProgramMetaFromSubmission() {
  const subId = proposalFormStore.submissionId;
  if (!subId) return;

  try {
    const { data } = await axios.get(`/submissions/${subId}/step3`);
    if (data?.implementing_agencies) {
      proposalFormStore.implementingAgencies = data.implementing_agencies;
    }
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
        concept_proposal: cid,
      };
    }
  } catch (e) {
    console.error("[hydrateProgramMetaFromSubmission] Error:", e);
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

/* Keep LIB in sync */
watch(
  () => proposalFormStore.submissionId,
  async (newVal) => {
    if (!newVal) return;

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
  isEditingComponent.value = false;
  selectedComponentConcept.value = {
    concept_id: null,
    submission_id: null,
    proposal_type: resolvedComponentProposalType.value,
  };
  showEditModal.value = true;
}
const editProject = (row) => {
  isEditingComponent.value = true;

  const forcedType =
    Number(row.proposal_type || 0) || resolvedComponentProposalType.value;

  proposalFormStore.formData.component = {
    ...(proposalFormStore.formData.component || {}),
    concept_id: row.concept_id,
    submission_id: row.submission_id,
    proposal_type: forcedType,
  };

  selectedComponentConcept.value = {
    ...row,
    proposal_type: forcedType,
  };

  showEditModal.value = true;
};

async function closeEditModal() {
  showEditModal.value = false;
  selectedComponentConcept.value = null;
  isEditingComponent.value = false;

  // ✅ ALWAYS refresh rows + year validation after closing component modal
  if (isProgram.value) {
    await fetchProgramRows(); // includes refreshComponentYearValidation()
  }
}

/* ---------- Validation ---------- */
const isBelowThreshold = ref(false);

const hasZeroYearTotal = ref(false);
const missingYears = ref([]);

const isBelowRequiredCounterpart = computed(() => {
  const { totalCounterpart, totalDost } = grandTotals.value;
  if (totalDost === 0) return false;
  return totalCounterpart < 0.15 * totalDost;
});

const allComponentsHaveData = computed(() => programRows.value.every((row) => !!row.submission_id));

const hasAtLeastTwoComponents = computed(() => {
  if (!isProgram.value) return true;
  return programRows.value.length >= 2;
});

/* ---------- Year total validation helpers (FIXED) ---------- */
function toNumber(v) {
  if (v == null) return NaN;
  if (typeof v === "number") return v;
  const s = String(v).replace(/₱/g, "").replace(/,/g, "").trim();
  const n = parseFloat(s);
  return Number.isFinite(n) ? n : NaN;
}

function normalizeLibRows(raw) {
  if (!raw) return [];
  if (Array.isArray(raw)) return raw;

  // sometimes backend wraps it
  if (raw?.rows && Array.isArray(raw.rows)) return raw.rows;
  if (raw?.lib && Array.isArray(raw.lib)) return raw.lib;

  return Object.values(raw || {});
}

function yearRowTotal(row) {
  // ✅ 1) Prefer explicit totals from backend (common in your step3 payload)
  const direct =
    toNumber(row?.total) ??
    toNumber(row?.lib_total) ??
    toNumber(row?.total_lib) ??
    toNumber(row?.total_amount) ??
    toNumber(row?.year_total);

  if (Number.isFinite(direct)) return direct;

  const dost = toNumber(row?.dost_total);
  const cp = toNumber(row?.counterpart_total);
  if (Number.isFinite(dost) || Number.isFinite(cp)) {
    return (Number.isFinite(dost) ? dost : 0) + (Number.isFinite(cp) ? cp : 0);
  }

  // ✅ 2) Fallback: sum items if present
  const items = Array.isArray(row?.items) ? row.items : [];
  return items.reduce((sum, i) => {
    const isCp = Number(i.counterpart_agency_id) > 0;
    const amt = isCp ? toNumber(i.counterpart_amount ?? i.amount) : toNumber(i.amount);
    return sum + (Number.isFinite(amt) ? amt : 0);
  }, 0);
}

function computeMissingYearsFromLib(libRows) {
  const rows = normalizeLibRows(libRows);

  if (!rows.length) {
    return { hasZero: true, missing: ["(No budget years found)"] };
  }

  const missing = [];
  rows.forEach((r, idx) => {
    const label = r?.cyear || r?.yearLabel || r?.year || `Year ${idx + 1}`;
    const total = yearRowTotal(r);
    if (!Number.isFinite(total) || total <= 0) missing.push(label);
  });

  return { hasZero: missing.length > 0, missing };
}

/* ---------- PROGRAM: validate component years ---------- */
const componentMissingMap = ref({});
const isValidatingComponentYears = ref(false);

async function refreshComponentYearValidation() {
  if (!isProgram.value) {
    componentMissingMap.value = {};
    return;
  }

  const rows = programRows.value.filter((r) => r.submission_id);
  if (!rows.length) {
    componentMissingMap.value = {};
    return;
  }

  isValidatingComponentYears.value = true;

  try {
    const results = await Promise.all(
      rows.map(async (r) => {
        try {
          const { data } = await axios.get(`/submissions/${r.submission_id}/step3`);
          const lib = data?.lib ?? data?.lib_rows ?? data?.rows ?? [];
          const res = computeMissingYearsFromLib(lib);
          return [String(r.submission_id), res];
        } catch (e) {
          console.error("Component LIB validation failed:", r.submission_id, e);
          return [String(r.submission_id), { hasZero: true, missing: ["(Failed to load LIB)"] }];
        }
      })
    );

    const map = {};
    results.forEach(([sid, res]) => (map[sid] = res));
    componentMissingMap.value = map;
  } finally {
    isValidatingComponentYears.value = false;
  }
}

const programMissingSummary = computed(() => {
  return programRows.value
    .filter((r) => r.submission_id && componentMissingMap.value[String(r.submission_id)]?.hasZero)
    .map((r) => ({
      submission_id: r.submission_id,
      title: r.title || r.project_title || "Untitled",
      missing: componentMissingMap.value[String(r.submission_id)]?.missing || [],
    }));
});

const hasAnyComponentZeroYearTotal = computed(() => programMissingSummary.value.length > 0);

const disableProgramNext = computed(() => {
  return (
    isUpdatingProgramRows.value ||
    isValidatingComponentYears.value ||
    isBelowRequiredCounterpart.value ||
    !allComponentsHaveData.value ||
    !hasAtLeastTwoComponents.value ||
    hasAnyComponentZeroYearTotal.value
  );
});

/* NON-PROGRAM year check (still ok) */
watch(
  () => proposalFormStore.formData.step3,
  (raw) => {
    if (isProgram.value) return;
    const res = computeMissingYearsFromLib(raw);
    hasZeroYearTotal.value = res.hasZero;
    missingYears.value = res.missing;
  },
  { deep: true, immediate: true }
);

/* ✅ HARD GUARD for Next */
function handleNext() {
  if (isProgram.value) {
    if (disableProgramNext.value) {
      // optional: popup so user knows why
      if (hasAnyComponentZeroYearTotal.value) {
        Swal.fire({
          icon: "warning",
          title: "Budget incomplete",
          html: `Please complete the missing budget year(s) before proceeding.`,
        });
      }
      return;
    }
  } else {
    if (isBelowThreshold.value || hasZeroYearTotal.value) return;
  }

  emit("next");
}

function DoneRevision() {
  const id = props.submissionId ?? proposalFormStore.submissionId;
  if (id) window.location.href = `/submissions/${id}/view`;
  else {
    Swal.fire({
      icon: "error",
      title: "Missing Submission ID",
      text: "Cannot redirect without a valid submission ID.",
    });
  }
}

const resolvedComponentProposalType = computed(() => {
  const rowType = Number(selectedComponentConcept.value?.proposal_type || 0);
  if (rowType) return rowType;

  const parentType = Number(proposalType.value || 0);

  if (parentType === 1) return 2; // R&D Program -> R&D Project
  if (parentType === 3) return 4; // Non-R&D Program -> Non-R&D Project
  if (parentType === 5) return 6; // Startup Program -> Startup Project

  return parentType;
});

</script>

<template>
  <div>
    <h2 class="text-lg font-bold mb-2">Step 3: Line-Item Budget</h2>
    <hr />

    <div v-show="isLoadingStep3" class="flex flex-col items-center justify-center py-20">
      <img src="/loading.gif" alt="Loading..." class="w-20 h-20 mb-4" />
      <p class="text-gray-600 text-lg">Loading your data...</p>
    </div>

    <div v-show="!isLoadingStep3">
      <!-- PROGRAM VIEW -->
      <div v-if="isProgram" class="mt-4">
        <div class="flex justify-between items-center mb-3">
          <h3 class="text-xl font-bold">Component Projects</h3>
          <AddnewButton @click="openCreateComponentProject">Add Component Project</AddnewButton>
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
            <img src="/loading.gif" alt="Updating..." class="w-12 h-12 mb-2" />
            <p class="text-gray-700 font-medium">Updating component project data...</p>
          </div>

          <table class="min-w-full border-collapse">
            <thead>
              <tr class="bg-blue-200">
                <th class="text-left p-3 font-semibold">PROJECT TITLE</th>
                <th class="text-right p-3 font-semibold">COUNTERPART FUND</th>
                <th class="text-right p-3 font-semibold">DOST FUND</th>
                <th class="text-right p-3 font-semibold">TOTAL (LINE-ITEM BUDGET/LIB)</th>
                <th class="text-center p-3 font-semibold">ACTION</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, index) in programRows" :key="row.concept_id ?? index" class="border-b">
                <td class="p-3">
                  <div class="font-medium">{{ row.title || row.project_title || "Untitled" }}</div>
                </td>
                <td class="p-3 text-right">{{ peso(row.counterpart_total ?? 0) }}</td>
                <td class="p-3 text-right">{{ peso(row.dost_total ?? 0) }}</td>
                <td class="p-3 text-right">{{ peso(row.lib_total ?? row.total_lib ?? 0) }}</td>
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
                    @click="confirmDeleteComponentProject && confirmDeleteComponentProject(row)"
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
            <span class="font-bold text-xl mr-3">Total Proposed Budget:</span>
            <span class="font-bold text-xl">{{ peso(grandTotals.totalBudget) }}</span>
          </div>
          <div class="text-right">
            <span class="font-bold text-xl mr-3">Total Proposed Counterpart Fund:</span>
            <span class="font-bold text-xl">{{ peso(grandTotals.totalCounterpart) }}</span>
          </div>
          <div class="text-right">
            <span class="font-bold text-xl mr-3">Total Proposed DOST Fund:</span>
            <span class="font-bold text-xl">{{ peso(grandTotals.totalDost) }}</span>
          </div>

          <div
            v-if="isBelowRequiredCounterpart"
            class="bg-red-100 border-l-4 border-red-500 text-black-800 p-4 mt-4 text-sm"
          >
            ⚠️ The total Counterpart Fund must be at least <strong>15%</strong> of the total DOST Fund.
            Please adjust the amounts before proceeding.
          </div>
        </div>

        <!-- ✅ NICER NOTE -->
        <div
          v-if="hasAnyComponentZeroYearTotal"
          class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4"
        >
          <div class="flex items-start gap-3">
            <div class="text-amber-700 text-lg">⚠️</div>
            <div class="flex-1">
              <div class="font-semibold text-amber-900">Budget incomplete</div>
              <div class="text-sm text-amber-800 mt-1">
                Add at least one budget item to the missing year(s) below. <strong>Next</strong> will stay disabled until completed.
              </div>

              <ul class="mt-3 space-y-3">
                <li v-for="c in programMissingSummary" :key="c.submission_id" class="text-sm">
                  <div class="font-semibold text-gray-900">{{ c.title }}</div>

                  <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="text-amber-900">Missing:</span>
                    <span class="flex flex-wrap gap-2">
                      <span
                        v-for="y in c.missing"
                        :key="`${c.submission_id}-${y}`"
                        class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-200 text-amber-900 text-xs"
                      >
                        {{ y }}
                      </span>
                    </span>
                  </div>
                </li>
              </ul>

              <div v-if="isValidatingComponentYears" class="text-xs text-amber-700 mt-3">
                Checking component budget years…
              </div>
            </div>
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

          <a href="/dashboard" class="px-4 py-2 border rounded">Cancel</a>

          <button
            type="button"
            @click="handleNext"
            :disabled="disableProgramNext"
            class="px-4 py-2 border rounded text-white"
            :class="disableProgramNext ? 'bg-gray-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'"
          >
            Next →
          </button>
        </div>

        <div
          v-if="showEditModal"
          class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50"
        >
          <div class="bg-white w-[90vw] max-w-6xl rounded-lg shadow-lg overflow-y-auto max-h-[95vh] relative">
            <button
              @click="closeEditModal"
              class="absolute top-2 right-2 text-gray-500 hover:text-red-600 text-xl"
            >
              &times;
            </button>

<FullblownComponentProject
  :key="`comp-${selectedComponentConcept?.concept_id ?? 'standalone'}-${selectedComponentConcept?.submission_id ?? 'new'}-${resolvedComponentProposalType}`"
  :program-id="props.submissionId ?? proposalFormStore.submissionId"
  :concept-id="selectedComponentConcept?.concept_id ?? null"
  :submission-id="selectedComponentConcept?.submission_id ?? null"
  :component-proposal-type="resolvedComponentProposalType"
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
          :submissionId="props.submissionId ?? proposalFormStore.submissionId"
          :revisionId="props.revisionId"
          :isRevisionMode="props.isRevisionMode"
          :isLoadingLib="props.isLoadingLib"
          @update:isBelowThreshold="isBelowThreshold = $event"
          @update:hasZeroYearTotal="hasZeroYearTotal = $event"
          @update:missingYears="missingYears = $event"
        />

        <CounterpartModal v-model="modalVisible" :formData="selectedCounterpart" @save="saveCounterpart" />

        <div class="mt-6 flex justify-between">
          <button
            v-if="!isRevisionMode"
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
            :disabled="isBelowThreshold || hasZeroYearTotal"
            class="px-4 py-2 border rounded text-white"
            :class="(isBelowThreshold || hasZeroYearTotal) ? 'bg-gray-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'"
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