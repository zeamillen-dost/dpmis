<template>
    <table class="w-full border text-sm">
      <thead>
        <tr class="bg-gray-100">
          <th class="p-2 text-left border">YEAR</th>
          <th class="p-2 text-left border">COUNTERPART FUND</th>
          <th class="p-2 text-left border">DOST FUND</th>
          <th class="p-2 text-center border">TOTAL</th>
          <th class="p-2 text-center border">ACTION</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="items.length > 0">
          <td colspan="2" class="text-center p-4 border">None</td>
        </tr>
        <tr v-for="item in items" :key="item.lib_id" class="border">
          <td class="p-2 border">{{ item.cyear }}</td>
          <td class="p-2 border">0.00</td>
          <td class="p-2 border">0.00</td>
          <td class="p-2 border">0.00</td>
          <td class="p-2 border text-center">
            <div class="flex gap-2 justify-center">
              <button
                @click="$emit('edit', item)"
                class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600"
              >
                <font-awesome-icon  icon="pencil"/>
              </button>
              <button
                @click="$emit('delete', item.id)"
                class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700"
              >
                <font-awesome-icon  icon="trash"/>
              </button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </template>
  
  <script setup>
  
    import { ref,computed,onMounted, watch } from 'vue';
    import { useProposalFormStore } from '@/stores/proposalFormStore'
    const proposalFormStore = useProposalFormStore()

    const items = computed({
      get: () => proposalFormStore.formData.step3,
      set: (val) => proposalFormStore.updateStep('step3', val)
    })

  </script>
  