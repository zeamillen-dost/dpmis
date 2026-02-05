
<script setup>
import { onMounted, ref, computed } from "vue";
import axios from "axios";

const props = defineProps({
  submissionId: { type: [Number, String], required: true },
  implementingAgencyId: { type: Number, default: 0 },
  userRoleIds: { type: Array, default: () => [] },
});

const isLoading = ref(false);
const loadError = ref("");

/**
 * IMPORTANT:
 * - If you already have an endpoint pattern like ProgressReportTab, just change this URL.
 * - This component will still render even if API is not ready (it has blank defaults).
 */
const report = ref({
  header: {
    program_title: "N/A",
    project_title: "",
    duration_months: "",
    start_date: "",
    end_date: "",
  },
  workplan_rows: [],
  expected_outputs: [
    { is_group: true, label: "Publications", y1: {}, y2: {}, y3: {}, grand_total: "" },
    { is_group: false, label: "1 article published in scientific journal", y1: {}, y2: {}, y3: {}, grand_total: "" },

    { is_group: true, label: "Patents/IP", y1: {}, y2: {}, y3: {}, grand_total: "" },
    { is_group: false, label: "Two (2) Models and workflow of MHW assessment and prediction", y1: {}, y2: {}, y3: {}, grand_total: "" },

    { is_group: true, label: "Products", y1: {}, y2: {}, y3: {}, grand_total: "" },
    { is_group: false, label: "Two (2) Developed models", y1: {}, y2: {}, y3: {}, grand_total: "" },
    {
      is_group: false,
      label:
        "Two (2) Web applications (i.e., MHW tracker) and toolbox (i.e., packages for SST analysis) can generate additional income for the university",
      y1: {},
      y2: {},
      y3: {},
      grand_total: "",
    },

    { is_group: true, label: "People Services", y1: {}, y2: {}, y3: {}, grand_total: "" },
    {
      is_group: false,
      label:
        "Seven (7) Students (BSc and/or MSc) trained in analysis and modelling of thermal conditions in the marine environment",
      y1: {},
      y2: {},
      y3: {},
      grand_total: "",
    },

    { is_group: true, label: "Places and Partnerships", y1: {}, y2: {}, y3: {}, grand_total: "" },
    {
      is_group: false,
      label: "2 MOUs with selected LGU/s, government agencies (e.g., PAGASA), and MSI",
      y1: {},
      y2: {},
      y3: {},
      grand_total: "",
    },

    { is_group: true, label: "Policy", y1: {}, y2: {}, y3: {}, grand_total: "" },
    {
      is_group: false,
      label:
        "1 Policy Brief on the inclusion of MHW assessment to improve policies/guidelines related to Climate Change Adaptation and Disaster Risk Reduction",
      y1: {},
      y2: {},
      y3: {},
      grand_total: "",
    },
  ],
  potential_impacts: {
    social: "",
    economic: "",
  },
  risks: [],
});

function safeText(v) {
  if (v === null || v === undefined) return "";
  if (typeof v === "number") return String(v);
  if (typeof v === "string") return v;
  return String(v);
}

async function fetchWorkplanReport() {
  isLoading.value = true
  loadError.value = ""

  try {
    const { data } = await axios.get(`/workplan-report/${props.submissionId}`)

    const payload = data?.report ? data.report : data
    const normalized = normalizeWorkplanPayload(payload)

    report.value = {
      ...report.value,
      ...normalized,
      header: { ...report.value.header, ...normalized.header },
      potential_impacts: { ...report.value.potential_impacts, ...normalized.potential_impacts },
    }
  } catch (e) {
    loadError.value = e?.response?.data?.message || e?.message || "Failed to load workplan report."
  } finally {
    isLoading.value = false
  }
}



onMounted(() => {
  fetchWorkplanReport();
});

function dateOnly(v) {
  const s = safeText(v)
  if (!s) return ""
  return s.split(" ")[0] // "YYYY-MM-DD"
}

function diffMonths(startStr, endStr) {
  const s = dateOnly(startStr)
  const e = dateOnly(endStr)
  if (!s || !e) return ""

  const start = new Date(s + "T00:00:00")
  const end = new Date(e + "T00:00:00")
  if (isNaN(start.getTime()) || isNaN(end.getTime())) return ""

  let months = (end.getFullYear() - start.getFullYear()) * 12
  months += end.getMonth() - start.getMonth()
  if (end.getDate() < start.getDate()) months -= 1
  if (months < 0) months = 0
  return String(months)
}

const startDateText = computed(() => dateOnly(report.value.header.start_date))
const endDateText = computed(() => dateOnly(report.value.header.end_date))

const durationMonthsText = computed(() => {
  // use API duration_months if present, else compute
  const api = safeText(report.value.header.duration_months)
  if (api) return api
  return diffMonths(report.value.header.start_date, report.value.header.end_date)
})

function normalizeWorkplanPayload(payload) {
  const header = payload?.header || {}
  const footer = payload?.footer || {}

  // ✅ use accomplishments as rows
  const rowsSrc = Array.isArray(payload?.workplan_rows)
    ? payload.workplan_rows
    : Array.isArray(payload?.accomplishments)
      ? payload.accomplishments
      : []

  const workplan_rows = rowsSrc.map((r) => ({
    objective: r?.objective ?? "",
    objective_weight: r?.objective_weight ?? "",
    activities: r?.activities ?? "",
    target_accomplishment: r?.target?.text ?? r?.target_accomplishment ?? "",

    // ✅ your table expects q1..q4/total/weighted, but progress data has only y1/y2/y3 percent.
    // We'll place y1/y2/y3 into Y1 Total (or Weighted) so it shows something.
    y1: { q1: "", q2: "", q3: "", q4: "", total: r?.actual?.y1 ?? "", weighted: "" },
    y2: { q1: "", q2: "", q3: "", q4: "", total: r?.actual?.y2 ?? "", weighted: "" },
    y3: { q1: "", q2: "", q3: "", q4: "", total: r?.actual?.y3 ?? "", weighted: "" },
  }))

  // ✅ expected outputs: API returns label/yearly_targets/actual (figure+desc)
  const expected_outputs_api = Array.isArray(payload?.expected_outputs) ? payload.expected_outputs : []
  const expected_outputs = expected_outputs_api.map((o) => ({
    // your UI expects (10) table row
    is_group: true,
    label: o?.label ?? "",
    y1: {
      q1: "",
      q2: "",
      q3: "",
      q4: "",
      total: o?.yearly_targets?.y1 ?? "",
      // if you want show actual figure in grand_total
    },
    y2: { q1: "", q2: "", q3: "", q4: "", total: o?.yearly_targets?.y2 ?? "" },
    y3: { q1: "", q2: "", q3: "", q4: "", total: o?.yearly_targets?.y3 ?? "" },
    grand_total: o?.actual?.y1?.figure ?? "",
    // you can also show desc somewhere else if you want
    _actual_desc: o?.actual?.y1?.desc ?? "",
  }))

  return {
    header: {
      program_title: header?.program_title ?? "N/A",
      project_title: header?.project_title ?? "",
      duration_months: header?.duration_months ?? "",
      start_date: header?.start_date ?? "",
      end_date: header?.end_date ?? "",
    },
    footer: {
      ...footer,
      project_leader_name: footer?.project_leader_name ?? "",
    },
    workplan_rows,
    expected_outputs,
    potential_impacts: payload?.potential_impacts || { social: "", economic: "" },
    risks: Array.isArray(payload?.risks) ? payload.risks : [],
  }
}

</script>

<style scoped>
/* Make it print like form pages */
.workplan-page {
  padding: 16px;
}

/* Page break on print */
@media print {
  .workplan-page {
    page-break-after: always;
  }
}
</style>
<template>
 <div class="w-full px-6 lg:px-10 2xl:px-20">
    <!-- Header -->
    <div class="bg-white border rounded-xl shadow p-4 sm:p-6 w-full">
      <div class="text-center">
        <div class="font-bold text-base">DOST-GIA Form 5</div>
        <div class="font-extrabold text-lg">PROJECT WORK PLAN</div>
      </div>

        <div class="mt-3 text-xs">
        <div class="flex flex-wrap gap-x-10 gap-y-1">
            <div class="whitespace-nowrap">
            <span class="font-bold">(1) Program Title:</span>
            <span class="ml-2">{{ safeText(report.header.program_title) }}</span>
            </div>

            <div class="whitespace-nowrap">
            <span class="font-bold">(2) Project Title:</span>
            <span class="ml-2">{{ safeText(report.header.project_title) }}</span>
            </div>
        </div>

        <div class="flex flex-wrap gap-x-10 gap-y-1 mt-1 items-end">
            <div class="whitespace-nowrap">
            <span class="font-bold">(3) Project Duration (number of months):</span>
            <span class="inline-block min-w-[120px] border-b border-black ml-2 px-1 text-center">
                {{ safeText(report.header.duration_months) || diffMonths(report.header.start_date, report.header.end_date) }}
            </span>
            </div>

            <div class="whitespace-nowrap">
            <span class="font-bold">(4) Project Start Date:</span>
            <span class="inline-block min-w-[150px] border-b border-black ml-2 px-1 text-center">
                {{ dateOnly(report.header.start_date) }}
            </span>
            </div>

            <div class="whitespace-nowrap">
            <span class="font-bold">(5) Project End Date:</span>
            <span class="inline-block min-w-[150px] border-b border-black ml-2 px-1 text-center">
                {{ dateOnly(report.header.end_date) }}
            </span>
            </div>
        </div>
        </div>


      <!-- TABLE (6)-(9) -->
      <div class="mt-3 border border-black">
        <!-- Top header row -->
        <div class="grid grid-cols-12 border-b border-black">
          <div class="col-span-2 p-2 border-r border-black text-center font-bold text-sm">
            (6) OBJECTIVES<br />
            <span class="font-normal italic text-xs">(with % weight)</span>
          </div>

          <div class="col-span-2 p-2 border-r border-black text-center font-bold text-sm">
            (7) TARGET<br />ACTIVITIES
          </div>

          <div class="col-span-2 p-2 border-r border-black text-center font-bold text-sm">
            (8) TARGET<br />ACCOMPLISHMENT<br />
            <span class="font-normal italic text-xs">(with % weight and objectively verifiable indicators)</span>
          </div>

          <div class="col-span-6 p-2 text-center font-bold text-sm">
            (9) YEARLY AND QUARTERLY TARGETS
          </div>
        </div>

        <!-- Year group header -->
        <div class="grid grid-cols-12 border-b border-black">
          <div class="col-span-6 border-r border-black"></div>

          <div class="col-span-6">
            <div class="grid grid-cols-3">
              <div class="p-2 border-r border-black text-center font-bold text-sm">
                Y1<br />
                <span class="font-normal italic text-xs">(with % weight per year and quarter)</span>
              </div>
              <div class="p-2 border-r border-black text-center font-bold text-sm">
                Y2<br />
                <span class="font-normal italic text-xs">(with % weight per year and quarter)</span>
              </div>
              <div class="p-2 text-center font-bold text-sm">
                Y3<br />
                <span class="font-normal italic text-xs">(with % weight per year and quarter)</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Quarter header row -->
        <div class="grid grid-cols-12 border-b border-black text-xs font-bold">
          <div class="col-span-6 border-r border-black"></div>

          <!-- Y1 (Q1..Q4 + Total + Weighted) -->
          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-6">
              <div class="p-2 border-r border-black text-center">Q1</div>
              <div class="p-2 border-r border-black text-center">Q2</div>
              <div class="p-2 border-r border-black text-center">Q3</div>
              <div class="p-2 border-r border-black text-center">Q4</div>
              <div class="p-2 border-r border-black text-center">Total</div>
              <div class="p-2 text-center">Weighted<br />Yearly total</div>
            </div>
          </div>

          <!-- Y2 (d1..d5 + Weighted) -->
          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-6">
              <div class="p-2 border-r border-black text-center">(d1)<br />Q1</div>
              <div class="p-2 border-r border-black text-center">(d2)<br />Q2</div>
              <div class="p-2 border-r border-black text-center">(d3)<br />Q3</div>
              <div class="p-2 border-r border-black text-center">(d4)<br />Q4</div>
              <div class="p-2 border-r border-black text-center">(d5)<br />Total</div>
              <div class="p-2 text-center">Weighted<br />Yearly total</div>
            </div>
          </div>

          <!-- Y3 (e1..e5 + Weighted) -->
          <div class="col-span-2">
            <div class="grid grid-cols-6">
              <div class="p-2 border-r border-black text-center">(e1)<br />Q1</div>
              <div class="p-2 border-r border-black text-center">(e2)<br />Q2</div>
              <div class="p-2 border-r border-black text-center">(e3)<br />Q3</div>
              <div class="p-2 border-r border-black text-center">(e4)<br />Q4</div>
              <div class="p-2 border-r border-black text-center">(e5)<br />Total</div>
              <div class="p-2 text-center">Weighted<br />Yearly total</div>
            </div>
          </div>
        </div>

        <!-- Rows -->
        <div
          v-for="(row, idx) in report.workplan_rows"
          :key="idx"
          class="grid grid-cols-12 border-b border-black text-sm"
          :class="idx === report.workplan_rows.length - 1 ? 'border-b-0' : ''"
        >
          <!-- (6) Objective -->
          <div class="col-span-2 p-2 border-r border-black min-h-[90px]">
            <div class="flex gap-2">
              <div class="w-5">{{ idx + 1 }}.</div>
              <div class="whitespace-pre-wrap leading-snug">
                {{ safeText(row.objective) }}
              </div>
            </div>
          </div>

          <!-- (7) Target Activities -->
          <div class="col-span-2 p-2 border-r border-black min-h-[90px] whitespace-pre-wrap leading-snug">
            {{ safeText(row.activities) }}
          </div>

          <!-- (8) Target Accomplishment -->
          <div class="col-span-2 p-2 border-r border-black min-h-[90px] whitespace-pre-wrap leading-snug">
            {{ safeText(row.target_accomplishment) }}
          </div>

          <!-- Y1 -->
          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-6 h-full text-center">
              <div class="p-2 border-r border-black">{{ safeText(row.y1.q1) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y1.q2) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y1.q3) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y1.q4) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y1.total) }}</div>
              <div class="p-2">{{ safeText(row.y1.weighted) }}</div>
            </div>
          </div>

          <!-- Y2 -->
          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-6 h-full text-center">
              <div class="p-2 border-r border-black">{{ safeText(row.y2.q1) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y2.q2) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y2.q3) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y2.q4) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y2.total) }}</div>
              <div class="p-2">{{ safeText(row.y2.weighted) }}</div>
            </div>
          </div>

          <!-- Y3 -->
          <div class="col-span-2">
            <div class="grid grid-cols-6 h-full text-center">
              <div class="p-2 border-r border-black">{{ safeText(row.y3.q1) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y3.q2) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y3.q3) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y3.q4) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(row.y3.total) }}</div>
              <div class="p-2">{{ safeText(row.y3.weighted) }}</div>
            </div>
          </div>
        </div>

        <!-- If empty, show 4 blank lines like the form -->
        <template v-if="!report.workplan_rows || report.workplan_rows.length === 0">
          <div v-for="n in 4" :key="'blank-'+n" class="grid grid-cols-12 border-b border-black text-sm">
            <div class="col-span-2 p-2 border-r border-black min-h-[90px]">
              <div class="flex gap-2">
                <div class="w-5">{{ n }}.</div>
                <div>&nbsp;</div>
              </div>
            </div>
            <div class="col-span-2 p-2 border-r border-black min-h-[90px]">&nbsp;</div>
            <div class="col-span-2 p-2 border-r border-black min-h-[90px]">&nbsp;</div>
            <div class="col-span-2 border-r border-black">
              <div class="grid grid-cols-6 h-full">
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2">&nbsp;</div>
              </div>
            </div>
            <div class="col-span-2 border-r border-black">
              <div class="grid grid-cols-6 h-full">
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2">&nbsp;</div>
              </div>
            </div>
            <div class="col-span-2">
              <div class="grid grid-cols-6 h-full">
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2">&nbsp;</div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- PAGE 2 -->
    <div class="workplan-page bg-white mt-6">
      <!-- (10) Expected Outputs -->
      <div class="border border-black">
        <div class="grid grid-cols-12 border-b border-black text-sm font-bold text-center">
          <div class="col-span-3 p-2 border-r border-black text-left">
            (10) EXPECTED OUTPUTS (6Ps)
          </div>
          <div class="col-span-8 p-2 border-r border-black">YEARLY AND QUARTERLY TARGETS</div>
          <div class="col-span-1 p-2">Grand<br />Total</div>
        </div>

        <div class="grid grid-cols-12 border-b border-black text-xs font-bold text-center">
          <div class="col-span-3 border-r border-black"></div>

          <!-- Y1 -->
          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-5">
              <div class="p-2 border-r border-black">Q1</div>
              <div class="p-2 border-r border-black">Q2</div>
              <div class="p-2 border-r border-black">Q3</div>
              <div class="p-2 border-r border-black">Q4</div>
              <div class="p-2">Total</div>
            </div>
          </div>

          <!-- Y2 -->
          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-5">
              <div class="p-2 border-r border-black">Q1</div>
              <div class="p-2 border-r border-black">Q2</div>
              <div class="p-2 border-r border-black">Q3</div>
              <div class="p-2 border-r border-black">Q4</div>
              <div class="p-2">Total</div>
            </div>
          </div>

          <!-- Y3 -->
          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-5">
              <div class="p-2 border-r border-black">Q1</div>
              <div class="p-2 border-r border-black">Q2</div>
              <div class="p-2 border-r border-black">Q3</div>
              <div class="p-2 border-r border-black">Q4</div>
              <div class="p-2">Total</div>
            </div>
          </div>

          <div class="col-span-1"></div>
        </div>

        <div
          v-for="(o, idx) in report.expected_outputs"
          :key="'eo-'+idx"
          class="grid grid-cols-12 border-b border-black text-sm"
          :class="idx === report.expected_outputs.length - 1 ? 'border-b-0' : ''"
        >
          <div class="col-span-3 p-2 border-r border-black whitespace-pre-wrap leading-snug">
            <div class="font-bold" v-if="o.is_group">{{ safeText(o.label) }}</div>
            <div v-else class="italic">{{ safeText(o.label) }}</div>
          </div>

          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-5 text-center">
              <div class="p-2 border-r border-black">{{ safeText(o.y1.q1) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y1.q2) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y1.q3) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y1.q4) }}</div>
              <div class="p-2">{{ safeText(o.y1.total) }}</div>
            </div>
          </div>

          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-5 text-center">
              <div class="p-2 border-r border-black">{{ safeText(o.y2.q1) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y2.q2) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y2.q3) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y2.q4) }}</div>
              <div class="p-2">{{ safeText(o.y2.total) }}</div>
            </div>
          </div>

          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-5 text-center">
              <div class="p-2 border-r border-black">{{ safeText(o.y3.q1) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y3.q2) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y3.q3) }}</div>
              <div class="p-2 border-r border-black">{{ safeText(o.y3.q4) }}</div>
              <div class="p-2">{{ safeText(o.y3.total) }}</div>
            </div>
          </div>

          <div class="col-span-1 p-2 text-center">{{ safeText(o.grand_total) }}</div>
        </div>
      </div>

      <!-- (11) Potential Impacts -->
      <div class="mt-4 border border-black">
        <div class="p-2 font-bold text-sm border-b border-black">(11) Potential Impacts:</div>
        <div class="grid grid-cols-2">
          <div class="border-r border-black p-2 min-h-[120px]">
            <div class="font-bold text-sm">Social Impact</div>
            <div class="mt-2 whitespace-pre-wrap text-sm">{{ safeText(report.potential_impacts.social) }}</div>
          </div>
          <div class="p-2 min-h-[120px]">
            <div class="font-bold text-sm">Economic Impact</div>
            <div class="mt-2 whitespace-pre-wrap text-sm">{{ safeText(report.potential_impacts.economic) }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- PAGE 3 -->
    <div class="workplan-page bg-white mt-6">
      <!-- (12) Risks Management Plan -->
      <div class="border border-black">
        <div class="grid grid-cols-12 border-b border-black text-sm font-bold">
          <div class="col-span-12 p-2">(12) Risks Management Plan</div>
        </div>

        <!-- Header row 1 -->
        <div class="grid grid-cols-12 border-b border-black text-xs font-bold text-center">
          <div class="col-span-2 p-2 border-r border-black">Objective</div>
          <div class="col-span-2 p-2 border-r border-black">Risks</div>
          <div class="col-span-6 p-2 border-r border-black">Risk Rating</div>
          <div class="col-span-2 p-2">(13) Mitigation/Action Plan<br />(Use separate sheet if necessary)</div>
        </div>

        <!-- Header row 2 -->
        <div class="grid grid-cols-12 border-b border-black text-xs font-bold text-center">
          <div class="col-span-4 border-r border-black"></div>

          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-2">
              <div class="p-2 border-r border-black">Impacts on Timeline<br />Rating</div>
              <div class="p-2">Reason</div>
            </div>
          </div>

          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-2">
              <div class="p-2 border-r border-black">Impact on Budget<br />Rating</div>
              <div class="p-2">Reason</div>
            </div>
          </div>

          <div class="col-span-2 border-r border-black">
            <div class="grid grid-cols-2">
              <div class="p-2 border-r border-black">Probability<br />Rating</div>
              <div class="p-2">Reason</div>
            </div>
          </div>

          <div class="col-span-2"></div>
        </div>

        <!-- Risk rows -->
        <div
          v-for="(r, idx) in report.risks"
          :key="'risk-'+idx"
          class="grid grid-cols-12 border-b border-black text-sm"
          :class="idx === report.risks.length - 1 ? 'border-b-0' : ''"
        >
          <div class="col-span-2 p-2 border-r border-black min-h-[60px] whitespace-pre-wrap">
            {{ safeText(r.objective) }}
          </div>

          <div class="col-span-2 p-2 border-r border-black min-h-[60px] whitespace-pre-wrap">
            {{ safeText(r.risks) }}
          </div>

          <div class="col-span-6 border-r border-black">
            <div class="grid grid-cols-6 h-full">
              <div class="col-span-1 p-2 border-r border-black text-center">{{ safeText(r.timeline.rating) }}</div>
              <div class="col-span-1 p-2 border-r border-black whitespace-pre-wrap">{{ safeText(r.timeline.reason) }}</div>

              <div class="col-span-1 p-2 border-r border-black text-center">{{ safeText(r.budget.rating) }}</div>
              <div class="col-span-1 p-2 border-r border-black whitespace-pre-wrap">{{ safeText(r.budget.reason) }}</div>

              <div class="col-span-1 p-2 border-r border-black text-center">{{ safeText(r.probability.rating) }}</div>
              <div class="col-span-1 p-2 whitespace-pre-wrap">{{ safeText(r.probability.reason) }}</div>
            </div>
          </div>

          <div class="col-span-2 p-2 min-h-[60px] whitespace-pre-wrap">
            {{ safeText(r.mitigation_plan) }}
          </div>
        </div>

        <!-- If empty, show 3 blank lines like the form -->
        <template v-if="!report.risks || report.risks.length === 0">
          <div v-for="n in 3" :key="'risk-blank-'+n" class="grid grid-cols-12 border-b border-black text-sm">
            <div class="col-span-2 p-2 border-r border-black min-h-[60px]">&nbsp;</div>
            <div class="col-span-2 p-2 border-r border-black min-h-[60px]">&nbsp;</div>
            <div class="col-span-6 border-r border-black">
              <div class="grid grid-cols-6 h-full">
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2 border-r border-black">&nbsp;</div>
                <div class="p-2">&nbsp;</div>
              </div>
            </div>
            <div class="col-span-2 p-2 min-h-[60px]">&nbsp;</div>
          </div>
        </template>
      </div>

      <!-- Signatures -->
      <div class="mt-10 grid grid-cols-2 gap-10 text-sm">
        <div class="text-center">
          <div class="flex items-end gap-2 justify-center">
            <span>Prepared by:</span>
            <span class="border-b border-black w-64 inline-block">&nbsp;</span>
          </div>
          <div class="mt-1 font-bold">Project Leader</div>
        </div>

        <div class="text-center">
          <div class="flex items-end gap-2 justify-center">
            <span>Noted by:</span>
            <span class="border-b border-black w-64 inline-block">&nbsp;</span>
          </div>
          <div class="mt-1 font-bold">Head of Implementing Agency</div>
        </div>
      </div>
    </div>

    <!-- Loading / Debug -->
    <div v-if="isLoading" class="text-sm text-gray-600 mt-3">Loading Workplan Report...</div>
    <div v-if="loadError" class="text-sm text-red-600 mt-3">{{ loadError }}</div>
  </div>
</template>

