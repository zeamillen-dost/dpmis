<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'

const props = defineProps({
  submissionId: { type: [Number, String], required: true },
  implementingAgencyId: { type: [Number, String], default: 0 }, // can be null in your current props
  userRoleIds: { type: Array, default: () => [] },
})

const libYears = ref([])
const selectedLibId = ref(null)

const agencies = ref([])
const selectedAgencyId = ref(0) // 0 = All Agencies

const summaryRows = ref([])
const obligations = ref([])

const loading = ref(false)

// ORS modal
const showOrsModal = ref(false)
const orsAgencyId = ref(0)
const orsForm = ref({
  payee: '',
  office: '',
  address: '',
  particulars: '',
  amount: '',
  for_year: '',
})
const unobligatedAmount = ref(0)

// DV modal
const showDvModal = ref(false)
const dvForm = ref({
  ors_id: null,
  payee: '',
  address: '',
  particulars: '',
  amount: '',
})
const unreleasedAmount = ref(0)

async function fetchLibYears() {
  const { data } = await axios.post('/orsdv/lib/years', {
    submission_id: Number(props.submissionId),
  })
  libYears.value = data?.submission_lib || []
  if (!selectedLibId.value && libYears.value.length) {
    selectedLibId.value = libYears.value[0].lib_id
  }
}

async function fetchAgencies() {
  const { data } = await axios.post('/orsdv/agencies', {
    submission_id: Number(props.submissionId),
  })
  agencies.value = data?.agencies || []
  // keep selection if still exists
  const exists = agencies.value.some(a => Number(a.id) === Number(selectedAgencyId.value))
  if (!exists) selectedAgencyId.value = 0
}

async function fetchSummary() {
  if (!selectedLibId.value) return
  const { data } = await axios.post('/orsdv/summary', {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    agency_id: Number(selectedAgencyId.value),
  })
  summaryRows.value = data?.summary || []
}

async function fetchObligations() {
  if (!selectedLibId.value) return
  const { data } = await axios.post('/orsdv/obligations/list', {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    agency_id: Number(selectedAgencyId.value),
  })
  obligations.value = data?.obligations || []
}

async function refreshAll() {
  loading.value = true
  try {
    await fetchLibYears()
    await fetchAgencies()
    await fetchSummary()
    await fetchObligations()
  } finally {
    loading.value = false
  }
}

// Open ORS modal (like agency_details in Joomla)
async function openOrsModal(agencyId) {
  orsAgencyId.value = Number(agencyId)
  const { data } = await axios.post('/orsdv/agency/details', {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    agency_id: Number(orsAgencyId.value),
  })

  orsForm.value.payee = data?.agency_name ?? ''
  orsForm.value.office = ''
  orsForm.value.address = ''
  orsForm.value.particulars = ''
  unobligatedAmount.value = Number(data?.unobligated ?? 0)
  orsForm.value.amount = (data?.unobligated_formatted ?? '0.00')
  orsForm.value.for_year = ''

  showOrsModal.value = true
}

// Submit ORS
async function submitORS() {
  const amount = parseFloat(String(orsForm.value.amount).replaceAll(',', '')) || 0
  if (amount <= 0) {
    await Swal.fire('Required', 'Amount is required.', 'warning')
    return
  }
  if (amount > unobligatedAmount.value) {
    await Swal.fire('Invalid Amount', 'Amount cannot be more than the unobligated amount.', 'error')
    return
  }

  const { isConfirmed } = await Swal.fire({
    text: "Please make sure of all the details. Details cannot be changed after submission. Do you want to proceed?",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'OK',
    allowOutsideClick: false,
  })
  if (!isConfirmed) return

  const res = await axios.post('/orsdv/obligations/create', {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    agency_id: Number(orsAgencyId.value),
    payee: orsForm.value.payee,
    office: orsForm.value.office,
    address: orsForm.value.address,
    particulars: orsForm.value.particulars,
    amount: amount,
    for_year: orsForm.value.for_year,
  })

  if (!res.data?.ok) {
    await Swal.fire('Failed', res.data?.message ?? 'Unable to submit ORS', 'error')
    return
  }

  showOrsModal.value = false
  await fetchSummary()
  await fetchObligations()

  await Swal.fire({ icon: 'success', title: 'Created Successfully!', timer: 1500, showConfirmButton: false })
}

// Open DV modal (obligation_details in Joomla)
async function openDvModal(orsId) {
  const { data } = await axios.post('/orsdv/obligations/details', { ors_id: Number(orsId) })
  if (!data?.ok) {
    await Swal.fire('Error', data?.message ?? 'ORS not found', 'error')
    return
  }

  dvForm.value.ors_id = Number(orsId)
  dvForm.value.payee = data?.payee ?? ''
  dvForm.value.address = data?.address ?? ''
  dvForm.value.particulars = data?.particular ?? ''
  dvForm.value.amount = data?.obligated_amount ?? '0.00'

  // unreleased = (obligated - released) is already calculated on backend list,
  // but we compute a safe fallback here from obligations table:
  const row = obligations.value.find(o => Number(o.ors_id) === Number(orsId))
  unreleasedAmount.value = Number(row?.unreleased ?? 0)

  showDvModal.value = true
}

// Submit DV
async function submitDV() {
  const amount = parseFloat(String(dvForm.value.amount).replaceAll(',', '')) || 0
  if (amount <= 0) {
    await Swal.fire('Required', 'Amount is required.', 'warning')
    return
  }
  if (amount > unreleasedAmount.value) {
    await Swal.fire('Invalid Amount', 'Amount cannot be more than the unreleased amount.', 'error')
    return
  }

  const { isConfirmed } = await Swal.fire({
    text: "Please make sure of all the details. Details cannot be changed after submission. Do you want to proceed?",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'OK',
    allowOutsideClick: false,
  })
  if (!isConfirmed) return

  const res = await axios.post('/orsdv/dv/create', {
    submission_id: Number(props.submissionId),
    ors_id: Number(dvForm.value.ors_id),
    payee: dvForm.value.payee,
    address: dvForm.value.address,
    particulars: dvForm.value.particulars,
    amount: amount,
  })

  if (!res.data?.ok) {
    await Swal.fire('Failed', res.data?.message ?? 'Unable to submit DV', 'error')
    return
  }

  showDvModal.value = false
  await fetchSummary()
  await fetchObligations()

  await Swal.fire({ icon: 'success', title: 'Created Successfully!', timer: 1500, showConfirmButton: false })
}

// Export helpers (you can replace with your PDF endpoints)
function exportORS(orsId) {
  window.open(`/orsdv/export/ors/${orsId}`, '_blank')
}
function exportDV(dvId) {
  window.open(`/orsdv/export/dv/${dvId}`, '_blank')
}

watch(selectedLibId, async () => {
  await fetchSummary()
  await fetchObligations()
})

watch(selectedAgencyId, async () => {
  await fetchSummary()
  await fetchObligations()
})

onMounted(refreshAll)
</script>

<template>
  <div class="space-y-6">
    <!-- Filters -->
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
      <div class="w-full md:w-72">
        <label class="block text-sm font-semibold text-gray-700">Select Year (LIB)</label>
        <select
          v-model="selectedLibId"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm px-3 py-2"
        >
          <option v-for="y in libYears" :key="y.lib_id" :value="y.lib_id">
            {{ y.cyear ?? ('LIB ' + y.lib_id) }}
          </option>
        </select>
      </div>

      <div class="w-full md:w-96">
        <label class="block text-sm font-semibold text-gray-700">Agency/ies</label>
        <select
          v-model="selectedAgencyId"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm px-3 py-2"
        >
          <option v-for="a in agencies" :key="a.id" :value="a.id">
            {{ a.title }}
          </option>
        </select>
      </div>
    </div>

    <!-- SUMMARY TABLE -->
    <div class="bg-white rounded-xl shadow border p-4">
      <h3 class="text-base font-semibold text-sky-700 mb-3">Agency Budget Summary</h3>

      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead>
            <tr class="bg-gray-50 text-gray-700">
              <th class="px-3 py-2 text-left">Agency</th>
              <th class="px-3 py-2 text-right">Approved Budget</th>
              <th class="px-3 py-2 text-right">Unobligated</th>
              <th class="px-3 py-2 text-right">Obligated</th>
              <th class="px-3 py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!summaryRows.length">
              <td colspan="5" class="px-3 py-4 text-center text-gray-500">No records.</td>
            </tr>

            <tr v-for="row in summaryRows" :key="row.agency_id" class="border-t">
              <td class="px-3 py-2">{{ row.agency }}</td>
              <td class="px-3 py-2 text-right">{{ Number(row.approved).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}</td>
              <td class="px-3 py-2 text-right">{{ Number(row.unobligated).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}</td>
              <td class="px-3 py-2 text-right">{{ Number(row.obligated).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}</td>
              <td class="px-3 py-2 text-right">
                <button
                  class="px-3 py-1 rounded bg-sky-600 text-white hover:bg-sky-700"
                  @click="openOrsModal(row.agency_id)"
                >
                  Obligate (ORS)
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- OBLIGATIONS TABLE -->
    <div class="bg-white rounded-xl shadow border p-4">
      <h3 class="text-base font-semibold text-sky-700 mb-3">Obligations</h3>

      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead>
            <tr class="bg-gray-50 text-gray-700">
              <th class="px-3 py-2 text-left">ORS No.</th>
              <th class="px-3 py-2 text-left">Payee</th>
              <th class="px-3 py-2 text-right">Obligated Amount</th>
              <th class="px-3 py-2 text-left">for the year</th>
              <th class="px-3 py-2 text-right">Unreleased</th>
              <th class="px-3 py-2 text-right">Released</th>
              <th class="px-3 py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!obligations.length">
              <td colspan="7" class="px-3 py-4 text-center text-gray-500">No obligations yet.</td>
            </tr>

            <tr v-for="o in obligations" :key="o.ors_id" class="border-t">
              <td class="px-3 py-2">{{ o.ors_no }}</td>
              <td class="px-3 py-2">{{ o.payee }}</td>
              <td class="px-3 py-2 text-right">{{ Number(o.obligated_amount).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}</td>
              <td class="px-3 py-2">{{ o.for_year }}</td>
              <td class="px-3 py-2 text-right">{{ Number(o.unreleased).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}</td>
              <td class="px-3 py-2 text-right">{{ Number(o.released).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}</td>
              <td class="px-3 py-2 text-right space-x-2">
                <button class="px-3 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700" @click="openDvModal(o.ors_id)">
                  Disburse (DV)
                </button>
                <button class="px-3 py-1 rounded bg-gray-700 text-white hover:bg-gray-800" @click="exportORS(o.ors_id)">
                  Export ORS
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ORS MODAL -->
    <div v-if="showOrsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div class="w-full max-w-3xl bg-white rounded-xl shadow-lg border p-4">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-lg font-semibold text-sky-700">Budget Obligation (ORS)</h3>
          <button class="text-gray-600 hover:text-black" @click="showOrsModal=false">✕</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="text-sm font-semibold">Payee</label>
            <input v-model="orsForm.payee" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="text-sm font-semibold">Office</label>
            <input v-model="orsForm.office" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
          </div>
          <div class="md:col-span-2">
            <label class="text-sm font-semibold">Address</label>
            <input v-model="orsForm.address" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
          </div>
          <div class="md:col-span-2">
            <label class="text-sm font-semibold">Particular</label>
            <textarea v-model="orsForm.particulars" rows="4" class="mt-1 w-full rounded border px-3 py-2 text-sm"></textarea>
          </div>
          <div>
            <label class="text-sm font-semibold">Amount</label>
            <input v-model="orsForm.amount" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
            <div class="text-xs text-gray-600 mt-1">
              Unobligated: {{ unobligatedAmount.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}
            </div>
          </div>
          <div>
            <label class="text-sm font-semibold">for the year</label>
            <input v-model="orsForm.for_year" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
          </div>
        </div>

        <div class="flex justify-end gap-2 mt-4">
          <button class="px-4 py-2 rounded border" @click="showOrsModal=false">Cancel</button>
          <button class="px-4 py-2 rounded bg-sky-600 text-white hover:bg-sky-700" @click="submitORS">Submit</button>
        </div>
      </div>
    </div>

    <!-- DV MODAL -->
    <div v-if="showDvModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div class="w-full max-w-3xl bg-white rounded-xl shadow-lg border p-4">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-lg font-semibold text-sky-700">Budget Disbursement (DV)</h3>
          <button class="text-gray-600 hover:text-black" @click="showDvModal=false">✕</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="text-sm font-semibold">Payee</label>
            <input v-model="dvForm.payee" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="text-sm font-semibold">Amount</label>
            <input v-model="dvForm.amount" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
            <div class="text-xs text-gray-600 mt-1">
              Unreleased: {{ unreleasedAmount.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) }}
            </div>
          </div>
          <div class="md:col-span-2">
            <label class="text-sm font-semibold">Address</label>
            <input v-model="dvForm.address" class="mt-1 w-full rounded border px-3 py-2 text-sm" />
          </div>
          <div class="md:col-span-2">
            <label class="text-sm font-semibold">Particular</label>
            <textarea v-model="dvForm.particulars" rows="4" class="mt-1 w-full rounded border px-3 py-2 text-sm"></textarea>
          </div>
        </div>

        <div class="flex justify-end gap-2 mt-4">
          <button class="px-4 py-2 rounded border" @click="showDvModal=false">Cancel</button>
          <button class="px-4 py-2 rounded bg-emerald-600 text-white hover:bg-emerald-700" @click="submitDV">Submit</button>
        </div>
      </div>
    </div>
  </div>
</template>
