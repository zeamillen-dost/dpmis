<!-- FullBlownSteps/Step2Program.vue -->
<script setup>
import { ref, watch } from 'vue'

defineProps(['componentProjects', 'onUpdateComponentProjects'])

const emit = defineEmits(['next', 'prev'])

// You can reuse your ComponentProjectModal logic here
</script>

<template>
  <div class="space-y-4">
    <h2 class="text-xl font-bold">Program Details & Component Projects</h2>

    <!-- Add your fields for Program-level info like descriptive_summary, etc. -->

    <!-- Render component projects list -->
    <div>
      <h3 class="font-semibold">Component Projects</h3>
      <ul class="list-disc ml-5">
        <li v-for="(project, index) in componentProjects" :key="index">
          {{ project.title }} — {{ project.leader }} (₱{{ project.amount.toLocaleString() }})
        </li>
      </ul>
    </div>

    <!-- Navigation -->
    <div class="flex justify-between mt-6">
      <button @click="emit('prev')" class="px-4 py-2 bg-gray-200 rounded">Back</button>
      <button @click="emit('next')" class="px-4 py-2 bg-blue-600 text-white rounded">Next</button>
    </div>
  </div>
</template>
