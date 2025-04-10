<template>
    <div>
      <h3 class="text-xl font-semibold mb-4">If you have a voucher code, please input it here:</h3>
      <input
        v-model="modelValue.voucher_code"
        type="text"
        placeholder="Enter voucher code"
        class="border px-4 py-2 w-full mb-4"
      />
      <button @click="$emit('next')" class="btn btn-primary">Start Submission</button>
    </div>
  </template>
  
  <script setup>
  defineProps({
    modelValue: Object
  })
  defineEmits(['update:modelValue', 'next'])
  </script>
  