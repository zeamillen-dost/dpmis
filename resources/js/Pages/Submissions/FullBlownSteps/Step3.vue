<template>
    <div class="px-[5%]">
      <h2 class="text-2xl font-bold mb-4">Counterpart</h2>
      <div class="flex justify-end mb-4">
        <button @click="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded flex items-center gap-2">
          <i class="fa fa-plus"></i>
          <span>Add Counterpart</span>
        </button>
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
    </div>
  </template>
  
  <script setup>
  import { ref } from 'vue'
  import CounterpartTable from './CounterpartTable.vue'
  import CounterpartModal from './CounterpartModal.vue'
  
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
  </script>