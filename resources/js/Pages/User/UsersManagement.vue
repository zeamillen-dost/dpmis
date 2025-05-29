<script setup>
import UserTable from './UserTable.vue'
defineProps({ authUser: Object }) // 👈 THIS IS THE KEY FIX
</script>

<template>
  <div class="p-4">
    <h3 class="text-3xl font-bold mb-4 text-blue-600">List of Users</h3>
    <UserTable :authUser="authUser" />
  </div>
</template>
