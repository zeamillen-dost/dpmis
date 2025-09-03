<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

const form = ref({
  title: '',
  start_date: '',
  end_date: '',
  year_funded: '',
  agency_id: '',
  remarks: '',
  activecall: 1,
})

const save = () => {
  router.post('/admin/call-for-proposals', form.value)
}
</script>

<template>
  <div class="p-6">
    <h2 class="text-xl font-bold mb-4">Add Call for Proposal</h2>

    <input v-model="form.title" placeholder="Title" class="border p-2 block mb-2 w-full" />
    <input v-model="form.start_date" type="datetime-local" class="border p-2 block mb-2 w-full" />
    <input v-model="form.end_date" type="datetime-local" class="border p-2 block mb-2 w-full" />
    <input v-model="form.year_funded" placeholder="Year Funded" class="border p-2 block mb-2 w-full" />
    <textarea v-model="form.remarks" placeholder="Remarks" class="border p-2 block mb-2 w-full"></textarea>

    <button @click="save" class="bg-green-600 text-white px-4 py-2 rounded">Save</button>
  </div>
</template>
