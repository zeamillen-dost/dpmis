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
    {name: 'ADD NEW', link: route('concept.add'), icon: 'plus-circle', color: 'bg-purple-200'},
    {name: 'Drafts', link: route('concept.status', 'draft'), icon: 'file-pen', color: 'bg-purple-200', key: 'drafts', section: 'concept' },
    {name: 'Received', link: route('concept.status', 'received'), icon: 'check-circle', color: 'bg-purple-200', key: 'received', section: 'concept' },
    {name: 'Under Evaluation', link: route('concept.status', 'under-evaluation'), icon: 'hourglass-half', color: 'bg-purple-200', key: 'under_evaluation', section: 'concept' },
    {name: 'Endorsed', link: route('concept.status', 'endorsed'), icon: 'thumbs-up', color: 'bg-purple-200', key: 'endorsed', section: 'concept' },
    {name: 'Not Endorsed', link: route('concept.status', 'not-endorsed'), icon: 'thumbs-down', color: 'bg-purple-200', key: 'not_endorsed', section: 'concept'}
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
      // { name: 'Deferpurple', link: '/fullblown/status?type=deferpurple', icon: 'pause-circle', color: 'bg-blue-200', key: 'deferpurple', section: 'fullblown' },
      { name: 'Disapproved', link: '/fullblown/status?type=disapproved', icon: 'circle-xmark', color: 'bg-blue-200', key: 'disapproved', section: 'fullblown' },
      { name: 'All Submissions', link: '/fullblown/status?type=all', icon: 'folder-open', color: 'bg-blue-200', key: 'all_submissions', section: 'fullblown'}
    ]
  }
])

const sectionTheme = (title) => {
  const t = (title || '').toLowerCase()

  if (t.includes('concept')) {
    return {
      tag: 'CONCEPT',
      headerBg: 'bg-purple-600',
      headerSub: 'bg-purple-50',
      accent: 'bg-purple-600',
      chipBg: 'bg-purple-100',
      chipText: 'text-purple-700',
      iconBg: 'bg-purple-50',
      iconText: 'text-purple-700',
    }
  }

  return {
    tag: 'FULL BLOWN',
    headerBg: 'bg-blue-600',
    headerSub: 'bg-blue-50',
    accent: 'bg-blue-600',
    chipBg: 'bg-blue-100',
    chipText: 'text-blue-700',
    iconBg: 'bg-blue-50',
    iconText: 'text-blue-700',
  }
}

</script>

<template>
  <Head title="Dashboard" />

  <div class="container mx-auto p-2">
    <div class="mt-2 flex justify-center">
      <button
        v-if="isImpersonating"
        @click="logoutAs"
        class="bg-purple-600 text-white px-4 py-1 rounded hover:bg-purple-700 transition"
      >
        Back as ADMIN
      </button>
    </div>

    <div>
      <h3 class="text-2xl font-bold text-gray-700">Dashboard</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>

<div v-for="menu in menus" :key="menu.classification" class="mb-8">

  <!-- Strong section header -->
  <div class="rounded-xl overflow-hidden border border-gray-200 shadow-sm">
    <div class="px-4 py-3 flex items-center justify-between" :class="sectionTheme(menu.classification).headerBg">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-white/15 flex items-center justify-center">
          <font-awesome-icon :icon="menu.icon" class="text-white" />
        </div>

        <div class="leading-tight">
          <div class="text-white font-bold text-base">
            {{ menu.classification }}
          </div>
          <div class="text-white/80 text-xs">
            Track your submissions & statuses
          </div>
        </div>
      </div>

      <!-- <span class="text-xs font-bold px-3 py-1 rounded-full bg-white/15 text-white">
        {{ sectionTheme(menu.classification).tag }}
      </span> -->
    </div>

    <!-- tiles container with soft background -->
    <div class="p-4" :class="sectionTheme(menu.classification).headerSub">
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">

        <a
          v-for="menuItem in menu.menus"
          :key="menuItem.name"
          :href="menuItem.link"
          class="relative w-full h-20 p-3 rounded-xl bg-white border border-gray-200 shadow-sm
                 flex items-center gap-3 transition hover:shadow-md hover:scale-[1.01] cursor-pointer overflow-hidden"
        >
          <!-- left accent bar shows Concept vs Full blown -->
          <div class="absolute left-0 top-0 h-full w-1.5" :class="sectionTheme(menu.classification).accent"></div>

          <!-- icon badge -->
          <div class="w-10 h-10 rounded-xl flex items-center justify-center ring-1"
               :class="[sectionTheme(menu.classification).iconBg, 'ring-gray-200']">
            <font-awesome-icon :icon="menuItem.icon" class="text-xl" :class="sectionTheme(menu.classification).iconText" />
          </div>

          <!-- text -->
          <div class="flex-1 min-w-0">
            <div class="font-semibold text-gray-900 text-sm leading-snug truncate">
              {{ menuItem.name }}
            </div>
            <!-- <div class="text-[11px] text-gray-500 mt-0.5">
              {{ sectionTheme(menu.classification).tag }}
            </div> -->
          </div>

          <!-- count badge -->
          <span
            v-if="menuItem.key && counts?.[menuItem.section]?.[menuItem.key] > 0"
           class="absolute top-2 right-2 text-white text-xs font-bold px-2 py-0.5 rounded-full shadow"
          :class="sectionTheme(menu.classification).accent"
          >
            {{ counts[menuItem.section][menuItem.key] }}
          </span>

          <!-- type chip (extra clarity) -->
          <span
            class="absolute bottom-2 right-2 text-[10px] font-bold px-2 py-0.5 rounded-full"
            :class="[sectionTheme(menu.classification).chipBg, sectionTheme(menu.classification).chipText]"
          >
            {{ sectionTheme(menu.classification).tag }}
          </span>
        </a>

      </div>
    </div>
  </div>

</div>

  </div>
</template>
