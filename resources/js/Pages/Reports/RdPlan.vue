<script setup>
import axios from "axios";
import { ref, onMounted, computed, watch } from "vue";
import { usePage, router } from "@inertiajs/vue3";
import Swal from "sweetalert2";


/**
 * Props from Laravel controller (Inertia)
 * Keep it simple (only what this page needs)
 */
const page = usePage();
const props = defineProps({
  authRoleIds: { type: Array, default: () => [] },
  authRoleId: { type: Number, default: 0 },
  bigTickets: { type: Array, default: () => [] },
  pillars: { type: Array, default: () => [] },
  thematicAreas: { type: Array, default: () => [] },
  thematicFocuses: { type: Array, default: () => [] },
  subThematicFocuses: { type: Array, default: () => [] },
  specificFocuses: { type: Array, default: () => [] },

});

const roleId = computed(() => Number(props.authRoleId ?? 0));
const allowedRoles = [1, 3, 15, 16, 17, 18];
const isAllowed = computed(() =>
  props.authRoleIds.some(r => allowedRoles.includes(Number(r)))
);

/**
 * UI state
 */
const projectList = ref([]);
const searchQuery = ref("");
const pagination = ref({ page: 1, lastPage: 1 });

const dropdownOpen = ref(false);
const visibleColumns = ref([
  "project_code",
  "title",
  "pillar_id",
  "big_ticket_id",
  "classification_id",
  "thematic_area_id",
  "thematic_focus_id",
  "sub_thematic_focus_id",
  "specific_focus_id",

  // ✅ NEW (inserted between subfocus and description)
  "implementing_agency",
  "ia_classification",

  // existing NEW columns
  "project_description",
  "budget",
  "source",
  "targets",
  "actions",
]);


const bigTicketOnly = ref(false);
const pillarOnly = ref(false);

/**
 * Columns (match your screenshot)
 */
const columns = [
  { key: "project_code", label: "Project Code", width: "110px" },
  { key: "title", label: "Title", width: "460px" },
  { key: "pillar_id", label: "Pillars", width: "220px" },
  { key: "big_ticket_id", label: "Big Ticket", width: "180px" },
  { key: "classification_id", label: "Project Classifications", width: "220px" },
  { key: "thematic_area_id", label: "Thematic Area", width: "220px" },
  { key: "thematic_focus_id", label: "Thematic Focus", width: "220px" },
  { key: "sub_thematic_focus_id", label: "Sub Thematic Focus", width: "240px" },
  { key: "specific_focus_id", label: "Specific Focus", width: "240px" },


  // ✅ NEW
  { key: "implementing_agency", label: "Implementing Agency", width: "280px" },
  { key: "ia_classification", label: "IA Classification", width: "220px" },

  // existing NEW columns
  { key: "project_description", label: "Project Description", width: "320px" },
  { key: "budget", label: "Budget", width: "160px" },
  { key: "source", label: "Source", width: "220px" },
  { key: "targets", label: "Targets", width: "260px" },
  { key: "actions", label: "Action", width: "120px" }, 
];


const displayedColumns = computed(() =>
  columns.filter((c) => visibleColumns.value.includes(c.key)),
);

function toggleColumn(key) {
  if (visibleColumns.value.includes(key)) {
    visibleColumns.value = visibleColumns.value.filter((k) => k !== key);
  } else {
    visibleColumns.value.push(key);
  }
}

const canExport = computed(() => bigTicketOnly.value || pillarOnly.value);

/**
 * Focus filtering maps
 */
const focusByArea = computed(() => {
  const map = {};
  for (const f of props.thematicFocuses || []) {
    const areaId = Number(f.thematic_area_id);
    (map[areaId] ||= []).push(f);
  }
  return map;
});

const subFocusByFocus = computed(() => {
  const map = {};
  for (const s of props.subThematicFocuses || []) {
    const focusId = Number(s.thematic_focus_id);
    (map[focusId] ||= []).push(s);
  }
  return map;
});

// ✅ Thematic Areas grouped by Pillar (DB driven)
const areasByPillar = computed(() => {
  const map = {};
  for (const a of props.thematicAreas || []) {
    const pid = Number(a.pillars_id);
    (map[pid] ||= []).push(a);
  }
  return map;
});

// ✅ validate row: area must belong to pillar
function validateRowAreaAgainstPillar(p) {
  if (!p.pillar_id || !p.thematic_area_id) return;

  const pillarId = Number(p.pillar_id);
  const areaId = Number(p.thematic_area_id);

  const allowedAreas = areasByPillar.value[pillarId] || [];
  const allowedAreaIds = allowedAreas.map(x => Number(x.thematic_area_id ?? x.id));

  if (!allowedAreaIds.includes(areaId)) {
    // reset invalid selection
    p.thematic_area_id = null;
    p.thematic_focus_id = null;
    p.sub_thematic_focus_id = null;
  }
}

// ✅ get allowed areas for row (used by dropdown)
function getAllowedThematicAreas(p) {
  if (!p.pillar_id) return props.thematicAreas;
  return areasByPillar.value[Number(p.pillar_id)] || [];
}

/**
 * API: fetch projects
 */
async function fetchProjects() {
  try {
    const res = await axios.get("/admin/getProjects", {
      params: {
        page: pagination.value.page,
        search: searchQuery.value,
        has_big_ticket: bigTicketOnly.value ? 1 : 0,
        has_pillar: pillarOnly.value ? 1 : 0,
      },
    });

    projectList.value = res.data.data || [];
    pagination.value = {
      page: Number(res.data.current_page || 1),
      lastPage: Number(res.data.last_page || 1),
    };
  } catch (e) {
    console.error("Error fetching projects:", e);
  }
}

/**
 * API: save dropdown changes
 */
// ✅ NO AUTOSAVE ANYMORE (local-only)
function updateProjectClassification(projectId, column, value) {
  const row = projectList.value.find((p) => String(p.project_code) === String(projectId));
  if (row) row[column] = value ?? null;
}



/**
 * Export
 */
function exportCsv() {
  const url = new URL("/admin/reports/projects.csv", window.location.origin);
  if (searchQuery.value) url.searchParams.set("search", searchQuery.value);
  if (pillarOnly.value) url.searchParams.set("has_pillar", 1);
  if (bigTicketOnly.value) url.searchParams.set("has_big_ticket", 1);
  window.open(url.toString(), "_blank");
}

function exportExcel() {
  const url = new URL("/admin/reports/projects.xlsx", window.location.origin);
  if (searchQuery.value) url.searchParams.set("search", searchQuery.value);
  if (pillarOnly.value) url.searchParams.set("has_pillar", 1);
  if (bigTicketOnly.value) url.searchParams.set("has_big_ticket", 1);
  window.open(url.toString(), "_blank");
}

/**
 * Pagination
 */
function nextPage() {
  if (pagination.value.page < pagination.value.lastPage) {
    pagination.value.page++;
    fetchProjects();
  }
}

function prevPage() {
  if (pagination.value.page > 1) {
    pagination.value.page--;
    fetchProjects();
  }
}

onMounted(() => {
  if (isAllowed.value) fetchProjects();
});

const projectClassifications = [
  { id: 1, name: "1.A. Research and Development" },
  { id: 2, name: "1.B. R&D Results Utilization" },
  { id: 3, name: "1.C. Innovative HRD" },
  { id: 4, name: "1.D. Provision of S&T Services" },
];
const iaClassifications = [
  { id: 2, name: "NGAs (Others)" },
  { id: 1, name: "NGAs (DOST)" },
  { id: 0, name: "NGAs (DOST CO)" },
  { id: 3, name: "NGAs (DOST ROs)" },
  { id: 4, name: "SUCs" },
  { id: 5, name: "Private HEIs" },
  { id: 6, name: "Private/CSOs" },
];

const specificFocusBySubFocus = computed(() => {
  const map = {};
  for (const s of props.specificFocuses || []) {
    const subId = Number(s.sub_focus_id);
    (map[subId] ||= []).push(s);
  }
  return map;
});
function isEditing(p) {
  return p.__editing === true;
}

function enableEdit(p) {
  p.__editing = true;
}

function disableEdit(p) {
  p.__editing = false;
}
async function saveRow(p) {
  try {
    await axios.post("/admin/rdplan/save", {
      proposal_code: p.project_code,
      public_title: p.title,

      pillars_id: p.pillar_id,
      BigTicketUID: p.big_ticket_id,
      classification_id: p.classification_id,
      thematic_area_id: p.thematic_area_id,
      thematic_focus_id: p.thematic_focus_id,
      subthematic_focus_id: p.sub_thematic_focus_id,
      specific_focus_id: p.specific_focus_id, // ✅ correct

      implementing_agency: p.implementing_agency,
      ia_classification: p.ia_classification,
      project_description: p.project_description,
      budget: p.budget,
      fund_source: p.source,
      targets: p.targets,
    });

    p.__editing = false;

    Swal.fire({
      icon: "success",
      title: "Saved!",
      text: "R&D Plan row updated successfully.",
      timer: 1400,
      showConfirmButton: false,
    });
  } catch (e) {
    console.error(e);

    Swal.fire({
      icon: "error",
      title: "Save failed",
      text: "Please check required fields.",
    });
  }
}


</script>

<template>
  Your roles: {{ props.authRoleIds }}

  <!-- ✅ Role Restriction UI -->
  <div v-if="!isAllowed" class="min-h-[60vh] flex items-center justify-center p-6">
    <div class="max-w-xl w-full rounded-2xl border border-red-200 bg-white p-6 shadow-sm">
      <div class="flex items-start gap-3">
        <div class="h-10 w-10 rounded-xl bg-red-50 flex items-center justify-center">
          <svg class="h-5 w-5 text-red-600" viewBox="0 0 24 24" fill="none">
            <path
              d="M12 9v4m0 4h.01M10.3 3.6l-8.6 15A2 2 0 0 0 3.4 21h17.2a2 2 0 0 0 1.7-2.4l-8.6-15a2 2 0 0 0-3.4 0Z"
              stroke="currentColor"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
        </div>
        <div>
          <h2 class="text-lg font-semibold text-zinc-900">Access Denied</h2>
          <p class="mt-1 text-sm text-zinc-600">
            This page is restricted. Allowed roles: <b>1, 3, 15</b>. Your role_id:
            <b>{{ roleId }}</b>
          </p>

          <div class="mt-4 flex gap-2">
            <button
              type="button"
              class="rounded-xl bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800"
              @click="router.visit('/dashboard')"
            >
              Go back
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ✅ Actual Page -->
  <div v-else class="p-6 bg-zinc-50 min-h-screen">
    <div class="p-2">
      <h1 class="text-center text-3xl font-semibold tracking-tight my-4 text-zinc-900">
        DOST R&D Plan
      </h1>
    </div>

    <!-- Top controls -->
    <div
      class="sticky top-0 z-20 mb-4 rounded-xl border border-zinc-200 bg-white/80 px-3 py-3 backdrop-blur supports-[backdrop-filter]:bg-white/60"
    >
      <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <!-- Search -->
        <div class="relative w-full md:w-[34rem]">
          <svg
            class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-zinc-400"
            viewBox="0 0 24 24"
            fill="none"
          >
            <path
              d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"
              stroke="currentColor"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>

          <input
            v-model="searchQuery"
            @input="
              pagination.page = 1;
              fetchProjects();
            "
            class="w-full rounded-xl border border-zinc-300 bg-white pl-9 pr-10 py-2.5 text-sm shadow-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-500"
            placeholder="Search projects…"
          />

          <button
            v-if="searchQuery"
            @click="
              searchQuery = '';
              pagination.page = 1;
              fetchProjects();
            "
            type="button"
            class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex h-6 w-6 items-center justify-center rounded-full text-zinc-500 hover:bg-zinc-100"
            title="Clear search"
          >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none">
              <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            </svg>
          </button>
        </div>

        <!-- Right controls -->
        <div class="flex gap-2 justify-center">
          <!-- Columns -->
          <div class="relative">
            <button
              @click="dropdownOpen = !dropdownOpen"
              class="inline-flex items-center gap-2 rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm shadow-sm hover:bg-zinc-50"
            >
              <span>Columns</span>
              <svg class="h-4 w-4 text-zinc-500 transition-transform" :class="dropdownOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none">
                <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>

            <div
              v-if="dropdownOpen"
              class="absolute right-0 mt-2 w-72 rounded-xl border border-zinc-200 bg-white shadow-xl z-10"
            >
              <div class="max-h-72 overflow-auto p-2">
                <label
                  v-for="column in columns"
                  :key="column.key"
                  class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-zinc-50 select-none cursor-pointer"
                >
                  <input
                    type="checkbox"
                    :checked="visibleColumns.includes(column.key)"
                    @change="toggleColumn(column.key)"
                    class="h-4 w-4 rounded border-zinc-300 text-blue-600 focus:ring-blue-500"
                  />
                  <span class="text-sm text-zinc-800">{{ column.label }}</span>
                </label>
              </div>
              <div class="border-t border-zinc-200 p-2">
                <button
                  @click="dropdownOpen = false"
                  class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700"
                >
                  Done
                </button>
              </div>
            </div>
          </div>

          <!-- Big Ticket toggle -->
          <button
            type="button"
            @click="
              bigTicketOnly = !bigTicketOnly;
              pagination.page = 1;
              fetchProjects();
            "
            :class="[
              'inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm shadow-sm transition',
              bigTicketOnly
                ? 'bg-blue-600 text-white border-blue-600 hover:bg-blue-700'
                : 'bg-white text-zinc-700 border-zinc-300 hover:bg-zinc-50',
            ]"
          >
            <span>Big Ticket</span>
            <span
              class="ml-1 rounded-full px-1.5 text-[10px] leading-5"
              :class="bigTicketOnly ? 'bg-white/20 text-white' : 'bg-blue-50 text-blue-700 border border-blue-200'"
            >
              {{ bigTicketOnly ? "ON" : "OFF" }}
            </span>
          </button>

          <!-- Pillar Tagged toggle -->
          <button
            type="button"
            @click="
              pillarOnly = !pillarOnly;
              pagination.page = 1;
              fetchProjects();
            "
            :class="[
              'inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm shadow-sm transition',
              pillarOnly
                ? 'bg-blue-600 text-white border-blue-600 hover:bg-blue-700'
                : 'bg-white text-zinc-700 border-zinc-300 hover:bg-zinc-50',
            ]"
          >
            <span>Pillar Tagged</span>
            <span
              class="ml-1 rounded-full px-1.5 text-[10px] leading-5"
              :class="pillarOnly ? 'bg-white/20 text-white' : 'bg-blue-50 text-blue-700 border border-blue-200'"
            >
              {{ pillarOnly ? "ON" : "OFF" }}
            </span>
          </button>

          <!-- Export -->
          <div class="inline-flex overflow-hidden rounded-xl border shadow-sm border-zinc-200">
            <!-- <button
              type="button"
              @click="canExport && exportCsv()"
              :disabled="!canExport"
              :class="[
                'inline-flex items-center gap-2 px-3 py-2 text-sm',
                canExport ? 'bg-white hover:bg-blue-50 text-zinc-800' : 'bg-zinc-50 text-zinc-400 cursor-not-allowed',
              ]"
            >
              <span>Export</span>
            </button>  -->
            <div class="w-px bg-zinc-200"></div>
                <button
                  type="button"
                  @click="exportExcel"
                  class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-medium
                         bg-green-600 text-white hover:bg-green-700
                         focus:outline-none focus:ring-4 focus:ring-green-200"
                >
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-4 w-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M12 4v16m8-8H4"
                    />
                  </svg>
                  <span>Export to Excel</span>
                </button>
            </div>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white shadow-sm">
      <table class="min-w-full">
        <thead class="sticky top-0 bg-zinc-50">
          <tr>
            <th
              v-for="column in displayedColumns"
              :key="column.key"
              :style="{ width: column.width }"
              class="px-3 py-2.5 text-left text-[11px] font-semibold bg-blue-600 text-white uppercase tracking-wide border-b border-zinc-200"
            >
              {{ column.label }}
            </th>
          </tr>
        </thead>

        <tbody class="divide-y divide-zinc-100">
          <tr v-for="p in projectList" :key="p.project_code" class="hover:bg-blue-50">
            <td
              v-for="column in displayedColumns"
              :key="column.key"
              :style="{ width: column.width }"
              class="px-3 py-2.5 text-sm text-zinc-900 align-top"
            >
              <!-- Project Code -->
              <template v-if="column.key === 'project_code'">
                {{ p.project_code }}
              </template>

              <!-- Title -->
              <template v-else-if="column.key === 'title'">
                <div class="text-sm leading-snug">
                  {{ p.title }}
                </div>
              </template>

              <!-- Pillars -->
              <template v-else-if="column.key === 'pillar_id'">
                <select
                  v-model="p.pillar_id"
                   :disabled="!isEditing(p)"
                  class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                  @change="
                    async () => {
                      await updateProjectClassification(
                        p.project_code,
                        'pillar_id',
                        p.pillar_id === null || p.pillar_id === '' ? null : Number(p.pillar_id)
                      );

                      p.thematic_area_id = null;
                      p.thematic_focus_id = null;
                      p.sub_thematic_focus_id = null;

                      await updateProjectClassification(p.project_code, 'thematic_area_id', null);
                      await updateProjectClassification(p.project_code, 'thematic_focus_id', null);
                      await updateProjectClassification(p.project_code, 'sub_thematic_focus_id', null);
                    }
                  "
                >
                  <option :value="null">—</option>
                  <option v-for="o in props.pillars" :key="o.id" :value="o.id">
                    {{ o.name }}
                  </option>
                </select>
              </template>

              <!-- Big Ticket -->
              <template v-else-if="column.key === 'big_ticket_id'">
                <select
                  v-model="p.big_ticket_id"
                   :disabled="!isEditing(p)"
                  class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                  @change="
                    updateProjectClassification(
                      p.project_code,
                      'big_ticket_id',
                      p.big_ticket_id === null || p.big_ticket_id === '' ? null : Number(p.big_ticket_id)
                    )
                  "
                >
                  <option :value="null">—</option>
                  <option v-for="o in props.bigTickets" :key="o.id" :value="o.id">
                    {{ o.name }}
                  </option>
                </select>
              </template>

            <!-- Classification (HARDCODED) -->
            <template v-else-if="column.key === 'classification_id'">
            <select
                v-model="p.classification_id"
                 :disabled="!isEditing(p)"
                class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                @change="
                updateProjectClassification(
                    p.project_code,
                    'classification_id',
                    p.classification_id === null || p.classification_id === '' ? null : Number(p.classification_id)
                )
                "
            >
                <option :value="null">—</option>
                <option v-for="o in projectClassifications" :key="o.id" :value="o.id">
                {{ o.name }}
                </option>
            </select>
            </template>


              <!-- Thematic Area -->
              <template v-else-if="column.key === 'thematic_area_id'">
                <select
                  v-model="p.thematic_area_id"
                   :disabled="!isEditing(p)"
                  class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                  @change="
                    async () => {
                      validateRowAreaAgainstPillar(p);

                      await updateProjectClassification(
                        p.project_code,
                        'thematic_area_id',
                        p.thematic_area_id === null || p.thematic_area_id === '' ? null : Number(p.thematic_area_id)
                      );

                      p.thematic_focus_id = null;
                      p.sub_thematic_focus_id = null;
                      await updateProjectClassification(p.project_code, 'thematic_focus_id', null);
                      await updateProjectClassification(p.project_code, 'sub_thematic_focus_id', null);
                    }
                  "
                >
                  <option :value="null">—</option>
                  <option
                    v-for="o in getAllowedThematicAreas(p)"
                    :key="o.thematic_area_id ?? o.id"
                    :value="o.thematic_area_id ?? o.id"
                  >
                    {{ o.name }}
                  </option>
                </select>
              </template>

              <!-- Thematic Focus -->
              <template v-else-if="column.key === 'thematic_focus_id'">
                <select
                  v-model="p.thematic_focus_id"
                  class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                  :disabled="p.thematic_area_id === null || p.thematic_area_id === '' || !isEditing(p)"
                  @change="
                    async () => {
                      await updateProjectClassification(
                        p.project_code,
                        'thematic_focus_id',
                        p.thematic_focus_id === null || p.thematic_focus_id === '' ? null : Number(p.thematic_focus_id)
                      );

                      p.sub_thematic_focus_id = null;
                      await updateProjectClassification(p.project_code, 'sub_thematic_focus_id', null);
                    }
                  "
                >
                  <option :value="null">—</option>
                  <option
                    v-for="o in (focusByArea[Number(p.thematic_area_id)] || [])"
                    :key="o.thematic_focus_id ?? o.id"
                    :value="o.thematic_focus_id ?? o.id"
                  >
                    {{ o.name }}
                  </option>
                </select>
              </template>

            <!-- Sub Thematic Focus -->
            <template v-else-if="column.key === 'sub_thematic_focus_id'">
            <select
                v-model="p.sub_thematic_focus_id"
                class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                :disabled="p.thematic_focus_id === null || p.thematic_focus_id === '' ||  !isEditing(p)"
                @change="
                async () => {
                    await updateProjectClassification(
                    p.project_code,
                    'sub_thematic_focus_id',
                    p.sub_thematic_focus_id === null || p.sub_thematic_focus_id === '' ? null : Number(p.sub_thematic_focus_id)
                    );

                    // ✅ reset specific focus when sub focus changes
                    p.specific_focus_id = null;
                    await updateProjectClassification(p.project_code, 'specific_focus_id', null);
                }
                "
            >
                <option :value="null">—</option>
                <option
                v-for="o in (subFocusByFocus[Number(p.thematic_focus_id)] || [])"
                :key="o.id"
                :value="o.id"
                >
                {{ o.name }}
                </option>
            </select>
            </template>

            <!-- Specific Focus (Dropdown - depends on Sub Thematic Focus) -->
            <template v-else-if="column.key === 'specific_focus_id'">
            <select
                v-model="p.specific_focus_id"
                class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                :disabled="p.sub_thematic_focus_id === null || p.sub_thematic_focus_id === '' ||  !isEditing(p)"
                @change="
                updateProjectClassification(
                    p.project_code,
                    'specific_focus_id',
                    p.specific_focus_id === null || p.specific_focus_id === '' ? null : Number(p.specific_focus_id)
                )
                "
            >
                <option :value="null">—</option>
                <option
                v-for="o in (specificFocusBySubFocus[Number(p.sub_thematic_focus_id)] || [])"
                :key="o.specfic_focus_id"
                :value="o.specfic_focus_id"
                >
                {{ o.name }}
                </option>
            </select>
            </template>

              <!-- ✅ NEW: Implementing Agency -->
            <template v-else-if="column.key === 'implementing_agency'">
                <textarea
                    v-model="p.implementing_agency"
                     :disabled="!isEditing(p)"
                    rows="2"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                    placeholder="Type implementing agency..."
                    @blur="
                    updateProjectClassification(
                        p.project_code,
                        'implementing_agency',
                        (p.implementing_agency ?? '').trim() === '' ? null : String(p.implementing_agency)
                    )
                    "
                />
            </template>
            <!-- ✅ NEW: IA Classification -->
            <template v-else-if="column.key === 'ia_classification'">
            <select
                v-model="p.ia_classification"
                 :disabled="!isEditing(p)"
                class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                @change="
                updateProjectClassification(
                    p.project_code,
                    'ia_classification',
                    p.ia_classification === null || p.ia_classification === '' ? null : Number(p.ia_classification)
                )
                "
            >
                <option :value="null">—</option>
                <option v-for="o in iaClassifications" :key="o.id" :value="o.id">
                {{ o.name }}
                </option>
            </select>
            </template>



              <!-- ✅ NEW: Project Description -->
              <template v-else-if="column.key === 'project_description'">
                <textarea
                  v-model="p.project_description"
                   :disabled="!isEditing(p)"
                  rows="2"
                  class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                  placeholder="Type description..."
                  @blur="
                    updateProjectClassification(
                      p.project_code,
                      'project_description',
                      (p.project_description ?? '').trim() === '' ? null : String(p.project_description)
                    )
                  "
                />
              </template>

              <!-- ✅ NEW: Budget -->
                <template v-else-if="column.key === 'budget'">
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    v-model="p.budget"
                    :disabled="!isEditing(p)"
                    class="w-[200px] rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                    placeholder="0.00"
                />
                </template>


              <!-- ✅ NEW: Source -->
              <template v-else-if="column.key === 'source'">
                <select
                  v-model="p.source"
                   :disabled="!isEditing(p)"
                  class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                  @change="
                    updateProjectClassification(
                      p.project_code,
                      'source',
                      p.source === null || p.source === '' ? null : Number(p.source)
                    )
                  "
                >
                  <option :value="null">—</option>
                  <option :value="0">DOST GIA</option>
                  <option :value="1">DOST GAA</option>
                  <option :value="2">External Fund</option>
                </select>
              </template>

              <!-- ✅ NEW: Targets -->
              <template v-else-if="column.key === 'targets'">
                <textarea
                  v-model="p.targets"
                   :disabled="!isEditing(p)"
                  class="w-full rounded-lg border border-zinc-300 bg-white px-2 py-1.5 text-sm outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400"
                  placeholder="Type targets..."
                  @blur="
                    updateProjectClassification(
                      p.project_code,
                      'targets',
                      (p.targets ?? '').trim() === '' ? null : String(p.targets)
                    )
                  "
                />
              </template>

              <template v-else-if="column.key === 'actions'">
                <div class="flex gap-2">
                    <button
                    v-if="!isEditing(p)"
                    @click="enableEdit(p)"
                    class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700"
                    >
                    Edit
                    </button>

                    <button
                    v-else
                    @click="saveRow(p)"
                    class="rounded-lg bg-green-600 px-3 py-1.5 text-xs text-white hover:bg-green-700"
                    >
                    Save
                    </button>
                </div>
            </template>

            </td>
          </tr>
          

          <tr v-if="projectList.length === 0">
            <td :colspan="displayedColumns.length" class="px-4 py-10 text-center text-sm text-zinc-500">
              No projects found.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex items-center justify-between">
      <div class="text-xs text-zinc-600">
        Page <b>{{ pagination.page }}</b> of <b>{{ pagination.lastPage }}</b>
      </div>

      <div class="flex gap-2">
        <button
          class="rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm hover:bg-zinc-50 disabled:opacity-40"
          :disabled="pagination.page <= 1"
          @click="prevPage"
        >
          Prev
        </button>
        <button
          class="rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm hover:bg-zinc-50 disabled:opacity-40"
          :disabled="pagination.page >= pagination.lastPage"
          @click="nextPage"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>
