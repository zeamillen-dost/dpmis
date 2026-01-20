<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import axios from 'axios'

const page = usePage()

const userRoleIds = computed(() => (page.props.auth?.user?.roles ?? []).map(r => Number(r.role_id)))

const canAccessCouncilDashboard = computed(() => {
  const allowed = [1, 11, 12, 13, 14]
  return userRoleIds.value.some(id => allowed.includes(id))
})

const councilKey = computed(() => {
  if (userRoleIds.value.includes(11)) return 'nrcp'
  if (userRoleIds.value.includes(12)) return 'pcieerd'
  if (userRoleIds.value.includes(13)) return 'pchrd'
  if (userRoleIds.value.includes(14)) return 'pcaarrd'
  if (userRoleIds.value.includes(1)) return 'all'
  return ''
})

/**
 * ✅ Council counts loaded from API (reliable)
 */
const counts = ref({
  new_concept_received: 0,
  forwarded_concept: 0,
  under_evaluation: 0,
  endorsed: 0,
  not_endorsed: 0,
})

const loadCounts = async () => {
  try {
    const res = await axios.get('/council/dashboard-counts', {
      params: { council: councilKey.value }
    })
    counts.value = res.data?.counts ?? counts.value
  } catch (e) {
    console.error('Failed to load council counts', e)
  }
}

onMounted(() => {
  if (canAccessCouncilDashboard.value) loadCounts()
})

/**
 * ✅ Same structure as AdminDashboard menus
 */
const menus = ref([
  {
    classification: 'Proposals',
    icon: 'lightbulb',
    menus: [
      { divider: true, title: '📖 CONCEPT PROPOSALS' },

      {
        name: 'New Concept Proposal Received in DPMIS',
        link: () => `/council/proposals/view?type=new-concept-received&council=${encodeURIComponent(councilKey.value)}`,
        icon: 'folder-open',
        color: 'bg-blue-400',
        badgeKey: 'new_concept_received',
      },
      {
        name: 'Forwarded to Council PMIS',
        link: () => `/council/proposals/view?type=forwarded-concept&council=${encodeURIComponent(councilKey.value)}`,
        icon: 'folder-open',
        color: 'bg-cyan-400',
        badgeKey: 'forwarded_concept',
      },
      {
        name: 'Under Evaluation',
        link: () => `/council/proposals/view?type=under-evaluation&council=${encodeURIComponent(councilKey.value)}`,
        icon: 'hourglass-half',
        color: 'bg-yellow-200',
        badgeKey: 'under_evaluation',
      },
      {
        name: 'Endorsed',
        link: () => `/council/proposals/view?type=endorsed&council=${encodeURIComponent(councilKey.value)}`,
        icon: 'thumbs-up',
        color: 'bg-green-200',
        badgeKey: 'endorsed',
      },
      {
        name: 'Not Endorsed',
        link: () => `/council/proposals/view?type=not-endorsed&council=${encodeURIComponent(councilKey.value)}`,
        icon: 'thumbs-down',
        color: 'bg-red-100',
        badgeKey: 'not_endorsed',
      },
    ],
  }
])

const getCountForCouncil = (key) => {
  const val = Number(counts.value?.[key] ?? 0)
  return Number.isFinite(val) ? val : 0
}
</script>

<template>
  <Head title="Council Dashboard" />

  <div class="container mx-auto p-2">
    <div>
      <h3 class="text-2xl font-bold text-gray-700">Council Dashboard</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>

    <div v-if="!canAccessCouncilDashboard" class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
      You are not authorized to access this dashboard.
    </div>

    <div v-else>

      <!-- ✅ SAME rendering style as AdminDashboard -->
      <div v-for="menu in menus" :key="menu.classification" class="mb-6">
        <div class="bg-blue-600 text-white p-4 rounded-lg shadow-lg mb-2">
          <h2 class="text-lg font-semibold">
            <font-awesome-icon :icon="menu.icon" /> {{ menu.classification }}
          </h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
          <template v-for="submenu in menu.menus" :key="submenu.name">
            <div
              v-if="submenu.divider"
              class="col-span-full my-2 border-t border-gray-300 text-xs uppercase font-semibold text-gray-600 tracking-wide pt-2"
            >
              {{ submenu.title }}
            </div>

            <a
              v-else
              :href="submenu.link()"
              :class="submenu.color"
              class="relative w-full h-28 p-4 rounded-lg shadow-lg flex flex-col items-center justify-center text-center transition transform hover:scale-105 cursor-pointer"
            >
              <font-awesome-icon :icon="submenu.icon" class="text-3xl mb-2 text-gray-700" />
              <span class="font-semibold text-gray-900 text-md">{{ submenu.name }}</span>

              <!-- ✅ SAME badge style as admin -->
              <span
                v-if="submenu.badgeKey && getCountForCouncil(submenu.badgeKey) > 0"
                class="absolute top-1 right-2 bg-red-600 text-white text-xs px-2 py-0.5 rounded-full"
              >
                {{ getCountForCouncil(submenu.badgeKey) }}
              </span>
            </a>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>
