<script setup>
  import { ref, onMounted, computed, watch} from 'vue'
  import axios from 'axios'
  import { Head } from '@inertiajs/vue3'
  import Swal from 'sweetalert2'
  import BaseModal from '@/Components/BaseModal.vue'
  
  const props = defineProps({
    apiList: {},
  })

  const apiLogs = ref([])
  const search = ref('')
  const perPage = ref(10)
  const sortField = ref('api_log_id')
  const sortDirection = ref('desc')

  // Modal State
  const showModal = ref(false)
  const isEditing = ref(false)
  const form = ref({
    api_log_id: null,
    api_id: 0,
    submission_id: 0,
    date_added: '',
    remarks: '',
    status: 1,
    api:{},
    submission:{}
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

      const apiUrl = url ? url : route('api-logs.index');

      console.log("Test ... Test",apiUrl);

      const response = await axios.get(apiUrl, {
            params: {
              search: search.value,
              perPage: perPage.value,
              sort: sortField.value,
              direction: sortDirection.value,
            }
          })

      apiLogs.value = response.data.apiLogs

      Swal.close()
    } catch (error) {
      console.error('Error fetching API Logs:', error)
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
      api_log_id: null,
      api_id: 0,
      submission_id: 0,
      date_added: '',
      remarks: '',
      status: 1,
      api:{},
      submission:{}
    }
  }

  const openCreateModal = () => {
    resetForm()
    isEditing.value = false
    showModal.value = true
  }

  const openEditModal = (apiLog) => {
    form.value = { ...apiLog }
    isEditing.value = true
    showModal.value = true
  }

  const save = () => {

    const url = isEditing.value
      ? route('api-logs.update', form.value.api_log_id)
      : route('api-logs.store')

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
      await axios.delete(route('api-logs.destroy', item.api_log_id))

      await Swal.fire({
        title: 'Deleted!',
        text: 'API Log was successfully deleted.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      })

      fetchData()
    } catch (error) {
      console.error(error)

      Swal.fire({
        title: 'Error!',
        text: 'Failed to delete API Log.',
        icon: 'error'
      })
    }
  }

  onMounted(fetchData)
</script>

<template>
  <Head title="API LOGS" />
  <div class="mt-4">
    <h2 class="px-4 text-2xl font-bold text-blue-800">LIST OF API LOGS</h2>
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
      <button @click="openCreateModal" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"><font-awesome-icon icon="add" /> Add API Log</button>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('api_log_id')">
            ID <font-awesome-icon :icon="sortIcon('api_log_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('user_id')">
            API <font-awesome-icon :icon="sortIcon('user_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('submission_id')">
            Submission <font-awesome-icon :icon="sortIcon('submission_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('status')">
            Status <font-awesome-icon :icon="sortIcon('status')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('remarks')">
            Remarks <font-awesome-icon :icon="sortIcon('remarks')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('date_added')">
            Date Created <font-awesome-icon :icon="sortIcon('date_added')" class="ml-1" />
          </th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in apiLogs?.data" :key="item.api_log_id" class="border-t">
          <td class="border p-2">{{ item.api_log_id }}</td>
          <td class="border p-2">{{ item.api?.title }}</td>
          <td class="border p-2">{{ item.submission?.submission_data.proposal_code }}</td>
          <td class="border p-2">{{ item.status === 1 ? 'SUCCESS' : 'ERROR'}}</td>
          <td class="border p-2">{{ item.remarks }}</td>
          <td class="border p-2">{{ item.date_added }}</td>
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
      <span>Showing {{ apiLogs?.from }} to {{ apiLogs?.to }} of {{ apiLogs?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in apiLogs?.links"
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
        <h2 class="text-2xl font-bold">{{ isEditing ? 'Edit Actity Log' : 'Add Actity Log' }}</h2>
      </template>

      <template #default>
        <div class="space-y-4">
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Submission:</label>
            <span class="border p-2 rounded bg-gray-300 w-full" > {{ form.submission?.submission_data.proposal_code }}</span>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">APIs: <span class="text-red-500">*</span></label>
            <select v-model="form.api_id" class="border p-2 rounded w-full">
              <option value="">Select API</option>
              <option v-for="item in apiList" :key="item.api_id" :value="item.api_id">
                {{ item.title }}
              </option>
            </select>
          </div>
          
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Status: <span class="text-red-500">*</span></label>
            
            <select  v-model="form.status" placeholder="Type" class="border p-2 rounded w-full">
              <option value="1">SUCCESS</option>
              <option value="0">ERROR</option>
            </select>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Remarks: <span class="text-red-500">*</span></label>
            <textarea v-model="form.remarks" placeholder="Remarks" class="border p-2 rounded w-full"></textarea>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Date Created: <span class="text-red-500">*</span></label>
            <input type="date" v-model="form.date_added" placeholder="Date Added" class="border p-2 rounded w-full" />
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
