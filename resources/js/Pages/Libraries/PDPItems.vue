<script setup>
  import { ref, onMounted, computed, watch} from 'vue'
  import axios from 'axios'
  import { Head } from '@inertiajs/vue3'
  import Swal from 'sweetalert2'
  import BaseModal from '@/Components/BaseModal.vue'
  
  const props = defineProps({
    pdpList: {},
  })

  const pdpItems = ref([])
  const search = ref('')
  const perPage = ref(10)
  const sortField = ref('title')
  const sortDirection = ref('asc')

  // Modal State
  const showModal = ref(false)
  const isEditing = ref(false)
  const form = ref({
    pdp_item_id: null,
    pdp_id: null,
    title: '',
    description: '',
    isMainPDP: 0,
    enabled: 1,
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

      console.log("url",url);
      const isEvent = url && url instanceof KeyboardEvent || url instanceof Event
      if (isEvent) url = null

      const apiUrl = url ? url : route('pdp-items.index');

      const response = await axios.get(apiUrl, {
            params: {
              search: search.value,
              perPage: perPage.value,
              sort: sortField.value,
              direction: sortDirection.value,
            }
          })

      pdpItems.value = response.data.pdpItems

      Swal.close()
    } catch (error) {
      console.error('Error fetching PDP Items:', error)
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
      pdp_item_id: null,
      pdp_id: null,
      title: '',
      description: '',
      isMainPDP: 0,
      enabled: 1,
    }
  }

  const openCreateModal = () => {
    resetForm()
    isEditing.value = false
    showModal.value = true
  }

  const openEditModal = (pdpItem) => {
    form.value = { ...pdpItem }
    isEditing.value = true
    showModal.value = true
  }

  const save = () => {

    const url = isEditing.value
      ? route('pdp-items.update', form.value.pdp_item_id)
      : route('pdp-items.store')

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
      await axios.delete(route('pdp-items.destroy', item.pdp_item_id))

      await Swal.fire({
        title: 'Deleted!',
        text: 'PDP Item was successfully deleted.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      })

      fetchData()
    } catch (error) {
      console.error(error)

      Swal.fire({
        title: 'Error!',
        text: 'Failed to delete PDP Item.',
        icon: 'error'
      })
    }
  }

  onMounted(fetchData)
</script>

<template>
  <Head title="PDP ITEMS" />
  <div class="mt-4">
    <h2 class="px-4 text-2xl font-bold text-blue-800">LIST OF PHILIPPINE DEVELOPMENT PLAN (PDP) ITEMS</h2>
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
      <button @click="openCreateModal" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"><font-awesome-icon icon="add" /> Add PDP Item</button>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('pdp_item_id')">
            ID <font-awesome-icon :icon="sortIcon('pdp_item_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('pdp_id')">
            PDP <font-awesome-icon :icon="sortIcon('pdp_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('title')">
            Title <font-awesome-icon :icon="sortIcon('title')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('description')">
            Description <font-awesome-icon :icon="sortIcon('description')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('submission_data_count')">
            Submission Count <font-awesome-icon :icon="sortIcon('submission_data_count')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('isMainPDP')">
            	Is Main PDP <font-awesome-icon :icon="sortIcon('isMainPDP')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('enabled')">
            Enabled <font-awesome-icon :icon="sortIcon('enabled')" class="ml-1" />
          </th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in pdpItems?.data" :key="item.pdp_item_id" class="border-t">
          <td class="border p-2">{{ item.pdp_item_id }}</td>
          <td class="border p-2">{{ item.pdp?.title }}</td>
          <td class="border p-2">{{ item.title }}</td>
          <td class="border p-2">{{ item.description }}</td>
          <td class="border p-2">{{ item.submission_data_count }}</td>
          <td class="border p-2">{{ item.isMainPDP === 1 ? 'YES' : 'NO' }}</td>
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
      <span>Showing {{ pdpItems?.from }} to {{ pdpItems?.to }} of {{ pdpItems?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in pdpItems?.links"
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
        <h2 class="text-2xl font-bold">{{ isEditing ? 'Edit PDP Item' : 'Add PDP Item' }}</h2>
      </template>

      <template #default>
        <div class="space-y-4">
          
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Philippine Development Plan (PDP) Chapters: <span class="text-red-500">*</span></label>
            <select v-model="form.pdp_id" class="border p-2 rounded w-full">
              <option value="">Select Philippine Development Plan (PDP) Chapters</option>
              <option v-for="item in pdpList" :key="item.pdp_id" :value="item.pdp_id">
                {{ item.title }}
              </option>
            </select>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Title: <span class="text-red-500">*</span></label>
            <input v-model="form.title" placeholder="Item Name" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Description: <span class="text-red-500">*</span></label>
            <textarea v-model="form.description" placeholder="Item Description" class="border p-2 rounded w-full"></textarea>
          </div>


          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Is Main PDP: <span class="text-red-500">*</span></label>
            
            <select  v-model="form.isMainPDP" placeholder="Is Main PDP" class="border p-2 rounded w-full">
              <option value="1">Yes</option>
              <option value="0">No</option>
            </select>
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
