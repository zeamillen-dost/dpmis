<template>
    <div class="flex items-center justify-center bg-gray-100" style="min-height: calc(100vh - 8rem)">
      <div class="text-center max-w-md p-6 bg-white shadow-xl rounded-2xl">
        <div class="text-red-500 text-6xl mb-4">
          <font-awesome-icon  icon="ban"/> 
        </div>
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Access Denied</h1>
        <p class="text-gray-600 mb-6">You do not have the necessary permissions to view this page.</p>
        <Link href="/dashboard" class="px-6 py-2 bg-red-500 text-white rounded-full hover:bg-red-600 transition">Go Home</Link>
        <!-- <a
          href="/dashboard"
          class="px-6 py-2 bg-red-500 text-white rounded-full hover:bg-red-600 transition"
        >
          Go Home
        </a> -->
      </div>
    </div>
  </template>

<script setup>
    import { Link } from '@inertiajs/vue3'
</script>
  