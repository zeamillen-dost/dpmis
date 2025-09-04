<script setup>
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  type: String
})
</script>

<template>
  <div class="max-w-6xl mx-auto p-4">
    <h1 class="text-2xl font-bold mb-4">Viewing: {{ props.type.toUpperCase().replace(/-/g, ' ') }}</h1>

    <!-- This is where you'll fetch and display proposals -->
    <div class="text-gray-600">Coming soon: List of proposals filtered by "{{ props.type }}"</div>
  </div>
</template>
