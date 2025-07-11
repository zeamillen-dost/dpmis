<script setup>
  import { ref, onMounted, computed, watch} from 'vue'
  import axios from 'axios'
  import { Head } from '@inertiajs/vue3'
  import Swal from 'sweetalert2'
  import BaseModal from '@/Components/BaseModal.vue'

  const regions = ref([])
  const search = ref('')
  const perPage = ref(10)
  const sortField = ref('title')
  const sortDirection = ref('asc')

  // Modal State
  const showModal = ref(false)
  const isEditing = ref(false)
  const form = ref({
    region_id: null,
    title: '',
    code: "",
    psgc_code: '',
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


      const apiUrl = url ? url : route('regions.list');

      const response = await axios.get(apiUrl, {
            params: {
              search: search.value,
              perPage: perPage.value,
              sort: sortField.value,
              direction: sortDirection.value,
            }
          })

      regions.value = response.data.regions

      Swal.close()
    } catch (error) {
      console.error('Error fetching regions:', error)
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
      region_id: null,
      title: '',
      code: "",
      psgc_code: '',
    }
  }

  const openCreateModal = () => {
    resetForm()
    isEditing.value = false
    showModal.value = true
  }

  const openEditModal = (region) => {
    form.value = { ...region }
    isEditing.value = true
    showModal.value = true
  }

  const save = () => {

    const url = isEditing.value
      ? route('region.update', form.value.region_id)
      : route('region.store')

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

  const deleteRegion = async (region) => {
    const result = await Swal.fire({
      title: `Delete "${region.title}"?`,
      text: "This action cannot be undone.",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#e3342f',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, delete it!'
    })

    if (!result.isConfirmed) return

    try {
      await axios.delete(route('region.destroy', region.region_id))

      await Swal.fire({
        title: 'Deleted!',
        text: 'Region was successfully deleted.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      })

      fetchData()
    } catch (error) {
      console.error(error)

      Swal.fire({
        title: 'Error!',
        text: 'Failed to delete region.',
        icon: 'error'
      })
    }
  }

  onMounted(fetchData)
</script>

<template>
  <Head title="Regions" />
  <div class="mt-4">
    <h2 class="text-2xl font-bold text-blue-800">LIST OF REGIONS</h2>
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
      <button @click="openCreateModal" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"><font-awesome-icon icon="add" /> Add Region</button>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('region_id')">
            ID <font-awesome-icon :icon="sortIcon('region_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('title')">
            Region Name <font-awesome-icon :icon="sortIcon('title')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('code')">
            Code <font-awesome-icon :icon="sortIcon('code')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('code')">
            PSGC Code <font-awesome-icon :icon="sortIcon('code')" class="ml-1" />
          </th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="region in regions?.data" :key="region.region_id" class="border-t">
          <td class="border p-2">{{ region.region_id }}</td>
          <td class="border p-2">{{ region.title }}</td>
          <td class="border p-2">{{ region.code }}</td>
          <td class="border p-2">{{ region.psgc_code }}</td>
          <td class="border p-2">
            <button @click="openEditModal(region)" class="text-blue-600 hover:underline mr-2">
              <font-awesome-icon icon="edit" />
            </button>
            <button @click="deleteRegion(region)" class="text-red-600 hover:underline">
              <font-awesome-icon icon="trash" />
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Pagination -->
    <div class="mt-4 flex justify-between items-center">
      <span>Showing {{ regions?.from }} to {{ regions?.to }} of {{ regions?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in regions?.links"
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
        <h2 class="text-2xl font-bold">{{ isEditing ? 'Edit Region' : 'Add Region' }}</h2>
      </template>

      <template #default>
        <div class="space-y-4">
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Region Name: <span class="text-red-500">*</span></label>
            <input v-model="form.title" placeholder="Region Name" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Code: <span class="text-red-500">*</span></label>
            <input v-model="form.code" placeholder="Code" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">PSGC Code: <span class="text-red-500">*</span></label>
            <input v-model="form.psgc_code" placeholder="PSGC Code" class="border p-2 rounded w-full" />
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
