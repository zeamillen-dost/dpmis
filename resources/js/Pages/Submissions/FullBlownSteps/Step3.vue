<script setup>
import { ref, watch, computed, onMounted } from 'vue'
import axios from 'axios'
import CounterpartTable from './CounterpartTable.vue'
import CounterpartModal from './CounterpartModal.vue'
import { router } from '@inertiajs/vue3'
import Swal from 'sweetalert2'


import { useProposalFormStore } from '@/stores/proposalFormStore'
const proposalFormStore = useProposalFormStore()

const emit = defineEmits(['update:modelValue', 'next','prev'])

const isLoadingStep3 = ref(true) 
const counterparts = ref([])
const modalVisible = ref(false)
const selectedCounterpart = ref(null)

const openModal = () => {
  selectedCounterpart.value = null
  modalVisible.value = true
}

const editCounterpart = (item) => {
  selectedCounterpart.value = { ...item }
  modalVisible.value = true
}

const saveCounterpart = (data) => {
  if (data.id) {
    // update logic
  } else {
    // add logic
  }
  modalVisible.value = false
}

const deleteCounterpart = (id) => {
  // delete logic
}

function handleNext() {
  emit('next')
}
function handlePrev() {
  emit('prev')
}

// Decide if we’re in Program mode
const proposalType = computed(() => {
  const fromConcept = proposalFormStore.selectedConcept?.concept?.proposal_type
  const fromStep2b  = proposalFormStore.formData?.step2b?.proposal_type
  return Number(fromConcept ?? fromStep2b ?? 0)
})
const isProgram = computed(() => [1,3,5].includes(proposalType.value))

// Program rows fetched by reference_id
const programRows = ref([])

const peso = (v) =>
  `₱${(Number(v) || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`

const grandTotals = computed(() => {
  const tBudget = programRows.value.reduce((s, r) => s + (Number(r.lib_total) || 0), 0)
  const tCounter = programRows.value.reduce((s, r) => s + (Number(r.counterpart_total) || 0), 0)
  const tDost = programRows.value.reduce((s, r) => s + (Number(r.dost_total) || 0), 0)
  return { totalBudget: tBudget, totalCounterpart: tCounter, totalDost: tDost }
})

async function fetchProgramRowsViaReference() {
  const programConceptId = proposalFormStore.selectedConcept?.concept?.concept_id
  if (!programConceptId) {
    programRows.value = []
    return
  }
  const { data } = await axios.get(`/concepts/${programConceptId}/components`)
  programRows.value = data.rows ?? []
}

onMounted(async () => {
  isLoadingStep3.value = true
  if (isProgram.value) {
    await fetchProgramRowsViaReference()
  }
  isLoadingStep3.value = false
})


watch(isProgram, async (now) => {
  if (now) {
    isLoadingStep3.value = true
    await fetchProgramRowsViaReference()
    isLoadingStep3.value = false
  }
})


watch(() => proposalFormStore.submissionId,
  async (newVal) => {
    if (newVal && !isProgram.value) {
      isLoadingStep3.value = true
      try {
        const { data } = await axios.get(`/submissions/${newVal}/step3`)
        proposalFormStore.updateStep('step3', data.lib)
        proposalFormStore.implementingAgencies = data.implementing_agencies
      } catch (err) {
        console.error('Failed to load Step 3 data:', err)
      } finally {
        isLoadingStep3.value = false
      }
    }
  },
  { immediate: true }
)

const componentConcept = ref(null)
const showEditModal = ref(false)

async function editProject(row) {
  const programConceptId = proposalFormStore.submissionId
  const target = `/submissions/${programConceptId}/components/${row.concept_id}/edit`
  router.visit(target)  // this will load fullblownComponentProject.vue
}
const isBelowThreshold = ref(false)

</script>

<template>
  <div>
    <h2 class="text-lg font-bold mb-2">Step 3: Line-Item Budget</h2>
    <hr/>

        <!-- Loading spinner -->
    <div v-show="isLoadingStep3" class="flex flex-col items-center justify-center py-20">
      <img src="/loading.gif" alt="Loading..." class="w-20 h-20 mb-4" />
      <p class="text-gray-600 text-lg">Loading your data...</p>
    </div>


    <div v-show="!isLoadingStep3">

      <!--  PROGRAM VIEW -->
      <div v-if="isProgram" class="mt-4">
        <div class="flex justify-between items-center mb-3">
          <h3 class="text-xl font-bold">Component Projects</h3>
        </div>

        <div class="rounded shadow">
          <table class="min-w-full border-collapse">
            <thead>
              <tr class="bg-blue-100">
                <th class="text-left p-3 font-semibold">PROJECT TITLE</th>
                <th class="text-right p-3 font-semibold">CONCEPT ESTIMATED BUDGETARY</th>
                <th class="text-right p-3 font-semibold">COUNTERPART FUND</th>
                <th class="text-right p-3 font-semibold">DOST FUND</th>
                <th class="text-right p-3 font-semibold">TOTAL (LINE-ITEM BUDGET/LIB)</th>
                <th class="text-center p-3 font-semibold">ACTION</th>
              </tr>
            </thead>
              <tbody>
                <tr v-for="(row, index) in programRows" :key="row.concept_id" class="border-b">
                  <td class="p-3">
                    <div class="font-medium">{{ row.title || 'Untitled' }}</div>
                  </td>
                  <td class="p-3 text-right">{{ peso(row.lib_total) }}</td>
                  <td class="p-3 text-right">{{ peso(row.counterpart_total) }}</td>
                  <td class="p-3 text-right">{{ peso(row.dost_total) }}</td>
                  <td class="p-3 text-right">{{ peso(row.lib_total) }}</td>
                  <td class="p-3 text-center">
                    <button
                      type="button"
                      class="px-2 py-1 rounded text-blue-600 hover:underline hover:text-blue-800"
                      @click="editProject(row)"
                    >
                      Edit
                    </button>

                    <button
                      type="button"
                      class="px-2 py-1 rounded text-red-600 hover:underline hover:text-red-800"
                      @click="confirmDeleteComponentProject(row)"
                    >
                      Delete
                    </button>
                  </td>
                </tr>
              </tbody>

          </table>
        </div>

        <!-- Totals -->
        <div class="mt-4 space-y-1">
          <div class="text-right">
            <span class="font-bold text-xl mr-3">Total Proposed Budget:</span>
            <span class="font-bold text-xl">{{ peso(grandTotals.totalBudget) }}</span>
          </div>
          <div class="text-right">
            <span class="font-bold text-xl mr-3">Total Proposed Counterpart Fund:</span>
            <span class="font-bold text-xl">{{ peso(grandTotals.totalCounterpart) }}</span>
          </div>
          <div class="text-right">
            <span class="font-bold text-xl mr-3">Total Proposed DOST Fund:</span>
            <span class="font-bold text-xl">{{ peso(grandTotals.totalDost) }}</span>
          </div>
        </div>

        <!-- Nav buttons -->
        <div class="mt-6 flex justify-between">
          <button @click="handlePrev" type="button" class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700">
            ← Back
          </button>
          <a href="/dashboard" class="px-4 py-2 border rounded">Cancel</a>
          <button type="submit" @click="handleNext" class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700">
            Next →
          </button>
        </div>
      </div>

      <!-- PROJECT VIEW (your original) -->
      <div v-else>
        <div class="flex justify-between mb-4">
          <h3 class="text-xl font-bold mb-4">Counterpart</h3>
        </div>

        <CounterpartTable :items="counterparts" @edit="editCounterpart" @delete="deleteCounterpart" @update:isBelowThreshold="isBelowThreshold = $event"/>

        <CounterpartModal v-model="modalVisible" :formData="selectedCounterpart"  @save="saveCounterpart"/>

        <div class="mt-6 flex justify-between">
          <button @click="handlePrev" type="button" class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700">
            ← Back
          </button>
          <a href="/dashboard" class="px-4 py-2 border rounded">Cancel</a>
          <button type="submit" @click="handleNext"   :disabled="isBelowThreshold" class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700"  :class="isBelowThreshold ? 'bg-gray-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'">
            Next →
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
