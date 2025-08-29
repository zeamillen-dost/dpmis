<!-- ComponentProjectModal.vue -->
<template>
  <div v-if="visible" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white w-[90%] max-h-[90%] overflow-y-auto rounded-lg shadow-lg p-6">
      <button @click="close" class="absolute top-2 right-2 text-gray-600 hover:text-red-500">✖</button>
      <FullblownComponentProject
        :componentData="componentData"
        @close="close"
        @saved="handleSaved"
      />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import FullblownComponentProject from './fullblownComponentProject.vue'

const props = defineProps({
  visible: Boolean,
  componentData: Object
})

const emit = defineEmits(['close', 'saved'])

function close() {
  emit('close')
}

function handleSaved() {
  emit('saved')  // Parent can refetch
  close()
}
</script>
