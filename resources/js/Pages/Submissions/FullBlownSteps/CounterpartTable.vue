<template>
    <table class="w-full border text-sm">
      <thead>
        <tr class="bg-gray-100">
          <th class="p-2 text-left border">Agency</th>
          <th class="p-2 text-center border">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="!items.length">
          <td colspan="2" class="text-center p-4 border">None</td>
        </tr>
        <tr v-for="item in items" :key="item.id" class="border">
          <td class="p-2 border">{{ item.title }}</td>
          <td class="p-2 border text-center">
            <div class="flex gap-2 justify-center">
              <button
                @click="$emit('edit', item)"
                class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600"
              >
                <i class="fa fa-pencil"></i>
              </button>
              <button
                @click="$emit('delete', item.id)"
                class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700"
              >
                <i class="fa fa-trash"></i>
              </button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </template>
  
  <script setup>
  defineProps({
    items: Array
  })
  </script>
  