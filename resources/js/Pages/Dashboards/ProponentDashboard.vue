<script setup>
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'

const page = usePage();
const isImpersonating = computed(() => !!page.props.impersonator_id);

const logoutAs = () => {
  router.post('/admin/logout-as')
}

const counts = ref({
  concept: {},
  fullblown: {}
})

onMounted(async () => {
  try {
    const response = await axios.get('/dashboard-counts')
console.log('[DEBUG] counts', response.data)

    counts.value = {
      concept: response.data.concept || {},
      fullblown: response.data.fullblown || {}
    }
  } catch (error) {
    console.error('[Dashboard Counts] Error:', error)
  }
})



const menus = ref([
  {
    classification: 'Concept Proposals',
    icon: 'lightbulb',
    menus: [
      { name: 'ADD NEW', link: '/concept/add', icon: 'plus-circle', color: 'bg-red-200' },
      { name: 'Drafts', link: '/concept/draft', icon: 'file-pen', color: 'bg-red-200', key: 'drafts', section: 'concept' },
      { name: 'Received', link: '/concept/received', icon: 'check-circle', color: 'bg-red-200', key: 'received', section: 'concept' },
      { name: 'Under Evaluation', link: '/concept/under-evaluation', icon: 'hourglass-half',  color: 'bg-red-200', key: 'under_evaluation', section: 'concept' },
      { name: 'Endorsed', link: '/concept/endorsed', icon: 'thumbs-up', color: 'bg-red-200', key: 'endorsed', section: 'concept' },
      { name: 'Not Endorsed', link: '/concept/not-endorsed', icon: 'thumbs-down', color: 'bg-red-200', key: 'not-endorsed', section: 'concept' },
      // { name: 'All Status', link: '/concept', icon: 'folder-open', color: 'bg-red-200', key: 'concept', section: 'concept' }
    ]
  },
  {
    classification: 'Full Blown Proposals',
    icon: 'file-signature',
    menus: [
      { name: 'ADD NEW', link: '/submissions/create', icon: 'plus-circle', color: 'bg-blue-200' },
      { name: 'Drafts', link: '/fullblown/status?type=drafts', icon: 'file-pen', color: 'bg-blue-200', key: 'drafts', section: 'fullblown' },
      { name: 'Received', link: '/fullblown/status?type=received', icon: 'check-circle', color: 'bg-blue-200', key: 'received', section: 'fullblown' },
      { name: 'Under Evaluation', link: '/fullblown/status?type=under-evaluation', icon: 'hourglass-half', color: 'bg-blue-200', key: 'under_evaluation', section: 'fullblown' },
      { name: 'For Revisions', link: '/fullblown/status?type=for-revisions', icon: 'file-edit', color: 'bg-blue-200', key: 'for_revisions', section: 'fullblown' },
      { name: 'Approved', link: '/fullblown/status?type=approved', icon: 'check-double', color: 'bg-blue-200', key: 'approved', section: 'fullblown' },
      { name: 'Deferred', link: '/fullblown/status?type=deferred', icon: 'pause-circle', color: 'bg-blue-200', key: 'deferred', section: 'fullblown' },
      { name: 'Disapproved', link: '/fullblown/status?type=disapproved', icon: 'circle-xmark', color: 'bg-blue-200', key: 'disapproved', section: 'fullblown' },
      { name: 'All Submissions', link: '/fullblown/status?type=all', icon: 'folder-open', color: 'bg-blue-200', key: 'all_submissions', section: 'fullblown'}
    ]
  }
])
</script>

<template>
  <Head title="Dashboard" />

  <div class="container mx-auto p-2">
    <div class="mt-2 flex justify-center">
      <button
        v-if="isImpersonating"
        @click="logoutAs"
        class="bg-red-600 text-white px-4 py-1 rounded hover:bg-red-700 transition"
      >
        Back as ADMIN
      </button>
    </div>

    <div>
      <h3 class="text-2xl font-bold text-gray-700">Dashboard</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>

    <div v-for="menu in menus" :key="menu.classification" class="mb-6">
      <div class="bg-blue-600 text-white p-4 rounded-lg shadow-lg mb-2">
        <h2 class="text-lg font-semibold">
          <font-awesome-icon :icon="menu.icon" /> {{ menu.classification }}
        </h2>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
        <a
          v-for="menuItem in menu.menus"
          :key="menuItem.name"
          :href="menuItem.link"
          class="w-full h-28 p-4 rounded-lg shadow-lg flex flex-col items-center justify-center text-center transition transform hover:scale-105 cursor-pointer relative"
          :class="menuItem.color"
        >
          <font-awesome-icon :icon="menuItem.icon" class="text-3xl mb-2 text-gray-700" />
          <span class="font-semibold text-gray-900 text-xl">{{ menuItem.name }}</span>

          <!-- Badge -->
        <!-- <span  v-if="menuItem.key" class="absolute top-2 right-2 text-white text-md font-bold bg-red-600 rounded-full px-2">
        {{
            (counts?.[menuItem.section] &&
            counts[menuItem.section][menuItem.key] !== undefined)
            ? counts[menuItem.section][menuItem.key]
            : 0
        }}
        </span> WITH ZERO VALUE--> 
        <span v-if="menuItem.key && counts?.[menuItem.section]?.[menuItem.key] > 0" class="absolute top-2 right-2 text-white text-md font-bold bg-red-600 rounded-full px-2">
        {{ counts[menuItem.section][menuItem.key] }}
        </span>


        </a>
      </div>
    </div>
  </div>
</template>
