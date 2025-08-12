<script setup>
  import { ref, onMounted, computed, watch} from 'vue'
  import axios from 'axios'
  import { Head } from '@inertiajs/vue3'
  import Swal from 'sweetalert2'
  import BaseModal from '@/Components/BaseModal.vue'
  
  const props = defineProps({
    psList: {},
  })

  const psItems = ref([])
  const search = ref('')
  const perPage = ref(10)
  const sortField = ref('year_rate')
  const sortDirection = ref('desc')

  // Modal State
  const showModal = ref(false)
  const isEditing = ref(false)
  const form = ref({
    ps_item_id: null,
    ps_id: null,
    salary_grade: 0,
    salary: 0.00,
    mode_payment: "",
    year_rate: 0,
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

      const apiUrl = url ? url : route('personnel-services.index');

      const response = await axios.get(apiUrl, {
            params: {
              search: search.value,
              perPage: perPage.value,
              sort: sortField.value,
              direction: sortDirection.value,
            }
          })

      psItems.value = response.data.psItems

      Swal.close()
    } catch (error) {
      console.error('Error fetching Personnel Services:', error)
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
      ps_item_id: null,
      ps_id: null,
      salary_grade: 0,
      salary: 0.00,
      mode_payment: "",
      year_rate: 0,
      enabled: 1,
    }
  }

  const openCreateModal = () => {
    resetForm()
    isEditing.value = false
    showModal.value = true
  }

  const openEditModal = (psItem) => {
    form.value = { ...psItem }
    isEditing.value = true
    showModal.value = true
  }

  const save = () => {

    const url = isEditing.value
      ? route('personnel-services.update', form.value.ps_item_id)
      : route('personnel-services.store')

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
      await axios.delete(route('personnel-services.destroy', item.ps_item_id))

      await Swal.fire({
        title: 'Deleted!',
        text: 'Personnel Service was successfully deleted.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      })

      fetchData()
    } catch (error) {
      console.error(error)

      Swal.fire({
        title: 'Error!',
        text: 'Failed to delete Personnel Service.',
        icon: 'error'
      })
    }
  }

  onMounted(fetchData)
</script>

<template>
  <Head title="PERSONNEL SERVICES" />
  <div class="mt-4">
    <h2 class="px-4 text-2xl font-bold text-blue-800">LIST OF PERSONNEL SERVICES</h2>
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
      <button @click="openCreateModal" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"><font-awesome-icon icon="add" /> Add Personnel Service</button>
    </div>

    <!-- Data Table -->
    <table class="w-full border-collapse border">
      <thead>
        <tr class="bg-blue-600 text-white">
          <th class="border p-2 cursor-pointer" @click="sortBy('ps_item_id')">
            ID <font-awesome-icon :icon="sortIcon('ps_item_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('ps_id')">
            POSITION <font-awesome-icon :icon="sortIcon('ps_id')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer">
            PS TYPE
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('salary_grade')">
            SALARY GRADE <font-awesome-icon :icon="sortIcon('salary_grade')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('salary')">
            SALARY <font-awesome-icon :icon="sortIcon('salary')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('mode_payment')">
            MODE OF PAYMENT <font-awesome-icon :icon="sortIcon('mode_payment')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('year_rate')">
            YEAR RATE <font-awesome-icon :icon="sortIcon('year_rate')" class="ml-1" />
          </th>
          <th class="border p-2 cursor-pointer" @click="sortBy('enabled')">
            Enabled <font-awesome-icon :icon="sortIcon('enabled')" class="ml-1" />
          </th>
          <th class="border p-2">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in psItems?.data" :key="item.ps_item_id" class="border-t">
          <td class="border p-2">{{ item.ps_item_id }}</td>
          <td class="border p-2">{{ item.personal_service?.title }}</td>
          <td class="border p-2">{{ item.personal_service?.ps_type === 1 ? 'HONORARIA' : 'SALARY'  }}</td>
          <td class="border p-2">{{ item.salary_grade }}</td>
          <td class="border p-2">{{ item.salary }}</td>
          <td class="border p-2">{{ item.mode_payment }}</td>
          <td class="border p-2">{{ item.year_rate }}</td>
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
      <span>Showing {{ psItems?.from }} to {{ psItems?.to }} of {{ psItems?.total }} entries</span>
      <div class="flex gap-1">
        <button
          v-for="(link, index) in psItems?.links"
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
        <h2 class="text-2xl font-bold">{{ isEditing ? 'Edit Personnel Service' : 'Add Personnel Service' }}</h2>
      </template>

      <template #default>
        <div class="space-y-4">
          
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Position: <span class="text-red-500">*</span></label>
            <select v-model="form.ps_id" class="border p-2 rounded w-full">
              <option value="">Select Position</option>
              <option v-for="item in psList" :key="item.ps_id" :value="item.ps_id">
                {{ item.title }}
              </option>
            </select>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Salary Grade: <span class="text-red-500">*</span></label>
            <select v-model="form.salary_grade" class="border p-2 rounded w-full">
              <option value="">Select Salary Grade</option>
              <option value=0>N/A</option>
              <option value=1>1</option>
              <option value=2>2</option>
              <option value=3>3</option>
              <option value=4>4</option>
              <option value=5>5</option>
              <option value=6>6</option>
              <option value=7>7</option>
              <option value=8>8</option>
              <option value=9>9</option>
              <option value=10>10</option>
              <option value=11>11</option>
              <option value=12>12</option>
              <option value=13>13</option>
              <option value=14>14</option>
              <option value=15>15</option>
              <option value=16>16</option>
              <option value=17>17</option>
              <option value=18>18</option>
              <option value=19>19</option>
              <option value=20>20</option>
              <option value=21>21</option>
              <option value=22>22</option>
              <option value=23>23</option>
              <option value=24>24</option>
              <option value=25>25</option>
              <option value=26>26</option>
              <option value=27>27</option>
            </select>
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Salary: <span class="text-red-500">*</span></label>
            <input v-model="form.salary" placeholder="Salary" class="border p-2 rounded w-full" />
          </div>

          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Mode of Payment: <span class="text-red-500">*</span></label>
            <select v-model="form.mode_payment" class="border p-2 rounded w-full">
              <option value="">Select Mode of Payment</option>
              <option value="month">Month</option>
              <option value="quarter">Quarter</option>
              <option value="hour">Hour</option>
              <option value="day">Day</option>
              <option value="consultation">Consultation</option>
              <option value="meeting">Meeting</option>
            </select>
          </div>
          
          <div class="grid grid-cols-[120px_1fr] gap-2 items-center">
            <label class="font-medium">Year Rate: <span class="text-red-500">*</span></label>
            <input v-model="form.year_rate" placeholder="Year Rate" class="border p-2 rounded w-full" />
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
