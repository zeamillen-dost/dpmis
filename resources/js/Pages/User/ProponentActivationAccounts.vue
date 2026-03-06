<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import { router } from '@inertiajs/vue3'

const users = ref([]) // single list
const total = ref(0)

const fetchUsers = async () => {
  const { data } = await axios.get('/admin/proponent-activation-data')
  users.value = data.users || []
  total.value = data.total || 0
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
    Swal.fire({ icon: 'success', title: 'Successfully activated', timer: 1500, showConfirmButton: false })
  } catch (error) {
    console.error(error)
    Swal.fire({ icon: 'error', title: 'Activation failed', text: 'Something went wrong. Contact Administrator' })
  }
}

const removeUser = async (id) => {
  const result = await Swal.fire({
    title: 'Remove this blocked account?',
    html: `<p class="text-sm">This will permanently delete the user and related data.</p>`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, remove',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#dc2626',
  })

  if (!result.isConfirmed) return

  try {
    await axios.delete(`/admin/blocked-users/${id}`)

    // ✅ remove instantly in UI (no need to refetch but you can)
    users.value = users.value.filter(u => u.id !== id)
    total.value = users.value.length

    Swal.fire({ icon: 'success', title: 'Removed successfully', timer: 1500, showConfirmButton: false })
  } catch (error) {
    console.error(error)
    Swal.fire({ icon: 'error', title: 'Remove failed', text: 'Something went wrong. Contact Administrator' })
  }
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
        <tr v-for="user in users" :key="user.id" class="border-t">
          <td class="px-4 py-2 text-center">{{ user.name }}</td>
          <td class="px-4 py-2 text-center">{{ user.email }}</td>
          <td class="px-4 py-2 text-center">{{ user.email_verified_at ? 'Yes' : 'No' }}</td>
          <td class="px-4 py-2 text-center">{{ user.username }}</td>

          <td class="px-4 py-2 text-center">
            <div class="flex items-center justify-center gap-2">
              <!-- View -->
              <button
                @click="viewProfile(user.id)"
                class="inline-flex items-center justify-center w-9 h-9 rounded-md
                      bg-blue-100 text-blue-700 hover:bg-blue-200 transition"
                title="View Profile"
              >
                <font-awesome-icon icon="eye" />
              </button>

              <!-- Activate -->
              <!-- <button
                @click="activateUser(user.id)"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md
                      bg-green-600 text-white text-sm font-medium
                      hover:bg-green-700 transition shadow-sm"
              >
                <font-awesome-icon icon="check" />
                Activate
              </button> -->

              <!-- Remove -->
              <button
                @click="removeUser(user.id)"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md
                      bg-red-600 text-white text-sm font-medium
                      hover:bg-red-700 transition shadow-sm"
              >
                <font-awesome-icon icon="trash" />
                Remove
              </button>
            </div>
          </td>
        </tr>

        <tr v-if="users.length === 0">
          <td colspan="5" class="px-4 py-4 text-center text-gray-500">
            No blocked users.
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

