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

  <div class="min-h-screen bg-gray-50">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
      <!-- Impersonation -->
      <div
        v-if="isImpersonating"
        class="mb-5 flex flex-col gap-3 rounded-lg border border-purple-200 bg-purple-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
      >
        <p class="text-sm font-semibold text-purple-800">
          You are currently impersonating a user.
        </p>

        <button
          @click="logoutAs"
          class="w-fit rounded-md bg-purple-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-purple-700"
        >
          Back as ADMIN
        </button>
      </div>

      <!-- Page Title -->
      <div class="mb-6">
        <h3 class="text-2xl font-bold text-gray-800">
          Dashboard
        </h3>

        <p class="mt-1 text-sm text-gray-500">
          Select a proposal category below to manage your submissions.
        </p>

        <hr class="mt-4 border-t border-gray-300" />
      </div>

      <!-- Sections -->
      <div
        v-for="menu in menus"
        :key="menu.classification"
        class="mb-8 rounded-xl border border-gray-200 bg-white shadow-sm"
      >
        <!-- Section Header -->
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
          <div class="flex items-center gap-3">
            <div
              class="flex h-10 w-10 items-center justify-center rounded-lg"
              :class="sectionTheme(menu.classification).iconBg"
            >
              <font-awesome-icon
                :icon="menu.icon"
                class="text-lg"
                :class="sectionTheme(menu.classification).iconText"
              />
            </div>

            <div>
              <h4 class="text-lg font-bold text-gray-800">
                {{ menu.classification }}
              </h4>

              <p class="text-sm text-gray-500">
                Track your submissions and statuses
              </p>
            </div>
          </div>

          <span
            class="hidden rounded-full px-3 py-1 text-xs font-bold sm:inline-flex"
            :class="[sectionTheme(menu.classification).chipBg, sectionTheme(menu.classification).chipText]"
          >
            {{ sectionTheme(menu.classification).tag }}
          </span>
        </div>

        <!-- Tiles -->
        <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
          <a
            v-for="menuItem in menu.menus"
            :key="menuItem.name"
            :href="menuItem.link"
            class="group relative rounded-xl border border-gray-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md"
          >
            <!-- Count Badge -->
            <span
              v-if="menuItem.key && counts?.[menuItem.section]?.[menuItem.key] > 0"
              class="absolute right-3 top-3 rounded-full px-2 py-0.5 text-xs font-bold text-white"
              :class="sectionTheme(menu.classification).accent"
            >
              {{ counts[menuItem.section][menuItem.key] }}
            </span>

            <div class="flex items-center gap-3">
              <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg"
                :class="sectionTheme(menu.classification).iconBg"
              >
                <font-awesome-icon
                  :icon="menuItem.icon"
                  class="text-lg"
                  :class="sectionTheme(menu.classification).iconText"
                />
              </div>

              <div class="min-w-0">
                <p class="truncate pr-8 text-sm font-bold text-gray-800">
                  {{ menuItem.name }}
                </p>

                <p class="mt-1 text-xs text-gray-500">
                  {{ sectionTheme(menu.classification).tag }}
                </p>
              </div>
            </div>
          </a>
        </div>
      </div>
    </div>
  </div>
</template>