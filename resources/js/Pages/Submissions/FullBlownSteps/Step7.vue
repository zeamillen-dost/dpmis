<script setup>
import { ref, onMounted, computed } from 'vue'
import axios from 'axios'
import { useProposalFormStore } from '@/stores/proposalFormStore'
import { storeToRefs } from 'pinia'
import CSFModal from '@/Components/CSFModal.vue';
import Swal from 'sweetalert2';



const emit = defineEmits(['next', 'prev'])
const proposalFormStore = useProposalFormStore()
const submissionId = proposalFormStore.submissionId
const { selectedConcept } = storeToRefs(proposalFormStore)
const showCSFModal = ref(false);
const csfQuestions = ref([]);

const conceptId = computed(() => selectedConcept.value?.concept?.concept_id ?? null)

console.log("[S7] Concept_id", conceptId.value)
console.log("[S7] submissionId" , submissionId)
const step1 = ref(null)
const step2 = ref(null)
const step3 = ref(null)
const step6 = ref([])

const agencies = ref([])
const grantTypes = ref([])
const pillars = ref([])
const priorityAreas = ref([])
const socioeconomic = ref([])
const portfolios = ref([])
const hnrdaItems = ref([])
const hnrda = ref([])
const sdgs = ref([])

const proposalTypes = {
  1: 'R&D Program (Minimum of 2 component projects required)',
  2: 'R&D Project',
  3: 'Non-R&D Program (Minimum of 2 component projects required)',
  4: 'Non-R&D Project',
  5: 'Startup R&D Program (Minimum of 2 component projects required)',
  6: 'Startup R&D Project',
  7: 'TECHNICOM R&D Project'
}

const proposalClassifications = {
  1: 'New proposal',
  2: 'Resubmitted proposal',
  3: 'Directed proposal'
}

/* ---------------- utils ---------------- */
function normalizeList(x) {
  // return an array no matter how the API wraps it
  if (Array.isArray(x)) return x
  if (!x || typeof x !== 'object') return []
  // common wrappers
  if (Array.isArray(x.data)) return x.data
  if (x.data && Array.isArray(x.data.data)) return x.data.data
  for (const k of [
    'result','results','items','list','records','rows',
    // sometimes named by resource
    'agencies','pillars','priorityareas','sdgs','portfolio','socioeconomic','hnrdaItems'
  ]) {
    if (Array.isArray(x[k])) return x[k]
  }
  // last resort: first array-valued property
  for (const v of Object.values(x)) {
    if (Array.isArray(v)) return v
    if (v && typeof v === 'object' && Array.isArray(v.data)) return v.data
  }
  return []
}
function parseIdsFlexible(val) {
  if (val == null || val === '') return []
  if (Array.isArray(val)) return val.map(String)
  if (typeof val === 'number') return [String(val)]

  if (typeof val === 'string') {
    let s = val.trim()
    try {
      let maybe = JSON.parse(s)
      if (typeof maybe === 'string') {
        s = maybe
        maybe = JSON.parse(s)
      }

      if (Array.isArray(maybe)) return maybe.map(String)
      if (maybe != null) return [String(maybe)]
    } catch (_) {}

    return s
      .replace(/^\[|\]$/g, '')
      .split(',')
      .map(v => v.replace(/"/g, '').trim())
      .filter(Boolean)
  }

  return [String(val)]
}


/* ---------------- steps ---------------- */
async function loadSteps() {
  try {
    const [s1, s2, s3, s6] = await Promise.all([
      axios.get(`/submissions/${submissionId}/step1`),
      axios.get(`/submissions/${submissionId}/step2b`),
      axios.get(`/submissions/${submissionId}/step3`),
      axios.get(`/submissions/${submissionId}/step6`),
    ])
    step1.value = s1.data
    step2.value = s2.data
    step3.value = s3.data
    step6.value = s6.data

    // console.log('[Step 2 raw]', step2.value)
  } catch (e) {
    console.warn('Failed to load one or more steps:', e)
  }
}

/* ---------------- libraries ---------------- */
async function loadLibraries() {
  try {
    const [a, g, p, pa, se, po, hi, h, nuhra, s] = await Promise.all([
      axios.get('/libraries/api/agencies'),
      axios.get('/libraries/research-grant-types'),
      axios.get('/libraries/dost-pillars'),
      axios.get('/libraries/priority-areas'),
      axios.get('/libraries/socioeconomic'),
      axios.get('/libraries/portfolio'),
      axios.get('/libraries/hnrda-item'),
      axios.get('/libraries/hnrda'),
      axios.get('/libraries/nuhra'),
      axios.get('/libraries/sdgs'),
    ])

    agencies.value      = normalizeList(a.data)
    grantTypes.value    = normalizeList(g.data)
    pillars.value       = normalizeList(p.data)
    priorityAreas.value = normalizeList(pa.data)
    socioeconomic.value = normalizeList(se.data)
    portfolios.value    = normalizeList(po.data)
    hnrdaItems.value    = normalizeList(hi.data)
    hnrda.value         = normalizeList(h.data)
    nuhra.value         = normalizeList(nuhra.data)
    sdgs.value          = normalizeList(s.data)

    // console.log('LIB samples:', {
    //   agency: agencies.value[0],
    //   grant: grantTypes.value[0],
    //   pillar: pillars.value[0],
    //   pa: priorityAreas.value[0],
    //   socioE: socioeconomic.value[0],
    //   portfolio: portfolios.value[0],
    //   hnrdaItem: hnrdaItems.value[0],
    //   hnrda: hnrda.value[0],
    //   sdg: sdgs.value[0],
    // })
  } catch (error) {
    console.warn('Failed to load libraries:', error)
  }
}

const sitesOfImplementation = ref([])
const isLoadingSites = ref(false)

async function fetchSitesOfImplementation() {
  try {
    const sid = submissionId
    const cid = conceptId.value
    if (!sid || !cid) return

    isLoadingSites.value = true
    const { data } = await axios.get(`/submissions/${sid}/concepts/${cid}/sites-with-names`)
    if (data.ok) {
      sitesOfImplementation.value = data.sites || []
      console.log('[S7] sites:', JSON.parse(JSON.stringify(sitesOfImplementation.value)))
    } else {
      console.warn('[S7] Failed to load sites:', data.message)
    }
  } catch (error) {
    console.error('[S7] Error fetching sites of implementation:', error)
  } finally {
    isLoadingSites.value = false
  }
}

const displaySites = computed(() =>
  (sitesOfImplementation.value || []).map(s => ({
    barangay:
      s.disp_barangay ??
      s.barangay_name ??
      s.foreign_barangay ??
      '—',
    municipality:
      s.disp_municipality ??
      s.municipality_name ??
      s.foreign_municipality ??
      '—',
    district:
      s.disp_district ??
      s.foreign_district ??
      '—',
    province:
      s.disp_province ??
      s.province_name ??
      s.foreign_province ??
      '—',
    region:
      s.disp_region ??
      s.region_name ??
      s.foreign_region ??
      '—',
    country:
      s.disp_country ??
      s.country_name ??
      '—',
    site_id: s.site_id ?? Math.random(), // stable-ish key
  }))
)

const lineItemBudget = ref([])
const isLoadingBudget = ref(false)

async function fetchLineItemBudget() {
  if (!submissionId) return
  isLoadingBudget.value = true
  try {
    const { data } = await axios.get(`/submissions/${submissionId}/lib-budget`)
    if (data.ok) {
      lineItemBudget.value = data.budget
    } else {
      console.warn('Failed to fetch line item budget:', data.message)
    }
  } catch (e) {
    console.error('Error fetching budget:', e)
  } finally {
    isLoadingBudget.value = false
  }
}

const files = ref([])

onMounted(async () => {
   const sid = submissionId
    const cid = conceptId.value
  const res = await axios.get(`/submission/${sid}/concept/${cid}/supplementary-files`)
  if (res.data.ok) {
    files.value = res.data.files
  }
})

const team = ref([]);

onMounted(async () => {
  const sid = submissionId
  const { data } = await axios.get(`/submissions/${sid}/team-members`);
  if (data.ok) team.value = data.members || [];
});

/* ---------------- helpers ---------------- */
function getTitleById(id, list, key = 'id', label = 'title') {
  const arr = normalizeList(list)
  if (!arr.length || id == null || id === '') return 'N/A'
  const hit = arr.find(item => String(item[key]) === String(id))
  return hit?.[label] ?? 'N/A'
}
function getTitlesByIds(ids, list, key = 'id', label = 'title') {
  const arr = normalizeList(list)
  const wanted = parseIdsFlexible(ids)
  if (!arr.length || !wanted.length) return []
  return arr.filter(item => wanted.includes(String(item[key]))).map(item => item[label])
}

// keyed lookups based on your samples
const getAgencyTitle   = id  => getTitleById(id, agencies.value,      'agency_id', 'title')
const getGrantType     = id  => getTitleById(id, grantTypes.value,    'research_grant_type_id', 'title')
const getPillar        = id  => getTitleById(id, pillars.value,       'pillars_id', 'title')
const getPriority      = id  => getTitleById(id, priorityAreas.value, 'pa_id', 'title')
const getSDGTitles     = ids => getTitlesByIds(ids, sdgs.value,       'sdg_id', 'title')
function getSocioEconomicTitles(ids) {
  const arr = normalizeList(socioeconomic.value)
  const key =
    (arr[0] && (arr[0].socioE_id != null ? 'socioE_id'
              : arr[0].se_id != null ? 'se_id'
              : arr[0].socioeconomic_id != null ? 'socioeconomic_id'
              : 'id')) || 'id'
  return getTitlesByIds(ids, arr, key, 'title')
}
function getPortfolioTitles(ids) {
  const arr = normalizeList(portfolios.value)
  const key =
    (arr[0] && (arr[0].portfolio_id != null ? 'portfolio_id'
              : arr[0].id != null ? 'id'
              : 'portfolio_id')) || 'portfolio_id'
  return getTitlesByIds(ids, arr, key, 'title')
}
function getHNRDAItem(id) {
  const arr = hnrdaItems.value // skip normalizeList
  const matchId = String(id)

  const result = arr.find(item => String(item.hnrda_item_id) === matchId)
  return result || null
}

const getHNRDATitle = id => getTitleById(id, hnrda.value, 'value', 'title')

/* ---------------- nav ---------------- */
const handleNext = async () => {
  Swal.fire({
    icon: 'success',
    title: 'Proposal submitted successfully!',
    text: 'Please make sure to accomplish the Client Satisfaction Form (CSF) as part of the process. Your feedback is important!',
    confirmButtonColor: '#3085d6',
    confirmButtonText: 'OK',
  }).then(() => {
    showCSFModal.value = true
    // Optionally still emit next if needed for navigation (comment out if not needed)
    // emit('next')
  })
}
const handlePrev = () => emit('prev')

onMounted(async () => {
  try {
    const res = await axios.get('/api/csf/questions');
    csfQuestions.value = res.data.map(q => ({ text: q.question, response: '', comment: '' }));
  } catch (e) {
    //console.error('Failed loading CSF questions:', e);
  }
})

onMounted(async () => {
  console.time('init')
  await Promise.all([
    loadSteps(),
    loadLibraries(),
    fetchSitesOfImplementation(),
    fetchLineItemBudget()
  ])
  console.timeEnd('init')
})

// --- Proposal-type gates (mirrors Step2b rules) ---
const proposalType = computed(() => Number(step1.value?.proposal_type ?? selectedConcept.value?.concept?.proposal_type ?? 0))
const isProgram      = computed(() => [1, 3, 5].includes(proposalType.value))  // R&D Program, Non-R&D Program, Startup Program
const isRDProject    = computed(() => proposalType.value === 2)
const isNonRDProject = computed(() => proposalType.value === 4)
const isStartupProj  = computed(() => proposalType.value === 6)
// (TECHNICOM project is 7; include if you need: const isTechnicom = computed(() => proposalType.value === 7))

// Dynamic labels/headings like Step2b
const detailsHeader = computed(() => isProgram.value ? 'Step 2: Program Details' : 'Step 2: Project Details')
const titleLabel    = computed(() => isProgram.value ? 'Program Title' : 'Project Title')

</script>

<template>
  <div class="space-y-8">
    <h2 class="text-lg font-bold">Step 6: Review & Submit</h2>
    <hr/>

    <!-- STEP 1 -->
    <section v-if="step1" class="text-sm space-y-1">
      <h3 class="font-semibold text-blue-800">Step 1: Introduction</h3>
      <div><strong>Call for Proposal:</strong> {{ step1.call_proposal_title }}</div>
      <div><strong>Type of Proposal:</strong> {{ proposalTypes[step1.proposal_type] }}</div>
      <div><strong>Proposal Classification:</strong> {{ proposalClassifications[step1.proposal_classification] }}</div>
    </section>

    <!-- STEP 2 -->
    <section v-if="step2" class="text-sm space-y-1">
      <h3 class="font-semibold text-blue-800">{{ detailsHeader }}</h3>

      <div><strong>{{ titleLabel }}:</strong> {{ step2.public_title }}</div>
      <div><strong>Start Date:</strong>  {{ step2.target_start_date?.split(' ')[0] }}</div>
      <div><strong>End Date:</strong> {{ step2.target_completion_date?.split(' ')[0] }}</div>
      <div><strong>Implementing Agency:</strong> {{ getAgencyTitle(step2.implementing_agency_id) }}</div>

      <div>
        <strong>Co-implementing Agencies:</strong>
        {{ getTitlesByIds(step2.co_implementing_agency_ids, agencies, 'agency_id', 'title').join(', ') || 'N/A' }}
      </div>

      <div>
        <strong>Cooperating Agency:</strong>
        {{
          getTitlesByIds(
            step2.cooperating_agencies ?? step2.cooperating_agency_ids,
            agencies,
            'agency_id',
            'title'
          ).join(', ') || 'N/A'
        }}
      </div>
      <template v-if="!isProgram">
        <div class="mt-2">
          <strong>Site(s) of Implementation:</strong>
          <table class="table-auto border w-full text-xs mt-1">
            <thead class="bg-blue-100">
              <tr>
                <th class="border px-2 py-1">Site #</th>
                <th class="border px-2 py-1">Barangay</th>
                <th class="border px-2 py-1">Municipality</th>
                <th class="border px-2 py-1">Province</th>
                <th class="border px-2 py-1">Region</th>
                <th class="border px-2 py-1">Country</th>
              </tr>
            </thead>

            <tbody v-if="displaySites.length">
              <tr v-for="(site, idx) in displaySites" :key="site.site_id || idx">
                <td class="border px-2 py-1">Site {{ idx + 1 }}</td>
                <td class="border px-2 py-1">{{ site.barangay }}</td>
                <td class="border px-2 py-1">{{ site.municipality }}</td>
                <td class="border px-2 py-1">{{ site.province }}</td>
                <td class="border px-2 py-1">{{ site.region }}</td>
                <td class="border px-2 py-1">{{ site.country }}</td>
              </tr>
            </tbody>

            <tbody v-else>
              <tr>
                <td class="border px-2 py-2 text-center" colspan="7">
                  No sites provided.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>


        <div><strong>Type of Research:</strong> {{ getGrantType(step2.research_type) }}</div>
        <div><strong>DOST Pillars:</strong> {{ getPillar(step2.pillars_id) }}</div>
        <div><strong>Priority Areas:</strong> {{ getPriority(step2.pareas_id) }}</div>
        <div><strong>8-Point Agenda:</strong> {{ getSocioEconomicTitles(step2.socioE_ids).join(', ') || 'N/A' }}</div>
        <div><strong>Portfolio:</strong> {{ getPortfolioTitles(step2.portfolio_ids).join(', ') || 'N/A' }}</div>
        <div><strong>HNRDA:</strong> {{ getHNRDATitle(step2.hnrda_id) || 'N/A' }} </div>
        <div><strong>HNRDA Item:</strong> {{ getHNRDAItem(step2.hnrda_item_id)?.title || 'N/A' }}</div>      
        <div><strong>SDG Addressed:</strong> {{ getSDGTitles(step2.sdg_ids).join(', ') || 'N/A' }}</div>

      <!-- Rich Text -->
      <div><strong>Executive Summary:</strong><div v-html="step2.executive_summary"></div></div><br />
      <template v-if="!isProgram">
        <div><strong>Introduction:</strong><div v-html="step2.introduction"></div></div><br />
        <div><strong>Rationale / Significance:</strong><div v-html="step2.rationale"></div></div><br />
        <div><strong>Scientific Basis / Framework:</strong><div v-html="step2.scientific_framework"></div></div><br />
        <div><strong>General Objectives:</strong><div v-html="step2.objectives"></div></div><br />
        <div><strong>Specific Objectives:</strong><div v-html="step2.specific_objectives"></div></div><br />
        <div><strong>Review of Literature:</strong><div v-html="step2.literature"></div></div><br />
      </template>
      <div><strong>Methodology:</strong><div v-html="step2.methodology"></div></div><br />
      <template v-if="!isProgram">
        <div><strong>Expected Outcomes:</strong><div v-html="step2.expected_outcome"></div></div><br />
        <div><strong>Social Impact:</strong><div v-html="step2.social_impact"></div></div><br />
        <div><strong>Economic Impact:</strong><div v-html="step2.economic_impact"></div></div><br />
      </template>
      <div><strong>Target Beneficiaries:</strong><div v-html="step2.beneficiaries"></div></div><br />
      <div><strong>Sustainability Plan:</strong><div v-html="step2.sustainability"></div></div><br />
      <div><strong>GAD Score:</strong> {{ step2.gad_score }}</div><br />
      <template v-if="!isProgram">
        <div><strong>Limitations of the Project:</strong><div v-html="step2.limitations"></div></div><br />
        <div><strong>Risks and Assumptions:</strong><div v-html="step2.risks_assumptions"></div></div><br />
        <div><strong>Literature Cited:</strong><div v-html="step2.literature_cited"></div></div><br />
      </template>
         <div><strong>Discussion on the results of related DOST-GIA funded Programs/projects previously handled by the same Program Leader (if any):</strong><div v-html="step2.discussion"></div></div><br />
    </section>

    <!-- STEP 3: Line Item Budget -->
    <section v-if="step3 " class="text-sm space-y-1">
      <h3 class="font-semibold text-blue-800">Step 3: Line Item Budget</h3>

      <div class="mt-2">
        <strong>LIB Budget Summary (per Year):</strong>
       <table class="table-auto border w-full text-xs mt-1">
          <thead class="bg-blue-100">
            <tr>
              <th class="border px-2 py-1">YEAR</th>
              <th class="border px-2 py-1 text-right">COUNTERPART FUND</th>
              <th class="border px-2 py-1 text-right">DOST FUND</th>
              <th class="border px-2 py-1 text-right">TOTAL</th>
            </tr>
          </thead>
          <tbody v-if="lineItemBudget.length">
            <tr v-for="row in lineItemBudget" :key="row.year">
              <td class="border px-2 py-1">Year {{ row.year }}</td>
              <td class="border px-2 py-1 text-right">₱{{ row.counterpart.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
              <td class="border px-2 py-1 text-right">₱{{ row.dost.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
              <td class="border px-2 py-1 text-right">₱{{ row.total.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr>
              <td colspan="4" class="border px-2 py-2 text-center">No budget data found.</td>
            </tr>
          </tbody>
        </table>
        <div v-if="lineItemBudget.length" class="text-sm font-semibold mt-2 flex flex-col items-end space-y-1">
          <div>Total Proposed Budget: ₱{{ lineItemBudget.reduce((t, r) => t + r.total, 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>
          <div>Total Proposed Counterpart Fund: ₱{{ lineItemBudget.reduce((t, r) => t + r.counterpart, 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>
          <div>Total Proposed DOST Fund: ₱{{ lineItemBudget.reduce((t, r) => t + r.dost, 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>
        </div>
      </div>
    </section>

    <section v-if="team.length" class="text-sm space-y-2">
      <h3 class="font-semibold text-blue-800">Step 4: Team Members</h3>
      <table class="w-full text-left border text-sm">
        <thead class="bg-blue-100 font-semibold">
          <tr>
            <th class="p-2 border">Name</th>
            <th class="p-2 border">Contact Details</th>
            <th class="p-2 border">Role</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(m, i) in team" :key="i">
            <td class="p-2 border">{{ m.name }}</td>
            <td class="p-2 border">{{ m.contact }}</td>
            <td class="p-2 border">{{ m.role }}</td>
          </tr>
        </tbody>
      </table>
    </section>


    <!-- STEP 6: Supplementary Files -->
    <section v-if="files.length" class="text-sm space-y-2">
      <h3 class="font-semibold text-blue-800">Step 5: Supplementary Files</h3>

      <table class="w-full text-left border shadow text-sm">
        <thead class="bg-blue-100 font-semibold">
          <tr>
            <th class="p-2 border">TYPE</th>
            <th class="p-2 border">FILE NAME</th>
            <th class="p-2 border">DATE UPLOADED</th>
            <th class="p-2 border">REVISION</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="file in files" :key="file.file_name">
            <td class="p-2 border">{{ file.type || '—' }}</td>
            <td class="p-2 border">{{ file.file_name || '—' }}</td>
            <td class="p-2 border">{{ file.date_uploaded || '—' }}</td>
            <td class="p-2 border text-center">{{ file.revision ?? 0 }}</td>
          </tr>
        </tbody>
      </table>
    </section>
    <!-- Footer Buttons -->
    <div class="mt-6 flex justify-between">
      <button @click="handlePrev" type="button" class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-red-700">← Back</button>
      <a href="/dashboard" class="px-4 py-2 border rounded">Cancel</a>
      <button type="submit" @click="handleNext" class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700">Submit →</button>
    </div>
  </div>
            <CSFModal :show="showCSFModal" :questions="csfQuestions" @close="showCSFModal = false"  :concept-id="conceptId"/>

</template>
