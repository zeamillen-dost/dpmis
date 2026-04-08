<script setup>
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref } from 'vue'
// import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const page = usePage()
// const isImpersonating = computed(() => !!page.props.impersonator_id);
const counts = usePage().props.counts ?? {}
const proponentCounts = page.props.proponent_counts ?? {}

const logoutAs = () => {
  router.post('/admin/logout-as')
}

const menus = ref([
  {
    classification: 'Proposals',
    icon: 'lightbulb',
    menus: [
      { divider: true, title: 'NEW & RECEIVED PROPOSALS' },
        { name: 'All Concept Submissions', link: '/admin/proposals/view?type=all-concept-submissions', icon: 'folder-open', color: 'bg-green-100' },
        { name: "All Fullblown Submissions", link: '/admin/proposals/view?type=all', icon: 'folder-open', color: 'bg-green-100' },
        { name: 'New Submitted Fullblown Proposals', link: '/admin/proposals/view?type=new-fullblown-received', icon: 'folder-open', color: 'bg-green-100' },
        { name: 'New Submitted Concept Proposals', link: '/admin/proposals/view?type=new-concept-received', icon: 'folder-open', color: 'bg-green-100' },
        { name: "New Received Proposals From Council's CFP", link: '/admin/proposals/view?type=council-cfp', icon: 'folder-open', color: 'bg-green-100' },
        { name: "New Received Technicom Proposals", link: '/admin/proposals/view?type=technicom', icon: 'folder-open', color: 'bg-green-100' },


      { divider: true, title: 'PROJECT STATUS FLOW' },
        { name: 'Disapprove Concept Proposals', link: '/admin/proposals/view?type=disapprove-concept-proposals', icon: 'folder-open', color: 'bg-red-100' },
        { name: 'Draft Concept Proposals', link: '/admin/proposals/view?type=concept-drafts', icon: 'file-pen', color: 'bg-indigo-200' },
        { name: 'Draft Fullblown Proposals', link: '/admin/proposals/view?type=drafts', icon: 'file-pen', color: 'bg-indigo-200' },
        { name: 'Endorsed by the Councils', link: '/admin/proposals/view?type=endorsed-by-the-council', icon: 'folder-open', color: 'bg-green-200' },
        { name: 'For Initial Review', link: '/admin/proposals/view?type=for-initial-review', icon: 'eye', color: 'bg-blue-100' },
        { name: 'For Referral to Council', link: '/admin/proposals/view?type=for-referral-to-council', icon: 'share-square', color: 'bg-blue-100' },
        { name: 'For Revision', link: '/admin/proposals/view?type=for-revision', icon: 'file-pen', color: 'bg-indigo-200' },
        { name: 'Forwarded Concept Proposals', link: '/admin/proposals/view?type=forwarded-concept', icon: 'folder-open', color: 'bg-green-100' },
        { name: 'Forwarded Proposals', link: '/admin/proposals/view?type=forwarded', icon: 'folder-open', color: 'bg-green-100' },
        { name: 'In-Progress Evaluation by Project', link: '/admin/proposals/view?type=in-progress-evaluation', icon: 'hourglass-half', color: 'bg-indigo-200' },
        { name: 'Not Endorsed by the Councils', link: '/admin/proposals/view?type=not-endorsed-by-the-council', icon: 'folder-open', color: 'bg-red-100' },
        { name: 'Referred to Council', link: '/admin/proposals/view?type=referred-to-council', icon: 'arrows-turn-to-dots', color: 'bg-blue-100' },
        { name: 'Returned for Referral to Other Council', link: '/admin/proposals/view?type=returned-other-council', icon: 'reply', color: 'bg-blue-100' },

      

      { divider: true, title: 'ENDORSEMENTS' },
        { name: 'Endorsed for DOST-GIA Funding (S4CP AND OTHERS)', link: '/admin/proposals/view?type=endorsed-s4cp', icon: 'thumbs-up', color: 'bg-blue-100' },
        { name: 'Endorsed Proposals for Review of SPD–PH', link: '/admin/proposals/view?type=endorsed-spdph', icon: 'file-lines', color: 'bg-blue-100' },
        { name: 'Endorsed FOR DOST-GIA Funding (Council CFP)', link: '/admin/proposals/view?type=endorsed-cfp', icon: 'folder-open', color: 'bg-green-100' },

      { divider: true, title: 'COUNCIL-YEAR CATEGORIES' },
      { name: 'NRCP-2027', link: '/admin/proposals/view?type=nrcp-2027', icon: 'folder-open', color: 'bg-yellow-200' },
      { name: 'PCAARRD-2027', link: '/admin/proposals/view?type=pcaard-2027', icon: 'folder-open', color: 'bg-yellow-200' },
      { name: 'PCHRD-2027', link: '/admin/proposals/view?type=pchrd-2027', icon: 'folder-open', color: 'bg-yellow-200' },
      { name: 'PCIEERD-2027', link: '/admin/proposals/view?type=pcieerd-2027', icon: 'folder-open', color: 'bg-yellow-200' },

      { divider: true, title: 'SUMMARY & AGGREGATES' },
      { name: 'Advanced Search', link: '/admin/proposals/view?type=advanced-search', icon: 'search', color: 'bg-blue-100' },
      { name: 'Submissions by Proponent', link: '/admin/proposals/view?type=submissions-by-proponent', icon: 'user', color: 'bg-orange-200' },
      { name: 'Submissions by Project', link: '/admin/proposals/view?type=submissions-by-project', icon: 'diagram-project', color: 'bg-orange-200' },
    ],
  },
  {
    classification: 'Classifications',
    icon: 'lightbulb',
    menus: [
      { name: 'DOST Pillars', link: '/admin/proposals/view?type=pillars', icon: 'layer-group', color: 'bg-blue-100' },
      { name: 'Socioeconomic Agenda', link: '/admin/proposals/view?type=socioeconomic', icon: 'chart-line', color: 'bg-blue-100' },
    ],
  },
  {
    classification: 'Accounts',
    icon: 'book-open',
    menus: [
      { name: 'Proponent Account For Activation', link: '/admin/proponent-activation-accounts', icon: 'folder-open', color: 'bg-yellow-200' },
    ],
  },
  {
    classification: 'Actions',
    icon: 'pencil-square',
    menus: [
      { name: 'Call for Proposal', link: '/admin/update-call-for-proposal', icon: 'folder-open', color: 'bg-green-200' },
      { name: 'Agencies', link: '/admin/update-agencies', icon: 'folder-open', color: 'bg-green-200' },
      { name: 'R&D Plan', link: '/admin/rd-plan', icon: 'folder-open', color: 'bg-green-200' },
    ],
  },
  {
    classification: 'Proponent Dashboard',
    icon: 'user',
    menus: [
      {
        classification: 'Concept Proposals',
        icon: 'lightbulb',
        menus: [
            { name: 'ADD NEW', link: '/concept/add', icon: 'plus-circle', color: 'bg-purple-200' },
            { name: 'Drafts', link: '/concept/draft/', icon: 'file-pen', color: 'bg-purple-200', key: 'drafts', section: 'concept' },
            { name: 'Received', link: '/concept/received', icon: 'check-circle', color: 'bg-purple-200', key: 'received', section: 'concept' },
            { name: 'Under Evaluation', link: '/concept/under-evaluation', icon: 'hourglass-half', color: 'bg-purple-200', key: 'under_evaluation', section: 'concept' },
            { name: 'Endorsed', link: '/concept/endorsed', icon: 'thumbs-up', color: 'bg-purple-200', key: 'endorsed', section: 'concept' },
            { name: 'Not Endorsed', link: '/concept/not-endorsed', icon: 'thumbs-down', color: 'bg-purple-200', key: 'not_endorsed', section: 'concept' },
        ],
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
          { name: 'All Submissions', link: '/fullblown/status?type=all', icon: 'folder-open', color: 'bg-blue-200', key: 'all_submissions', section: 'fullblown' },
        ],
      },
    ],
  },
])

const getCountForLink = (link) => {
  if (!link) return null
  const match = link.match(/type=([\w-]+)/)
  if (!match) return null
  const type = match[1].replace(/-/g, '_')
  return counts[type] ?? null
}

const getCount = (section, key) => {
  if (proponentCounts[section] && proponentCounts[section][key]) {
    return proponentCounts[section][key]
  }
  if (counts[section] && counts[section][key]) {
    return counts[section][key]
  }
  return 0
}

// Convert bg-* into matching icon/ring/bar styles
const colorToStyles = (bg) => {
  const map = {
    'bg-green-100': { bar: 'bg-green-500', badge: 'bg-green-50', icon: 'text-green-600', ring: 'ring-green-200' },
    'bg-green-200': { bar: 'bg-green-600', badge: 'bg-green-50', icon: 'text-green-700', ring: 'ring-green-200' },

    'bg-blue-100': { bar: 'bg-blue-500', badge: 'bg-blue-50', icon: 'text-blue-600', ring: 'ring-blue-200' },
    'bg-blue-200': { bar: 'bg-blue-600', badge: 'bg-blue-50', icon: 'text-blue-700', ring: 'ring-blue-200' },

    'bg-indigo-200': { bar: 'bg-indigo-600', badge: 'bg-indigo-50', icon: 'text-indigo-700', ring: 'ring-indigo-200' },

    'bg-yellow-200': { bar: 'bg-yellow-500', badge: 'bg-yellow-50', icon: 'text-yellow-700', ring: 'ring-yellow-200' },

    'bg-orange-200': { bar: 'bg-orange-500', badge: 'bg-orange-50', icon: 'text-orange-700', ring: 'ring-orange-200' },

    'bg-red-100': { bar: 'bg-red-500', badge: 'bg-red-50', icon: 'text-red-600', ring: 'ring-red-200' },
    'bg-red-200': { bar: 'bg-red-600', badge: 'bg-red-50', icon: 'text-red-700', ring: 'ring-red-200' },
    'bg-purple-100': { bar: 'bg-purple-500', badge: 'bg-purple-50', icon: 'text-purple-600', ring: 'ring-purple-200' },
    'bg-purple-200': { bar: 'bg-purple-600', badge: 'bg-purple-50', icon: 'text-purple-700', ring: 'ring-purple-200' },

  }

  return map[bg] ?? { bar: 'bg-slate-500', badge: 'bg-slate-50', icon: 'text-slate-600', ring: 'ring-slate-200' }
}

const barClass = (bg) => colorToStyles(bg).bar

const openGroups = ref({})
const toggleGroup = (title) => (openGroups.value[title] = !openGroups.value[title])
const isGroupOpen = (title) => openGroups.value[title] ?? false

const getGroupTitleForIndex = (items, idx) => {
  for (let i = idx; i >= 0; i--) {
    if (items[i]?.divider) return items[i].title
  }
  return null
}

// Proponent-style header theme per TOP-LEVEL section
const adminSectionTheme = (title) => {
  const t = (title || '').toLowerCase()

  if (t.includes('proposals')) return { headerBg: 'bg-blue-600', headerSub: 'bg-white', tag: 'ADMIN' }
  if (t.includes('classifications')) return { headerBg: 'bg-indigo-600', headerSub: 'bg-white', tag: 'LIBRARIES' }
  if (t.includes('accounts')) return { headerBg: 'bg-yellow-600', headerSub: 'bg-white', tag: 'USERS' }
  if (t.includes('actions')) return { headerBg: 'bg-green-600', headerSub: 'bg-white', tag: 'SETTINGS' }
  if (t.includes('proponent')) return { headerBg: 'bg-slate-700', headerSub: 'bg-white', tag: 'SHORTCUTS' }

  return { headerBg: 'bg-gray-700', headerSub: 'bg-white', tag: '' }
}

// chip for nested Proponent Dashboard tiles (Concept vs Full Blown)
const proponentTileChip = (subTitle) => {
  const t = (subTitle || '').toLowerCase()

  if (t.includes('concept')) {
    return {
      tag: 'CONCEPT',
      chipBg: 'bg-purple-100',
      chipText: 'text-purple-700',
    }
  }

  return {
    tag: 'FULL BLOWN',
    chipBg: 'bg-blue-100',
    chipText: 'text-blue-700',
  }
}

</script>

<template>
  <Head title="Dashboard" />
  <!-- <AuthenticatedLayout> -->

  <div class="container mx-auto p-2">
    <div>
      <h3 class="text-2xl font-bold text-gray-700">Dashboard</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>

    Table of proposals per status, graph per year
    Table fo proposals per category, graph per year
    Graph Submissions per year

    <div v-for="menu in menus" :key="menu.classification" class="mb-8">
      <!-- ✅ Proponent-style section card -->
      <div class="rounded-xl overflow-hidden border border-gray-200 shadow-sm">
        <!-- Header -->
        <div class="px-4 py-3 flex items-center justify-between" :class="adminSectionTheme(menu.classification).headerBg">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-white/15 flex items-center justify-center">
              <font-awesome-icon :icon="menu.icon" class="text-white" />
            </div>

            <div class="leading-tight">
              <div class="text-white font-bold text-base">
                {{ menu.classification }}
              </div>
              <div class="text-white/80 text-xs">
                Quick access & summaries
              </div>
            </div>
          </div>

          <!-- <span v-if="adminSectionTheme(menu.classification).tag" class="text-xs font-bold px-3 py-1 rounded-full bg-white/15 text-white">
            {{ adminSectionTheme(menu.classification).tag }}
          </span> -->
        </div>

        <!-- Body -->
        <div class="p-4" :class="adminSectionTheme(menu.classification).headerSub">
          <!-- If menu has submenus (Concept/Fullblown) -->
          <div v-if="menu.menus && menu.menus[0]?.menus">
            <div v-for="sub in menu.menus" :key="sub.classification" class="mb-6">
              <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                  <font-awesome-icon :icon="sub.icon" class="text-gray-700" />
                  <h3 class="text-sm font-bold text-gray-800">
                    {{ sub.classification }}
                  </h3>
                </div>
                <!-- <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">
                  SHORTCUTS
                </span> -->
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <a
                  v-for="item in sub.menus"
                  :key="item.name"
                  :href="item.link"
                  class="relative w-full min-h-[5rem] p-3 rounded-xl bg-white border border-gray-200 shadow-sm
                         flex items-center gap-3 transition hover:shadow-md hover:scale-[1.01] cursor-pointer overflow-hidden"
                >
                  <div class="absolute left-0 top-0 h-full w-1.5" :class="barClass(item.color)"></div>

                  <div
                    class="w-10 h-10 rounded-xl flex items-center justify-center ring-1"
                    :class="[colorToStyles(item.color).badge, colorToStyles(item.color).ring]"
                  >
                    <font-awesome-icon :icon="item.icon" class="text-xl" :class="colorToStyles(item.color).icon" />
                  </div>

                  <div class="flex-1 min-w-0">
                    <div class="font-semibold text-gray-900 text-sm leading-snug break-words line-clamp-2">
                      {{ item.name }}
                    </div>
                  </div>

                  <span
                    v-if="item.section && item.key && getCount(item.section, item.key) > 0"
                    class="absolute top-2 right-2 text-white text-xs font-bold px-2 py-0.5 rounded-full shadow"
                    :class="barClass(item.color)"
                  >
                    {{ getCount(item.section, item.key) }}
                  </span>
                  <!-- type chip (extra clarity) -->
                    <span
                    class="absolute bottom-2 right-2 text-[10px] font-bold px-2 py-0.5 rounded-full"
                    :class="[proponentTileChip(sub.classification).chipBg, proponentTileChip(sub.classification).chipText]"
                    >
                    {{ proponentTileChip(sub.classification).tag }}
                    </span>

                </a>
                
              </div>
            </div>
          </div>

          <!-- Otherwise render normally (with group toggles) -->
          <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <template v-for="(submenu, idx) in menu.menus" :key="submenu.name || idx">
              <!-- Divider / group header -->
              <div v-if="submenu.divider" class="col-span-full">
                <button
                  type="button"
                  class="w-full flex items-center justify-between px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100"
                  @click="toggleGroup(submenu.title)"
                >
                  <span class="text-xs uppercase font-semibold text-gray-600 tracking-wider">
                    {{ submenu.title }}
                  </span>
                  <span class="text-xs text-gray-500">
                    {{ isGroupOpen(submenu.title) ? 'Hide' : 'Show' }}
                  </span>
                </button>
              </div>

              <!-- Tiles -->
              <a
                v-else
                v-show="!menu.menus.some(x => x.divider) || isGroupOpen(getGroupTitleForIndex(menu.menus, idx))"
                :href="submenu.link"
                class="relative w-full h-20 p-3 rounded-xl bg-white border border-gray-200 shadow-sm
                       flex items-center gap-3 transition hover:shadow-md hover:scale-[1.01] cursor-pointer overflow-hidden"
              >
                <div class="absolute left-0 top-0 h-full w-1.5" :class="barClass(submenu.color)"></div>

                <div
                  class="w-10 h-10 rounded-xl flex items-center justify-center ring-1"
                  :class="[colorToStyles(submenu.color).badge, colorToStyles(submenu.color).ring]"
                >
                  <font-awesome-icon :icon="submenu.icon" class="text-xl" :class="colorToStyles(submenu.color).icon" />
                </div>

                <div class="flex-1 min-w-0">
                  <div class="font-semibold text-gray-900 text-sm leading-snug break-words line-clamp-2">
                    {{ submenu.name }}
                  </div>
                </div>

                <span
                  v-if="getCountForLink(submenu.link) !== null && getCountForLink(submenu.link) > 0"
                  class="absolute top-2 right-2 text-white text-xs font-bold px-2 py-0.5 rounded-full shadow"
                  :class="barClass(submenu.color)"
                >
                  {{ getCountForLink(submenu.link) }}
                </span>
              </a>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- </AuthenticatedLayout> -->
</template>
