
<script setup>
  import { ref, computed } from 'vue'
  import { useProposalFormStore } from '@/stores/proposalFormStore'
  import { storeToRefs } from 'pinia'
  import Multiselect from 'vue-multiselect'
  import 'vue-multiselect/dist/vue-multiselect.css'
  import axios from 'axios'

  const proposalFormStore = useProposalFormStore()
  const { libraries } = storeToRefs(proposalFormStore)

  const agencies = computed(() => libraries.value.agencies || [])
  const items = computed({
    get: () => proposalFormStore.formData.step3,
    set: val => proposalFormStore.updateStep('step3', val)
  })

  const implementingAgencies = proposalFormStore.implementingAgencies;

  const openDropdowns = ref(new Set())
  const showModal = ref(false)
  const showCounterpartModal = ref(false)
  const modalForm = ref({ description: '', amount: '' })
  const modalCategory = ref('')
  const modalLibId = ref(null)

  const modalCategoryLabel = computed(() => {
    switch (modalCategory.value) {
      case 'ps': return 'Personal Services'
      case 'mooe': return 'Maintenance and Other Operating Expenses'
      case 'co': return 'Capital Outlay'
      default: return ''
    }
  })

  const isOpen = id => openDropdowns.value.has(id)
  const toggleDropdown = id => {
    isOpen(id) ? openDropdowns.value.delete(id) : openDropdowns.value.add(id)
  }

  const groupedLibItems = libItems => {
    return [
      {
        name: 'ps',
        label: 'Personal Services',
        items: libItems.filter(i => i.ps_item_id !== null)
      },
      {
        name: 'mooe',
        label: 'Maintenance and Other Operating Expenses',
        items: libItems.filter(i => i.mooe_item_id !== null)
      },
      {
        name: 'co',
        label: 'Capital Outlay',
        items: libItems.filter(i => i.co_description !== null)
      }
    ]
  }

  const libItemForm = ref({
    category: "",
    lib_item_id: 0,
    item: "",
    cost_type: 0,
    ps_type: 0,
    ps_quantity: 0,
    ps_num_duration: 0,
    ps_item_id: 0,
    percent_devoted: 0,
    responsibilities: "",
    mooe_id: 0,
    mooe_subcat_id: 0,
    mooe_item_id: 0,
    mooe_specification: "",
    co_description: "",
    co_quantity: 0,
    co_amount: 0,
    amount: 0,
    agency_id: 0,
    counterpart_agency_id: 0,
    counterpart_dost: 0,
    lib_id: 0,
  });

  const openModal = (category, libId) => {
    libItemForm.value.category = category
    libItemForm.value.lib_id = libId
    showModal.value = true
  }

  const closeModal = () => {
    showModal.value = false
  }

  const submitModal = () => {
    if(libItemForm.value.category){

    }
    console.log('Saving new lib_item', {
      category: modalCategory.value,
      libId: modalLibId.value,
      form: modalForm.value
    })
    closeModal()
  }

  
  const cpModalForm = ref({
    submission_id: proposalFormStore.submissionId,
    lib_id: 0,
    agency_id: 0,
    counterpart_fund_id: 0,
    agency:{}
  });

  const openCpModal = (libId, counterpartFundId = 0) => {
    console.log("items",items.value);
    const list = Object.values(items.value || {});

    const libItem = list.find(item => item.lib_id === libId)
    const counterpart = libItem?.counter_part_funds.find(cp => cp.counterpart_fund_id === counterpartFundId)
    cpModalForm.value.lib_id = libId
    cpModalForm.value.counterpart_fund_id = counterpart?.counterpart_fund_id || 0
    cpModalForm.value.agency = counterpart?.agency || null

    showCounterpartModal.value = true
  }

  const closeCpModal = () => {
    cpModalForm.value = {
      submission_id: proposalFormStore.submissionId,
      lib_id: 0,
      agency_id: 0,
      counterpart_fund_id: 0,
      agency: null
    }
    showCounterpartModal.value = false
  }

  async function submitCpModal () {
    if (!cpModalForm.value.agency || !cpModalForm.value.agency.agency_id) {
      alert('Please select a funding agency.')
      return
    }
    try {
      cpModalForm.value.agency_id = cpModalForm.value.agency?.agency_id
      if (cpModalForm.value.counterpart_fund_id) {
        // Edit counterpart fund
        const res = await axios.put(`/lib/${cpModalForm.value.lib_id}/counterpartAgency/${cpModalForm.value.counterpart_fund_id}`, cpModalForm.value)
        proposalFormStore.updateStep('step3', res.data.lib)
      } else {
        // Add new counterpart fund
        const res = await axios.post(`/lib/${cpModalForm.value.lib_id}/counterpartAgency`, cpModalForm.value)
        console.log("Result", res);
        proposalFormStore.updateStep('step3', res.data.lib)
      }
    } catch (err) {
      console.error('Error creating submission', err.response?.data || err.message)
      throw err
    }
    closeCpModal()
  }

  const counterpartAndDostTotals = computed(() => {
    const list = Object.values(items.value || {});
    let counterpartTotal = 0;
    let dostTotal = 0;

    list.forEach(item => {
      const libItems = Array.isArray(item.items) ? item.items : [];

      libItems.forEach(libItem => {
        const amount = parseFloat(libItem.amount || 0);
        if (libItem.counterpart_agency_id > 0) {
          counterpartTotal += amount;
        } else {
          dostTotal += amount;
        }
      });
    });

    return {
      counterpart: counterpartTotal,
      dost: dostTotal,
      total: counterpartTotal + dostTotal
    };
  });

  const formatMoney = (value) => {
    const number = parseFloat(value || 0);
    return number.toLocaleString('en-PH', {
      style: 'currency',
      currency: 'PHP'
    });
  };

</script>

<template>
  <div>
    <table class="w-full border-separate border-spacing-y-2 text-md ">
      <thead>
        <tr class="bg-gray-100">
          <th class="p-2 text-left border w-10">#</th>
          <th class="p-2 text-left border">YEAR</th>
          <th class="p-2 text-left border">COUNTERPART FUND</th>
          <th class="p-2 text-left border">DOST FUND</th>
          <th class="p-2 text-center border">TOTAL</th>
          <th class="p-2 text-center border">ACTION</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="items.length === 0">
          <td colspan="6" class="text-center p-2 border">None</td>
        </tr>

        <template v-for="item in items" :key="item.lib_id">
          <!-- Main Row -->
          <tr class="border bg-blue-700 border-black text-white">
            <td class="p-2 border cursor-pointer" @click="toggleDropdown(item.lib_id)">
              <span class="text-lg">
                {{ isOpen(item.lib_id) ? '▲' : '▼' }}
              </span>
            </td>
            <td class="p-2 border">{{ item.cyear }}</td>
            <td class="p-2 border">  
              {{
                item.items
                  .filter(i => i.counterpart_agency_id > 0)
                  .reduce((sum, i) => sum + parseFloat(i.amount || 0), 0)
                  .toLocaleString(undefined, { minimumFractionDigits: 2 })
              }}
            </td>
            <td class="p-2 border">
              {{
                item.items
                  .filter(i => i.counterpart_agency_id === 0)
                  .reduce((sum, i) => sum + parseFloat(i.amount || 0), 0)
                  .toLocaleString(undefined, { minimumFractionDigits: 2 })
              }}
            </td>
            <td class="p-2 border">
              {{
                item.items
                  .reduce((sum, i) => sum + parseFloat(i.amount || 0), 0)
                  .toLocaleString(undefined, { minimumFractionDigits: 2 })
              }}
            </td>
            <td class="p-2 border text-center">
              <div class="flex gap-2 justify-center">
                <button @click="$emit('edit', item)" class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600">
                  <font-awesome-icon icon="pencil" />
                </button>
                <button @click="$emit('delete', item.id)" class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700">
                  <font-awesome-icon icon="trash" />
                </button>
              </div>
            </td>
          </tr>

          <!-- Dropdown Content Row -->
          <tr v-if="isOpen(item.lib_id)">
            <td colspan="6" class="border-2 border-blue-700 p-4">
              <div class="mb-6">
                <div class="flex justify-between items-center mb-1">
                  <h4 class="font-semibold text-lg">Counterpart Agency</h4>
                  <button @click="openCpModal(item.lib_id,0)" class="bg-green-600 text-white px-3 py-1 text-xs rounded hover:bg-green-700">
                    Add Counterpart
                  </button>
                </div>

                <table class="w-full text-md border mb-2">
                  <thead>
                    <tr class="bg-blue-300">
                      <th class="border p-1">Agency</th>
                      <th class="border p-1">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="counterpart in item.counter_part_funds" :key="counterpart.counterpart_fund_id">
                      <td class="border p-1">{{ counterpart.agency?.title }}</td>
                      <td class="border p-1">
                        <button @click="openCpModal(item.lib_id,counterpart.counterpart_fund_id)" class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600">
                          <font-awesome-icon icon="pencil" />
                        </button>
                        <button class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700">
                          <font-awesome-icon icon="trash" />
                        </button>
                      </td>
                    </tr>
                    <tr v-if="item.counter_part_funds.length === 0">
                      <td colspan="2" class="text-center p-2 border text-gray-500">No Counterpart funds Yet</td>
                    </tr>
                  </tbody>
                </table>
                <hr class="border-t-2 border-blue-700">
              </div>
              <div v-for="group in groupedLibItems(item.items)" :key="group.name" class="mb-6">
                <div class="flex justify-between items-center mb-1">
                  <h4 class="font-semibold  text-lg">{{ group.label }}</h4>
                  <button @click="openModal(group.name, item.lib_id)" class="bg-green-600 text-white px-3 py-1 text-xs rounded hover:bg-green-700">
                    Add {{ group.label }}
                  </button>
                </div>
                <table class="w-full text-md border mb-2">
                  <thead>
                    <tr class="bg-blue-300 border-2 border-black">
                      <th class=" border-2 border-black p-1" rowspan="2">ITEMS </th>
                        <template v-if="item.counter_part_funds && item.counter_part_funds.length">
                          <th class=" border-2 border-black p-1" :colspan="item.counter_part_funds.length">COUNTERPART FUND</th>
                        </template>
                        <template v-else>
                          <th class=" border-2 border-black p-1">COUNTERPART FUND</th>
                        </template>
                      <th class=" border-2 border-black p-1" :colspan="proposalFormStore.implementingAgencies.length">DOST FUND</th>
                      <th class=" border-2 border-black p-1" rowspan="2">ACTION</th>
                    </tr>
                    <tr class="bg-blue-300 border-2 border-black">
                      <template v-if="item.counter_part_funds && item.counter_part_funds.length">
                        <th v-for="counterpart in item.counter_part_funds" :key="counterpart.id" class=" border-2 border-black p-1">
                          {{ counterpart.agency.title }} ({{ counterpart.agency.code }})
                        </th>
                      </template>
                      <template v-else>
                        <th class=" border-2 border-black p-1">-</th>
                      </template>              
                      <th class=" border-2 border-black p-1" v-for="agency in proposalFormStore.implementingAgencies">
                        {{ agency.title }}  ({{ agency.code  }})
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="lib in group.items" :key="lib.lib_item_id">
                      <td class=" border-2 border-black p-1">{{ lib.mooe_specification || lib.responsibilities || lib.co_description }}</td>
                      <template v-if="item.counter_part_funds && item.counter_part_funds.length">
                        <td class=" border-2 border-black p-1" v-for="counterpart in item.counter_part_funds" :key="'cf-' + counterpart.agency.agency_id">
                          {{ counterpart.agency.agency_id === lib.counterpart_agency_id ? lib.amount : '0.00' }}
                        </td>
                      </template>
                      <template v-else>
                        <td class=" border-2 border-black p-1">0.00</td>
                      </template>     

                      <td class=" border-2 border-black p-1" v-for="agency in proposalFormStore.implementingAgencies" :key="'dost-' + agency.agency_id">
                        {{ agency.agency_id === lib.counterpart_dost ? formatMoney(lib.amount) : '0.00' }}
                      </td>
                      <td class="p-2 border-2 border-black text-center">
                        <div class="flex gap-2 justify-center">
                          <button @click="$emit('edit', item)" class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600">
                            <font-awesome-icon icon="pencil" />
                          </button>
                          <button @click="$emit('delete', item.id)" class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700">
                            <font-awesome-icon icon="trash" />
                          </button>
                        </div>
                      </td>
                    </tr>
                    <tr  v-if="group.items.length > 0">
                      <td class="border-2 border-black font-bold text-lg">{{ group.name.toUpperCase() }} SUB TOTAL</td>
                      <template v-if="item.counter_part_funds && item.counter_part_funds.length">
                        <td
                          class="border-2 border-black p-1 font-bold text-lg text-center"
                          v-for="counterpart in item.counter_part_funds"
                          :key="'cf-total-' + (counterpart.agency?.agency_id ?? counterpart.id)"
                        >
                          {{
                            formatMoney(counterpart.agency
                              ? group.items
                                  .filter(lib => lib.counterpart_agency_id === counterpart.agency.agency_id)
                                  .reduce((sum, lib) => sum + parseFloat(lib.amount || 0), 0)
                                  .toFixed(2)
                              : '0.00')
                          }}
                        </td>
                        
                      </template>
                      
                      <template v-else>
                        <td class="border-2 border-black p-1 font-bold text-lg text-center">0.00</td>
                      </template>   


                      <td
                        class="border-2 border-black p-1 font-bold text-lg text-center"
                        :colspan="proposalFormStore.implementingAgencies.length"
                      >
                        {{
                          formatMoney(
                            group.items
                              .filter(lib => lib.counterpart_dost)
                              .reduce((sum, lib) => sum + parseFloat(lib.amount || 0), 0)
                              .toFixed(2)
                          )
                        }}
                      </td>
                       <td class="border-2 border-black font-bold text-lg"></td>
                    </tr>
                    <tr v-if="group.items.length === 0">
                      <td colspan="3" class="text-center p-2  border-2 border-black text-gray-500">No items</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </td>
          </tr>
        </template>
      </tbody>
    </table>

    <div class="flex flex-col text-right text-xl font-bold mt-4">
      <span>Proposed Budget: {{ counterpartAndDostTotals.total.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</span>
      <span>Total Proposed Counterpart Fund: {{ counterpartAndDostTotals.counterpart.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</span>
      <span>Total Proposed DOST Fund: {{ counterpartAndDostTotals.dost.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</span>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white w-96 rounded shadow-lg p-4">
        <h3 class="text-lg font-bold mb-2">Add {{ modalCategoryLabel }}</h3>
        <p class="text-xs mb-3 text-gray-500">Lib ID: {{ currentLibId }}</p>
        <!-- Add your form inputs here -->
        <div class="mb-4">
          <label class="text-sm block mb-1">Description</label>
          <input v-model="modalForm.description" class="w-full border rounded px-2 py-1" />
        </div>
        <div class="mb-4">
          <label class="text-sm block mb-1">Amount</label>
          <input v-model="modalForm.amount" type="number" class="w-full border rounded px-2 py-1" />
        </div>
        <div class="flex justify-end gap-2">
          <button @click="closeModal" class="bg-gray-300 px-3 py-1 rounded hover:bg-gray-400">Cancel</button>
          <button @click="submitModal" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">Save</button>
        </div>
      </div>
    </div>

    <!-- Counterpart Modal -->
    <div v-if="showCounterpartModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white w-96 rounded shadow-lg p-4">
        <h3 class="text-lg font-bold mb-2">Add/Edit counterpart</h3>
        <div class="mb-4">
          <label class="text-sm block mb-1">Funding Agency *</label>
            <div class="w-full mb-2 items-center">
                <Multiselect
                  v-model="cpModalForm.agency"
                  :options="agencies"
                  :multiple="false"
                  placeholder="Select Counterpart Funding Agency"
                  class="border border-gray-500 rounded"
                  label="title"
                  track-by="agency_id"
                />          
            </div>
        </div>
        <div class="flex justify-end gap-2">
          <button @click="closeCpModal" class="bg-gray-300 px-3 py-1 rounded hover:bg-gray-400">Cancel</button>
          <button @click="submitCpModal" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">Save</button>
        </div>
      </div>
    </div>
  </div>
</template>

