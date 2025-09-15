<script setup>
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref } from 'vue';
// import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const page = usePage();
// const isImpersonating = computed(() => !!page.props.impersonator_id);
const counts = usePage().props.counts ?? {}


const logoutAs = () => {
  router.post('/admin/logout-as')
}

const menus = ref([
     {
        classification: 'Proposals',
        icon: 'lightbulb',
        menus: [
        { name: 'NRCP-2027', link: '/admin/proposals/view?type=nrcp-2027', icon: 'folder-open', color: 'bg-yellow-200' },
        { name: 'PCAARD-2027', link: '/admin/proposals/view?type=pcaard-2027', icon: 'folder-open', color: 'bg-yellow-200' },
        { name: 'PCHRD-2027', link: '/admin/proposals/view?type=pchrd-2027', icon: 'folder-open', color: 'bg-yellow-200' },
        { name: 'PCIEERD-2027', link: '/admin/proposals/view?type=pcieerd-2027', icon: 'folder-open', color: 'bg-yellow-200' },
        { name: 'New Fullblown Received Proposals', link: '/admin/proposals/view?type=new-fullblown-received', icon: 'folder-open', color: 'bg-green-100' },
        { name: 'New Concept Received Proposals', link: '/admin/proposals/view?type=new-concept-received', icon: 'folder-open', color: 'bg-green-100' },
        { name: "New Received Proposals From Council's CFP", link: '/admin/proposals/view?type=council-cfp', icon: 'folder-open', color: 'bg-green-100' },
        { name: "New Received Technicom Proposals", link: '/admin/proposals/view?type=technicom', icon: 'folder-open', color: 'bg-green-100' },
        { name: "Endorsed FOR DOST-GIA Funding (Council CFP)", link: '/admin/proposals/view?type=endorsed', icon: 'folder-open', color: 'bg-green-100' },
        { name: "Forwarded Proposals", link: '/admin/proposals/view?type=forwarded', icon: 'folder-open', color: 'bg-green-100' },
        { name: "All Submissions", link: '/admin/proposals/view?type=all', icon: 'folder-open', color: 'bg-green-100' }
        ]
    },
    {
        classification: 'Accounts',
        icon: 'book-open',
        menus: [
            { name: 'Proponent Account For Activation', link: '/admin/proponent-activation-accounts', icon: 'folder-open', color: 'bg-yellow-200' }
        ]
    },
    {
        classification: 'Actions',
        icon: 'pencil-square',
        menus: [
            { name: 'Call for Proposal', link: '/admin/update-call-for-proposal', icon: 'folder-open', color: 'bg-green-200' },
            { name: 'Agencies', link: '/admin/update-agencies', icon: 'folder-open', color: 'bg-green-200' },
        ]
    },
]);

const getCountForLink = (link) => {
  if (!counts) return null; // ✅ Check if counts is defined

  const match = link.match(/type=([\w-]+)/)
  if (!match) return null

  const type = match[1].replace(/-/g, '_') // convert to snake_case
  return counts[type] ?? null
}

console.log('✅ counts available:', counts)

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

        <div v-for="menu in menus" :key="menu.classification" class="mb-6">
            <div class="bg-blue-600 text-white p-4 rounded-lg shadow-lg mb-2">
                <h2 class="text-lg font-semibold">
                    <font-awesome-icon :icon="menu.icon" /> {{ menu.classification }}
                </h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <a
                    v-for="submenu in menu.menus"
                    :key="submenu.name"
                    :href="submenu.link"
                    class="relative w-full h-28 p-4 rounded-lg shadow-lg flex flex-col items-center justify-center text-center transition transform hover:scale-105 cursor-pointer"
                    :class="submenu.color"
                    >
                    <font-awesome-icon :icon="submenu.icon" class="text-3xl mb-2 text-gray-700" />
                    <span class="font-semibold text-gray-900 text-md">{{ submenu.name }}</span>

                    <!-- Badge -->
                    <span
                        v-if="getCountForLink(submenu.link) !== null && getCountForLink(submenu.link) > 0"
                        class="absolute top-1 right-2 bg-red-600 text-white text-xs px-2 py-0.5 rounded-full"
                        >
                        {{ getCountForLink(submenu.link) }}
                    </span>

                </a>

            </div>
        </div>





    </div>
    <!-- </AuthenticatedLayout> -->
</template>
