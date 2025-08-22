<script setup>
import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';

const page = usePage();

const roleIds = page.props.roleIds || [];
const isAdmin = ref(page.props.isAdmin === true);

const statusCounts = ref(page.props.statusCounts);
const activeStatus = ref(page.props.activeStatus || null);


const statusColors = {
  'Approved for COUNCIL-GIA Funding': 'bg-emerald-600',
  'Approved for DOST-GIA Funding': 'bg-teal-600',
  'Approved': 'bg-green-500',
  'Deferred': 'bg-red-500',
  'Disapproved (review stage)': 'bg-rose-600',
  'Disapproved': 'bg-red-600',
  'Endorsed for DOST-GIA funding': 'bg-green-600',
  'Forwarded to council': 'bg-indigo-500',
  'In-progress evaluation': 'bg-indigo-600',
  'New proposal': 'bg-fuchsia-700',
  'Passed for initial review': 'bg-green-400',
  'Received': 'bg-blue-600',
  'Referred to council for review': 'bg-sky-500',
  'Referred to other council': 'bg-orange-400',
  'Returned for revision': 'bg-yellow-500',
  'Endorsed': 'bg-green-700',        
  'Not Endorsed': 'bg-red-700',      
};

function getStatusColor(title) {
  return statusColors[title] || 'bg-gray-400'; // fallback
}


const allowedStatuses = [1, 2, 3, 11, 19, 16, 15, 53, 54 -1]; // for non-admin users only

const visibleStatuses = ref(
  statusCounts.value.filter((s) =>
    isAdmin.value ? true : allowedStatuses.includes(s.id)
  )
);

function slugify(str) {
  return str.toLowerCase().replace(/\s+/g, '-').replace(/[^\w-]+/g, '');
}

</script>


<template>
  <div class="container mx-auto p-6">
    <div>
      <h3 class="text-2xl font-bold text-gray-700">List of Concept Proposals</h3>
      <hr class="border-t border-gray-300 my-4" />
      </div>
      <div class="p-2">
        <h4 class="text-blue-600 text-sm font-semibold uppercase">Status of Concept Proposals</h4>
      </div>


    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
      <Link
        v-for="status in visibleStatuses"
        :key="status.id"
       :href="route('concept.status', slugify(status.title))"
        :class="[
          'rounded shadow-lg text-white p-4 text-center hover:shadow-xl cursor-pointer',
          getStatusColor(status.title),
          activeStatus == status.id ? 'ring-4 ring-white' : ''
        ]"
      >
        <div class="text-2xl font-bold">{{ status.count }}</div>
        <div class="text-sm font-semibold mt-2">
          {{status.title?.toUpperCase() }}
        </div>
      </Link>
    </div>
  </div>
</template>

