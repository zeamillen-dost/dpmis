<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'

const props = defineProps({
  submissionId: { type: [Number, String], required: true },
  implementingAgencyId: { type: [Number, String], required: true },
  userRoleIds: { type: Array, default: () => [] },
})

/**
 * Roles:
 * - proponent is role_id=2 (based on your legacy)
 */
const isProponent = computed(() => (props.userRoleIds || []).map(Number).includes(2))

/**
 * State
 */
const libYears = ref([])                 // [{lib_id, cyear}]
const selectedLibId = ref(null)

const libItems = ref([])                 // LIB items for selected year
const aepList = ref([])                  // Actual equipment purchased list
const equipmentStatus = ref(null)         // {equipment_status, status_title, legend}

const supplTypes = ref([])               // supplementary types
const uploadedSuppl = ref([])            // uploaded supplementaries for selected year

const loading = ref(false)

/**
 * Modal state: Add/Edit Equipment
 */
const showEquipModal = ref(false)
const isEditing = ref(false)
const editingSubequipId = ref(null)

const equipForm = ref({
  lib_item_id: '',
  location_equipment: '',
  person_accountable: '',
  aep_quantity: '',
  aep_description: '',
  aa_unitcost: '',
  aa_totalcost: '',
  serial_number: '',
  date_acquired: '',
  inv_controlno: '',
  item_condition: '',
  equipment_remarks: '',
})

/**
 * Modal state: Upload supplementary
 */
const showUploadModal = ref(false)
const uploadSupplId = ref('')
const uploadFile = ref(null)

/**
 * Hide/Show submit button logic (ported from your legacy behavior)
 * NOTE: You can adjust thresholds if your new workflow differs.
 */
const submitHidden = computed(() => {
  const s = Number(equipmentStatus.value?.equipment_status ?? 0)

  // proponent: hide when >= 50
  if (isProponent.value && s >= 50) return true

  // non-proponent: hide when 50..56
  if (!isProponent.value && s >= 50 && s <= 56) return true

  // non-proponent: hide when <=11 OR >=73
  if (!isProponent.value && (s <= 11 || s >= 73)) return true

  // special cases: proponent OR role 11, hide when 57 or 74
  if ((isProponent.value || (props.userRoleIds || []).map(Number).includes(11)) && (s === 57 || s === 74)) return true

  return false
})

/**
 * Fetchers
 */
async function fetchLibYears() {
  const { data } = await axios.post(`/equipment/lib/years`, {
    submission_id: props.submissionId,
  })
  libYears.value = data?.submission_lib || []
  if (!selectedLibId.value && libYears.value.length) {
    selectedLibId.value = libYears.value[0].lib_id
  }
}



async function fetchLibItems() {
  if (!selectedLibId.value) return
  const { data } = await axios.post(`/equipment/lib/items`, {
    lib_id: Number(selectedLibId.value),
    impl_agency: Number(selectedAgencyId.value),
    submission_id: Number(props.submissionId),
    })

  libItems.value = data?.libitemlist || []
}



async function fetchAepList() {
  if (!selectedLibId.value) return

  const { data } = await axios.post(`/equipment/aep/list`, {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    impl_agency: Number(selectedAgencyId.value),
  })

  aepList.value = data?.aep_list || []
  equipmentStatus.value = data?.subequip_status || null
}


async function fetchSupplTypes() {
  const { data } = await axios.get(`/equipment/supplementaries`)
  supplTypes.value = data || []
}

async function fetchUploadedSuppl() {
  if (!selectedLibId.value) return

  const { data } = await axios.post(`/equipment/supplementaries/list`, {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    impl_agency: Number(selectedAgencyId.value),
  })

  uploadedSuppl.value = data?.uploaded_list || []
}

async function refreshAll() {
  loading.value = true
  try {
    await fetchLibYears()      // this sets selectedLibId
    await fetchSupplTypes()
    await fetchLibItems()
    await fetchAepList()
    await fetchUploadedSuppl()
  } finally {
    loading.value = false
  }
}



/**
 * Add/Edit Equipment Modal helpers
 */
function resetEquipForm() {
  equipForm.value = {
    lib_item_id: '',
    location_equipment: '',
    person_accountable: '',
    aep_quantity: '',
    aep_description: '',
    aa_unitcost: '',
    aa_totalcost: '',
    serial_number: '',
    date_acquired: '',
    inv_controlno: '',
    item_condition: '',
    equipment_remarks: '',
  }
}

function openAddFromLibItem(libItemId) {
  resetEquipForm()
  equipForm.value.lib_item_id = String(libItemId)
  isEditing.value = false
  editingSubequipId.value = null
  showEquipModal.value = true
}

function openEdit(row) {
  resetEquipForm()
  isEditing.value = true
  editingSubequipId.value = row.subequip_id

  equipForm.value.lib_item_id = String(row.lib_item_id ?? '')
  equipForm.value.location_equipment = row.location_equipment ?? ''
  equipForm.value.person_accountable = row.person_accountable ?? ''
  equipForm.value.aep_quantity = row.aep_quantity ?? ''
  equipForm.value.aep_description = row.aep_description ?? ''
  equipForm.value.aa_unitcost = row.aa_unitcost ?? ''
  equipForm.value.aa_totalcost = row.aa_totalcost ?? ''
  equipForm.value.serial_number = row.serial_number ?? ''
  equipForm.value.date_acquired = row.date_acquired ? String(row.date_acquired).substring(0, 10) : ''
  equipForm.value.inv_controlno = row.inv_controlno ?? ''
  equipForm.value.item_condition = row.item_condition ?? ''
  equipForm.value.equipment_remarks = row.equipment_remarks ?? ''

  showEquipModal.value = true
}

async function saveEquipment() {
  if (!equipForm.value.location_equipment || !equipForm.value.person_accountable || !equipForm.value.aep_description) {
    await Swal.fire('Missing Fields', 'Location, Accountable Person, and Description are required.', 'warning')
    return
  }

  const payload = {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    implementing_agency: Number(props.implementingAgencyId),
    lib_item_id: Number(equipForm.value.lib_item_id),
    location_equipment: equipForm.value.location_equipment,
    person_accountable: equipForm.value.person_accountable,
    aep_quantity: Number(equipForm.value.aep_quantity),
    aep_description: equipForm.value.aep_description,
    aa_unitcost: Number(equipForm.value.aa_unitcost),
    aa_totalcost: Number(equipForm.value.aa_totalcost),
    serial_number: equipForm.value.serial_number,
    date_acquired: equipForm.value.date_acquired || null,
    inv_controlno: equipForm.value.inv_controlno,
    item_condition: equipForm.value.item_condition,
    equipment_remarks: equipForm.value.equipment_remarks,
  }

  let res
  if (!isEditing.value) {
    res = await axios.post(`/equipment/items`, payload)
  } else {
    res = await axios.put(`/equipment/items/${editingSubequipId.value}`, payload)
  }

  const data = res?.data
  if (data?.not_allowed === 'not allowed') {
    await Swal.fire('Not Allowed', 'Acquisition is already completed!', 'error')
    return
  }

  showEquipModal.value = false
  await fetchAepList()
}


/**
 * Upload supplementary
 */
function openUpload() {
  uploadSupplId.value = ''
  uploadFile.value = null
  showUploadModal.value = true
}

async function uploadSupplementary() {
  if (!uploadSupplId.value) {
    await Swal.fire('Required', 'Please select supplementary type.', 'warning')
    return
  }
  if (!uploadFile.value) {
    await Swal.fire('Required', 'Please choose a file.', 'warning')
    return
  }

  // legacy: if not proponent and suppl_id != 32, confirm overwrite
  if (!isProponent.value && String(uploadSupplId.value) !== '32') {
    const { isConfirmed } = await Swal.fire({
      title: 'Upload now?',
      text: 'This will overwrite the existing file (if any). Continue?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, Upload',
      cancelButtonText: 'Cancel',
    })
    if (!isConfirmed) return
  }

  const fd = new FormData()
  fd.append('file_upload', uploadFile.value)
  fd.append('id', uploadSupplId.value) // suppl_id
  fd.append('lib_id', String(selectedLibId.value))
  fd.append('impl_agency', String(props.implementingAgencyId))
  fd.append('submission_id', String(props.submissionId))

  await axios.post(`/equipment/supplementaries/upload`, fd, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })

  showUploadModal.value = false
  await fetchUploadedSuppl()

  await Swal.fire('Uploaded', 'Supplementary file uploaded successfully.', 'success')
}

/**
 * Submit LEP (List of Equipment Purchased)
 */
async function submitLEP() {
  const { isConfirmed } = await Swal.fire({
    title: 'Submit LEP?',
    text: "You won't be able to revert this!",
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, Submit',
    cancelButtonText: 'Cancel',
  })
  if (!isConfirmed) return

  const yearLabel = libYears.value.find(y => Number(y.lib_id) === Number(selectedLibId.value))?.cyear ?? ''

  await axios.post(`/equipment/submit`, {
    submission_id: Number(props.submissionId),
    lib_id: Number(selectedLibId.value),
    year: String(yearLabel),
    impl_agency: Number(selectedAgencyId.value),
  })

  await fetchAepList()
  await Swal.fire('Submitted', 'LEP successfully submitted.', 'success')
}

const agencies = ref([])                 // dropdown list
const selectedAgencyId = ref(Number(props.implementingAgencyId) || 0)

async function fetchAgencies() {
  if (!selectedLibId.value) return

const { data } = await axios.post(`/equipment/agencies`, {
  submission_id: Number(props.submissionId),
})


  agencies.value = data?.agencies || []

  // if current selected not in list, reset to 0
  const exists = agencies.value.some(a => Number(a.id) === Number(selectedAgencyId.value))
  if (!exists) selectedAgencyId.value = 0
}


/**
 * Watch year change
 */
watch(selectedLibId, async () => {
  await fetchAgencies()
  await fetchLibItems()
  await fetchAepList()
  await fetchUploadedSuppl()
})

watch(selectedAgencyId, async () => {
  await fetchLibItems()
  await fetchAepList()
  await fetchUploadedSuppl()
})

onMounted(refreshAll)


</script>

<template>
  <div class="space-y-6">
    <!-- Header row -->
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
    <!-- Year -->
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

    <!-- Implementing Agency -->
    <div class="w-full md:w-96">
        <label class="block text-sm font-semibold text-gray-700">Implementing Agency/Institution</label>
        <select
        v-model="selectedAgencyId"
        class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm px-3 py-2"
        >
        <option v-for="a in agencies" :key="a.id" :value="a.id">
            {{ a.title }}
        </option>
        </select>
    </div>

    <!-- Buttons -->
    <div class="flex gap-2 md:ml-auto">
        <button
        class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-md shadow"
        @click="openUpload"
        >
        Upload Supplementary
        </button>

        <button
        v-if="!submitHidden"
        class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-md shadow"
        @click="submitLEP"
        >
        Submit LEP
        </button>
    </div>
    </div>


    <!-- LIB Items -->
    <div class="border rounded-lg overflow-hidden">
      <div class="bg-blue-600 text-white px-4 py-3 font-semibold">
        Equipment per LIB (Items)
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm border">
          <thead class="bg-blue-100 uppercase text-xs text-left tracking-wide">
            <tr>
              <th class="border px-3 py-2">#</th>
              <th class="border px-3 py-2">Description</th>
              <th class="border px-3 py-2">Cost Type</th>
              <th class="border px-3 py-2">Qty</th>
              <th class="border px-3 py-2">Amount</th>
              <th class="border px-3 py-2">Fund</th>
              <th class="border px-3 py-2">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(it, idx) in libItems" :key="it.lib_item_id" class="odd:bg-gray-50">
              <td class="border px-3 py-2">{{ idx + 1 }}</td>
              <td class="border px-3 py-2">{{ it.co_description }}</td>
              <td class="border px-3 py-2">
                {{ String(it.cost_type) === '0' ? 'Direct Cost' : 'Indirect Cost' }}
              </td>
              <td class="border px-3 py-2">{{ it.co_quantity }}</td>
              <td class="border px-3 py-2">{{ it.co_amount }}</td>
              <td class="border px-3 py-2">{{ it.pacounterpart_dost ?? 'DOST' }}</td>
              <td class="border px-3 py-2">
                <button class="text-blue-600 hover:underline" @click="openAddFromLibItem(it.lib_item_id)">
                  Add Equipment
                </button>
              </td>
            </tr>

            <tr v-if="!libItems.length">
              <td colspan="7" class="border px-3 py-6 text-center text-gray-500">No LIB items.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- AEP List -->
    <div class="border rounded-lg overflow-hidden">
      <div class="bg-blue-600 text-white px-4 py-3 font-semibold flex items-center justify-between">
        <span>Actual List of Equipment Purchased (AEP)</span>
        <span class="text-xs font-normal">
          Status: {{ equipmentStatus?.status_title ?? '—' }}
        </span>
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm border">
          <thead class="bg-blue-100 uppercase text-xs text-left tracking-wide">
            <tr>
              <th class="border px-3 py-2">#</th>
              <th class="border px-3 py-2">Location</th>
              <th class="border px-3 py-2">Accountable</th>
              <th class="border px-3 py-2">Qty</th>
              <th class="border px-3 py-2">Description</th>
              <th class="border px-3 py-2">Unit Cost</th>
              <th class="border px-3 py-2">Total Cost</th>
              <th class="border px-3 py-2">Serial</th>
              <th class="border px-3 py-2">Date Acquired</th>
              <th class="border px-3 py-2">Inv Ctrl No</th>
              <th class="border px-3 py-2">Condition</th>
              <th class="border px-3 py-2">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(r, idx) in aepList" :key="r.subequip_id" class="odd:bg-gray-50">
              <td class="border px-3 py-2">{{ idx + 1 }}</td>
              <td class="border px-3 py-2">{{ r.location_equipment }}</td>
              <td class="border px-3 py-2">{{ r.person_accountable }}</td>
              <td class="border px-3 py-2">{{ r.aep_quantity }}</td>
              <td class="border px-3 py-2">{{ r.aep_description }}</td>
              <td class="border px-3 py-2">{{ r.aa_unitcost }}</td>
              <td class="border px-3 py-2">{{ r.aa_totalcost }}</td>
              <td class="border px-3 py-2">{{ r.serial_number }}</td>
              <td class="border px-3 py-2">{{ r.date_acquired }}</td>
              <td class="border px-3 py-2">{{ r.inv_controlno }}</td>
              <td class="border px-3 py-2">{{ r.item_condition }}</td>
              <td class="border px-3 py-2">
                <button class="text-blue-600 hover:underline" @click="openEdit(r)">
                  Edit
                </button>
              </td>
            </tr>

            <tr v-if="!aepList.length">
              <td colspan="12" class="border px-3 py-6 text-center text-gray-500">No equipment rows.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Uploaded Supplementaries -->
    <div class="border rounded-lg overflow-hidden">
      <div class="bg-blue-600 text-white px-4 py-3 font-semibold">
        LEP Supplementary Documents
      </div>

      <div class="overflow-auto">
        <table class="min-w-full text-sm border">
          <thead class="bg-blue-100 uppercase text-xs text-left tracking-wide">
            <tr>
              <th class="border px-3 py-2">#</th>
              <th class="border px-3 py-2">Type</th>
              <th class="border px-3 py-2">File</th>
              <th class="border px-3 py-2">Uploaded</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(u, idx) in uploadedSuppl" :key="u.id ?? idx" class="odd:bg-gray-50">
              <td class="border px-3 py-2">{{ idx + 1 }}</td>
              <td class="border px-3 py-2">{{ u.suppl_title ?? u.suppl_id ?? u.type }}</td>
              <td class="border px-3 py-2">{{ u.filename ?? u.file_name ?? u.path }}</td>
              <td class="border px-3 py-2">{{ u.created_at ?? '—' }}</td>
            </tr>

            <tr v-if="!uploadedSuppl.length">
              <td colspan="4" class="border px-3 py-6 text-center text-gray-500">No uploaded supplementaries.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Equipment modal -->
    <div v-if="showEquipModal" class="fixed inset-0 bg-black/60 flex items-center justify-center p-4 z-50">
      <div class="bg-white w-full max-w-3xl rounded-lg shadow-lg overflow-hidden">
        <div class="bg-blue-600 text-white px-5 py-3 font-semibold flex justify-between items-center">
          <span>{{ isEditing ? 'Update Equipment' : 'Add Equipment' }}</span>
          <button class="text-white" @click="showEquipModal = false">✕</button>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
          <div>
            <label class="block font-semibold">Location of Equipment *</label>
            <input v-model="equipForm.location_equipment" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="block font-semibold">Person Accountable *</label>
            <input v-model="equipForm.person_accountable" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="block font-semibold">Quantity *</label>
            <input v-model="equipForm.aep_quantity" type="number" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="block font-semibold">Unit Cost *</label>
            <input v-model="equipForm.aa_unitcost" type="number" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div class="md:col-span-2">
            <label class="block font-semibold">Description *</label>
            <textarea v-model="equipForm.aep_description" rows="3" class="mt-1 w-full border rounded px-3 py-2"></textarea>
          </div>

          <div>
            <label class="block font-semibold">Total Cost *</label>
            <input v-model="equipForm.aa_totalcost" type="number" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="block font-semibold">Serial Number</label>
            <input v-model="equipForm.serial_number" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="block font-semibold">Date Acquired</label>
            <input v-model="equipForm.date_acquired" type="date" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="block font-semibold">Inventory Control No.</label>
            <input v-model="equipForm.inv_controlno" class="mt-1 w-full border rounded px-3 py-2" />
          </div>

          <div class="md:col-span-2">
            <label class="block font-semibold">Condition</label>
            <textarea v-model="equipForm.item_condition" rows="2" class="mt-1 w-full border rounded px-3 py-2"></textarea>
          </div>

          <div class="md:col-span-2">
            <label class="block font-semibold">Remarks</label>
            <textarea v-model="equipForm.equipment_remarks" rows="2" class="mt-1 w-full border rounded px-3 py-2"></textarea>
          </div>
        </div>

        <div class="border-t px-5 py-4 flex justify-end gap-2">
          <button class="px-4 py-2 rounded border" @click="showEquipModal = false">Cancel</button>
          <button class="px-4 py-2 rounded bg-blue-600 text-white" @click="saveEquipment">
            {{ isEditing ? 'Update' : 'Add' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Upload modal -->
    <div v-if="showUploadModal" class="fixed inset-0 bg-black/60 flex items-center justify-center p-4 z-50">
      <div class="bg-white w-full max-w-xl rounded-lg shadow-lg overflow-hidden">
        <div class="bg-blue-600 text-white px-5 py-3 font-semibold flex justify-between items-center">
          <span>Upload Supplementary</span>
          <button class="text-white" @click="showUploadModal = false">✕</button>
        </div>

        <div class="p-5 space-y-4 text-sm">
          <div>
            <label class="block font-semibold">Supplementary *</label>
            <select v-model="uploadSupplId" class="mt-1 w-full border rounded px-3 py-2">
              <option value="">Select</option>
              <option v-for="s in supplTypes" :key="s.id" :value="String(s.id)">
                {{ s.title }}
              </option>
            </select>
          </div>

          <div>
            <label class="block font-semibold">File *</label>
            <input type="file" class="mt-1 w-full" @change="e => (uploadFile = e.target.files?.[0] ?? null)" />
          </div>
        </div>

        <div class="border-t px-5 py-4 flex justify-end gap-2">
          <button class="px-4 py-2 rounded border" @click="showUploadModal = false">Cancel</button>
          <button class="px-4 py-2 rounded bg-green-600 text-white" @click="uploadSupplementary">Upload</button>
        </div>
      </div>
    </div>
  </div>
</template>
