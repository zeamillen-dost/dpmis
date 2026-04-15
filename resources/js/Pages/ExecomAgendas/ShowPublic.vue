<template>
    <div class="space-y-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto mt-10">
        <!-- ===== Page Header / Preface (TOP) ===== -->
        <div class="p-5 sm:p-6 rounded-2xl shadow bg-white ring-1 ring-black/5">
            <div
                class="flex items-start justify-between gap-4 mb-4"
                v-if="canEdit"
            >
                <div>
                    <h3 class="text-xl font-semibold tracking-tight">
                        Meeting Header & Preface
                    </h3>
                    <p class="text-sm text-zinc-500">
                        Add the meeting title, subtitle, and preface bullets
                        shown in the preview.
                    </p>
                </div>
                <div class="hidden sm:flex items-center gap-2">
                    <button class="chip" @click="addPrefaceItem">
                        Add preface item
                    </button>
                </div>
            </div>

            <!-- Title + subtitle -->
            <div class="grid gap-3 sm:grid-cols-2 mb-4" v-if="canEdit">
                <textarea
                    v-model="header.title"
                    class="textarea"
                    rows="2"
                    placeholder="Main title (e.g., DOST-GIA EXECOM Meeting R2025-09)"
                />
                <textarea
                    v-model="header.subtitle"
                    class="textarea"
                    rows="2"
                    placeholder="Subtitle (e.g., 1 Aug 2025; 9:00 AM; OSEC Conference Room; DOST Main Building)"
                />
            </div>

            <!-- Preface list -->
            <div class="mt-4" v-if="canEdit">
                <div class="flex items-center justify-between mb-3 sm:mb-2">
                    <h4 class="font-semibold">Preface items</h4>
                    <button class="chip sm:hidden" @click="addPrefaceItem">
                        Add item
                    </button>
                </div>

                <div
                    v-for="p in header.preface"
                    :key="p.id"
                    class="grid gap-2 sm:gap-3 sm:grid-cols-6 items-start mb-2"
                >
                    <input
                        v-model="p.label"
                        class="input sm:col-span-1"
                        placeholder="Label (e.g., A.)"
                    />
                    <textarea
                        v-model="p.text"
                        class="textarea sm:col-span-4"
                        rows="2"
                        placeholder="Text (e.g., Approval of the Provisional Agenda ...)"
                    />
                    <button
                        class="chip danger sm:col-span-1"
                        @click="removePrefaceItem(p.id)"
                    >
                        Remove
                    </button>
                </div>

                <!-- Closing row -->
                <div class="grid gap-2 sm:gap-3 sm:grid-cols-6 items-start">
                    <input
                        v-model="header.closing.label"
                        class="input sm:col-span-1"
                        placeholder="E."
                    />
                    <textarea
                        v-model="header.closing.text"
                        class="textarea sm:col-span-5"
                        rows="2"
                        placeholder="Adjournment of the DOST-GIA EXECOM Meeting (5:00 PM)"
                    />
                </div>
            </div>

            <!-- Preview -->
            <div class="mt-5 rounded-xl border p-4 sm:p-5 bg-zinc-50/60">
                <h1
                    class="text-2xl sm:text-3xl font-extrabold text-indigo-700 leading-tight text-center"
                >
                    {{ header.title || "—" }}
                </h1>
                <p
                    class="text-base sm:text-lg font-semibold text-indigo-700 mt-1 text-center mb-10"
                >
                    {{ header.subtitle || "—" }}
                </p>
                <ul class="mt-3 space-y-1.5 text-sm sm:text-base">
                    <li v-for="p in header.preface" :key="p.id">
                        <span class="font-bold">{{ p.label }}</span>
                        <span class="align-middle"> {{ p.text }}</span>
                    </li>
                    <li>
                        <span class="font-bold">{{ header.closing.label }}</span>
                        <span class="align-middle">
                            {{ header.closing.text }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- ===== Table Toolbar ===== -->
        <div
            v-if="canEdit"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <div class="flex flex-wrap gap-2">
                <button class="btn" @click="openSectionDialog()">
                    Add Section
                </button>
                <button class="btn btn-ghost" @click="loadSample">
                    Load Sample
                </button>
            </div>

            <div class="text-sm text-zinc-500">
                Use the buttons inside each section or row to insert items from
                top, bottom, above, or below.
            </div>
        </div>

        <!-- ===== Table ===== -->
        <div
            class="rounded-2xl shadow ring-1 ring-black/5 overflow-hidden bg-white"
        >
            <div>
                <table class="min-w-full border-collapse table-fixed">
                    <thead class="sticky top-0 z-10 shadow-sm">
                        <tr class="bg-white">
                            <th class="th2 w-14">No.</th>
                            <th class="th2 w-48">Target Time</th>
                            <th class="th2">Program / Project</th>
                            <th class="th2">
                                Nature of Request / S&amp;T Field / Function
                            </th>
                            <th class="th2 w-64">
                                Implementing / Monitoring Agency
                            </th>
                            <th class="th2 w-36">Status</th>
                            <th class="th2 w-56" v-if="canEdit">Actions</th>
                        </tr>
                    </thead>

                    <tbody v-if="sections.length">
                        <template v-for="section in sections" :key="section.id">
                            <!-- Section header row -->
                            <tr>
                                <td :colspan="tableColspan" class="p-0">
                                    <div
                                        :class="headerClass(section.color)"
                                        :style="headerStyle(section.color)"
                                        class="p-4 sm:p-5 font-semibold tracking-wide section-head"
                                    >
                                        <div class="section-head-inner">
                                            <div class="section-head-spacer"></div>

                                            <div class="section-head-title">
                                                {{ section.title }}
                                            </div>

                                            <div
                                                class="section-head-actions"
                                                v-if="canEdit"
                                            >
                                                <button
                                                    class="chip ghost"
                                                    @click="startEditSection(section)"
                                                    title="Edit section"
                                                >
                                                    Edit
                                                </button>

                                                <button
                                                    v-if="!section.divider"
                                                    class="chip ghost"
                                                    @click="openAddRow(section.id, 'top')"
                                                    title="Add row to top"
                                                >
                                                    Add Top
                                                </button>

                                                <button
                                                    v-if="!section.divider"
                                                    class="chip ghost"
                                                    @click="openAddRow(section.id, 'bottom')"
                                                    title="Add row to bottom"
                                                >
                                                    Add Bottom
                                                </button>

                                                <button
                                                    class="chip danger"
                                                    @click="removeSection(section.id)"
                                                    title="Remove section"
                                                >
                                                    Remove
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Divider-only notice -->
                            <tr v-if="section.divider" class="bg-white">
                                <td
                                    class="td2 text-zinc-500 italic text-center"
                                    :colspan="tableColspan"
                                >
                                    Divider section
                                </td>
                            </tr>

                            <!-- Data rows -->
                            <tr
                                v-for="(row, rIdx) in section.rows"
                                :key="row.id"
                                class="agenda-row"
                                :class="rowBgClass(row.bg)"
                                :style="rowBgStyle(row.bg)"
                            >
                                <td class="td2 text-center">
                                    {{ rowNumber(section.id, rIdx) }}
                                </td>

                                <td class="td2 font-medium">
                                    <div class="row-text" :title="row.time">
                                        {{ row.time }}
                                    </div>
                                </td>

                                <td class="td2">
                                    <div class="row-text" :title="row.program">
                                        {{ row.program }}
                                    </div>
                                </td>

                                <td class="td2">
                                    <div class="row-text" :title="row.nature">
                                        {{ row.nature }}
                                    </div>
                                </td>

                                <td class="td2">
                                    <div class="row-text" :title="row.agency">
                                        {{ row.agency }}
                                    </div>
                                </td>

                                <td class="td2 text-center align-middle">
                                    <span
                                        :class="statusPill(row.status)"
                                        class="status-pill"
                                    >
                                        {{ row.status || "—" }}
                                    </span>
                                </td>

                                <td class="td2" v-if="canEdit">
                                    <div
                                        class="flex flex-wrap gap-2 justify-center"
                                    >
                                        <button
                                            class="btn-mini"
                                            @click="openAddRow(section.id, 'above', row.id)"
                                            title="Add row above"
                                        >
                                            + Above
                                        </button>
                                        <button
                                            class="btn-mini"
                                            @click="openAddRow(section.id, 'below', row.id)"
                                            title="Add row below"
                                        >
                                            + Below
                                        </button>
                                        <button
                                            class="btn-mini"
                                            @click="openEditRow(section.id, row.id)"
                                            title="Edit row"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            class="btn-mini danger"
                                            @click="removeRow(section.id, row.id)"
                                            title="Delete row"
                                        >
                                            Del
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty state per section -->
                            <tr
                                v-if="!section.rows.length && !section.divider"
                                class="bg-white"
                            >
                                <td
                                    class="td2 text-zinc-500 italic text-center"
                                    :colspan="tableColspan"
                                >
                                    No rows in this section yet.
                                </td>
                            </tr>
                        </template>
                    </tbody>

                    <tbody v-else>
                        <tr>
                            <td
                                :colspan="tableColspan"
                                class="td2 text-center py-10"
                            >
                                <div class="space-y-3">
                                    <p class="text-zinc-500">
                                        No sections yet.
                                    </p>
                                    <button
                                        v-if="canEdit"
                                        class="btn"
                                        @click="openSectionDialog()"
                                    >
                                        Add First Section
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===== Legend ===== -->
        <div class="p-5 sm:p-6 rounded-2xl shadow bg-white ring-1 ring-black/5">
            <div class="flex items-start justify-between gap-4">
                <h3 class="text-lg font-semibold">Legend (Function)</h3>
                <button class="chip" @click="addLegendItem" v-if="canEdit">
                    Add legend
                </button>
            </div>

            <div class="mt-4 space-y-2" v-if="canEdit">
                <div
                    class="grid gap-2 sm:gap-3 sm:grid-cols-6 items-start"
                    v-for="it in legend.items"
                    :key="it.id"
                >
                    <input
                        v-model="it.code"
                        class="input sm:col-span-1"
                        placeholder="1.a"
                    />
                    <textarea
                        v-model="it.text"
                        class="textarea sm:col-span-4"
                        rows="2"
                        placeholder="Meaning (e.g., R&D)"
                    />
                    <button
                        class="chip danger sm:col-span-1"
                        @click="removeLegendItem(it.id)"
                    >
                        Remove
                    </button>
                </div>
            </div>

            <div class="rounded-xl border p-4 sm:p-5 mt-4 bg-zinc-50/60">
                <p class="font-semibold mb-2">Legend (Function):</p>
                <ul class="space-y-1">
                    <li
                        v-for="it in legend.items"
                        :key="it.id"
                        class="text-sm sm:text-base"
                    >
                        <span class="font-bold">{{ it.code }}</span>
                        {{ it.text }}
                    </li>
                </ul>
            </div>
        </div>

        <!-- ===== Footer Actions ===== -->
        <div class="flex flex-wrap gap-2 justify-end">
            <button class="btn" @click="saveAgenda" v-if="canEdit">
                Save (POST)
            </button>
        </div>
    </div>

    <!-- ===== Section Modal ===== -->
    <div
        v-if="sectionDialog.open"
        class="fixed inset-0 z-50 flex items-center justify-center"
        @keydown.esc.prevent="closeSectionDialog"
    >
        <div
            class="absolute inset-0 bg-black/40"
            @click="closeSectionDialog"
        ></div>

        <div
            class="relative z-10 w-full max-w-2xl rounded-2xl bg-white p-5 sm:p-6 shadow-xl ring-1 ring-black/5"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex items-start justify-between mb-4">
                <h3 class="text-lg font-semibold">
                    {{
                        sectionDialog.mode === "edit"
                            ? "Edit Section"
                            : "Add Section"
                    }}
                </h3>
                <button class="chip" @click="closeSectionDialog">Close</button>
            </div>

            <div class="space-y-4">
                <textarea
                    v-model="sectionDialog.model.title"
                    class="textarea"
                    rows="3"
                    placeholder="Section title"
                />
                <input
                    v-model="sectionDialog.model.color"
                    type="text"
                    placeholder="#4ade80 or rgb() or tailwind class"
                    class="input"
                />

                <p class="text-xs text-zinc-500">
                    Color accepts HEX (e.g., <code>#ff69b4</code>),
                    <code>rgb()</code>, or a Tailwind class (e.g.,
                    <code>bg-green-500</code>).
                </p>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="(preset, key) in presets"
                        :key="key"
                        @click="usePreset(preset)"
                        type="button"
                        class="px-3 py-1 rounded-full text-xs border bg-white hover:bg-zinc-50 transition"
                    >
                        {{ preset.title }}
                    </button>
                </div>

                <label
                    class="inline-flex items-center gap-2 text-sm select-none"
                >
                    <input
                        type="checkbox"
                        v-model="sectionDialog.model.divider"
                    />
                    <span>Divider-only (no rows inside this section)</span>
                </label>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button class="btn btn-ghost" @click="closeSectionDialog">
                    Cancel
                </button>
                <button class="btn" @click="saveSectionDialog">
                    {{
                        sectionDialog.mode === "edit"
                            ? "Save Section"
                            : "Add Section"
                    }}
                </button>
            </div>
        </div>
    </div>

    <!-- ===== Row Add/Edit Modal ===== -->
    <div
        v-if="rowDialog.open"
        class="fixed inset-0 z-50 flex items-center justify-center"
        @keydown.esc.prevent="closeRowDialog"
    >
        <div class="absolute inset-0 bg-black/40" @click="closeRowDialog"></div>

        <div
            class="relative z-10 w-full max-w-3xl rounded-2xl bg-white p-5 sm:p-6 shadow-xl ring-1 ring-black/5"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex items-start justify-between mb-4">
                <h3 class="text-lg font-semibold">
                    {{ rowDialog.mode === "edit" ? "Edit Row" : "Add Row" }}
                </h3>
                <button class="chip" @click="closeRowDialog">Close</button>
            </div>

            <div class="grid gap-3 sm:grid-cols-6">
                <div class="sm:col-span-6" v-if="rowDialog.mode === 'add'">
                    <label class="block text-sm font-medium mb-1">
                        Insert position
                    </label>
                    <select v-model="rowDialog.insertMode" class="input">
                        <option value="top">Top of section</option>
                        <option value="bottom">Bottom of section</option>
                        <option
                            value="above"
                            :disabled="!rowDialog.anchorRowId"
                        >
                            Above selected row
                        </option>
                        <option
                            value="below"
                            :disabled="!rowDialog.anchorRowId"
                        >
                            Below selected row
                        </option>
                    </select>
                </div>

                <textarea
                    v-model="rowDialog.model.time"
                    class="textarea sm:col-span-2"
                    rows="4"
                    placeholder="Target Time"
                />
                <textarea
                    v-model="rowDialog.model.program"
                    class="textarea sm:col-span-4"
                    rows="4"
                    placeholder="Program / Project"
                />
                <textarea
                    v-model="rowDialog.model.nature"
                    class="textarea sm:col-span-3"
                    rows="4"
                    placeholder="Nature of Request / S&T Field / Function"
                />
                <textarea
                    v-model="rowDialog.model.agency"
                    class="textarea sm:col-span-2"
                    rows="4"
                    placeholder="Implementing / Monitoring Agency"
                />
                <select
                    v-model="rowDialog.model.status"
                    class="input sm:col-span-1"
                >
                    <option value="">Status</option>
                    <option>DONE</option>
                    <option>ONGOING</option>
                    <option>STANDBY</option>
                    <option>FOR APPROVAL</option>
                    <option>APPROVED</option>
                    <option>REJECTED</option>
                </select>

                <div class="sm:col-span-6">
                    <input
                        v-model="rowDialog.model.bg"
                        class="input"
                        placeholder="Row background (e.g., bg-orange-300 or #ffe5d0)"
                    />
                    <div class="mt-2 flex items-center gap-2 flex-wrap">
                        <button
                            type="button"
                            class="chip"
                            @click="rowDialog.model.bg = PEACH"
                        >
                            Peach (old site look)
                        </button>
                        <button
                            type="button"
                            class="chip"
                            @click="rowDialog.model.bg = ''"
                        >
                            Clear
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button class="btn btn-ghost" @click="closeRowDialog">
                    Cancel
                </button>
                <button class="btn" @click="saveRowDialog">
                    {{ rowDialog.mode === "edit" ? "Save changes" : "Add Row" }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref, computed, onMounted, watch } from "vue";
import axios from "axios";
import { usePage } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import "sweetalert2/dist/sweetalert2.min.css";

const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    timer: 1800,
    timerProgressBar: true,
    showConfirmButton: false,
});

const PEACH = "#FDE9A8";

/* ========= Auth / Permissions ========= */
const page = usePage();
const user = computed(() => page.props?.auth?.user ?? null);
const roles = computed(() =>
    Array.isArray(user.value?.roles) ? user.value.roles : []
);

const isProponent = computed(() =>
    roles.value.some(
        (r) =>
            (r?.title ?? "").toString().toLowerCase() === "administrator" ||
            r?.role_id === 1
    )
);

const canEdit = computed(() => isProponent.value);
const tableColspan = computed(() => (canEdit.value ? 7 : 6));

/* ========= Helpers ========= */
function uid() {
    return Math.random().toString(36).slice(2, 9);
}

function emptyRowModel() {
    return {
        time: "",
        program: "",
        nature: "",
        agency: "",
        status: "",
        bg: PEACH,
    };
}

function emptySectionModel() {
    return {
        title: "",
        color: "",
        divider: false,
    };
}

/* ========= State ========= */
const sections = reactive([]);

const header = reactive({
    title: "DOST-GIA EXECOM Meeting R2025-09",
    subtitle:
        "1 August 2025; 9:00 AM; OSEC Conference Room; DOST Main Building",
    preface: reactive([
        {
            id: uid(),
            label: "OPENING PRAYER",
            text: "to be led by the Secretariat (9:05 AM/5 minutes)",
        },
        {
            id: uid(),
            label: "A.",
            text: "Approval of the Provisional Agenda (9:10 - 9:15 PM/5 minutes discussion)",
        },
        {
            id: uid(),
            label: "B.",
            text: "Secretary's Remarks (9:30 -10:00 AM/30 minutes)",
        },
        {
            id: uid(),
            label: "C.",
            text: "Matters Arising from the Previous Meeting (Ms. Armela K. Razo) [4:20 - 4:35 PM/15-minute discussion]",
        },
        { id: uid(), label: "D.", text: "Programs/Projects for Discussion" },
    ]),
    closing: reactive({
        label: "E.",
        text: "Adjournment of the DOST-GIA EXECOM Meeting (5:00 PM)",
    }),
});

const legend = reactive({
    items: reactive([
        { id: uid(), code: "1.a", text: "R&D" },
        {
            id: uid(),
            code: "1.b",
            text: "Research and Development Results Utilization (RDRU)",
        },
        {
            id: uid(),
            code: "1.c",
            text: "Development of Human Resources and R&D Institutions for the S&T Sector (DHR & R&D for the S&T Sector)",
        },
        {
            id: uid(),
            code: "1.d",
            text: "Provision of Quality S&T Services, Policy Advocacy, S&T Promotion",
        },
    ]),
});

const sectionDialog = reactive({
    open: false,
    mode: "add",
    sectionId: null,
    model: emptySectionModel(),
});

const rowDialog = reactive({
    open: false,
    mode: "add",
    sectionId: null,
    rowId: null,
    anchorRowId: null,
    insertMode: "bottom",
    model: emptyRowModel(),
});

const presets = {
    lunch: {
        title: "LUNCH BREAK (12:01–1:00 PM / 1 HOUR)",
        color: "#F59E0B",
        divider: true,
    },
    pcaarrd: {
        title: "PCAARRD-Endorsed New Programs/Projects (Non-DOST Agencies)",
        color: "#22C55E",
    },
    pcieerd: {
        title: "PCIEERD Ongoing Programs/Projects For Renewal",
        color: "#2563EB",
    },
    nrcp: { title: "NRCP", color: "#92400E" },
    pchrd: { title: "PCHRD", color: "#FF69B4" },
};

function usePreset(preset) {
    sectionDialog.model.title = preset.title;
    sectionDialog.model.color = preset.color;
    sectionDialog.model.divider = !!preset.divider;
}

/* ========= Sections ========= */
function openSectionDialog() {
    sectionDialog.open = true;
    sectionDialog.mode = "add";
    sectionDialog.sectionId = null;
    sectionDialog.model = emptySectionModel();
}

function startEditSection(section) {
    sectionDialog.open = true;
    sectionDialog.mode = "edit";
    sectionDialog.sectionId = section.id;
    sectionDialog.model = {
        title: section.title || "",
        color: section.color || "",
        divider: !!section.divider,
    };
}

function closeSectionDialog() {
    sectionDialog.open = false;
    sectionDialog.mode = "add";
    sectionDialog.sectionId = null;
    sectionDialog.model = emptySectionModel();
}

function saveSectionDialog() {
    if (!sectionDialog.model.title && !sectionDialog.model.divider) return;

    if (sectionDialog.mode === "edit" && sectionDialog.sectionId) {
        const idx = sections.findIndex((s) => s.id === sectionDialog.sectionId);
        if (idx !== -1) {
            sections[idx].title = sectionDialog.model.title;
            sections[idx].color =
                sectionDialog.model.color || sections[idx].color;
            sections[idx].divider = !!sectionDialog.model.divider;
        }
        Toast.fire({ icon: "success", title: "Section updated" });
    } else {
        sections.push({
            id: uid(),
            title: sectionDialog.model.title,
            color: sectionDialog.model.color || "#2563EB",
            rows: [],
            divider: !!sectionDialog.model.divider,
        });
        Toast.fire({ icon: "success", title: "Section added" });
    }

    closeSectionDialog();
    markDirtyAndMaybeAutosave();
}

async function removeSection(id) {
    const res = await Swal.fire({
        title: "Remove section?",
        text: "This will remove the section and its rows.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, remove it",
    });
    if (!res.isConfirmed) return;

    const idx = sections.findIndex((s) => s.id === id);
    if (idx !== -1) sections.splice(idx, 1);

    Toast.fire({ icon: "success", title: "Section removed" });
    markDirtyAndMaybeAutosave();
}

/* ========= Rows ========= */
function openAddRow(sectionId, placement = "bottom", anchorRowId = null) {
    const section = sections.find((s) => s.id === sectionId);
    if (!section || section.divider) return;

    rowDialog.open = true;
    rowDialog.mode = "add";
    rowDialog.sectionId = sectionId;
    rowDialog.rowId = null;
    rowDialog.anchorRowId = anchorRowId;
    rowDialog.insertMode = placement;
    rowDialog.model = emptyRowModel();
}

function openEditRow(sectionId, rowId) {
    const section = sections.find((s) => s.id === sectionId);
    if (!section) return;

    const row = section.rows.find((r) => r.id === rowId);
    if (!row) return;

    rowDialog.open = true;
    rowDialog.mode = "edit";
    rowDialog.sectionId = sectionId;
    rowDialog.rowId = rowId;
    rowDialog.anchorRowId = null;
    rowDialog.insertMode = "bottom";
    rowDialog.model = {
        time: row.time || "",
        program: row.program || "",
        nature: row.nature || "",
        agency: row.agency || "",
        status: row.status || "",
        bg: row.bg || "",
    };
}

function closeRowDialog() {
    rowDialog.open = false;
    rowDialog.mode = "add";
    rowDialog.sectionId = null;
    rowDialog.rowId = null;
    rowDialog.anchorRowId = null;
    rowDialog.insertMode = "bottom";
    rowDialog.model = emptyRowModel();
}

function saveRowDialog() {
    const section = sections.find((s) => s.id === rowDialog.sectionId);
    if (!section || section.divider) return;

    if (rowDialog.mode === "edit" && rowDialog.rowId) {
        const idx = section.rows.findIndex((r) => r.id === rowDialog.rowId);
        if (idx === -1) return;

        section.rows[idx] = {
            ...section.rows[idx],
            time: rowDialog.model.time,
            program: rowDialog.model.program,
            nature: rowDialog.model.nature,
            agency: rowDialog.model.agency,
            status: rowDialog.model.status,
            bg: rowDialog.model.bg,
        };

        Toast.fire({ icon: "success", title: "Row updated" });
    } else {
        const newRow = {
            id: uid(),
            time: rowDialog.model.time,
            program: rowDialog.model.program,
            nature: rowDialog.model.nature,
            agency: rowDialog.model.agency,
            status: rowDialog.model.status,
            bg: rowDialog.model.bg,
        };

        if (rowDialog.insertMode === "top") {
            section.rows.unshift(newRow);
        } else if (rowDialog.insertMode === "bottom") {
            section.rows.push(newRow);
        } else if (rowDialog.insertMode === "above") {
            const idx = section.rows.findIndex(
                (r) => r.id === rowDialog.anchorRowId
            );
            if (idx === -1) section.rows.push(newRow);
            else section.rows.splice(idx, 0, newRow);
        } else if (rowDialog.insertMode === "below") {
            const idx = section.rows.findIndex(
                (r) => r.id === rowDialog.anchorRowId
            );
            if (idx === -1) section.rows.push(newRow);
            else section.rows.splice(idx + 1, 0, newRow);
        } else {
            section.rows.push(newRow);
        }

        Toast.fire({ icon: "success", title: "Row added" });
    }

    closeRowDialog();
    markDirtyAndMaybeAutosave();
}

async function removeRow(sectionId, rowId) {
    const res = await Swal.fire({
        title: "Delete this row?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Delete",
    });
    if (!res.isConfirmed) return;

    const section = sections.find((s) => s.id === sectionId);
    if (!section) return;

    const idx = section.rows.findIndex((r) => r.id === rowId);
    if (idx !== -1) section.rows.splice(idx, 1);

    Toast.fire({ icon: "success", title: "Row deleted" });
    markDirtyAndMaybeAutosave();
}

/* ========= Header / Legend ========= */
function addPrefaceItem() {
    if (!canEdit.value) return;
    header.preface.push({ id: uid(), label: "", text: "" });
    Toast.fire({ icon: "success", title: "Preface item added" });
    markDirtyAndMaybeAutosave();
}

async function removePrefaceItem(id) {
    if (!canEdit.value) return;

    const res = await Swal.fire({
        title: "Remove this preface item?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Remove",
    });
    if (!res.isConfirmed) return;

    const i = header.preface.findIndex((p) => p.id === id);
    if (i !== -1) header.preface.splice(i, 1);

    Toast.fire({ icon: "success", title: "Preface item removed" });
    markDirtyAndMaybeAutosave();
}

function addLegendItem() {
    if (!canEdit.value) return;
    legend.items.push({ id: uid(), code: "", text: "" });
    Toast.fire({ icon: "success", title: "Legend item added" });
    markDirtyAndMaybeAutosave();
}

async function removeLegendItem(id) {
    if (!canEdit.value) return;

    const res = await Swal.fire({
        title: "Remove this legend item?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Remove",
    });
    if (!res.isConfirmed) return;

    const i = legend.items.findIndex((x) => x.id === id);
    if (i !== -1) legend.items.splice(i, 1);

    Toast.fire({ icon: "success", title: "Legend item removed" });
    markDirtyAndMaybeAutosave();
}

/* ========= Styling Helpers ========= */
function rowBgClass(bg) {
    return bg?.startsWith?.("bg-") ? bg : "";
}

function rowBgStyle(bg) {
    return bg?.startsWith?.("bg-") ? {} : bg ? { backgroundColor: bg } : {};
}

function headerClass(color) {
    return color?.startsWith?.("bg-") ? `${color} text-white` : "text-white";
}

function headerStyle(color) {
    return color?.startsWith?.("bg-") ? {} : { backgroundColor: color };
}

/* ========= Id Normalizer ========= */
function withIds(payload) {
    const ensureId = (x) => (x && x.id ? x : { id: uid(), ...(x || {}) });

    const hIn = payload?.header || {};
    const headerOut = {
        title: hIn.title || "",
        subtitle: hIn.subtitle || "",
        preface: Array.isArray(hIn.preface) ? hIn.preface.map(ensureId) : [],
        closing: {
            label: hIn?.closing?.label || "",
            text: hIn?.closing?.text || "",
        },
    };

    const sectionsIn = Array.isArray(payload?.sections) ? payload.sections : [];
    const sectionsOut = sectionsIn.map((s) => ({
        id: s?.id || uid(),
        title: s?.title || "",
        color: s?.color || "#2563EB",
        divider: !!s?.divider,
        rows: Array.isArray(s?.rows)
            ? s.rows.map((r) => {
                  const bg =
                      r?.bg ??
                      r?.background ??
                      r?.rowBg ??
                      r?.row_background ??
                      r?.styleBg ??
                      "";
                  return ensureId({ ...r, bg });
              })
            : [],
    }));

    const legendIn = payload?.legend || { items: [] };
    const legendOut = {
        items: Array.isArray(legendIn.items)
            ? legendIn.items.map(ensureId)
            : [],
    };

    return { header: headerOut, sections: sectionsOut, legend: legendOut };
}

/* ========= Load / Save ========= */
const clean = (v) => JSON.parse(JSON.stringify(v));

async function loadAgenda(slug = "current") {
    try {
        const { data } = await axios.get(`/api/agenda/${slug}`);
        const norm = withIds(data?.payload ?? {});

        Object.assign(header, norm.header);
        sections.splice(0, sections.length, ...norm.sections);
        legend.items.splice(0, legend.items.length, ...norm.legend.items);

        Toast.fire({ icon: "success", title: "Agenda loaded" });
    } catch (err) {
        console.error("[loadAgenda] failed:", err);
        Swal.fire({
            icon: "error",
            title: "Failed to load agenda",
            text: err?.response?.data?.message ?? "Please try again.",
        });
    }
}

const saving = ref(false);
const dirty = ref(false);

function debounce(fn, ms = 800) {
    let t;
    return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...args), ms);
    };
}

const debouncedSave = debounce(() => {
    if (!canEdit.value) return;
    if (dirty.value) saveAgenda();
}, 800);

function markDirtyAndMaybeAutosave() {
    dirty.value = true;
    debouncedSave();
}

async function saveAgenda() {
    if (!canEdit.value) return;

    const payload = {
        header: clean(header),
        sections: clean(sections).map((s) => ({ ...s, divider: !!s.divider })),
        legend: clean(legend),
    };

    let savingModal;
    try {
        saving.value = true;

        savingModal = Swal.fire({
            title: "Saving…",
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
        });

        const { data } = await axios.post("/agenda/current", payload);

        const norm = withIds(data?.payload ?? payload);
        Object.assign(header, norm.header);
        sections.splice(0, sections.length, ...norm.sections);
        legend.items.splice(0, legend.items.length, ...norm.legend.items);

        dirty.value = false;
        Toast.fire({ icon: "success", title: "Saved" });
    } catch (e) {
        console.log("[saveAgenda] payload (clean):", payload);
        console.log("[saveAgenda] save error:", e?.response?.data);

        Swal.fire({
            icon: "error",
            title: "Save failed",
            text:
                e?.response?.data?.message ??
                "Please check console for details.",
        });
    } finally {
        saving.value = false;
        Swal.close(savingModal);
    }
}

/* ========= Numbering ========= */
const sectionOffsets = computed(() => {
    const m = new Map();
    let running = 0;

    for (const s of sections) {
        m.set(s.id, running);
        running += s.rows.length;
    }

    return m;
});

function rowNumber(sectionId, rowIdx) {
    return (sectionOffsets.value.get(sectionId) || 0) + rowIdx + 1;
}

/* ========= Sample / Status / Lifecycle ========= */
function loadSample() {
    if (!canEdit.value) return;

    sections.splice(0);
    sections.push(
        {
            id: uid(),
            title: "LUNCH BREAK",
            color: "#F59E0B",
            rows: [],
            divider: true,
        },
        {
            id: uid(),
            title: "PCAARRD-Endorsed New Programs/Projects (Non-DOST Agencies)",
            color: "#22C55E",
            divider: false,
            rows: [
                {
                    id: uid(),
                    time: "9:20 AM (20 mins)",
                    program:
                        "CAVES BIOTECH: Exploring Center for Cave Ecosystems Research",
                    nature: "1.a - R&D Budget Portfolio",
                    agency: "UPLB",
                    status: "DONE",
                    bg: PEACH,
                },
            ],
        },
        {
            id: uid(),
            title: "PCIEERD Ongoing Programs/Projects For Renewal",
            color: "#2563EB",
            divider: false,
            rows: [],
        },
        {
            id: uid(),
            title: "NRCP",
            color: "#92400E",
            divider: false,
            rows: [],
        },
        {
            id: uid(),
            title: "PCHRD",
            color: "#FF69B4",
            divider: false,
            rows: [],
        }
    );

    Toast.fire({ icon: "info", title: "Sample loaded (not saved)" });
}

function statusPill(status) {
    const s = (status || "").toUpperCase().trim();

    if (s === "DONE" || s === "APPROVED") {
        return "bg-emerald-50 text-emerald-700 ring-emerald-200";
    }
    if (s === "ONGOING" || s === "IN PROGRESS") {
        return "bg-blue-50 text-blue-700 ring-blue-200";
    }
    if (s === "STANDBY" || s === "PENDING") {
        return "bg-amber-50 text-amber-700 ring-amber-200";
    }
    if (s === "FOR APPROVAL") {
        return "bg-indigo-50 text-indigo-700 ring-indigo-200";
    }
    if (s === "REJECTED" || s === "CANCELLED") {
        return "bg-rose-50 text-rose-700 ring-rose-200";
    }

    return "bg-zinc-50 text-zinc-700 ring-zinc-200";
}

const can = computed(() => page.props?.can ?? {});

onMounted(() => {
    loadAgenda("current");
    console.log("[auth] user:", user.value);
    console.log("[auth] role:", user.value?.role);
    console.log("[auth] is_admin:", user.value?.is_admin);
    console.log("[auth] can:", can.value);
    console.log("[auth] can.editAgenda:", can.value?.editAgenda);
});

watch(
    () => page.props?.auth?.user,
    (val) => {
        console.log("[auth] user changed:", val);
    }
);
</script>

<style scoped>
.input {
    @apply w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500;
}

.textarea {
    @apply w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-y min-h-[44px];
}

.btn {
    @apply inline-flex items-center justify-center rounded-xl px-4 py-2 font-medium shadow-sm bg-indigo-600 text-white hover:bg-indigo-700 active:scale-[0.98];
}

.btn-ghost {
    @apply bg-transparent text-indigo-600 hover:bg-indigo-50;
}

.th2 {
    @apply px-3 py-3 text-xs font-semibold uppercase tracking-wide text-zinc-600 border border-zinc-300 bg-zinc-50;
}

.td2 {
    @apply px-3 py-3 align-top border border-zinc-300 text-zinc-900;
}

.chip {
    @apply text-xs px-2 py-1 rounded-md border border-zinc-300 hover:bg-zinc-50;
}

.chip.danger {
    @apply border-red-200 text-red-600 hover:bg-red-50;
}

.chip.ghost {
    @apply border-white/60 text-white hover:bg-white/10;
}

.section-head {
    @apply text-white border-y border-white/30;
}

.section-head-inner {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;
    gap: 12px;
    width: 100%;
}

.section-head-title {
    @apply text-xl sm:text-2xl font-bold text-center leading-tight;
    justify-self: center;
    text-align: center;
}

.section-head-actions {
    @apply flex flex-wrap items-center gap-2;
    justify-self: end;
}

.section-head-spacer {
    min-width: 1px;
}

.agenda-row {
    @apply hover:bg-indigo-50/30 transition-colors;
}

.row-text {
    @apply whitespace-pre-wrap break-words leading-relaxed text-zinc-900 font-medium;
}

.btn-mini {
    @apply inline-flex items-center justify-center px-2 py-1 text-xs rounded-md border border-zinc-300 hover:bg-zinc-50;
}

.btn-mini.danger {
    @apply border-rose-300 text-rose-600 hover:bg-rose-50;
}

.status-pill {
    @apply inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset;
}

@media (max-width: 640px) {
    .section-head-inner {
        grid-template-columns: 1fr;
    }

    .section-head-title {
        order: 1;
    }

    .section-head-actions {
        order: 2;
        justify-self: center;
    }

    .section-head-spacer {
        display: none;
    }
}
</style>