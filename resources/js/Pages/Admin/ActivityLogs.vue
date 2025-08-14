<script setup>
  import { ref, onMounted, computed, watch} from 'vue'
  import axios from 'axios'
  import { Head } from '@inertiajs/vue3'
  import Swal from 'sweetalert2'
  import BaseModal from '@/Components/BaseModal.vue'

  const activityLogs = ref([])
  const search = ref('')
  const perPage = ref(10)
  const sortField = ref('log_id')
  const sortDirection = ref('desc')

  // Modal State
  const showModal = ref(false)
  const isEditing = ref(false)
  const form = ref({
    log_id: null,
    user_id: 0,
    ip_address: '',
    submission_id: 0,
    date_created: '',
    type: 0,
    table: '',
    query: '',
    description: '',
    enabled: 1,
    user:{},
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

      console.log("url",url);
      const isEvent = url && url instanceof KeyboardEvent || url instanceof Event
      if (isEvent) url = null

      const apiUrl = url ? url : route('activity-logs.index');

      const response = await axios.get(apiUrl, {
            params: {
              search: search.value,
              perPage: perPage.value,
              sort: sortField.value,
              direction: sortDirection.value,
            }
          })

      activityLogs.value = response.data.activityLogs

      Swal.close()
    } catch (error) {
      console.error('Error fetching Activity Logs:', error)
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
      log_id: null,
      user_id: 0,
      ip_address: '',
      submission_id: 0,
      date_created: '',
      type: 0,
      table: '',
      query: '',
      description: '',
      enabled: 1,
      user:{},
      submission:{}
    }
  }

  const openCreateModal = () => {
    resetForm()
    isEditing.value = false
    showModal.value = true
  }

  const openEditModal = (activityLog) => {
    form.value = { ...activityLog }
    isEditing.value = true
    showModal.value = true
  }

  const save = () => {

    const url = isEditing.value
      ? route('activity-logs.update', form.value.log_id)
      : route('activity-logs.store')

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
      await axios.delete(route('activity-logs.destroy', item.log_id))

      await Swal.fire({
        title: 'Deleted!',
        text: 'Activity Log was successfully deleted.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      })

      fetchData()
    } catch (error) {
      console.error(error)

      Swal.fire({
        title: 'Error!',
        text: 'Failed to delete Activity Log.',
        icon: 'error'
      })
    }
  }

  onMounted(fetchData)
</script>

<template>
  <Head title="ACTIVITY LOGS" />
  <div class="mt-4">
    <h2 class="px-4 text-2xl font-bold text-blue-800">LIST OF ACTIVITY LOGS</h2>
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
      <button @click="openCreateModal" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"><font-awesome-icon icon="add" /> Add Activity Log</button>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('log_id')">
            ID <font-awesome-icon :icon="sortIcon('log_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('user_id')">
            User <font-awesome-icon :icon="sortIcon('user_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('ip_address')">
            IP Adress <font-awesome-icon :icon="sortIcon('ip_address')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('submission_id')">
            Submission <font-awesome-icon :icon="sortIcon('submission_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('description')">
            Description <font-awesome-icon :icon="sortIcon('description')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('table')">
            Table <font-awesome-icon :icon="sortIcon('table')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('date_created')">
            Date Created <font-awesome-icon :icon="sortIcon('date_created')" class="ml-1" />
          </th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in activityLogs?.data" :key="item.log_id" class="border-t">
          <td class="border p-2">{{ item.log_id }}</td>
          <td class="border p-2">{{ item.user?.name }}</td>
          <td class="border p-2">{{ item.ip_address }}</td>
          <td class="border p-2">{{ item.submission?.submission_data.proposal_code }}</td>
          <td class="border p-2">{{ item.description }}</td>
          <td class="border p-2">{{ item.table }}</td>
          <td class="border p-2">{{ item.date_created }}</td>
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
      <span>Showing {{ activityLogs?.from }} to {{ activityLogs?.to }} of {{ activityLogs?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in activityLogs?.links"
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
            <label class="font-medium">User:</label>
            <span class="border p-2 rounded bg-gray-300 w-full" > {{ form.user?.name }}</span>
          </div>
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Submission:</label>
            <span class="border p-2 rounded bg-gray-300 w-full" > {{ form.submission?.submission_data.proposal_code }}</span>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">IP Address: <span class="text-red-500">*</span></label>
            <input v-model="form.ip_address" placeholder="Item Name" class="border p-2 rounded w-full" />
          </div>
          
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Type: <span class="text-red-500">*</span></label>
            
            <select  v-model="form.type" placeholder="Type" class="border p-2 rounded w-full">
              <option value="1">Insert</option>
              <option value="2">Update</option>
            </select>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Table: <span class="text-red-500">*</span></label>
            <input v-model="form.table" placeholder="Table" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">MySQL Query: </label>
            <textarea v-model="form.query" placeholder="MySQL Query" class="border p-2 rounded w-full"></textarea>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Details: <span class="text-red-500">*</span></label>
            <textarea v-model="form.description" placeholder="Description" class="border p-2 rounded w-full"></textarea>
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
