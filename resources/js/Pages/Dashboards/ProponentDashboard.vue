<script setup>
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, computed } from 'vue'

const page = usePage();
const isImpersonating = computed(() => !!page.props.impersonator_id);

const logoutAs = () => {
  router.post('/admin/logout-as')
}

const menus = ref([
    {
        classification: 'Concept Proposals',
        icon: 'lightbulb',
        menus: [
            { name: 'ADD NEW', link: '/concept/add', icon: 'plus-circle', color: 'bg-red-200' },
            { name: 'Drafts', link: '/concept/drafts', icon: 'file-pen', color: 'bg-red-200'  },
            { name: 'Endorsed', link: '/concept/endorsed', icon: 'thumbs-up', color: 'bg-red-200'  },
            { name: 'All Submissions', link: '/concept/all', icon: 'folder-open', color: 'bg-red-200'  }
        ]
    },
    {
        classification: 'Full Blown Proposals',
        icon: 'file-signature',
        menus: [
            { name: 'ADD NEW', link: '/fullblown/add', icon: 'plus-circle', color: 'bg-blue-200' },
            { name: 'Drafts', link: '/fullblown/drafts', icon: 'file-pen', color: 'bg-blue-200' },
            { name: 'Under Evaluation', link: '/fullblown/under-evaluations', icon: 'hourglass-half', color: 'bg-blue-200' },
            { name: 'For Revisions', link: '/fullblown/for-revisions', icon: 'file-edit', color: 'bg-blue-200' },
            { name: 'Approved', link: '/fullblown/approved', icon: 'check-double', color: 'bg-blue-200' },
            { name: 'Deferred', link: '/fullblown/deferred', icon: 'pause-circle', color: 'bg-blue-200' },
            { name: 'Disapproved', link: '/fullblown/disapproved', icon: 'circle-xmark', color: 'bg-blue-200' },
            { name: 'All Submissions', link: '/fullblown/all', icon: 'folder-open', color: 'bg-blue-200'  }
        ]
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="container mx-auto p-2">
        <div class="mt-2 flex justify-center"   >
            <button v-if="isImpersonating" @click="logoutAs" class="bg-red-600 text-white px-4 py-1 rounded hover:bg-red-700 transition">
                Back as ADMIN 
            </button>
        </div>

        <div>
            <h3 class="text-2xl font-bold text-gray-700">Dashboard</h3>
            <hr class="border-t border-gray-300 my-4" />
        </div>

        <div v-for="menu in menus" :key="menu.classification" class="mb-6">
            <div class="bg-blue-600 text-white p-4 rounded-lg shadow-lg mb-2">
                <h2 class="text-lg font-semibold">
                    <font-awesome-icon :icon="menu.icon" /> {{ menu.classification }}
                </h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <a v-for="menu in menu.menus" :key="menu.name" :href="menu.link" 
                    class="w-full h-28 p-4 rounded-lg shadow-lg flex flex-col items-center justify-center text-center transition transform hover:scale-105 cursor-pointer"
                    :class="menu.color">
                    <font-awesome-icon :icon="menu.icon" class="text-3xl mb-2 text-gray-700" />
                    <span class="font-semibold text-gray-900 text-xl">{{ menu.name }}</span>
                </a>
            </div>
        </div>
    </div>
</template>
