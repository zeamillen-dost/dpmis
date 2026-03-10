<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import axios from 'axios'

const page = usePage()

const userRoleIds = computed(() =>
  (page.props.auth?.user?.roles ?? []).map(r => Number(r.role_id))
)

const canAccessCouncilDashboard = computed(() => {
  const allowed = [1, 11, 12, 13, 14,15]
  return userRoleIds.value.some(id => allowed.includes(id))
})

const councilKey = computed(() => {
  if (userRoleIds.value.includes(11)) return 'nrcp'
  if (userRoleIds.value.includes(12)) return 'pcieerd'
  if (userRoleIds.value.includes(13)) return 'pchrd'
  if (userRoleIds.value.includes(14)) return 'pcaarrd'
  if (userRoleIds.value.includes(15)) return 'tapi'
  if (userRoleIds.value.includes(1)) return 'all'
  return ''
})

/* COUNTS */
const counts = ref({
  new_concept_received: 0,
  forwarded_concept: 0,
  under_evaluation: 0,
  endorsed: 0,
  not_endorsed: 0,

  received: 0,
  under_evaluation_fullblown: 0,
  for_revisions: 0,
  approved: 0,
  deferred: 0,
  disapproved: 0,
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

/* MENUS */
const menus = ref([
  {
    classification: 'Concept Proposals',
    icon: 'lightbulb',
    menus: [
      {
        name: 'New Concept Proposal Received in DPMIS',
        link: () => `/council/proposals/view?type=new-concept-received&council=${councilKey.value}`,
        icon: 'folder-open',
        key: 'new_concept_received'
      },
      {
        name: 'Forwarded to Council PMIS',
        link: () => `/council/proposals/view?type=forwarded-concept&council=${councilKey.value}`,
        icon: 'folder-open',
        key: 'forwarded_concept'
      },
      {
        name: 'Under Evaluation',
        link: () => `/council/proposals/view?type=under-evaluation&council=${councilKey.value}`,
        icon: 'hourglass-half',
        key: 'under_evaluation'
      },
      {
        name: 'Endorsed',
        link: () => `/council/proposals/view?type=endorsed&council=${councilKey.value}`,
        icon: 'thumbs-up',
        key: 'endorsed'
      },
      {
        name: 'Not Endorsed',
        link: () => `/council/proposals/view?type=not-endorsed&council=${councilKey.value}`,
        icon: 'thumbs-down',
        key: 'not_endorsed'
      },
    ],
  },

  {
    classification: 'Full Blown Proposals',
    icon: 'file-signature',
    menus: [
      {
        name: 'Received',
        link: () => `/council/proposals/view?section=fullblown&type=received&council=${councilKey.value}`,
        icon: 'check-circle',
        key: 'received'
      },
      {
        name: 'Under Evaluation',
        link: () => `/council/proposals/view?section=fullblown&type=under-evaluation&council=${councilKey.value}`,
        icon: 'hourglass-half',
        key: 'under_evaluation_fullblown'
      },
      {
        name: 'For Revisions',
        link: () => `/council/proposals/view?section=fullblown&type=for-revisions&council=${councilKey.value}`,
        icon: 'file-edit',
        key: 'for_revisions'
      },
      {
        name: 'Approved',
        link: () => `/council/proposals/view?section=fullblown&type=approved&council=${councilKey.value}`,
        icon: 'check-double',
        key: 'approved'
      },
      {
        name: 'Deferred',
        link: () => `/council/proposals/view?section=fullblown&type=deferred&council=${councilKey.value}`,
        icon: 'pause-circle',
        key: 'deferred'
      },
      {
        name: 'Disapproved',
        link: () => `/council/proposals/view?section=fullblown&type=disapproved&council=${councilKey.value}`,
        icon: 'circle-xmark',
        key: 'disapproved'
      },
    ]
  }
])

/* SAME STYLE SYSTEM AS PROPONENT */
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
<Head title="Council Dashboard" />

<div class="container mx-auto p-2">

  <div>
    <h3 class="text-2xl font-bold text-gray-700">Council Dashboard</h3>
    <hr class="border-t border-gray-300 my-4" />
  </div>

  <div v-if="!canAccessCouncilDashboard"
       class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
    You are not authorized to access this dashboard.
  </div>

<div v-else>

<div v-for="menu in menus" :key="menu.classification" class="mb-8">

  <div class="rounded-xl overflow-hidden border border-gray-200 shadow-sm">

    <!-- HEADER -->
    <div class="px-4 py-3 flex items-center gap-3"
         :class="sectionTheme(menu.classification).headerBg">

      <div class="w-9 h-9 rounded-lg bg-white/15 flex items-center justify-center">
        <font-awesome-icon :icon="menu.icon" class="text-white"/>
      </div>

      <div>
        <div class="text-white font-bold text-base">
          {{ menu.classification }}
        </div>
        <div class="text-white/80 text-xs">
          Council proposal monitoring
        </div>
      </div>

    </div>

    <!-- BODY -->
    <div class="p-4"
         :class="sectionTheme(menu.classification).headerSub">

      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">

        <a
          v-for="item in menu.menus"
          :key="item.name"
          :href="item.link()"
          class="relative w-full h-20 p-3 rounded-xl bg-white border border-gray-200 shadow-sm
                 flex items-center gap-3 transition hover:shadow-md hover:scale-[1.01] cursor-pointer overflow-hidden"
        >

          <!-- accent -->
          <div class="absolute left-0 top-0 h-full w-1.5"
               :class="sectionTheme(menu.classification).accent"></div>

          <!-- icon -->
          <div class="w-10 h-10 rounded-xl flex items-center justify-center ring-1"
               :class="[sectionTheme(menu.classification).iconBg,'ring-gray-200']">
            <font-awesome-icon :icon="item.icon"
              class="text-xl"
              :class="sectionTheme(menu.classification).iconText"/>
          </div>

          <!-- text -->
          <div class="flex-1 min-w-0">
            <div class="font-semibold text-gray-900 text-sm truncate">
              {{ item.name }}
            </div>
          </div>

          <!-- badge -->
          <span
            v-if="counts[item.key] > 0"
            class="absolute top-2 right-2 text-white text-xs font-bold px-2 py-0.5 rounded-full shadow"
            :class="sectionTheme(menu.classification).accent"
          >
            {{ counts[item.key] }}
          </span>

          <!-- chip -->
          <span
            class="absolute bottom-2 right-2 text-[10px] font-bold px-2 py-0.5 rounded-full"
            :class="[sectionTheme(menu.classification).chipBg,
                     sectionTheme(menu.classification).chipText]"
          >
            {{ sectionTheme(menu.classification).tag }}
          </span>

        </a>

      </div>

    </div>

  </div>

</div>

</div>
</div>
</template>