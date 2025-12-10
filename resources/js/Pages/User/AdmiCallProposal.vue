<script setup>
import { Head } from '@inertiajs/vue3'
import { ref, onMounted, watch, computed } from 'vue'
import axios from 'axios'
import moment from 'moment';
import AddnewButton from '@/Components/AddnewButton.vue'
import Swal from 'sweetalert2'


const calls = ref([])
const pagination = ref({})
const search = ref('')
const sortBy = ref('call_proposal_id')
const sortDir = ref('desc')
const limit = ref(10)
const page = ref(1)
const fundingAgency = ref('')
const cfpClassification = ref('')
const status = ref('')
const isEditing = ref(false)
const editingId = ref(null)
const saving = ref(false)

defineProps({
  errors: { type: Object, default: () => ({}) },
  auth: { type: Object, default: () => ({}) },
  impersonator_id: { type: [String, Number, null], default: null },
})

const getClassificationName = (id) => {
  switch (id) {
    case 1: return 'Regular Call'
    case 2: return 'Solicited Call'
    case 3: return 'Direct Call'
    default: return 'N/A'
  }
}

const fetchCalls = async () => {
  try {
    const response = await axios.get('/admin/getCallForProposals', {
      params: {
        search: search.value,
        sortBy: sortBy.value,
        sortDir: sortDir.value,
        limit: limit.value,
        page: page.value,
        fundingAgency: fundingAgency.value,
        cfpClassification: cfpClassification.value,
        status: status.value,
      },
    })
    calls.value = response.data.data
    pagination.value = {
      ...response.data,
      data: undefined,
    }
  } catch (error) {
    console.error('Failed to fetch:', error)
  }
}

const confirmDelete = (id) => {
  if (!id) return;
  Swal.fire({
    title: 'Are you sure?',
    text: 'You cannot undo this!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  }).then((result) => {
    if (result.isConfirmed) {
      axios.delete(`/admin/call-for-proposals/${id}`)
        .then(() => {
          Swal.fire('Deleted!', 'Call for Proposal has been removed.', 'success')
          fetchCalls()
        })
        .catch(() => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        });
    }
  });
};


const sort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = column
    sortDir.value = 'asc'
  }
  fetchCalls()
}

const formatDate = (date) => {
  return moment(date).format('MMM DD, YYYY hh:mm A'); // Format to 'May 03, 2021 12:00:00 AM'
};

onMounted(fetchCalls)

watch([search, limit, fundingAgency, cfpClassification, status], () => {
  page.value = 1
  fetchCalls()
})
const clearFilters = () => {
  search.value = ''
  fundingAgency.value = ''
  cfpClassification.value = ''
  status.value = ''
  page.value = 1
  fetchCalls()
}

const blankForm = {
  title: '',
  code: '',
  description: '',
  cfp_classification: '',
  start_date: '',
  end_date: '',
  evaluation_start_date: '',
  year_funded: '',
  agency_id: '',
  remarks: '',
  enabled: 1,
  accepted_proposal_type: 0,
  processing_time: 0,
   is_fullblown: 0, 
}

const showModal = ref(false)
const form = ref({ ...blankForm })
const openCreate = () => {
  isEditing.value = false
  editingId.value = null
  form.value = { ...blankForm }
  showModal.value = true
}

const openEdit = async (id) => {
  try {
    const { data } = await axios.get(`/admin/call-for-proposals/${id}`) // backend step below
    isEditing.value = true
    editingId.value = id
    // populate form (only fields your table has)
    form.value = {
      ...blankForm,
      title: data.title ?? '',
      code: data.code ?? '',
      description: data.description ?? '',
      cfp_classification: data.cfp_classification ?? '',
      start_date: toDatetimeLocal(data.start_date),
      end_date: toDatetimeLocal(data.end_date),
      evaluation_start_date: toDatetimeLocal(data.evaluation_start_date),
      year_funded: data.year_funded ?? '',
      agency_id: data.agency_id ?? '',
      remarks: data.remarks ?? '',
      enabled: Number(data.enabled ?? 1),
      accepted_proposal_type: Number(data.accepted_proposal_type ?? 0),
      processing_time: Number(data.processing_time ?? 0),
       is_fullblown: Number(data.is_fullblown ?? 0),
    }
    showModal.value = true
  } catch (e) {
    Swal.fire('Error', 'Failed to load the Call for Proposal.', 'error')
  }
}

const submitForm = async () => {
  try {
    saving.value = true
    if (isEditing.value && editingId.value) {
      await axios.put(`/admin/call-for-proposals/${editingId.value}`, form.value)
      Swal.fire('Updated!', 'Call for Proposal has been updated.', 'success')
    } else {
      await axios.post('/admin/call-for-proposals', form.value)
      Swal.fire('Created!', 'Call for Proposal has been added.', 'success')
    }
    showModal.value = false
    await fetchCalls()
  } catch (e) {
    Swal.fire('Error', 'Save failed. Please check the fields.', 'error')
  } finally {
    saving.value = false
  }
}
const toDatetimeLocal = (value) => {
  return value ? moment(value).format('YYYY-MM-DDTHH:mm') : ''
}

const setProposalType = (val) => {
  // 0 = Concept, 1 = Fullblown
  form.value.is_fullblown = val
}

const conceptChecked = computed({
  get: () => Number(form.value.is_fullblown) === 0,
  set: (checked) => {
    if (checked) form.value.is_fullblown = 0
  }
})

const fullblownChecked = computed({
  get: () => Number(form.value.is_fullblown) === 1,
  set: (checked) => {
    if (checked) form.value.is_fullblown = 1
  }
})

</script>


<template>
  <Head title="Call For Proposals" />
  <div class="w-full px-6">
    <div class="mb-6">
      <h3 class="text-2xl font-bold text-gray-700">List of Call For Proposals</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>

    <div class="mb-4 space-y-2">
      <!-- Row 1: Filters (left) + Add Item (right) -->
      <div class="flex flex-wrap items-end justify-between gap-3">
        <!-- Filters (max-w-sm to limit width) -->
        <div class="flex flex-wrap gap-3 grow">
          <label class="block w-[180px]">
            <span class="text-xs font-medium text-gray-600">Search</span>
            <input
              v-model="search"
              type="text"
              placeholder="Search by title"
              class="mt-1 h-9 border px-2 text-sm rounded w-full"
            />
          </label>

          <label class="block w-[160px]">
            <span class="text-xs font-medium text-gray-600">Funding Agency</span>
            <select v-model="fundingAgency" class="mt-1 h-9 border px-2 text-sm rounded w-full">
              <option value="">Select</option>
              <option value="0">DOST-GIA</option>
              <option value="4390">NRCP</option>
              <option value="4389">PCAARRD</option>
              <option value="4388">PCIEERRD</option>
              <option value="4387">PCHRD</option>
              <option value="4471">TAPI</option>
            </select>
          </label>

          <label class="block w-[160px]">
            <span class="text-xs font-medium text-gray-600">CFP Classification</span>
            <select v-model="cfpClassification" class="mt-1 h-9 border px-2 text-sm rounded w-full">
              <option value="">Select</option>
              <option value="1">Regular Call</option>
              <option value="2">Solicited Call</option>
              <option value="3">Direct Call</option>
            </select>
          </label>

          <label class="block w-[140px]">
            <span class="text-xs font-medium text-gray-600">Status</span>
            <select v-model="status" class="mt-1 h-9 border px-2 text-sm rounded w-full">
              <option value="">Select</option>
              <option value="open">Open</option>
              <option value="closed">Closed</option>
              <option value="soon">Opening Soon</option>
            </select>
          </label>
        </div>
      </div>

      <!-- Row 2: Rows + Clear -->
      <div class="flex gap-2 items-end">
        <label class="block">
          <span class="text-xs font-medium text-gray-600">Rows</span>
          <select v-model="limit" class="mt-1 h-9 border px-2 rounded w-20 text-sm text-center">
            <option :value="10">10</option>
            <option :value="15">15</option>
            <option :value="20">20</option>
            <option :value="25">25</option>
            <option :value="30">30</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
            <option :value="200">200</option>
            <option :value="500">500</option>
          </select>
        </label>

        <button
          type="button"
          @click="clearFilters"
          class="h-9 mt-6 px-3 rounded border text-gray-700 hover:bg-gray-50 text-sm"
        >
          Clear
        </button>

        
        <!-- Add Item Button (right) -->
        <AddnewButton @click="openCreate">Add Item</AddnewButton>

      </div>
    </div>

      <!-- Modal -->
      <div  v-if="showModal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50">
        <div class="bg-white rounded-lg shadow-lg w-full max-w-3xl p-6 relative">
          <div class="bg-blue-200 text-black text-lg font-semibold px-6 py-3 rounded-t">
            {{ isEditing ? 'Edit Call for Proposal' : 'Add New Call for Proposal' }}
          </div>

<br></br>
          <!-- FORM -->
          <form @submit.prevent="submitForm" class="space-y-3">
            <div>
              <label class="block text-sm font-medium">
                Proposal Type <span class="text-red-500">*</span>
              </label>

              <div class="mt-2 flex flex-wrap items-center gap-6">
                <label class="flex items-center gap-2 text-sm text-black-700 cursor-pointer select-none">
                  <input type="checkbox" class="h-4 w-4" v-model="conceptChecked" />
                  Concept
                </label>

                <label class="flex items-center gap-2 text-sm text-black-700 cursor-pointer select-none">
                  <input type="checkbox" class="h-4 w-4" v-model="fullblownChecked" />
                  Fullblown
                </label>
              </div>
            </div>



            <div>
              <label class="block text-sm font-medium">Title <span class="text-red-500">*</span></label>
              <input v-model="form.title" class="border w-full rounded px-3 py-2" />
            </div>

            <div>
              <label class="block text-sm font-medium">Code <span class="text-red-500">*</span></label>
              <input v-model="form.code" class="border w-full rounded px-3 py-2" />
            </div>

            <div>
              <label class="block text-sm font-medium">Description <span class="text-red-500">*</span></label>
              <textarea v-model="form.description" class="border w-full rounded px-3 py-2"></textarea>
            </div>

            <div>
              <label class="block text-sm font-medium">CFP Classification <span class="text-red-500">*</span></label>
              <select v-model="form.cfp_classification" class="border w-full rounded px-3 py-2">
                <option value="1">Regular Call</option>
                <option value="2">Solicited Call</option>
                <option value="3">Direct Call</option>
              </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium">Target Start Date <span class="text-red-500">*</span></label>
                <input type="datetime-local" v-model="form.start_date" class="border w-full rounded px-3 py-2" />
              </div>
              <div>
                <label class="block text-sm font-medium">Target End Date <span class="text-red-500">*</span></label>
                <input type="datetime-local" v-model="form.end_date" class="border w-full rounded px-3 py-2" />
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium">Evaluation Start Date <span class="text-red-500">*</span></label>
              <input type="date" v-model="form.evaluation_start_date" class="border w-full rounded px-3 py-2" />
            </div>

            <div>
              <label class="block text-sm font-medium">Year to be funded <span class="text-red-500">*</span></label>
              <input v-model="form.year_funded" type="number" class="border w-full rounded px-3 py-2" />
            </div>

            <div>
              <label class="block text-sm font-medium">Funding Agency <span class="text-red-500">*</span></label>
              <select v-model="form.agency_id" class="border w-full rounded px-3 py-2">
                <option value="0">DOST-GIA</option>
                <option value="4390">NRCP</option>
                <option value="4389">PCAARRD</option>
                <option value="4388">PCIEERD</option>
                <option value="4387">PCHRD</option>
                <option value="4471">TAPI</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium">Remarks</label>
              <textarea v-model="form.remarks" class="border w-full rounded px-3 py-2"></textarea>
            </div>

            <div>
              <label class="block text-sm font-medium">Enabled <span class="text-red-500">*</span></label>
              <select v-model="form.enabled" class="border w-full rounded px-3 py-2">
                <option :value="1">Yes</option>
                <option :value="0">No</option>
              </select>
            </div>

            <!-- Buttons -->
            <div class="flex justify-end gap-2">
              <button type="button" @click="showModal = false" class="px-4 py-2 border rounded">Cancel</button>
              <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
            </div>
          </form>
        </div>
      </div>

  

    <table class="min-w-full bg-white border-collapse">
      <thead class="bg-blue-200">
        <tr class="bg-blue-600 text-white">
          
          <th @click="sort('title')" class="cursor-pointer px-4 py-2 border">
            CALL FOR PROPOSAL    
            <font-awesome-icon v-if="sortBy === 'title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('start_date')" class="cursor-pointer px-4 py-2 border">
            START DATE
            <font-awesome-icon v-if="sortBy === 'start_date'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('end_date')" class="cursor-pointer px-4 py-2 border">
            END DATE
            <font-awesome-icon v-if="sortBy === 'end_date'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('year_funded')" class="cursor-pointer px-4 py-2 border">
            EVALUATION START DATE
            <font-awesome-icon v-if="sortBy === 'year_funded'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('year_funded')" class="cursor-pointer px-4 py-2 border">
            YEAR TO BE FUNDED
            <font-awesome-icon v-if="sortBy === 'year_funded'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('agency.title')" class="cursor-pointer px-4 py-2 border">
            FUNDING AGENCY
            <font-awesome-icon v-if="sortBy === 'agency.title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('agency.title')" class="cursor-pointer px-4 py-2 border">
            CFP CLASSIFICATION
            <font-awesome-icon v-if="sortBy === 'agency.title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('activecall')" class="cursor-pointer px-4 py-2 border">
            STATUS
            <font-awesome-icon v-if="sortBy === 'activecall'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th @click="sort('remarks')" class="cursor-pointer px-4 py-2 border">
            REMARKS
            <font-awesome-icon v-if="sortBy === 'remarks'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-2 border">ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="call in calls"
          :key="call.call_proposal_id"
          :class="{
            'bg-green-100': call.activecall === 1,
            'bg-blue-100': call.activecall === 2,
            'bg-red-100': call.activecall === 0
          }"
        >
          <td class="border px-4 py-2">{{ call.title }}</td>
          <td class="border px-4 py-2">{{ formatDate(call.start_date) }}</td>
          <td class="border px-4 py-2">{{ formatDate(call.end_date) }}</td>
          <td class="border px-4 py-2">{{ formatDate(call.evaluation_start_date) }}</td>
          <td class="border px-4 py-2 text-center">{{ call.year_funded }}</td>
          <td class="border px-4 py-2 text-center">{{ call.agency?.code || 'DOST-GIA' }}</td>
          <td class="border px-4 py-2 text-center">{{ getClassificationName(call.cfp_classification) }}</td>
          <td class="border px-4 py-2 text-center">
            <span v-if="call.activecall === 1">Open</span>
            <span v-else-if="call.activecall === 2">Opening Soon</span>
            <span v-else>Closed</span>
          </td>
          <td class="border px-4 py-2" v-html="call.remarks"></td> <!-- Display HTML content -->
          <td class="border px-4 py-2 text-center whitespace-nowrap">
            <button @click="openEdit(call.call_proposal_id)" class="text-blue-600 hover:underline mr-2">
              Edit
            </button>
            <button @click="confirmDelete(call.call_proposal_id)" class="text-red-600 hover:underline">
              Delete
            </button>
          </td>
        </tr>
      </tbody>
    </table>


    <div class="mt-4 flex gap-2">
      <button
        class="px-3 py-1 bg-gray-200 rounded"
        :disabled="!pagination.prev_page_url"
        @click="page--; fetchCalls()"
      >
        Prev
      </button>
      <span class="px-3 py-1">Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button
        class="px-3 py-1 bg-gray-200 rounded"
        :disabled="!pagination.next_page_url"
        @click="page++; fetchCalls()"
      >
        Next
      </button>
    </div>
  </div>
</template>

