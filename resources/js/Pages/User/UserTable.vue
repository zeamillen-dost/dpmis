<script setup>

import { ref, onMounted } from 'vue'
import axios from 'axios'
import { router } from '@inertiajs/vue3';
import { EyeIcon, ArrowRightStartOnRectangleIcon , UserMinusIcon, EnvelopeIcon } from '@heroicons/vue/24/outline';

const users = ref({})
const search = ref('')
const statusFilter = ref('')
const sortBy = ref('')
const sortDesc = ref(false)
const currentPage = ref(1)
const authUser = ref({})
const roleFilter = ref('')
const roles = ref([]) 

const viewProfile = (id) => {
  router.visit(`/admin/users/${id}`)
}

const loginAs = (id) => {
  if (confirm('Are you sure you want to login as this user?')) {
    router.post(`/admin/users/${id}/login-as`)
  }
}

defineProps({
  authUser: Object
})



const fetchUsers = async () => {
  const { data } = await axios.get('/admin/users', {
    params: {
      search: search.value,
      status: statusFilter.value,
      sortBy: sortBy.value,
      sortDesc: sortDesc.value,
      page: currentPage.value,
      perPage: perPage.value,
      role: roleFilter.value, 
    },
  })
  users.value = data.users
  authUser.value = data.auth_user
}

const perPage = ref(50)
const perPageOptions = [5, 10, 15, 20, 25, 30, 50, 100, 200, 500, 100000] // 100000 = "All"

const changePage = (page) => {
  currentPage.value = page
  fetchUsers()
}

const sort = (column) => {
  if (sortBy.value === column) {
    sortDesc.value = !sortDesc.value
  } else {
    sortBy.value = column
    sortDesc.value = false
  }
  fetchUsers()
}

const exportUsers = async () => {
  try {
    const response = await axios.get('/admin/users/export', {
      responseType: 'blob'
    });

    const blob = new Blob([response.data], {
      type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', 'users.xlsx');
    document.body.appendChild(link);
    link.click();
  } catch (error) {
    console.error('Export failed:', error);
  }
}


const formatDate = (dateString) => {
  if (!dateString) return ''
  return dateString.split(' ')[0] // keeps only 'YYYY-MM-DD'
}

const fetchRoles = async () => {
  const { data } = await axios.get('/admin/roles')
  roles.value = data
}

onMounted(() => {
  fetchRoles()
  fetchUsers()
})

const toggleBlockUser = async (user) => {
  const action = user.block ? 'enable' : 'block';
  if (!confirm(`Are you sure you want to ${action} this user?`)) return;

  try {
    const response = await axios.post(`/admin/users/${user.id}/toggle-block`);
    user.block = response.data.block; // update local state
  } catch (error) {
    console.error(`${action} failed:`, error);
  }
}

</script>
<template>
  <div class="flex flex-wrap justify-between items-center mb-4">
    
    <!-- Left: Filters & Controls -->
    <div class="flex flex-wrap gap-2 items-center">
      <input v-model="search" @input="fetchUsers" placeholder="Search users..."
        class="border border-gray-300 rounded text-sm shadow-sm px-3 py-2 focus:ring-blue-500 focus:border-blue-500" />

      <select v-model="sortBy" @change="fetchUsers"
        class="border border-gray-300 rounded text-sm shadow-sm px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
        <option disabled value="">- Sort By -</option>
        <option value="id">ID</option>
        <option value="name">Name</option>
        <option value="username">Username</option>
        <option value="email">Email</option>
        <!-- <option value="role">Role</option> -->
      </select>

      <select v-model="roleFilter" @change="fetchUsers"
        class="border border-gray-300 rounded text-sm shadow-sm px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
        <option value="">All Roles</option>
        <option v-for="role in roles" :key="role.role_id" :value="role.title">{{ role.title }}</option>
      </select>


      <select v-model="sortDesc" @change="fetchUsers"
        class="border border-gray-300 rounded text-sm shadow-sm px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
        <option :value="false">Ascending</option>
        <option :value="true">Descending</option>
      </select>

      <select v-model="perPage" @change="fetchUsers"
        class="border border-gray-300 rounded text-sm shadow-sm px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
        <option disabled value="">Rows</option>
        <option v-for="size in perPageOptions" :key="size" :value="size">
          {{ size === 100000 ? 'All' : size }}
        </option>
      </select>

      <select v-model="statusFilter" @change="fetchUsers" class="border border-gray-300 rounded text-sm shadow-sm px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
        <option value="">All Status</option>
        <option value="for activation">For Activation</option>
        <option value="verified">Verified</option>
        <option value="blocked">Blocked</option>
      </select>
    </div>

    <!-- Right: Export Button -->
    <div class="mt-2">
      <button @click="exportUsers" class="bg-indigo-400 text-white font-semibold px-6 py-2 rounded shadow hover:bg-blue-700 transition">
        Export
      </button>
    </div>

  </div>

    <div>
        <table class="min-w-full border border-gray-300 text-sm text-left">
          <thead class="bg-blue-100">
              <tr>
              <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900" @click="sort('id')">ID</th>
              <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900" @click="sort('name')">Name</th>
              <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900" @click="sort('username')">Username</th>
              <th class = "border-b border-gray-300 cursor-pointer text-blue-900" @click="sort('email')">Email</th>
              <th class = "border-b border-gray-300 cursor-pointer text-blue-900">Email Verified</th>
              <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900" @click="sort('role')">Role</th>
              <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900">Date Registered</th>
              <th class="px-4 py-2 border-b border-gray-300 text-blue-900">Actions</th>
              </tr>
          </thead>
          <tbody>
              <tr 
              v-for="user in users.data" 
              :key="user.id" 
              class="border-b border-gray-200 hover:bg-gray-50"
              >
                <td class="px-4 py-2">{{ user.id }}</td>
                <td class="px-4 py-2">{{ user.name }}</td>
                <td class="px-4 py-2">{{ user.username }}</td>
                <td>{{ user.email }}</td>
                <td>
                  <span v-if="user.email_verified_at">Yes</span>
                  <span v-else>No</span>
                </td>                
                <td class="px-4 py-2">{{ user.roles.map(role => role.title).join(', ') }}</td>
                <td class="px-4 py-2">{{ formatDate(user.registerDate) }}</td>
                <td class="px-4 py-2">
                  <button @click="viewProfile(user.id)" class="bg-green-600 text-white p-2 rounded hover:bg-green-700 transition" title="View Profile">
                    <EyeIcon class="h-5 w-5" />
                  </button>
                  <button v-if="authUser.roles.some(role => role.role_id === 1)" @click="loginAs(user.id)" class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700 transition" title="Login As">
                    <ArrowRightStartOnRectangleIcon class="h-5 w-5" />
                  </button>
                  <button v-if="authUser.roles.some(role => role.role_id === 1)" @click="toggleBlockUser(user)" :class="[ user.block ? 'bg-yellow-600 hover:bg-yellow-700' : 'bg-red-600 hover:bg-red-700','text-white p-2 rounded transition']" :title="user.block ? 'Enable User' : 'Block User'">
                    <UserMinusIcon class="h-5 w-5" />
                  </button>
                  <button v-if="authUser.roles.some(role => role.role_id === 1)" @click="sendEmail(user)" class="bg-purple-600 text-white p-2 rounded hover:bg-purple-700 transition" title="Send Email">
                    <EnvelopeIcon class="h-5 w-5" />
                  </button>
                </td>
              </tr>
          </tbody>
        </table>
        <div class="mt-4 flex items-center justify-center space-x-4 text-sm">
            <button v-if="users.prev_page_url" @click="changePage(users.current_page - 1)" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded shadow">
                Prev
            </button>

            <span class="text-gray-700 font-medium">
                Page <span class="text-blue-600">{{ users.current_page }}</span> of <span class="text-blue-600">{{ users.last_page }}</span>
            </span>

            <button v-if="users.next_page_url" @click="changePage(users.current_page + 1)" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded shadow">
                Next
            </button>
        </div>
    </div>
</template>


