<template>
  <label
    :for="forId"
    class="block text-sm font-medium text-gray-700 relative cursor-help"
    @mouseenter="show = true"
    @mouseleave="show = false"
  >
    <slot />

    <div
      v-if="show"
      class="absolute z-10 w-64 p-2 text-sm text-white bg-gray-800 rounded shadow-md top-full left-0 mt-1"
    >
      {{ tooltip }}
    </div>
  </label>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  forId: String,
  tooltip: String,
  required: Boolean,
})

const show = ref(false)
</script>
