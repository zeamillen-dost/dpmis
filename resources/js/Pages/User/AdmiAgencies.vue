<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import axios from 'axios'
import { Head } from '@inertiajs/vue3'
import Swal from 'sweetalert2'
import BaseModal from '@/Components/BaseModal.vue'
import AddnewButton from '@/Components/AddnewButton.vue'

const props = defineProps({
  countries: Array,
  regions: Array,
  provinces: Array,
  municipalities: Array,
  classifications: Array,
})

console.log('props.countries', props.countries)
console.log('props.regions', props.regions)
console.log('props.provinces', props.provinces)
console.log('props.municipalities', props.municipalities)
console.log('props.classifications', props.classifications)

// expose safe arrays to the template (never undefined)
const countries = computed(() => props.countries ?? [])
const regions = computed(() => props.regions ?? [])
const provinces = computed(() => props.provinces ?? [])
const municipalities = computed(() => props.municipalities ?? [])
const classifications = computed(() => props.classifications ?? [])

const agencies = ref([])
const search = ref('')
const perPage = ref(10)
const sortField = ref('agency_id')
const sortDirection = ref('desc')

// Modal State
const showModal = ref(false)
const isEditing = ref(false)
const form = ref({
  agency_id: null,
  code: '',
  title: '',
  classification: '',
  country_id: 177,
  region_id: 0,
  province_id: 0,
  municipality_id: 0,
  barangay_id: 0,
  foreign_address: '',
  remarks: '',
  dost_class_id: ''
})

// dependent lists
const filteredProvinces = computed(() =>
  provinces.value.filter(p => +p.region_id === +form.value.region_id)
)
const filteredMunicipalities = computed(() =>
  municipalities.value.filter(m => +m.province_id === +form.value.province_id)
)

const barangayList = ref([])

// reset children when parent changes
watch(() => form.value.country_id, () => {
  if (+form.value.country_id !== 177) {
    form.value.region_id = 0
    form.value.province_id = 0
    form.value.municipality_id = 0
    form.value.barangay_id = 0
    barangayList.value = []
  }
})

watch(() => form.value.region_id, () => {
  form.value.province_id = 0
  form.value.municipality_id = 0
  form.value.barangay_id = 0
  barangayList.value = []
})

watch(() => form.value.province_id, () => {
  form.value.municipality_id = 0
  form.value.barangay_id = 0
  barangayList.value = []
})

watch(() => form.value.municipality_id, async (newVal) => {
  form.value.barangay_id = 0
  barangayList.value = []
  if (newVal) {
    const res = await axios.get(`/libraries/locations/barangays?municipality_id=${newVal}`)
    barangayList.value = Array.isArray(res.data) ? res.data : []
  }
})

watch(() => form.value.dost_class_id, (newVal) => {
  const selected = classifications.value.find(c => +c.dost_class_id === +newVal)
  form.value.classification = selected ? selected.title : ''
})

// Fetch Data (unchanged)
const fetchData = async (url = null) => {
  try {
    Swal.fire({ title: 'Loading...', allowOutsideClick: false, didOpen: () => Swal.showLoading() })
    const isKeyboardEvent = url instanceof KeyboardEvent || url instanceof Event
    if (isKeyboardEvent) url = null

    const response = url
      ? await axios.get(url)
      : await axios.get(route('agencies.list'), {
          params: {
            search: search.value,
            perPage: perPage.value,
            sort: sortField.value,
            direction: sortDirection.value,
          }
        })

    agencies.value = response.data.agencies
    Swal.close()
  } catch (error) {
    console.error('Error fetching agencies:', error)
    Swal.fire('Error', 'Failed to fetch data.', 'error')
  }
}

const sortIcon = (field) => {
  if (sortField.value !== field) return 'sort'
  return sortDirection.value === 'asc' ? 'sort-up' : 'sort-down'
}

const sortBy = (field) => {
  if (sortField.value === field) {
    sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortField.value = field
    sortDirection.value = 'asc'
  }
  fetchData()
}

const resetForm = () => {
  form.value = {
    agency_id: null,
    code: '',
    title: '',
    classification: '',
    country_id: 177,
    region_id: 0,
    province_id: 0,
    municipality_id: 0,
    barangay_id: 0,
    foreign_address: '',
    remarks: '',
    dost_class_id: ''
  }
  barangayList.value = []
}

const openCreateModal = () => {
  resetForm()
  isEditing.value = false
  showModal.value = true
}

// ✅ Map nested objects to IDs so selects work in Edit
const openEditModal = (agency) => {
  form.value = {
    agency_id: agency.agency_id ?? null,
    code: agency.code ?? '',
    title: agency.title ?? '',
    remarks: agency.remarks ?? '',
    // classification (string label) + dost_class_id (id)
    classification: agency.classification ?? '',
    dost_class_id: agency.dost_class_id ?? agency.dost_class?.dost_class_id ?? '',
    // address:
    country_id: agency.country_id ?? agency.country?.country_id ?? 177,
    region_id: agency.region_id ?? agency.region?.region_id ?? 0,
    province_id: agency.province_id ?? agency.province?.province_id ?? 0,
    municipality_id: agency.municipality_id ?? agency.municipality?.municipality_id ?? 0,
    barangay_id: agency.barangay_id ?? agency.barangay?.barangay_id ?? 0,
    foreign_address: agency.foreign_address ?? ''
  }

  isEditing.value = true
  showModal.value = true

  // pre-load barangays if municipality already selected
  if (form.value.municipality_id) {
    axios
      .get(`/libraries/locations/barangays?municipality_id=${form.value.municipality_id}`)
      .then(res => { barangayList.value = Array.isArray(res.data) ? res.data : [] })
      .catch(() => { barangayList.value = [] })
  } else {
    barangayList.value = []
  }
}

const save = () => {
  const url = isEditing.value
    ? route('agencies.update', form.value.agency_id)
    : route('agencies.store')
  const method = isEditing.value ? 'put' : 'post'

  axios[method](url, form.value)
    .then(() => {
      showModal.value = false
      fetchData()
    })
    .catch(error => {
      console.error('Save failed:', error)
    })
}

onMounted(fetchData)
</script>


<template>
  <Head title="Agencies" />
  <div class="mt-4">
    <h2 class="text-2xl font-bold text-blue-800">LIST OF AGENCIES</h2>
  <hr/>
  </div>
  <div class="p-4">
    <!-- Top Controls -->
    <div class="flex justify-between items-center mb-4">
      <div class="flex gap-2">
        <input v-model="search" @keyup.enter="fetchData" placeholder="Search..." class="border p-2 rounded" />
        <select v-model="perPage" @change="fetchData" class="border px-6 py-2 rounded">
          <option value="5">5</option>
          <option value="10">10</option>
          <option value="25">25</option>
          <option value="50">50</option>
          <option value="60">60</option>
          <option value="70">70</option>
          <option value="80">80</option>
          <option value="90">90</option>
          <option value="100">100</option>
        </select>
      </div>
      <AddnewButton @click="openCreateModal">Add Agency</AddnewButton>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('agency_id')">
            ID <font-awesome-icon :icon="sortIcon('agency_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('code')">
            Code <font-awesome-icon :icon="sortIcon('code')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('title')">
            Title <font-awesome-icon :icon="sortIcon('title')" class="ml-1" />
          </th>
          <th class="border p-2">Region</th>
          <th class="border p-2">Province</th>
          <th class="border p-2">Municipality</th>
          <th class="border p-2">Barangay</th>
          <th class="border p-2">Foreign Address</th>
          <th class="border p-2">DOST Class</th>
          <th class="border p-2">Remarks</th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="agency in agencies?.data" :key="agency.agency_id" class="border-t">
          <td class="border p-2">{{ agency.agency_id }}</td>
          <td class="border p-2">{{ agency.code }}</td>
          <td class="border p-2">{{ agency.title }}</td>
          <td class="border p-2">{{ agency.region?.title ?? '' }}</td>
          <td class="border p-2">{{ agency.province?.title ?? '' }}</td>
          <td class="border p-2">{{ agency.municipality?.title ?? '' }}</td>
          <td class="border p-2">{{ agency.barangay?.title }}</td>
          <td class="border p-2">{{ agency.foreign_address }}</td>
          <td class="border p-2">{{ agency.classification }}</td>
          <td class="border p-2">{{ agency.remarks }}</td>
          <td class="border p-2">
            <button @click="openEditModal(agency)" class="text-blue-600 hover:underline">
              Edit
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Pagination -->
    <div class="mt-4 flex justify-between items-center">
      <span>Showing {{ agencies?.from }} to {{ agencies?.to }} of {{ agencies?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in agencies?.links"
          :key="index"
          v-html="link.label"
          :disabled="!link.url"
          :class="['px-3 py-1 border rounded', { 'bg-blue-600 text-white': link.active }]"
          @click="link.url && fetchData(link.url)"
        />
      </div>
    </div>

    <!-- Modal -->
    <BaseModal :show="showModal" @close="showModal = false">
      <template #header>
        <h2 class="text-2xl font-bold">{{ isEditing ? 'Edit Agency' : 'Add Agency' }}</h2>
      </template>

      <template #default>
        <div class="space-y-4">
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Title: <span class="text-red-500">*</span></label>
            <input v-model="form.title" placeholder="Title" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Code: <span class="text-red-500">*</span></label>
            <input v-model="form.code" placeholder="Code" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">DOST Class: <span class="text-red-500">*</span></label>
            <select v-model="form.dost_class_id" class="border p-2 rounded w-full">
              <option value="" disabled>Select classification</option>
              <option v-for="c in classifications" :key="c.dost_class_id" :value="c.dost_class_id">
                {{ c.title }}
              </option>
            </select>
          </div>

          <div>
            <h2 class="text-lg font-bold mt-4 mb-1">Agency/Institution Address</h2>
            <hr />
          </div>
          
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Country: <span class="text-red-500">*</span></label>
            <select v-model="form.country_id" class="border p-2 rounded w-full">
              <option value="0" disabled>Select country</option>
              <option v-for="c in countries" :key="c.country_id" :value="c.country_id">
                {{ c.title }} , {{ c.code }}
              </option>
            </select>
          </div>

          <div v-if="form.country_id == 177">
            <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
              <label class="font-medium">Region:</label>
              <select v-model="form.region_id" class="border p-2 rounded w-full">
                <option value="" disabled>Select region</option>
                <option v-for="r in regions" :key="r.region_id" :value="r.region_id">{{ r.title }}</option>
              </select>
            </div>

            <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
              <label class="font-medium">Province:</label>
              <select v-model="form.province_id" class="border p-2 rounded w-full" :disabled="!form.region_id">
                <option value="" disabled>Select province</option>
                <option v-for="p in filteredProvinces" :key="p.province_id" :value="p.province_id">{{ p.title }}</option>
              </select>
            </div>

            <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
              <label class="font-medium">Municipality:</label>
              <select v-model="form.municipality_id" class="border p-2 rounded w-full" :disabled="!form.province_id">
                <option value="" disabled>Select municipality</option>
                <option v-for="m in filteredMunicipalities" :key="m.municipality_id" :value="m.municipality_id">{{ m.title }}</option>
              </select>
            </div>

            <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
              <label class="font-medium">Barangay:</label>
              <select v-model="form.barangay_id" class="border p-2 rounded w-full" :disabled="!form.municipality_id">
                <option value="" disabled>Select barangay</option>
                <option v-for="b in barangayList" :key="b.barangay_id" :value="b.barangay_id">{{ b.title }}</option>
              </select>
            </div>
          </div>

          <div v-else>
            <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
              <label class="font-medium">Foreign Address:</label>
              <input v-model="form.foreign_address" placeholder="Foreign Address" class="border p-2 rounded w-full" />
            </div>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-start">
            <label class="font-medium mt-1">Remarks:</label>
            <textarea v-model="form.remarks" placeholder="Remarks" class="border p-2 rounded w-full" rows="3"></textarea>
          </div>
        </div>
      </template>


      <template #footer>
        <button @click="showModal = false" class="bg-red-800 text-white px-4 py-2 rounded hover:bg-red-500">Cancel</button>
        <button @click="save" class="bg-blue-800 text-white px-4 py-2 rounded hover:bg-blue-500">
          {{ isEditing ? 'Update' : 'Create' }}
        </button>
      </template>
    </BaseModal>

  </div>
</template>
