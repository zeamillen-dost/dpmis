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
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <div :class="['transition-all duration-300  bg-[#0067a2] text-white flex-shrink-0 overflow-y-auto',sidebarOpen ? 'w-60' : 'w-0','pt-14 h-screen fixed z-20']">

            <!-- Logo + Toggler inside the scrollable area -->
            <div class="flex items-center justify-between p-4 bg-white text-black h-14 fixed top-0 left-0" :class="sidebarOpen ? 'w-60' : 'w-0'">
                <Link v-if="sidebarOpen" :href="route('dashboard')">
                    <ApplicationLogo class="h-10 w-auto" />
                </Link>
                <span v-if="sidebarOpen" class="font-bold text-2xl">DPMIS</span>
                <button @click="sidebarOpen = !sidebarOpen" class="text-black focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>

            <!-- Sidebar Menu -->
            <nav v-if="sidebarOpen" class="mt-2 p-2 space-y-1">
                <!-- Dashboard -->
                 <NavLink :href="route('dashboard')" class="flex gap-4 items-center w-full block px-2 py-1 text-white font-semibold hover:bg-blue-800 hover:text-white rounded">
                    <font-awesome-icon  icon="dashboard" class="text-lg"/>
                    <span class="text-lg">Dashboard</span>
                </NavLink>
                <hr/>
                <!-- For proponent account: Concept Proposal -->
                <div>
                    <button @click="toggleSection('concept')" class="w-full flex justify-between items-center px-2 py-2 text-white text-lg font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="lightbulb"   class="text-lg"/>
                        <span class="text-lg">Concept Proposal</span>
                        <font-awesome-icon  :icon="openSections.concept ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.concept" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink :href="route('concept.add')"  class="block text-white font-semibold px-2 py-1">Add New</NavLink>
                        <!-- <NavLink :href="route('concept.index')" class="block text-white font-semibold px-2 py-1">All Concept Proposal</NavLink> -->
                        <NavLink :href="route('concept.status', 'draft')" class="block text-white font-semibold px-2 py-1">
                            Draft
                        </NavLink>

                        <NavLink :href="route('concept.status', 'received')" class="block text-white font-semibold px-2 py-1">
                            Received
                        </NavLink>

                        <NavLink :href="route('concept.status', 'under-evaluation')" class="block text-white font-semibold px-2 py-1">
                            Under Evaluation
                        </NavLink>

                        <NavLink :href="route('concept.status', 'endorsed')" class="block text-white font-semibold px-2 py-1">
                            Endorsed
                        </NavLink>

                        <NavLink :href="route('concept.status', 'not-endorsed')" class="block text-white font-semibold px-2 py-1">
                            Not Endorsed
                        </NavLink>
                    </div>
                </div>
                <hr/>
                <!-- For proponent menu: Full Blown Proposal -->
                <div>
                    <button @click="toggleSection('fullblown')" class="w-full flex gap-2 items-center px-2 py-2 text-white font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="file-signature" class="text-lg"/>
                        <span class="text-lg">Full Blown Proposals</span>
                        <font-awesome-icon  :icon="openSections.fullblown ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.fullblown" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink :href="route('submissions.create')" class="block text-white font-semibold px-2 py-1">Add New</NavLink>
                        <NavLink :href="route('submissions.index')" class="block text-white font-semibold px-2 py-1">All Full Blown Proposals</NavLink>
                        <!-- <NavLink href="/fullblown/under-evaluations" class="block text-white font-semibold px-2 py-1">Under Evaluation</NavLink>
                        <NavLink href="/fullblown/for-revisions" class="block text-white font-semibold px-2 py-1">For Revisions</NavLink>
                        <NavLink href="/fullblown/approved" class="block text-white font-semibold px-2 py-1">Approved</NavLink>
                        <NavLink href="/fullblown/differed" class="block text-white font-semibold px-2 py-1">Differed</NavLink>
                        <NavLink href="/fullblown/disapproved" class="block text-white font-semibold px-2 py-1">Disapproved</NavLink>
                        <NavLink href="/fullblown/drafts" class="block text-white font-semibold px-2 py-1">Draft</NavLink> -->
                    </div>
                </div>
                <hr/>
                <!-- For all account: Profile -->
                <NavLink :href="route('profile.edit')" class="flex gap-4 items-center w-full block px-2 py-1 text-white font-semibold hover:bg-blue-800 hover:text-white rounded">
                    <font-awesome-icon  icon="id-card" class="text-lg"/>
                    <span class="text-lg">Profile</span>
                </NavLink>
                <hr/>
                <!-- For Admin account: Accounts -->
                <div v-if="canAccessAdminMenus || canStaffAdminMenus">
                    <button @click="toggleSection('accounts')" class="w-full flex gap-4 items-center px-2 py-2 text-white font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="user-cog" class="text-lg"/>
                        <span class="text-lg">Accounts</span>
                        <font-awesome-icon  :icon="openSections.accounts ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.accounts" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink href="/admin/users-management" class="block text-white font-semibold px-2 py-1">Users</NavLink>
                        <NavLink href="/admin/proponent-activation-accounts" class="relative block text-white font-semibold px-2 py-1">Proponent account for activation
                            <span v-if="blockedCount > 0" class="absolute -top-1 -right-3 bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">
                                {{ blockedCount }}
                            </span>
                        </NavLink>                        
                        <NavLink href="/admin/proponent-roles" class="block text-white font-semibold px-2 py-1">Proponent Roles</NavLink>
                    </div>
                </div>

                <!-- For Admin account: Reports -->
                <div v-if="canAccessAdminMenus || canStaffAdminMenus">
                    <button @click="toggleSection('reports')" class="w-full flex gap-4 items-center px-2 py-2 text-white font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="chart-line" class="text-lg"/>
                        <span class="text-lg">Reports</span>
                        <font-awesome-icon  :icon="openSections.reports ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.reports" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink :href="route('csf.reports')"  class="block text-white font-semibold px-2 py-1">CSF Reports</NavLink>
                        <NavLink
                            :href="route('finance-releases.index')"
                            :active="route().current('finance-releases.index')"
                            class="block text-white font-semibold px-2 py-1"
                        >
                            Finance Releases
                        </NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Equipments Reports</NavLink>
                    </div>
                </div>
                <!-- For Admin account: Proposals -->
                <!-- <div v-if="canAccessAdminMenus">
                    <button @click="toggleSection('proposals')" class="w-full flex gap-4 items-center px-2 py-2 text-white font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="file-alt" class="text-lg"/>
                        <span class="text-lg">Proposals</span>
                        <font-awesome-icon  :icon="openSections.proposals ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.proposals" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Drafts</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">All Submissions</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">New Received Proposals</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">New Received Proposals From Council's call-for-proposal</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">New Received Technicom Proposals</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Endorsed For DOST-GIA Funding (Council CFP)</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Forwarded Proposals</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">In-progress Evaluation</NavLink>
                    </div>
                </div> -->
                <!-- For Admin account: Projects -->
                <!-- <div v-if="canAccessAdminMenus">
                    <button @click="toggleSection('projects')" class="w-full flex gap-4 items-center px-2 py-2 text-white font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="project-diagram" class="text-lg"/>
                        <span class="text-lg">Projects</span>
                        <font-awesome-icon  :icon="openSections.projects ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.projects" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Ongoing</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Projects Without MOA</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Completed</NavLink>
                    </div>
                </div> -->

                <!-- For Admin account: Lbraries -->
                <div v-if="canAccessAdminMenus">
                    <button @click="toggleSection('libraries')" class="w-full flex gap-4 items-center px-2 py-2 text-white font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="fa-database" class="text-lg"/>
                        <span class="text-lg">Libraries</span>
                        <font-awesome-icon  :icon="openSections.libraries ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.libraries" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink href="/libraries/agencies" class="block text-white font-semibold px-2 py-1">Agencies</NavLink>
                        <NavLink href="/libraries/status" class="block text-white font-semibold px-2 py-1">Statuses</NavLink>
                        <NavLink href="/libraries/dost-outcomes/page" class="block text-white font-semibold px-2 py-1">DOST Desired Outcomes</NavLink>
                        <NavLink href="/libraries/agenda-items/page" class="block text-white font-semibold px-2 py-1">DOST Eleven-Point Agenda</NavLink>
                        <NavLink href="/libraries/dost-pillars/page" class="block text-white font-semibold px-2 py-1">DOST Pillars</NavLink>
                        <NavLink href="/libraries/amendments/page" class="block text-white font-semibold px-2 py-1">Amendments</NavLink>

                        <NavLink href="/libraries/country" class="block text-white font-semibold px-2 py-1">Countries</NavLink>
                        <NavLink href="/libraries/region" class="block text-white font-semibold px-2 py-1">Region</NavLink>
                        <NavLink href="/libraries/province" class="block text-white font-semibold px-2 py-1">Province</NavLink>
                        <NavLink href="/libraries/municipality" class="block text-white font-semibold px-2 py-1">Municipality</NavLink>
                        <NavLink href="/libraries/barangay" class="block text-white font-semibold px-2 py-1">Barangay</NavLink>
                        
                        <NavLink href="/libraries/st-fields/page" class="block text-white font-semibold px-2 py-1">Fields of Science and Technology</NavLink>
                        <NavLink href="/libraries/gad-items/page" class="block text-white font-semibold px-2 py-1">GAD Items</NavLink>
                        <NavLink href="/libraries/hnrda-items/page" class="block text-white font-semibold px-2 py-1">Harmonized National R&D Agenda (HNRDA)</NavLink>
                        <NavLink href="/libraries/mooe-items/page" class="block text-white font-semibold px-2 py-1">Maintenance and Order Operating Expense(MOOE)</NavLink>
                        <NavLink href="/libraries/personnel-services/page" class="block text-white font-semibold px-2 py-1">Position / Personnel Services</NavLink>
                        <NavLink href="/libraries/pdp-items/page" class="block text-white font-semibold px-2 py-1">Philippine Development Plan (PDP) Chapters</NavLink>
                        <NavLink href="/libraries/president-agenda/page" class="block text-white font-semibold px-2 py-1">President Duterte’s National Socio-Economic Agenda</NavLink>
                        <NavLink href="/libraries/priority-areas/page" class="block text-white font-semibold px-2 py-1">Priority Areas</NavLink>
                        <NavLink href="/libraries/prexcs/page" class="block text-white font-semibold px-2 py-1">Program Expenditure Classification (PREXC)</NavLink>
                        <NavLink href="/libraries/file-types/page" class="block text-white font-semibold px-2 py-1">Filetypes</NavLink>
                        <NavLink href="/libraries/monitoring-statuses/page" class="block text-white font-semibold px-2 py-1">Project Monitoring Statuses</NavLink>
                        <NavLink href="/libraries/research-grant-types/page" class="block text-white font-semibold px-2 py-1">Research Grant Types</NavLink>
                        <NavLink href="/libraries/st-activity-classifications/page" class="block text-white font-semibold px-2 py-1">S&T Activity Classification</NavLink>
                        <NavLink href="/libraries/supplementaries/page" class="block text-white font-semibold px-2 py-1">Supplementaries</NavLink>
                        <NavLink href="/libraries/sdgs/page" class="block text-white font-semibold px-2 py-1">Sustainable Development Goals (SDGs)</NavLink>
                        <NavLink href="/libraries/non-rd-types/page" class="block text-white font-semibold px-2 py-1">Type of Non-R&D</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">NUHRAs</NavLink>
                    </div>
                </div>

                <!-- For Admin account: Admin menus -->                
                <div v-if="canAccessAdminMenus">
                    <button @click="toggleSection('admin')" class="w-full flex gap-4 items-center px-2 py-2 text-white font-semibold hover:bg-blue-800 rounded">
                        <font-awesome-icon  icon="cogs" class="text-lg"/>
                        <span class="text-lg">Admin</span>
                        <font-awesome-icon  :icon="openSections.admin ? 'chevron-up' : 'chevron-down'"/>
                    </button>
                    <div v-show="openSections.admin" class="flex flex-col ml-6 mt-1 text-white">
                        <NavLink href="/admin/activity-logs/page" class="block text-white font-semibold px-2 py-1">Activity Logs</NavLink>
                        <NavLink href="/admin/api-logs/page" class="block text-white font-semibold px-2 py-1">API Logs</NavLink>
                        <NavLink href="/admin/execom-gendas" class="block text-white font-semibold px-2 py-1">Execom Articles</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Announcements</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Attributes</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Field Types</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Fields</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Forms</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Statuses</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">User Menu Types</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">User Menus</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">User Roles</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Views</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Workflows</NavLink>
                        <NavLink href="#" class="block text-white font-semibold px-2 py-1">Settings</NavLink>
                    </div>
                </div>
            </nav>
        </div>

        <!-- Main Layout (Fixed Topbar/Footer, Scrollable Content) -->
        <div class="flex flex-col flex-1 ml-10 mt-14" :class="sidebarOpen ? 'ml-60' : 'ml-0'">
            <!-- Fixed Topbar -->
            <nav class="fixed top-0 right-0 z-10 h-14 bg-white border-b border-gray-100 shadow flex items-center justify-between px-4 transition-all duration-300"
                :class="sidebarOpen ? 'ml-60 w-[calc(100%-15rem)]' : 'ml-10 w-[calc(100%-4rem)]'">
                <!-- Left Nav -->
                <div class="flex items-center space-x-4">
                    <NavLink :href="route('home')" :active="route().current('home')">HOME</NavLink>
                    <NavLink :href="route('track')" :active="route().current('track')">TRACK</NavLink>
                    <NavLink :href="route('execom-gendas.show.public')" :active="route().current('execom-gendas.show.public')">EXECOM</NavLink>
                    <NavLink :href="route('faqs')" :active="route().current('faqs')">FAQs</NavLink>
                    <Dropdown align="left" width="48">
                        <template #trigger>
                            <span class="inline-flex items-center cursor-pointer">
                                <button class="inline-flex items-center text-sm font-medium text-gray-700">
                                    TRANSPARENCY
                                    <svg class="ml-1 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414L10 14.414l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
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
                    <!-- <NavLink :href="route('contact-us')" :active="route().current('contact-us')">CONTACT US</NavLink> -->
                </div>

                <!-- Right User Menu -->
                <div class="flex items-center">
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <span class="inline-flex items-center">
                                <button class="inline-flex items-center text-sm font-medium text-gray-700">
                                    {{ $page.props.auth.user.name }}
                                    <svg class="ml-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414L10 14.414l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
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
            <div class="mb-12 overflow-y-auto flex-1">
                <header v-if="$slots.header" class="bg-white shadow">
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
        <footer class="fixed bottom-0 left-0 w-full bg-gray-800 text-white text-center py-1 z-50">
            &copy; 2025 DOST. All Rights Reserved.
        </footer>
    </div>
</template>
