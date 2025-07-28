<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
    <div class="bg-white w-full max-w-2xl rounded-lg shadow-lg flex flex-col max-h-[90vh]">
      
      <!-- Header -->
      <div class="px-4 py-2 border-b font-bold text-lg flex justify-between items-center sticky top-0 bg-blue-700 text-white z-10">
        <slot name="header">
          Modal Title
        </slot>
        <button @click="$emit('close')" class="text-4xl text-white-500 hover:text-red-700">&times;</button>
      </div>

      <!-- Body -->
      <div class="overflow-y-auto p-4 flex-1">
        <slot>
          Default content
        </slot>
      </div>

      <!-- Footer -->
      <div class="px-4 py-2 border-t flex justify-end gap-2 sticky bottom-0 bg-gray-400 z-10">
        <slot name="footer">
          <button @click="$emit('close')" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Close</button>
        </slot>
      </div>

    </div>
  </div>
</template>

<script setup>
defineProps({
  show: Boolean
})
defineEmits(['close'])
</script>
