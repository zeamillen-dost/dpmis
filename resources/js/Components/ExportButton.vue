<template>
  <button
    class="inline-flex items-center gap-2 rounded-md border border-indigo-700 bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition duration-150 ease-in-out hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:bg-indigo-800"
  >
    <!-- <i class="fas fa-file-export text-white text-sm"></i> -->
    <font-awesome-icon  icon="file-export" class="text-white text-sm"/> 
    <slot />
  </button>
</template>
