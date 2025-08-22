<script setup>
  import { ref, watch  } from 'vue'
  import CounterpartTable from './CounterpartTable.vue'
  import CounterpartModal from './CounterpartModal.vue'

  import { useProposalFormStore } from '@/stores/proposalFormStore'
  const proposalFormStore = useProposalFormStore()
  
  // const props = defineProps({
  //     modelValue: Object,
  // })

  const emit = defineEmits(['update:modelValue', 'next','prev']);
  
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

  watch(() => proposalFormStore.submissionId,
    async (newVal) => {
        if (newVal) {
            try {
                const { data } = await axios.get(`/submissions/${newVal}/step3`)
                proposalFormStore.updateStep('step3', data.lib)
                proposalFormStore.implementingAgencies = data.implementing_agencies
            } catch (err) {
                console.error('Failed to load Step 3 data:', err)
            }
        }
    },
    { immediate: true }
)

</script>


<template>
    <div>
      <h2 class="text-lg font-bold mb-2">Step 3: Line-Item Budget</h2>
      <hr/>

      <div class="flex justify-between mb-4">
        <h3 class="text-xl font-bold mb-4">Counterpart</h3>
        <!-- <button @click="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded flex items-center gap-2">
          <font-awesome-icon  icon="plus"/> 
          <span>Add Counterpart</span>
        </button> -->
      </div>
  
      <CounterpartTable
        :items="counterparts"
        @edit="editCounterpart"
        @delete="deleteCounterpart"
      />
  
      <CounterpartModal
        v-model="modalVisible"
        :formData="selectedCounterpart"
        @save="saveCounterpart"
      />
      <div class="mt-6 flex justify-between">
        <button @click="handlePrev" type="button" class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700">
            ← Back
        </button>
        <a href="/dashboard" class="px-4 py-2 border rounded">
            Cancel
        </a>
        <button type="submit" @click="handleNext" class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700">
            Next →
        </button>
      </div>
    </div>
  </template>
  