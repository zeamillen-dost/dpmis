<script setup>
import { Head } from '@inertiajs/vue3'
import { ref, computed } from 'vue'

const props = defineProps({
  rootFiles: {
    type: Array,
    default: () => [],
  },
  folders: {
    type: Array,
    default: () => [],
  },
})

const openIndex = ref(null)

function toggleAccordion(index) {
  openIndex.value = openIndex.value === index ? null : index
}

function getFileType(ext) {
  const e = (ext || '').toLowerCase()

  if (['pdf'].includes(e)) return 'PDF'
  if (['doc', 'docx'].includes(e)) return 'DOC'
  if (['xls', 'xlsx', 'csv'].includes(e)) return 'XLS'
  if (['ppt', 'pptx'].includes(e)) return 'PPT'
  if (['mp4', 'avi', 'mov'].includes(e)) return 'VIDEO'
  return 'FILE'
}

function badgeClass(ext) {
  const e = (ext || '').toLowerCase()

  if (['pdf'].includes(e)) return 'bg-red-100 text-red-700 border-red-200'
  if (['doc', 'docx'].includes(e)) return 'bg-blue-100 text-blue-700 border-blue-200'
  if (['xls', 'xlsx', 'csv'].includes(e)) return 'bg-green-100 text-green-700 border-green-200'
  if (['ppt', 'pptx'].includes(e)) return 'bg-orange-100 text-orange-700 border-orange-200'
  if (['mp4', 'avi', 'mov'].includes(e)) return 'bg-purple-100 text-purple-700 border-purple-200'
  return 'bg-gray-100 text-gray-700 border-gray-200'
}

// para maayos ang order ng folders
const sortedFolders = computed(() => {
  const desiredOrder = [
    'DOST FORMS',
    'DOST Special Orders',
    'DOST Administrative Orders',
    'User Manual',
  ]

  return [...props.folders].sort((a, b) => {
    const aIndex = desiredOrder.findIndex(
      item => item.toLowerCase() === a.name.toLowerCase()
    )
    const bIndex = desiredOrder.findIndex(
      item => item.toLowerCase() === b.name.toLowerCase()
    )

    const finalA = aIndex === -1 ? 999 : aIndex
    const finalB = bIndex === -1 ? 999 : bIndex

    return finalA - finalB
  })
})
</script>

<template>
  <Head title="Downloads" />

  <div class="container mx-auto p-6 max-w-5xl">
    <div class="mb-6">
      <h3 class="text-2xl font-bold text-gray-700">Downloads</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>

    <template v-if="sortedFolders.length || rootFiles.length">
      <!-- ACCORDION FOLDERS -->
      <div class="space-y-4">
        <div
          v-for="(folder, index) in sortedFolders"
          :key="folder.path"
          class="border border-gray-200 rounded-lg overflow-hidden bg-white shadow-sm"
        >
          <!-- Accordion Header -->
          <button
            type="button"
            @click="toggleAccordion(index)"
            class="w-full flex items-center justify-between px-5 py-4 text-left bg-gray-50 hover:bg-gray-100 transition"
          >
            <div class="flex items-center gap-3">
              <span class="text-lg">📁</span>
              <span class="font-semibold text-[#005baa] text-lg">
                {{ folder.name }}
              </span>
              <span class="text-sm text-gray-500">
                (0/{{ folder.file_count }})
              </span>
            </div>

            <span class="text-gray-600 text-xl">
              {{ openIndex === index ? '−' : '+' }}
            </span>
          </button>

          <!-- Accordion Body -->
          <div v-show="openIndex === index" class="px-5 py-4 border-t border-gray-200">
            <div v-if="folder.files.length" class="space-y-3">
              <a
                v-for="file in folder.files"
                :key="file.path"
                :href="file.download_url"
                class="flex items-start gap-3 p-2 rounded hover:bg-gray-50 transition"
              >
                <span
                  class="inline-flex items-center justify-center min-w-[52px] h-6 px-2 text-xs font-bold border rounded"
                  :class="badgeClass(file.extension)"
                >
                  {{ getFileType(file.extension) }}
                </span>

                <span class="text-[#005baa] hover:underline break-all">
                  {{ file.name }}
                </span>
              </a>
            </div>

            <p v-else class="text-sm text-gray-500 italic">
              No files found.
            </p>
          </div>
        </div>

        <!-- ROOT FILES -->
        <div
          v-if="rootFiles.length"
          class="border border-gray-200 rounded-lg overflow-hidden bg-white shadow-sm"
        >
          <button
            type="button"
            @click="toggleAccordion(9999)"
            class="w-full flex items-center justify-between px-5 py-4 text-left bg-gray-50 hover:bg-gray-100 transition"
          >
            <div class="flex items-center gap-3">
              <span class="text-lg">📄</span>
              <span class="font-semibold text-[#005baa] text-lg">
                Other Files
              </span>
              <span class="text-sm text-gray-500">
                (0/{{ rootFiles.length }})
              </span>
            </div>

            <span class="text-gray-600 text-xl">
              {{ openIndex === 9999 ? '−' : '+' }}
            </span>
          </button>

          <div v-show="openIndex === 9999" class="px-5 py-4 border-t border-gray-200">
            <div class="space-y-3">
              <a
                v-for="file in rootFiles"
                :key="file.path"
                :href="file.download_url"
                class="flex items-start gap-3 p-2 rounded hover:bg-gray-50 transition"
              >
                <span
                  class="inline-flex items-center justify-center min-w-[52px] h-6 px-2 text-xs font-bold border rounded"
                  :class="badgeClass(file.extension)"
                >
                  {{ getFileType(file.extension) }}
                </span>

                <span class="text-[#005baa] hover:underline break-all">
                  {{ file.name }}
                </span>
              </a>
            </div>
          </div>
        </div>
      </div>
    </template>

    <template v-else>
      <div class="bg-blue-100 border-l-4 border-yellow-500 text-blue-700 p-4 text-center" role="alert">
        <p class="text-lg font-semibold">No downloadable files available yet.</p>
      </div>
    </template>
  </div>
</template>