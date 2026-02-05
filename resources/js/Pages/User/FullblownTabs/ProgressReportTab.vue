<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'

const props = defineProps({
  submissionId: { type: [Number, String], required: true },
})

const loading = ref(false)
const report = ref({
  header: {
    reporting_period: '',
    program_title: '',
    project_title: '',
    project_leader: '',
    project_leader_gender: '',
    agency: '',
    address_tel_fax_email: '',
    cooperating_agencies: [],
    base_station: '',
    sites_of_implementation: [], // array of strings
    project_duration_months: '',
    project_start_date: '',
    project_end_date: '',
    total_project_budget: '',
    budget_y1: '',
    budget_y2: '',
    budget_y3: '',
  },

  // Table A: Objectives/Activities/Targets/Actual
  accomplishments: [
    // each row:
    // {
    //   objective: '',
    //   objective_weight: '',
    //   activities: '',
    //   target: { text:'', y1:'', y2:'', y3:'' },
    //   actual: { text:'', y1:'', y2:'', y3:'' },
    //   weighted_actual: { y1:'', y2:'', y3:'' },
    //   cumulative_percent: ''
    // }
  ],

  // B: Catch-up plan
  catch_up_plan: '',

  // C: Expected Outputs / 6Ps
  expected_outputs: [
    // { label:'Publications', yearly_targets:{y1:'',y2:'',y3:''}, actual:{ y1:{figure:'',desc:''}, y2:{...}, y3:{...}} }
    { label: 'Publications', yearly_targets: { y1: '', y2: '', y3: '' }, actual: { y1: { figure: '', desc: '' }, y2: { figure: '', desc: '' }, y3: { figure: '', desc: '' } } },
    { label: 'Patents/IP', yearly_targets: { y1: '', y2: '', y3: '' }, actual: { y1: { figure: '', desc: '' }, y2: { figure: '', desc: '' }, y3: { figure: '', desc: '' } } },
    { label: 'Products', yearly_targets: { y1: '', y2: '', y3: '' }, actual: { y1: { figure: '', desc: '' }, y2: { figure: '', desc: '' }, y3: { figure: '', desc: '' } } },
    { label: 'People Services', yearly_targets: { y1: '', y2: '', y3: '' }, actual: { y1: { figure: '', desc: '' }, y2: { figure: '', desc: '' }, y3: { figure: '', desc: '' } } },
    { label: 'Places and Partnerships', yearly_targets: { y1: '', y2: '', y3: '' }, actual: { y1: { figure: '', desc: '' }, y2: { figure: '', desc: '' }, y3: { figure: '', desc: '' } } },
    { label: 'Policy', yearly_targets: { y1: '', y2: '', y3: '' }, actual: { y1: { figure: '', desc: '' }, y2: { figure: '', desc: '' }, y3: { figure: '', desc: '' } } },
  ],

  footer: {
    problems_concerns: '',
    suggested_solutions: '',
    prepared_by: '',
    noted_by: '',
    project_leader_name: '',
    head_of_agency_name: '',
  },

  // Optional: summary bars in your form (Yearly Target/Actual summary)
  summary: {
    yearly_target_accomplishment: { y1: '', y2: '', y3: '' },
    yearly_actual_accomplishment: { y1: '', y2: '', y3: '' },
    overall_yearly_accomplishment: { y1: '', y2: '', y3: '' },

    yearly_6ps_actual: { y1: '', y2: '', y3: '' },
    yearly_6ps_percentage: { y1: '', y2: '', y3: '' },
    cumulative_6ps_percentage: { y1: '', y2: '', y3: '' },
  },
})

function safeText(v) {
  return (v ?? '').toString().trim()
}

const sitesText = computed(() => {
  const arr = Array.isArray(report.value.header.sites_of_implementation)
    ? report.value.header.sites_of_implementation.filter(Boolean)
    : []
  return arr.length ? arr.join(', ') : ''
})

const cooperatingText = computed(() => {
  const arr = Array.isArray(report.value.header.cooperating_agencies)
    ? report.value.header.cooperating_agencies.filter(Boolean)
    : []
  return arr.length ? arr.join(', ') : ''
})

async function fetchProgressReport() {
  loading.value = true
  try {
    // Assumption endpoint. Change if yours is different.
    const { data } = await axios.get(`/progress-report/${props.submissionId}`)

    // Expecting: { ok:true, report:{...same shape...} }
    if (data?.report) {
      report.value = {
        ...report.value,
        ...data.report,
        header: { ...report.value.header, ...(data.report.header || {}) },
        footer: { ...report.value.footer, ...(data.report.footer || {}) },
        summary: { ...report.value.summary, ...(data.report.summary || {}) },
        accomplishments: Array.isArray(data.report.accomplishments) ? data.report.accomplishments : report.value.accomplishments,
        expected_outputs: Array.isArray(data.report.expected_outputs) ? data.report.expected_outputs : report.value.expected_outputs,
      }
    }
  } finally {
    loading.value = false
  }
}

onMounted(fetchProgressReport)

function dateOnly(v) {
  const s = safeText(v)
  if (!s) return ''
  // handles "YYYY-MM-DD 00:00:00"
  return s.split(' ')[0]
}

function diffMonths(startStr, endStr) {
  const s = dateOnly(startStr)
  const e = dateOnly(endStr)
  if (!s || !e) return ''

  const start = new Date(s + 'T00:00:00')
  const end = new Date(e + 'T00:00:00')
  if (isNaN(start.getTime()) || isNaN(end.getTime())) return ''

  let months = (end.getFullYear() - start.getFullYear()) * 12
  months += (end.getMonth() - start.getMonth())

  // adjust if end day is earlier than start day
  if (end.getDate() < start.getDate()) months -= 1

  if (months < 0) months = 0
  return String(months)
}

const startDateText = computed(() => dateOnly(report.value.header.project_start_date))
const endDateText = computed(() => dateOnly(report.value.header.project_end_date))
const durationMonths = computed(() => diffMonths(report.value.header.project_start_date, report.value.header.project_end_date))

function monthsDiffInclusive(startStr, endStr) {
  const s = dateOnly(startStr)
  const e = dateOnly(endStr)
  if (!s || !e) return 0

  const start = new Date(s + 'T00:00:00')
  const end = new Date(e + 'T00:00:00')
  if (isNaN(start.getTime()) || isNaN(end.getTime())) return 0

  let months = (end.getFullYear() - start.getFullYear()) * 12
  months += (end.getMonth() - start.getMonth())

  // if end day >= start day, treat as full month completed
  if (end.getDate() >= start.getDate()) months += 1

  if (months < 0) months = 0
  return months
}

const durationMonthsNum = computed(() =>
  monthsDiffInclusive(report.value.header.project_start_date, report.value.header.project_end_date)
)

const yearCount = computed(() => {
  // ✅ priority: value from DB (progress table)
  const py = Number(report.value.header.project_year || 0)
  if (Number.isFinite(py) && py > 0) return py

  // fallback: compute from dates
  const m = durationMonthsNum.value
  if (!m) return 1
  return Math.max(1, Math.ceil(m / 12))
})

const yearLabels = computed(() =>
  Array.from({ length: yearCount.value }, (_, i) => `Y${i + 1}`)
)


</script>

<template>
  <div class="w-full px-6 lg:px-10 2xl:px-20">
    <!-- Header -->
    <div class="bg-white border rounded-xl shadow p-4 sm:p-6 w-full">
      <div class="text-center">
        <div class="text-sm font-semibold">DOST-GIA Form 10</div>
        <div class="text-xl font-bold mt-1">EXECUTIVE SUMMARY OF TECHNICAL PROGRESS REPORT</div>
        <div class="text-sm font-semibold mt-1">(Attach DOST Forms 8, 9, 11, 12, 13)</div>

        <div class="mt-3 text-sm">
          <span class="font-semibold">Reporting Period:</span>
          <span class="inline-block min-w-[220px] border-b border-gray-600 ml-2 text-left px-2">
            {{ safeText(report.header.reporting_period) }}
          </span>
        </div>
      </div>

      <div v-if="loading" class="mt-4 text-center text-sm text-gray-600">
        Loading progress report...
      </div>

      <!-- Section (1) -->
      <div class="mt-5 border border-gray-800">
        <div class="p-3">
          <div class="font-bold">(1) Program Title:</div>
          <div class="pl-6 border-b border-gray-300 py-1">{{ safeText(report.header.program_title) }}</div>

          <div class="font-bold mt-2">Project Title:</div>
          <div class="pl-6 border-b border-gray-300 py-1">{{ safeText(report.header.project_title) }}</div>


          <div class="font-bold mt-2">Project Leader/Gender:</div>
          <div class="pl-6 border-b border-gray-300 py-1">
            {{ safeText(report.header.project_leader) }}
            <span v-if="safeText(report.header.project_leader_gender)">/ {{ safeText(report.header.project_leader_gender) }}</span>
          </div>

          <div class="font-bold mt-2">Agency:</div>
          <div class="pl-6 border-b border-gray-300 py-1">{{ safeText(report.header.agency) }}</div>

          <div class="font-bold mt-2">Address/Telephone/Fax/Email:</div>
          <div class="pl-6 py-1">{{ safeText(report.header.address_tel_fax_email) }}</div>
        </div>

        <!-- (2) -->
        <div class="border-t border-gray-800 p-3">
          <div class="font-bold">(2) Cooperating Agency/ies:</div>
          <div class="pl-6 py-1">{{ cooperatingText }}</div>
        </div>

        <!-- (3) -->
        <div class="border-t border-gray-800 p-3">
          <div class="font-bold">(3) Site/s of Implementation <span class="font-normal">(Barangay / Municipality / District / Province / Region / Country)</span></div>

          <div class="mt-2">
            <div class="font-bold">Base Station:</div>
            <div class="pl-6 border-b border-gray-300 py-1">
              {{ safeText(report.header.base_station) }}
            </div>
          </div>

          <div class="mt-2">
            <div class="font-bold">Site/s of Implementation:</div>
            <div class="pl-6 border-b border-gray-300 py-1">{{ sitesText }}</div>
          </div>

        </div>

        <!-- (4)(5)(6) -->
        <div class="border-t border-gray-800 grid grid-cols-1 md:grid-cols-3">
          <div class="p-3 border-r border-gray-800">
            <div class="font-bold">(4) Project Duration <span class="font-normal">(number of months)</span></div>
            <div class="mt-2 border-b border-gray-300 py-1">{{ durationMonths }}</div>

          </div>
          <div class="p-3 border-r border-gray-800">
            <div class="font-bold">(5) Project Start Date</div>
              <div class="mt-2 border-b border-gray-300 py-1">{{ startDateText }}</div>
          </div>
          <div class="p-3">
            <div class="font-bold">(6) Project End Date</div>
              <div class="mt-2 border-b border-gray-300 py-1">{{ endDateText }}</div>
          </div>
        </div>

        <!-- (7) -->
        <div class="border-t border-gray-800 grid grid-cols-1 md:grid-cols-4">
          <div class="p-3 border-r border-gray-800 md:col-span-1">
            <div class="font-bold">(7) Total Project Budget:</div>
            <div class="mt-2 border-b border-gray-300 py-1">
              {{ safeText(report.header.total_project_budget) }}
            </div>
          </div>

          <div
            v-for="(yl, i) in yearLabels"
            :key="yl"
            class="p-3 border-r border-gray-800"
            :class="i === yearLabels.length - 1 ? 'md:border-r-0' : ''"
          >
            <div class="font-bold">{{ yl }}:</div>
            <div class="mt-2 border-b border-gray-300 py-1">
              {{ safeText(report.header[`budget_y${i + 1}`]) }}
            </div>
          </div>
        </div>


        <!-- Major Accomplishments -->
        <div class="border-t border-gray-800 p-3">
          <div class="font-bold">Major Accomplishments</div>
          <div class="font-bold mt-1">A. Actual accomplishment of the project (via-a-vis the objectives)</div>
        </div>

        <!-- Table A -->
        <div class="border-t border-gray-800 overflow-x-auto">
          <table class="min-w-[1200px] w-full text-sm border-collapse">
            <thead>
              <tr>
                <th class="border border-gray-800 p-2 align-middle" rowspan="2">
                  Objectives (8)<br><span class="font-normal italic">(with % weight)</span>
                </th>
                <th class="border border-gray-800 p-2 align-middle" rowspan="2">Activities</th>

                <!-- (9) TARGET -->
                <th class="border border-gray-800 p-2 align-middle" :colspan="1 + yearLabels.length">
                  (9) TARGET
                </th>

                <!-- ACTUAL -->
                <th class="border border-gray-800 p-2 align-middle" :colspan="1 + (yearLabels.length * 2) + 1">
                  ACTUAL ACCOMPLISHMENTS <span class="font-normal italic">(indicate period covered)</span>
                </th>
              </tr>

              <tr>
                <!-- TARGET subheaders -->
                <th class="border border-gray-800 p-2">
                  Accomplishments<br>
                  <span class="font-normal italic">(with % weight and reported with objectively verifiable indicators)</span>
                </th>

                <th
                  v-for="(yl, i) in yearLabels"
                  :key="'target-weight-' + yl"
                  class="border border-gray-800 p-2"
                >
                  (10) Weight of Target<br>
                  Accomplishment Per Year<br>
                  {{ yl }}
                </th>

                <!-- ACTUAL subheaders -->
                <th class="border border-gray-800 p-2">(11) Actual<br>Accomplishment</th>

                <th
                  v-for="yl in yearLabels"
                  :key="'actual-' + yl"
                  class="border border-gray-800 p-2"
                >
                  {{ yl }}%
                </th>

                <th
                  v-for="yl in yearLabels"
                  :key="'weighted-' + yl"
                  class="border border-gray-800 p-2"
                >
                  (12) Weighted<br>Actual<br>{{ yl }}%
                </th>

                <th class="border border-gray-800 p-2">
                  (13) Cumulative %<br>Accomplishment<br>Per Target
                </th>
              </tr>
            </thead>


            <tbody>
              <tr v-if="!report.accomplishments?.length">
                <td
                  class="border border-gray-800 p-3 text-center text-gray-600"
                  :colspan="2 + (1 + yearLabels.length) + (1 + yearLabels.length + yearLabels.length + 1)"
                >
                  No accomplishment rows yet.
                </td>
              </tr>
              <tr v-for="(r, idx) in report.accomplishments" :key="idx">
                <td class="border border-gray-800 p-2 align-top">
                  <div class="font-semibold">{{ safeText(r.objective) }}</div>
                  <div class="text-xs italic text-gray-700" v-if="safeText(r.objective_weight)">
                    {{ safeText(r.objective_weight) }}
                  </div>
                </td>

                <td class="border border-gray-800 p-2 align-top">{{ safeText(r.activities) }}</td>

                <!-- TARGET text -->
                <td class="border border-gray-800 p-2 align-top">{{ safeText(r.target?.text) }}</td>

                <!-- TARGET weights per year -->
                <td
                  v-for="(yl, i) in yearLabels"
                  :key="'tweight-' + idx + '-' + yl"
                  class="border border-gray-800 p-2 text-center"
                >
                  {{ safeText(r.target?.[`y${i + 1}`]) }}
                </td>

                <!-- ACTUAL text -->
                <td class="border border-gray-800 p-2 align-top">{{ safeText(r.actual?.text) }}</td>

                <!-- ACTUAL % per year -->
                <td
                  v-for="(yl, i) in yearLabels"
                  :key="'actual-' + idx + '-' + yl"
                  class="border border-gray-800 p-2 text-center"
                >
                  {{ safeText(r.actual?.[`y${i + 1}`]) }}
                </td>

                <!-- WEIGHTED actual per year -->
                <td
                  v-for="(yl, i) in yearLabels"
                  :key="'wactual-' + idx + '-' + yl"
                  class="border border-gray-800 p-2 text-center"
                >
                  {{ safeText(r.weighted_actual?.[`y${i + 1}`]) }}
                </td>

                <td class="border border-gray-800 p-2 text-center">
                  {{ safeText(r.cumulative_percent) }}
                </td>
              </tr>

            </tbody>
          </table>
        </div>

        <!-- (14)(15)(16) Summary bars -->
        <div class="border-t border-gray-800 grid grid-cols-1 md:grid-cols-2">
          <div class="p-3 border-r border-gray-800">
            <div class="font-bold text-blue-700">(14) Yearly Target Accomplishment</div>
            <div class="mt-2 grid gap-2 text-sm" :style="{ gridTemplateColumns: `repeat(${yearLabels.length}, minmax(0, 1fr))` }">
              <div
                v-for="(yl, i) in yearLabels"
                :key="'sum-target-' + yl"
                class="border border-gray-300 p-2 text-center"
              >
                {{ yl }}: {{ safeText(report.summary.yearly_target_accomplishment?.[`y${i + 1}`]) }}
              </div>
            </div>

          </div>
          <div class="p-3">
            <div class="font-bold text-blue-700">(15) Yearly Actual Accomplishment</div>
              <div class="mt-2 grid gap-2 text-sm" :style="{ gridTemplateColumns: `repeat(${yearLabels.length}, minmax(0, 1fr))` }">
                <div
                  v-for="(yl, i) in yearLabels"
                  :key="'sum-target-' + yl"
                  class="border border-gray-300 p-2 text-center"
                >
                  {{ yl }}: {{ safeText(report.summary.yearly_target_accomplishment?.[`y${i + 1}`]) }}
                </div>
              </div>
            <div class="font-bold text-blue-700 mt-3">(16) Overall % Yearly Accomplishment</div>
              <div class="mt-2 grid gap-2 text-sm" :style="{ gridTemplateColumns: `repeat(${yearLabels.length}, minmax(0, 1fr))` }">
                <div
                  v-for="(yl, i) in yearLabels"
                  :key="'sum-target-' + yl"
                  class="border border-gray-300 p-2 text-center"
                >
                  {{ yl }}: {{ safeText(report.summary.yearly_target_accomplishment?.[`y${i + 1}`]) }}
                </div>
              </div>
          </div>
        </div>

        <!-- B. Catch-up plan -->
        <div class="border-t border-gray-800 p-3">
          <div class="font-bold">B. (17) Catch-up Plan</div>
          <div class="mt-2 min-h-[120px] border border-gray-300 p-3 whitespace-pre-wrap">
            {{ safeText(report.catch_up_plan) }}
          </div>
        </div>

        <!-- C. Expected Outputs / 6Ps -->
        <div class="border-t border-gray-800 p-3">
          <div class="font-bold">C. Expected Outputs / 6Ps <span class="font-normal">(Expected Outputs should be measurable.)</span></div>
        </div>

        <div class="border-t border-gray-800 overflow-x-auto">
          <table class="min-w-[1100px] w-full text-sm border-collapse">
            <thead>
              <tr>
                <th class="border border-gray-800 p-2" rowspan="2">
                  (18) EXPECTED OUTPUTS<br><span class="font-normal italic">(Figures and Description)</span>
                </th>

                <th class="border border-gray-800 p-2" :colspan="yearLabels.length">
                  (19) YEARLY TARGETS
                </th>

                <th class="border border-gray-800 p-2" :colspan="yearLabels.length * 2">
                  (20) ACTUAL 6PS ACCOMPLISHMENTS
                </th>
              </tr>

              <tr>
                <th
                  v-for="yl in yearLabels"
                  :key="'yt-' + yl"
                  class="border border-gray-800 p-2"
                >
                  {{ yl }}
                </th>

                <template v-for="yl in yearLabels" :key="'act-' + yl">
                  <th class="border border-gray-800 p-2">{{ yl }} Figure</th>
                  <th class="border border-gray-800 p-2">{{ yl }} Description</th>
                </template>
              </tr>
            </thead>


            <tbody>
              <tr v-for="(e, i) in report.expected_outputs" :key="i">
                <td class="border border-gray-800 p-2 font-semibold">{{ safeText(e.label) }}</td>

                <!-- yearly targets -->
                <td
                  v-for="(yl, yi) in yearLabels"
                  :key="'ytcell-' + i + '-' + yl"
                  class="border border-gray-800 p-2 text-center"
                >
                  {{ safeText(e.yearly_targets?.[`y${yi + 1}`]) }}
                </td>

                <!-- actual (figure + desc) -->
                <template v-for="(yl, yi) in yearLabels" :key="'accell-' + i + '-' + yl">
                  <td class="border border-gray-800 p-2 text-center">
                    {{ safeText(e.actual?.[`y${yi + 1}`]?.figure) }}
                  </td>
                  <td class="border border-gray-800 p-2">
                    {{ safeText(e.actual?.[`y${yi + 1}`]?.desc) }}
                  </td>
                </template>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- 6Ps summary bars -->
        <div class="border-t border-gray-800 grid grid-cols-1 md:grid-cols-3 text-sm">
          <div class="p-3 border-r border-gray-800">
            <div class="font-bold text-blue-700">(21) Yearly Actual Accomplishment</div>
            <div class="mt-2 grid gap-2 text-sm" :style="{ gridTemplateColumns: `repeat(${yearLabels.length}, minmax(0, 1fr))` }">
              <div
                v-for="(yl, i) in yearLabels"
                :key="'6ps-' + yl"
                class="border border-gray-300 p-2 text-center"
              >
                {{ yl }}: {{ safeText(report.summary.yearly_6ps_actual?.[`y${i + 1}`]) }}
              </div>
            </div>
          </div>

          <div class="p-3 border-r border-gray-800">
            <div class="font-bold text-blue-700">(22) Yearly Percentage of 6Ps Accomplishment</div>
            <div class="mt-2 grid gap-2 text-sm" :style="{ gridTemplateColumns: `repeat(${yearLabels.length}, minmax(0, 1fr))` }">
              <div
                v-for="(yl, i) in yearLabels"
                :key="'6ps-' + yl"
                class="border border-gray-300 p-2 text-center"
              >
                {{ yl }}: {{ safeText(report.summary.yearly_6ps_actual?.[`y${i + 1}`]) }}
              </div>
            </div>

          </div>

          <div class="p-3">
            <div class="font-bold text-blue-700">(23) Cumulative Percentage of 6Ps Accomplishment</div>
            <div class="mt-2 grid gap-2 text-sm" :style="{ gridTemplateColumns: `repeat(${yearLabels.length}, minmax(0, 1fr))` }">
              <div
                v-for="(yl, i) in yearLabels"
                :key="'6ps-' + yl"
                class="border border-gray-300 p-2 text-center"
              >
                {{ yl }}: {{ safeText(report.summary.yearly_6ps_actual?.[`y${i + 1}`]) }}
              </div>
            </div>
          </div>
        </div>

        <!-- (24)(25) -->
        <div class="border-t border-gray-800 grid grid-cols-1 md:grid-cols-2">
          <div class="p-3 border-r border-gray-800">
            <div class="font-bold">(24) Problems/Concerns</div>
            <div class="mt-2 min-h-[120px] border border-gray-300 p-3 whitespace-pre-wrap">
              {{ safeText(report.footer.problems_concerns) }}
            </div>
          </div>

          <div class="p-3">
            <div class="font-bold">(25) Suggested solutions</div>
            <div class="mt-2 min-h-[120px] border border-gray-300 p-3 whitespace-pre-wrap">
              {{ safeText(report.footer.suggested_solutions) }}
            </div>
          </div>
        </div>

        <!-- Signatures -->
        <div class="border-t border-gray-800 p-3 grid grid-cols-1 md:grid-cols-2 gap-10">
          <div>
            <div class="font-bold">Prepared by:</div>
            <div class="mt-10 border-b border-gray-800 w-full"></div>
            <div class="mt-2 text-sm">{{ safeText(report.footer.project_leader_name) || 'Project Leader' }}</div>
          </div>

          <div>
            <div class="font-bold">Noted by:</div>
            <div class="mt-10 border-b border-gray-800 w-full"></div>
            <div class="mt-2 text-sm">{{ safeText(report.footer.head_of_agency_name) || 'Head of Implementing Agency' }}</div>
          </div>
        </div>
      </div>
      <!-- end big bordered form -->
    </div>
  </div>
</template>
