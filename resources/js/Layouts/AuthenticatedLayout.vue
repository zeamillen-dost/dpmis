<script setup>
import { ref, onMounted, computed } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';
import axios from 'axios'

const blockedCount = ref(0)

const fetchBlockedCount = async () => {
  try {
    const { data } = await axios.get('/admin/proponent-activation-data', {
      params: { mode: 'count' }
    })
    blockedCount.value = data.total
  } catch (err) {
    console.error('Fetch failed:', err)
  }
}

onMounted(fetchBlockedCount)

const sidebarOpen = ref(true);
const openSections = ref({
    concept: true,
    fullblown: true,
    accounts: false,
    reports: false,
    proposals: false,
    projects: false,
    libraries: false,
    admin: false,
});  

function toggleSection(section) {
    openSections.value[section] = !openSections.value[section];
}

const page = usePage();
const userRoles = (page.props.auth.user.roles || []).map(r => r.role_id);

//console.log("userroles", userRoles);
const canAccessAdminMenus = computed(() => {
  const allowedRoles = [1];
  return userRoles.some(role => allowedRoles.includes(role));
});

const canStaffAdminMenus = computed(() => {
  const allowedRoles = [3, 4, 5, 8];

  //  pure proponent (only role 2)
  if (userRoles.length === 1 && userRoles[0] === 2) {
    return false;
  }

  //  proponent + other role(s) = staff
  if (userRoles.includes(2) && userRoles.length > 1) {
    return true;
  }

  //  normal staff/admin check
  return userRoles.some(role => allowedRoles.includes(role));
});
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <!-- Sidebar -->
        <aside
            class="fixed left-0 top-0 z-30 flex h-screen flex-col overflow-hidden border-r border-blue-100 bg-gradient-to-b from-blue-50 via-white to-sky-50 text-slate-700 shadow-md transition-all duration-300"
            :class="sidebarOpen ? 'w-64' : 'w-16'"
        >
            <!-- Sidebar Brand -->
            <div class="flex h-16 items-center border-b border-blue-100 bg-gradient-to-r from-blue-700 to-sky-700 px-3">
                <Link
                    :href="route('dashboard')"
                    class="flex min-w-0 flex-1 items-center gap-3"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">
                        <ApplicationLogo class="h-7 w-auto fill-current text-blue-700" />
                    </div>

                    <div
                        v-if="sidebarOpen"
                        class="min-w-0 leading-tight"
                    >
                        <p class="text-sm font-black uppercase tracking-[0.2em] text-white">
                            DPMIS
                        </p>
                        <p class="truncate text-xs font-semibold text-blue-100">
                            Proposal Management
                        </p>
                    </div>
                </Link>

                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="ml-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white"
                >
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>
                </button>
            </div>

            <!-- Sidebar Menu -->
            <nav class="flex-1 overflow-y-auto px-2 py-4">
                <!-- Dashboard -->
                <NavLink
                    :href="route('dashboard')"
                    class="mb-2 flex items-center gap-3 rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                    :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                >
                    <font-awesome-icon icon="dashboard" class="text-base" />
                    <span v-if="sidebarOpen" class="text-sm font-bold">Dashboard</span>
                </NavLink>

                <div class="my-3 border-t border-blue-100"></div>

                <!-- Concept Proposal -->
                <div>
                    <button
                        @click="toggleSection('concept')"
                        class="flex w-full items-center rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                        :class="sidebarOpen ? 'justify-between' : 'justify-center'"
                    >
                        <span class="flex items-center gap-3">
                            <font-awesome-icon icon="lightbulb" class="text-base" />
                            <span v-if="sidebarOpen" class="text-sm font-bold">Concept Proposal</span>
                        </span>

                        <font-awesome-icon
                            v-if="sidebarOpen"
                            :icon="openSections.concept ? 'chevron-up' : 'chevron-down'"
                            class="text-xs text-slate-400"
                        />
                    </button>

                    <div
                        v-if="sidebarOpen"
                        v-show="openSections.concept"
                        class="ml-5 mt-1 space-y-1 border-l border-blue-100 pl-3"
                    >
                        <NavLink :href="route('concept.add')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Add New
                        </NavLink>

                        <NavLink :href="route('concept.status', 'draft')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Draft
                        </NavLink>

                        <NavLink :href="route('concept.status', 'received')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Received
                        </NavLink>

                        <NavLink :href="route('concept.status', 'under-evaluation')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Under Evaluation
                        </NavLink>

                        <NavLink :href="route('concept.status', 'endorsed')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Endorsed
                        </NavLink>

                        <NavLink :href="route('concept.status', 'not-endorsed')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Not Endorsed
                        </NavLink>
                    </div>
                </div>

                <div class="my-3 border-t border-blue-100"></div>

                <!-- Full Blown Proposal -->
                <div>
                    <button
                        @click="toggleSection('fullblown')"
                        class="flex w-full items-center rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                        :class="sidebarOpen ? 'justify-between' : 'justify-center'"
                    >
                        <span class="flex items-center gap-3">
                            <font-awesome-icon icon="file-signature" class="text-base" />
                            <span v-if="sidebarOpen" class="text-sm font-bold">Full Blown Proposals</span>
                        </span>

                        <font-awesome-icon
                            v-if="sidebarOpen"
                            :icon="openSections.fullblown ? 'chevron-up' : 'chevron-down'"
                            class="text-xs text-slate-400"
                        />
                    </button>

                    <div
                        v-if="sidebarOpen"
                        v-show="openSections.fullblown"
                        class="ml-5 mt-1 space-y-1 border-l border-blue-100 pl-3"
                    >
                        <NavLink :href="route('submissions.create')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Add New
                        </NavLink>

                        <NavLink :href="route('submissions.index')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            All Full Blown Proposals
                        </NavLink>
                    </div>
                </div>

                <div class="my-3 border-t border-blue-100"></div>

                <!-- Profile -->
                <NavLink
                    :href="route('profile.edit')"
                    class="mb-2 flex items-center gap-3 rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                    :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                >
                    <font-awesome-icon icon="id-card" class="text-base" />
                    <span v-if="sidebarOpen" class="text-sm font-bold">Profile</span>
                </NavLink>

                <!-- Accounts -->
                <div v-if="canAccessAdminMenus || canStaffAdminMenus">
                    <button
                        @click="toggleSection('accounts')"
                        class="flex w-full items-center rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                        :class="sidebarOpen ? 'justify-between' : 'justify-center'"
                    >
                        <span class="flex items-center gap-3">
                            <font-awesome-icon icon="user-cog" class="text-base" />
                            <span v-if="sidebarOpen" class="text-sm font-bold">Accounts</span>
                        </span>

                        <font-awesome-icon
                            v-if="sidebarOpen"
                            :icon="openSections.accounts ? 'chevron-up' : 'chevron-down'"
                            class="text-xs text-slate-400"
                        />
                    </button>

                    <div
                        v-if="sidebarOpen"
                        v-show="openSections.accounts"
                        class="ml-5 mt-1 space-y-1 border-l border-blue-100 pl-3"
                    >
                        <NavLink href="/admin/users-management" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Users
                        </NavLink>

                        <NavLink href="/admin/proponent-activation-accounts" class="relative block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Proponent account for activation

                            <span
                                v-if="blockedCount > 0"
                                class="absolute right-2 top-1.5 rounded-full bg-red-600 px-2 py-0.5 text-xs font-bold text-white"
                            >
                                {{ blockedCount }}
                            </span>
                        </NavLink>

                        <NavLink href="/admin/proponent-roles" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            Proponent Roles
                        </NavLink>
                    </div>
                </div>

                <!-- Reports -->
                <div v-if="canAccessAdminMenus || canStaffAdminMenus">
                    <button
                        @click="toggleSection('reports')"
                        class="flex w-full items-center rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                        :class="sidebarOpen ? 'justify-between' : 'justify-center'"
                    >
                        <span class="flex items-center gap-3">
                            <font-awesome-icon icon="chart-line" class="text-base" />
                            <span v-if="sidebarOpen" class="text-sm font-bold">Reports</span>
                        </span>

                        <font-awesome-icon
                            v-if="sidebarOpen"
                            :icon="openSections.reports ? 'chevron-up' : 'chevron-down'"
                            class="text-xs text-slate-400"
                        />
                    </button>

                    <div
                        v-if="sidebarOpen"
                        v-show="openSections.reports"
                        class="ml-5 mt-1 space-y-1 border-l border-blue-100 pl-3"
                    >
                        <NavLink :href="route('csf.reports')" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">
                            CSF Reports
                        </NavLink>
                    </div>
                </div>

                <!-- Libraries -->
                <div v-if="canAccessAdminMenus">
                    <button
                        @click="toggleSection('libraries')"
                        class="flex w-full items-center rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                        :class="sidebarOpen ? 'justify-between' : 'justify-center'"
                    >
                        <span class="flex items-center gap-3">
                            <font-awesome-icon icon="fa-database" class="text-base" />
                            <span v-if="sidebarOpen" class="text-sm font-bold">Libraries</span>
                        </span>

                        <font-awesome-icon
                            v-if="sidebarOpen"
                            :icon="openSections.libraries ? 'chevron-up' : 'chevron-down'"
                            class="text-xs text-slate-400"
                        />
                    </button>

                    <div
                        v-if="sidebarOpen"
                        v-show="openSections.libraries"
                        class="ml-5 mt-1 space-y-1 border-l border-blue-100 pl-3"
                    >
                        <NavLink href="/libraries/agencies" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Agencies</NavLink>
                        <NavLink href="/libraries/status" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Statuses</NavLink>
                        <NavLink href="/libraries/dost-outcomes/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">DOST Desired Outcomes</NavLink>
                        <NavLink href="/libraries/agenda-items/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">DOST Eleven-Point Agenda</NavLink>
                        <NavLink href="/libraries/dost-pillars/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">DOST Pillars</NavLink>
                        <NavLink href="/libraries/amendments/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Amendments</NavLink>

                        <NavLink href="/libraries/country" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Countries</NavLink>
                        <NavLink href="/libraries/region" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Region</NavLink>
                        <NavLink href="/libraries/province" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Province</NavLink>
                        <NavLink href="/libraries/municipality" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Municipality</NavLink>
                        <NavLink href="/libraries/barangay" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Barangay</NavLink>
                        
                        <NavLink href="/libraries/st-fields/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Fields of Science and Technology</NavLink>
                        <NavLink href="/libraries/gad-items/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">GAD Items</NavLink>
                        <NavLink href="/libraries/hnrda-items/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Harmonized National R&D Agenda (HNRDA)</NavLink>
                        <NavLink href="/libraries/mooe-items/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Maintenance and Order Operating Expense(MOOE)</NavLink>
                        <NavLink href="/libraries/personnel-services/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Position / Personnel Services</NavLink>
                        <NavLink href="/libraries/pdp-items/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Philippine Development Plan (PDP) Chapters</NavLink>
                        <NavLink href="/libraries/president-agenda/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">President Duterte’s National Socio-Economic Agenda</NavLink>
                        <NavLink href="/libraries/priority-areas/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Priority Areas</NavLink>
                        <NavLink href="/libraries/prexcs/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Program Expenditure Classification (PREXC)</NavLink>
                        <NavLink href="/libraries/file-types/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Filetypes</NavLink>
                        <NavLink href="/libraries/monitoring-statuses/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Project Monitoring Statuses</NavLink>
                        <NavLink href="/libraries/research-grant-types/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Research Grant Types</NavLink>
                        <NavLink href="/libraries/st-activity-classifications/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">S&T Activity Classification</NavLink>
                        <NavLink href="/libraries/supplementaries/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Supplementaries</NavLink>
                        <NavLink href="/libraries/sdgs/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Sustainable Development Goals (SDGs)</NavLink>
                        <NavLink href="/libraries/non-rd-types/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Type of Non-R&D</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">NUHRAs</NavLink>
                    </div>
                </div>

                <!-- Admin -->
                <div v-if="canAccessAdminMenus">
                    <button
                        @click="toggleSection('admin')"
                        class="flex w-full items-center rounded-xl px-3 py-2.5 text-slate-700 transition hover:bg-blue-100 hover:text-blue-700"
                        :class="sidebarOpen ? 'justify-between' : 'justify-center'"
                    >
                        <span class="flex items-center gap-3">
                            <font-awesome-icon icon="cogs" class="text-base" />
                            <span v-if="sidebarOpen" class="text-sm font-bold">Admin</span>
                        </span>

                        <font-awesome-icon
                            v-if="sidebarOpen"
                            :icon="openSections.admin ? 'chevron-up' : 'chevron-down'"
                            class="text-xs text-slate-400"
                        />
                    </button>

                    <div
                        v-if="sidebarOpen"
                        v-show="openSections.admin"
                        class="ml-5 mt-1 space-y-1 border-l border-blue-100 pl-3"
                    >
                        <NavLink href="/admin/activity-logs/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Activity Logs</NavLink>
                        <NavLink href="/admin/api-logs/page" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">API Logs</NavLink>
                        <NavLink href="/admin/execom-gendas" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Execom Articles</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Announcements</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Attributes</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Field Types</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Fields</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Forms</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Statuses</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">User Menu Types</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">User Menus</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">User Roles</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Views</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Workflows</NavLink>
                        <NavLink href="#" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-blue-100 hover:text-blue-700">Settings</NavLink>
                    </div>
                </div>
            </nav>
        </aside>

        <!-- Main Layout -->
        <div
            class="flex min-h-screen flex-col transition-all duration-300"
            :class="sidebarOpen ? 'ml-64' : 'ml-16'"
        >
            <!-- Fixed Topbar -->
            <nav
                class="fixed right-0 top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-5 shadow-sm transition-all duration-300"
                :class="sidebarOpen ? 'left-64' : 'left-16'"
            >
                <!-- Left Nav -->
                <div class="flex items-center gap-1">
                    <NavLink :href="route('home')" :active="route().current('home')" class="rounded-lg px-3 py-2 text-sm font-bold text-slate-600 transition hover:bg-blue-50 hover:text-blue-700">
                        HOME
                    </NavLink>

                    <NavLink :href="route('track')" :active="route().current('track')" class="rounded-lg px-3 py-2 text-sm font-bold text-slate-600 transition hover:bg-blue-50 hover:text-blue-700">
                        TRACK
                    </NavLink>

                    <NavLink :href="route('execom-gendas.show.public')" :active="route().current('execom-gendas.show.public')" class="rounded-lg px-3 py-2 text-sm font-bold text-slate-600 transition hover:bg-blue-50 hover:text-blue-700">
                        EXECOM
                    </NavLink>

                    <NavLink :href="route('faqs')" :active="route().current('faqs')" class="rounded-lg px-3 py-2 text-sm font-bold text-slate-600 transition hover:bg-blue-50 hover:text-blue-700">
                        FAQs
                    </NavLink>

                    <Dropdown align="left" width="48">
                        <template #trigger>
                            <span class="inline-flex items-center cursor-pointer">
                                <button class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-bold text-slate-600 transition hover:bg-blue-50 hover:text-blue-700">
                                    TRANSPARENCY
                                    <svg
                                        class="ml-1 h-4 w-4"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414L10 14.414l-4-4a1 1 0 010-1.414z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                            </span>
                        </template>

                        <template #content>
                            <DropdownLink :href="route('about-us')">About Us</DropdownLink>
                            <DropdownLink :href="route('announcements')">Announcements</DropdownLink>
                            <DropdownLink :href="route('call-for-proposal')">Call for Proposals</DropdownLink>
                            <DropdownLink :href="route('downloads')">Downloads</DropdownLink>
                        </template>
                    </Dropdown>
                </div>

                <!-- Right User Menu -->
                <div class="flex items-center">
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <span class="inline-flex items-center">
                                <button class="inline-flex items-center rounded-xl bg-blue-50 px-4 py-2 text-sm font-bold text-slate-700 ring-1 ring-blue-100 transition hover:bg-blue-100 hover:text-blue-700">
                                    {{ $page.props.auth.user.name }}
                                    <svg
                                        class="ml-2 h-4 w-4"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414L10 14.414l-4-4a1 1 0 010-1.414z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                            </span>
                        </template>

                        <template #content>
                            <DropdownLink :href="route('profile.edit')">Profile</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Log Out</DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </nav>

            <!-- Scrollable Content Area -->
            <div class="flex-1 overflow-y-auto pb-12 pt-16">
                <header v-if="$slots.header" class="bg-white shadow-sm">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        <slot name="header" />
                    </div>
                </header>

                <main>
                    <slot />
                </main>
            </div>
        </div>

        <!-- Fixed Footer -->
        <footer
            class="fixed bottom-0 right-0 z-20 border-t border-blue-100 bg-white py-2 text-center text-xs font-medium text-slate-500 transition-all duration-300"
            :class="sidebarOpen ? 'left-64' : 'left-16'"
        >
            &copy; 2025 DOST. All Rights Reserved.
        </footer>
    </div>
</template>