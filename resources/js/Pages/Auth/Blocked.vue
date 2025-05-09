<template>
   <div class="w-full max-w-md p-6 bg-red-100 shadow-md overflow-hidden sm:rounded-lg">
      <h1 class="text-xl font-bold text-red-600 mb-4">Account Inactive</h1>
      <p class="mb-2">Your email (<strong>{{ email }}</strong>) has been verified.</p>
      <p class="mb-6">However, your account is still inactive. Please wait for the admin to activate it.</p>
      <a href="/" class="text-blue-600 hover:underline">Return to Home</a>
    </div>
</template>

<script setup>
defineProps({
  email: String
});
</script>
