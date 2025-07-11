<script setup>
  import { ref, onMounted, computed, watch} from 'vue'
  import axios from 'axios'
  import { Head } from '@inertiajs/vue3'
  import Swal from 'sweetalert2'
  import BaseModal from '@/Components/BaseModal.vue'

  const barangays = ref([])
  const search = ref('')
  const perPage = ref(10)
  const sortField = ref('title')
  const sortDirection = ref('asc')

  // Modal State
  const showModal = ref(false)
  const isEditing = ref(false)
  const form = ref({
    barangay_id: null,
    title: '',
    psgc_code: '',
    region_id: '',
    region: '',
    province_id: '',
    province: '',
    municipality_id: '',
    municipality: '',
  })

  // Fetch Data
  const fetchData = async (url = null) => {

    try {
      Swal.fire({
        title: 'Loading...',
        allowOutsideClick: false,
        didOpen: () => {
          Swal.showLoading()
        }
      })

      const isEvent = url && url instanceof KeyboardEvent || url instanceof Event
      if (isEvent) url = null


      const apiUrl = url ? url : route('barangays.list');

      const response = await axios.get(apiUrl, {
            params: {
              search: search.value,
              perPage: perPage.value,
              sort: sortField.value,
              direction: sortDirection.value,
            }
          })

      barangays.value = response.data.barangays

      Swal.close()
    } catch (error) {
      console.error('Error fetching barangays:', error)
      Swal.fire('Error', 'Failed to fetch data.', 'error')
    }
  }

  // Sorting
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

  // Modal Form
  const resetForm = () => {
    form.value = {
      barangay_id: null,
      title: '',
      psgc_code: '',
      region_id: '',
      region: '',
      province_id: '',
      province: '',
      municipality_id: '',
      municipality: '',
    }
  }

  const openCreateModal = () => {
    resetForm()
    isEditing.value = false
    showModal.value = true
  }

  const openEditModal = (barangay) => {
    form.value = { ...barangay }
    isEditing.value = true
    showModal.value = true
  }

  const save = () => {

    const url = isEditing.value
      ? route('barangay.update', form.value.barangay_id)
      : route('barangay.store')

    const method = isEditing.value ? 'put' : 'post'

    form.classification = 
    axios[method](url, form.value)
      .then(() => {
        showModal.value = false
        fetchData()
      })
      .catch(error => {
        console.error('Save failed:', error)
      })
  }

  const deleteBarangay = async (barangay) => {
    const result = await Swal.fire({
      title: `Delete "${barangay.title}"?`,
      text: "This action cannot be undone.",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#e3342f',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, delete it!'
    })

    if (!result.isConfirmed) return

    try {
      await axios.delete(route('barangay.destroy', barangay.barangay_id))

      await Swal.fire({
        title: 'Deleted!',
        text: 'Barangay was successfully deleted.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      })

      fetchData()
    } catch (error) {
      console.error(error)

      Swal.fire({
        title: 'Error!',
        text: 'Failed to delete Barangay.',
        icon: 'error'
      })
    }
  }

  onMounted(fetchData)
</script>

<template>
  <Head title="Barangays" />
  <div class="mt-4">
    <h2 class="text-2xl font-bold text-blue-800">LIST OF BARANGAYS</h2>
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
      <button @click="openCreateModal" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"><font-awesome-icon icon="add" /> Add Barangay</button>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('barangay_id')">
            ID <font-awesome-icon :icon="sortIcon('barangay_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('title')">
            Barangay Name <font-awesome-icon :icon="sortIcon('title')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('code')">
            PSGC Code <font-awesome-icon :icon="sortIcon('code')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('region_id')">
            Region <font-awesome-icon :icon="sortIcon('region_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('province_id')">
            Province <font-awesome-icon :icon="sortIcon('province_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('municipality_id')">
            Municipality <font-awesome-icon :icon="sortIcon('municipality_id')" class="ml-1" />
          </th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="barangay in barangays?.data" :key="barangay.barangay_id" class="border-t">
          <td class="border p-2">{{ barangay.barangay_id }}</td>
          <td class="border p-2">{{ barangay.title }}</td>
          <td class="border p-2">{{ barangay.psgc_code }}</td>
          <td class="border p-2">{{ barangay.region.title }}</td>
          <td class="border p-2">{{ barangay.province.title }}</td>
          <td class="border p-2">{{ barangay.municipality.title }}</td>
          <td class="border p-2">
            <button @click="openEditModal(barangay)" class="text-blue-600 hover:underline mr-2">
              <font-awesome-icon icon="edit" />
            </button>
            <button @click="deleteBarangay(barangay)" class="text-red-600 hover:underline">
              <font-awesome-icon icon="trash" />
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Pagination -->
    <div class="mt-4 flex justify-between items-center">
      <span>Showing {{ barangays?.from }} to {{ barangays?.to }} of {{ barangays?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in barangays?.links"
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
        <h2 class="text-2xl font-bold">{{ isEditing ? 'Edit Barangay' : 'Add Barangay' }}</h2>
      </template>

      <template #default>
        <div class="space-y-4">
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Barangay Name: <span class="text-red-500">*</span></label>
            <input v-model="form.title" placeholder="Barangay Name" class="border p-2 rounded w-full" />
          </div>


          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">PSGC Code: <span class="text-red-500">*</span></label>
            <input v-model="form.psgc_code" placeholder="PSGC Code" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Municipality: <span class="text-red-500">*</span></label>
            <input v-model="form.municipality_id" placeholder="Municipality" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Province: <span class="text-red-500">*</span></label>
            <input v-model="form.province_id" placeholder="Province" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Region: <span class="text-red-500">*</span></label>
            <input v-model="form.region_id" placeholder="Region" class="border p-2 rounded w-full" />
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
