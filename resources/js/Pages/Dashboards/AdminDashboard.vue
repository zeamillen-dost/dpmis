<script setup>
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref } from 'vue';
// import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const page = usePage();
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
        { name: "All Submissions", link: '/admin/proposals/view?type=all', icon: 'folder-open', color: 'bg-green-100' },
        { name: "Endorsed by the Councils", link: '/admin/proposals/view?type=endorsed-by-the-council', icon: 'folder-open', color: 'bg-green-200' },
        { name: "Not Endorsed by the Councils", link: '/admin/proposals/view?type=not-endorsed-by-the-council', icon: 'folder-open', color: 'bg-red-100' },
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
    {
    classification: 'Proponent',
        icon: 'user',
        menus: [
            {
            classification: 'Concept Proposals',
            icon: 'lightbulb',
            menus: [
                { name: 'ADD NEW', link: '/concept/add', icon: 'plus-circle', color: 'bg-red-200' },
                { name: 'Drafts', link: '/concept/draft', icon: 'file-pen', color: 'bg-red-200', key: 'drafts', section: 'concept' },
                { name: 'Received', link: '/concept/received', icon: 'check-circle', color: 'bg-red-200', key: 'received', section: 'concept' },
                { name: 'Under Evaluation', link: '/concept/under-evaluation', icon: 'hourglass-half', color: 'bg-red-200', key: 'under_evaluation', section: 'concept' },
                { name: 'Endorsed', link: '/concept/endorsed', icon: 'thumbs-up', color: 'bg-red-200', key: 'endorsed', section: 'concept' },
                { name: 'Not Endorsed', link: '/concept/not-endorsed', icon: 'thumbs-down', color: 'bg-red-200', key: 'not_endorsed', section: 'concept' }, // fixed!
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
        ]
    }
]);

const getCountForLink = (link) => {
  if (!link) return null; // prevent errors if no link
  const match = link.match(/type=([\w-]+)/);
  if (!match) return null;
  const type = match[1].replace(/-/g, '_');
  return counts[type] ?? null;
};

const getCount = (section, key) => {
  if (proponentCounts[section] && proponentCounts[section][key]) {
    return proponentCounts[section][key]
  }
  if (counts[section] && counts[section][key]) {
    return counts[section][key]
  }
  return 0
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

        <div v-for="menu in menus" :key="menu.classification" class="mb-6">
        <div class="bg-blue-600 text-white p-4 rounded-lg shadow-lg mb-2">
            <h2 class="text-lg font-semibold">
            <font-awesome-icon :icon="menu.icon" /> {{ menu.classification }}
            </h2>
        </div>

        <!-- If menu has submenus (like Concept/Fullblown) -->
        <div v-if="menu.menus && menu.menus[0]?.menus">
            <div v-for="sub in menu.menus" :key="sub.classification" class="mb-4">
            <h3 class="text-md font-bold mb-2">
                <font-awesome-icon :icon="sub.icon" /> {{ sub.classification }}
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <a v-for="item in sub.menus" :key="item.name" :href="item.link" :class="item.color"
                class="relative w-full h-28 p-4 rounded-lg shadow-lg flex flex-col items-center justify-center text-center transition transform hover:scale-105 cursor-pointer">
                <font-awesome-icon :icon="item.icon" class="text-3xl mb-2 text-gray-700" />
                <span class="font-semibold text-gray-900 text-md">{{ item.name }}</span>
                <span
                v-if="item.section && item.key && getCount(item.section, item.key) > 0"
                class="absolute top-1 right-2 bg-red-600 text-white text-xs px-2 py-0.5 rounded-full"
                >
                {{ getCount(item.section, item.key) }}
                </span>

                </a>
            </div>
            </div>
        </div>

        <!-- Otherwise render normally -->
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <a v-for="submenu in menu.menus" :key="submenu.name" :href="submenu.link" :class="submenu.color"
            class="relative w-full h-28 p-4 rounded-lg shadow-lg flex flex-col items-center justify-center text-center transition transform hover:scale-105 cursor-pointer">
            <font-awesome-icon :icon="submenu.icon" class="text-3xl mb-2 text-gray-700" />
            <span class="font-semibold text-gray-900 text-md">{{ submenu.name }}</span>
            <span v-if="getCountForLink(submenu.link) !== null && getCountForLink(submenu.link) > 0"
                class="absolute top-1 right-2 bg-red-600 text-white text-xs px-2 py-0.5 rounded-full">
                {{ getCountForLink(submenu.link) }}
            </span>
            </a>
        </div>
        </div>






    </div>
    <!-- </AuthenticatedLayout> -->
</template>
