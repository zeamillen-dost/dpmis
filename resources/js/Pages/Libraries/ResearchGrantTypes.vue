<script setup>
  import { ref, onMounted, computed, watch} from 'vue'
  import axios from 'axios'
  import { Head } from '@inertiajs/vue3'
  import Swal from 'sweetalert2'
  import BaseModal from '@/Components/BaseModal.vue'

  const researchGrantTypes = ref([])
  const search = ref('')
  const perPage = ref(10)
  const sortField = ref('research_grant_type_id')
  const sortDirection = ref('asc')

  // Modal State
  const showModal = ref(false)
  const isEditing = ref(false)
  const form = ref({
    research_grant_type_id: null,
    title: '',
    code: '',
    description: '',
    enabled: 1,
    processing_time: 75,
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

      const apiUrl = url ? url : route('research-grant-types.index');

      const response = await axios.get(apiUrl, {
            params: {
              search: search.value,
              perPage: perPage.value,
              sort: sortField.value,
              direction: sortDirection.value,
            }
          })

      researchGrantTypes.value = response.data.researchGrantTypes

      Swal.close()
    } catch (error) {
      console.error('Error fetching Research Grant Types:', error)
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
      research_grant_type_id: null,
      title: '',
      code: '',
      description: '',
      enabled: 1,
      processing_time: 75,
    }
  }

  const openCreateModal = () => {
    resetForm()
    isEditing.value = false
    showModal.value = true
  }

  const openEditModal = (grantType) => {
    form.value = { ...grantType }
    isEditing.value = true
    showModal.value = true
  }

  const save = () => {

    const url = isEditing.value
      ? route('research-grant-types.update', form.value.research_grant_type_id)
      : route('research-grant-types.store')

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

  const deleteItem = async (item) => {
    const result = await Swal.fire({
      title: `Delete "${item.title}"?`,
      text: "This action cannot be undone.",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#e3342f',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, delete it!'
    })

    if (!result.isConfirmed) return

    try {
      await axios.delete(route('research-grant-types.destroy', item.research_grant_type_id))

      await Swal.fire({
        title: 'Deleted!',
        text: 'Research Grant Type was successfully deleted.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      })

      fetchData()
    } catch (error) {
      console.error(error)

      Swal.fire({
        title: 'Error!',
        text: 'Failed to delete Research Grant Type.',
        icon: 'error'
      })
    }
  }

  onMounted(fetchData)
</script>

<template>
  <Head title="DOST RESEARCH GRANT TYPES" />
  <div class="mt-4">
    <h2 class="px-4 text-2xl font-bold text-blue-800">LIST OF RESEARCH GRANT TYPES</h2>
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
      <button @click="openCreateModal" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"><font-awesome-icon icon="add" /> Add Research Grant Type</button>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('research_grant_type_id')">
            ID <font-awesome-icon :icon="sortIcon('research_grant_type_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('title')">
            Title <font-awesome-icon :icon="sortIcon('title')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('code')">
            Code <font-awesome-icon :icon="sortIcon('code')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('description')">
            Description <font-awesome-icon :icon="sortIcon('description')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('processing_time')">
            	Processing Time (in Days) <font-awesome-icon :icon="sortIcon('processing_time')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('enabled')">
            Enabled <font-awesome-icon :icon="sortIcon('enabled')" class="ml-1" />
          </th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in researchGrantTypes?.data" :key="item.research_grant_type_id" class="border-t">
          <td class="border p-2">{{ item.research_grant_type_id }}</td>
          <td class="border p-2">{{ item.title }}</td>
          <td class="border p-2">{{ item.code }}</td>
          <td class="border p-2"><div v-html="item.description"></div></td>
          <td class="border p-2">{{ item.processing_time }}</td>
          <td class="border p-2">{{ item.enabled === 1 ? 'YES' : 'NO' }}</td>
          <td class="border p-2">
            <button @click="openEditModal(item)" class="text-blue-600 hover:underline mr-2">
              <font-awesome-icon icon="edit" />
            </button>
            <button @click="deleteItem(item)" class="text-red-600 hover:underline">
              <font-awesome-icon icon="trash" />
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Pagination -->
    <div class="mt-4 flex justify-between items-center">
      <span>Showing {{ researchGrantTypes?.from }} to {{ researchGrantTypes?.to }} of {{ researchGrantTypes?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in researchGrantTypes?.links"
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
        <h2 class="text-2xl font-bold">{{ isEditing ? 'Edit Research Grant Type' : 'Add Research Grant Type' }}</h2>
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
            <label class="font-medium">Description: <span class="text-red-500">*</span></label>
            <textarea v-model="form.description" placeholder="Item Description" class="border p-2 rounded w-full"></textarea>
          </div>
          
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Processing Time (In Days): <span class="text-red-500">*</span></label>
            <input v-model="form.title" placeholder="Processing Time (In Days)" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Enabled: <span class="text-red-500">*</span></label>
            
            <select  v-model="form.enabled" placeholder="Enabled" class="border p-2 rounded w-full">
              <option value="1">Yes</option>
              <option value="0">No</option>
            </select>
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
