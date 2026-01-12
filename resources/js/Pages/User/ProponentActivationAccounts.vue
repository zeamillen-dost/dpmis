<script setup>
import { ref, onMounted, computed } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import { router } from '@inertiajs/vue3'
import { useAttrs } from 'vue'

const users = ref({ data: [] })
const perPage = 20
const currentPage = ref(1)
const total = ref(0)

const recentUsers = ref([])
const oldUsers = ref({ data: [] })

const fetchUsers = async () => {
  const { data } = await axios.get('/admin/proponent-activation-data', {
    params: { perPage: 20, page: currentPage.value, mode: 'split' }
  })

  recentUsers.value = data.recent_users   //  always full list
  oldUsers.value = data.old_users         //  paginated
  total.value = recentUsers.value.length + data.old_users.total
}

const goToPage = (page) => {
  currentPage.value = page
  fetchUsers()
}

onMounted(fetchUsers)

const activateUser = async (id) => {
  const result = await Swal.fire({
    title: 'Activate this user?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, activate',
    cancelButtonText: 'Cancel',
  })

  if (!result.isConfirmed) return

  try {
    await axios.post(`/admin/activate-user/${id}`)
    await fetchUsers()
    Swal.fire({
      icon: 'success',
      title: 'Successfully activated',
      timer: 1500,
      showConfirmButton: false,
    })
  } catch (error) {
    console.error(error)
    Swal.fire({
      icon: 'error',
      title: 'Activation failed',
      text: 'Something went wrong. Contact Administrator',
    })
  }
}

const isRecent = (dateString) => {
  if (!dateString) return false
  const createdAt = new Date(dateString)
  if (isNaN(createdAt)) return false
  const today = new Date()
  const diff = today - createdAt
  return diff < 30 * 24 * 60 * 60 * 1000
}


const viewProfile = (id) => {
  router.visit(`/admin/users/${id}`, {
    data: { back: '/admin/proponent-activation-accounts' },
    preserveState: true,
  })
}


</script>

<template>
  <div class="p-6">
    <h3 class="text-3xl font-bold mb-4 text-blue-600">Proponent Accounts for Activation</h3>
    <p class="text-gray-600 mb-6">Total blocked users: {{ total }}</p>

    <!--  Recent Users Table -->
    <h4 class="text-xl font-semibold mb-2 text-green-600">Recently Blocked (within 30 days)</h4>
    <table class="min-w-full bg-white border border-gray-200 text-sm mb-8">
      <thead class="bg-blue-100">
        <tr>
          <th class="px-4 py-2 border-b">Name</th>
          <th class="px-4 py-2 border-b">Email</th>
          <th class="px-4 py-2 border-b">Email Verified</th>
          <th class="px-4 py-2 border-b">Username</th>
          <th class="px-4 py-2 border-b">Action</th>
        </tr>
      </thead>
      <tbody>
        <!-- Recent Users -->
        <tr v-for="user in recentUsers" :key="user.id" class="border-t">
          <td class="px-4 py-2 text-center">{{ user.name }}</td>
          <td class="px-4 py-2 text-center">{{ user.email }}</td>
          <td class="px-4 py-2 text-center">{{ user.email_verified_at ? 'Yes' : 'No' }}</td>
          <td class="px-4 py-2 text-center">{{ user.username }}</td>
          <td class="px-4 py-2 text-center">
            <div class="flex items-center justify-center gap-2">
              <!-- View profile (icon-only, neutral) -->
              <button
                @click="viewProfile(user.id)"
                class="inline-flex items-center justify-center w-9 h-9 rounded-md
                      bg-blue-100 text-blue-700 hover:bg-blue-200 transition"
                title="View Profile"
              >
                <font-awesome-icon icon="eye" />
              </button>

              <!-- Activate (primary action) -->
              <button
                @click="activateUser(user.id)"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md
                      bg-green-600 text-white text-sm font-medium
                      hover:bg-green-700 transition shadow-sm"
              >
                <font-awesome-icon icon="check" />
                Activate
              </button>
            </div>
          </td>
        </tr>
        <tr v-if="recentUsers.length === 0">
          <td colspan="5" class="px-4 py-4 text-center text-gray-500">
            No recent blocked users.
          </td>
        </tr>
      </tbody>

    </table>

    <!--  Old Users Table -->
    <h4 class="text-xl font-semibold mb-2 text-red-600">Older Blocked Accounts (over 30 days)</h4>
    <table class="min-w-full bg-white border border-gray-200 text-sm">
      <thead class="bg-blue-100">
        <tr>
          <th class="px-4 py-2 border-b">Name</th>
          <th class="px-4 py-2 border-b">Email</th>
          <th class="px-4 py-2 border-b">Email Verified</th>
          <th class="px-4 py-2 border-b">Username</th>
          <th class="px-4 py-2 border-b">Action</th>
        </tr>
      </thead>
      <tbody>
        <!-- Old Users -->
        <tr v-for="user in oldUsers.data" :key="user.id" class="border-t">
          <td class="px-4 py-2 text-center">{{ user.name }}</td>
          <td class="px-4 py-2 text-center">{{ user.email }}</td>
          <td class="px-4 py-2 text-center">{{ user.email_verified_at ? 'Yes' : 'No' }}</td>
          <td class="px-4 py-2 text-center">{{ user.username }}</td>
          <td class="px-4 py-2 text-center">
            <div class="flex items-center justify-center gap-2">

              <!-- View profile (icon-only, neutral) -->
              <button
                @click="viewProfile(user.id)"
                class="inline-flex items-center justify-center w-9 h-9 rounded-md
                      bg-blue-100 text-blue-700 hover:bg-blue-200 transition"
                title="View Profile"
              >
                <font-awesome-icon icon="eye" />
              </button>

              <!-- Activate (primary action) -->
              <button
                @click="activateUser(user.id)"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md
                      bg-green-600 text-white text-sm font-medium
                      hover:bg-green-700 transition shadow-sm"
              >
                <font-awesome-icon icon="check" />
                Activate
              </button>

            </div>
          </td>

        </tr>
        <tr v-if="oldUsers.data.length === 0">
          <td colspan="5" class="px-4 py-4 text-center text-gray-500">
            No old blocked users.
          </td>
        </tr>
      </tbody>

    </table>

    <!-- Pagination -->
    <div class="mt-6 flex items-center justify-center space-x-4 text-sm">
      <button
        v-if="oldUsers.prev_page_url"
        @click="goToPage(oldUsers.current_page - 1)"
        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded shadow"
      >
        Prev
      </button>

      <span class="text-gray-700 font-medium">
        Page <span class="text-blue-600">{{ oldUsers.current_page }}</span> of
        <span class="text-blue-600">{{ oldUsers.last_page }}</span>
      </span>

      <button
        v-if="oldUsers.next_page_url"
        @click="goToPage(oldUsers.current_page + 1)"
        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded shadow"
      >
        Next
      </button>
    </div>

  </div>
</template>
