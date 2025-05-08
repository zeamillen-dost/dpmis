<template>
    <div v-if="modelValue" class="fixed inset-0 z-50 bg-black bg-opacity-50 flex items-center justify-center">
      <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-xl">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-bold">{{ formData?.id ? 'Edit' : 'Add' }} Counterpart</h3>
          <button @click="$emit('update:modelValue', false)">&times;</button>
        </div>
  
        <form @submit.prevent="submitForm">
          <div class="mb-4">
            <label class="block font-medium mb-1">Title</label>
            <input
              v-model="localForm.title"
              type="text"
              class="w-full border p-2 rounded"
              required
            />
          </div>
  
          <div class="flex justify-end gap-2">
            <button type="button" @click="$emit('update:modelValue', false)" class="bg-gray-300 px-4 py-2 rounded">
              Cancel
            </button>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">
              Save
            </button>
          </div>
        </form>
      </div>
    </div>
  </template>
  
  <script setup>
  import { ref, watch } from 'vue'
  
  const props = defineProps({
    modelValue: Boolean,
    formData: Object
  })
  const emit = defineEmits(['update:modelValue', 'save'])
  
  const localForm = ref({ title: '' })
  
  watch(
    () => props.formData,
    (val) => {
      localForm.value = val ? { ...val } : { title: '' }
    },
    { immediate: true }
  )
  
  const submitForm = () => {
    emit('save', localForm.value)
  }
  </script>
  