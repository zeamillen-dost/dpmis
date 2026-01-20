<script setup>
import { Head, usePage, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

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
  return '' // ✅ NEVER null (so URL always valid)
})

const counts = page.props.counts ?? {}

const tiles = [
  { name: 'New Concept Proposal Received in DPMIS', type: 'new-concept-received', icon: 'file-circle-plus', color: 'bg-green-100', countKey: 'new_concept_received' },
  { name: 'Forwarded to Council PMIS', type: 'forwarded-concept', icon: 'share-square', color: 'bg-blue-100', countKey: 'forwarded_concept' },
  { name: 'Under Evaluation', type: 'under-evaluation', icon: 'hourglass-half', color: 'bg-yellow-100', countKey: 'under_evaluation' },
  { name: 'Endorsed', type: 'endorsed', icon: 'thumbs-up', color: 'bg-emerald-100', countKey: 'endorsed' },
  { name: 'Not Endorsed', type: 'not-endorsed', icon: 'thumbs-down', color: 'bg-red-100', countKey: 'not_endorsed' },
]

const tileHref = (type) => `/council/proposals/view?type=${encodeURIComponent(type)}&council=${encodeURIComponent(councilKey.value)}`

const getCountForTile = (tile) => counts[tile.countKey] ?? null
</script>


<template>
  <Head title="Council Dashboard" />

  <div class="container mx-auto p-2">
    <div>
      <h3 class="text-2xl font-bold text-gray-700">Council Dashboard</h3>
      <hr class="border-t border-gray-300 my-4" />
    </div>

    <!-- ✅ Access guard -->
    <div v-if="!canAccessCouncilDashboard" class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
      You are not authorized to access this dashboard.
    </div>

    <div v-else>
      <div class="bg-blue-600 text-white p-4 rounded-lg shadow-lg mb-2">
        <h2 class="text-lg font-semibold">
          <font-awesome-icon icon="lightbulb" /> Proposals
        </h2>
        <p class="text-sm opacity-90 mt-1">
          Viewing scope:
          <span class="font-semibold uppercase">
            {{ councilKey === 'all' ? 'ALL COUNCILS' : councilKey }}
          </span>
          <span class="ml-2">(view-only)</span>
        </p>
      </div>

      <!-- ✅ ONE TILE GRID -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
        <!-- replace inside template -->
        <Link
            v-for="tile in tiles"
            :key="tile.name"
            :href="tileHref(tile.type)"
            :class="tile.color"
            class="relative w-full h-28 p-4 rounded-lg shadow-lg flex flex-col items-center justify-center text-center transition transform hover:scale-105 cursor-pointer"
            >
            <font-awesome-icon :icon="tile.icon" class="text-3xl mb-2 text-gray-700" />
            <span class="font-semibold text-gray-900 text-md">{{ tile.name }}</span>

            <span
                v-if="getCountForTile(tile) !== null && getCountForTile(tile) > 0"
                class="absolute top-1 right-2 bg-red-600 text-white text-xs px-2 py-0.5 rounded-full"
            >
                {{ getCountForTile(tile) }}
            </span>
        </Link>

      </div>
    </div>
  </div>
</template>
