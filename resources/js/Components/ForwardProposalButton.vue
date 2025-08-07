<script setup>
defineEmits(['click']);
</script>

<template>
  <button
    type="button"
    @click="$emit('click')"  
    class="inline-flex items-center justify-center gap-2 rounded-full bg-green-600 w-48 px-3 py-1 text-xs font-semibold text-white shadow hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-400 transition"
  >
    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
      <path
        stroke-linecap="round"
        stroke-linejoin="round"
        stroke-width="2"
        d="M14 5l7 7m0 0l-7 7m7-7H3"
      />
    </svg>
    <slot />
  </button>
</template>
