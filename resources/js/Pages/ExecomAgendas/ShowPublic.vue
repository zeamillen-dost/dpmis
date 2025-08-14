<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({ execomAgenda: Object })
</script>

<template>
    <Head title="Execom" />
    <div class="container mx-auto px-2 py-6">  
      <div class="mb-6">
        <h3 class="text-2xl font-bold text-gray-700">Execom</h3>
        <hr class="border-t border-gray-300 my-4" />
      </div>
      <div v-if="execomAgenda"  class="max-w-full mx-auto">
        <!-- <h1 class="text-3xl font-bold mb-4">{{ execomAgenda.title }}</h1> -->
        <div class="prose max-w-none" v-html="execomAgenda.content"></div>
      </div>
      <div v-else class="bg-blue-100 border-l-4 border-yellow-500 text-blue-700 p-4 text-center" role="alert">
        <p class="text-lg font-semibold">NO DATA  FOUND</p>
      </div> 

    </div>
</template>
