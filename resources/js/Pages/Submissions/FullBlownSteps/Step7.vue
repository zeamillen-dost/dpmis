<template>
  <div>
    <h2 class="text-lg font-bold mb-2">Step 7: Review & Submit</h2>
    <hr/>

    <div>
      <!-- Review and Submit -->
    </div>
    
    <div class="mt-6 flex justify-between">
      <button @click="handlePrev" type="button" class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700">
          ← Back
      </button>
      <a href="/dashboard" class="px-4 py-2 border rounded">
          Cancel
      </a>
      <button type="submit" @click="handleNext" class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700">
          Submit →
      </button>
    </div>
  </div>
</template>
  
<script setup>
  import { ref } from 'vue'

  const props = defineProps({
      modelValue: Object,
  })
  const emit = defineEmits(['update:modelValue', 'next','prev']);

  function handleNext() {
    //Show CSF and then submit.
  }
  function handlePrev() {
    emit('prev')
  }
</script>