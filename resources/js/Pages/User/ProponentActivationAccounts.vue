<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'


const users = ref({ data: [] })
const perPage = 20
const currentPage = ref(1)

const total = ref(0)

const fetchUsers = async () => {
  const { data } = await axios.get('/admin/proponent-activation-data', {
    params: {
      status: 'blocked',
      perPage,
      page: currentPage.value,
    },
  })

  users.value = data.users
  total.value = data.users.total 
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


</script>

<template>
  <div class="p-6">
    <h3 class="text-3xl font-bold mb-4 text-blue-600">Proponent Accounts for Activation</h3>
    <p class="text-gray-600 mb-4">Total blocked users: {{ total }}</p>

    <table class="min-w-full bg-white border border-gray-200 text-sm">
      <thead class="bg-blue-100">
        <tr>
          <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900">Name</th>
          <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900">Email</th>
          <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900">Email Verified</th>
          <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900">Username</th>
          <th class="px-4 py-2 border-b border-gray-300 cursor-pointer text-blue-900">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="user in users.data" :key="user.id" class="border-t">
          <td class="px-4 py-2 text-center">{{ user.name }}</td>
          <td class="px-4 py-2 text-center">{{ user.email }}</td>
          <td class="px-4 py-2 text-center">
            <span v-if="user.email_verified_at">Yes</span>
            <span v-else>No</span>
          </td>     
          <td class="px-4 py-2 text-center">{{ user.username }}</td>
          <td class="px-4 py-2 text-center">
            <button  @click="activateUser(user.id)" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 text-sm">
              Activate
            </button>
          </td>
        </tr>
        <tr v-if="users.data.length === 0">
          <td colspan="4" class="px-4 py-4 text-center text-gray-500">No blocked users found.</td>
        </tr>
      </tbody>
    </table>
      <div class="mt-4 flex items-center justify-center space-x-4 text-sm">
          <button v-if="users.prev_page_url" @click="goToPage(users.current_page - 1)" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded shadow">
              Prev
          </button>

          <span class="text-gray-700 font-medium">
              Page <span class="text-blue-600">{{ users.current_page }}</span> of <span class="text-blue-600">{{ users.last_page }}</span>
          </span>

          <button v-if="users.next_page_url" @click="goToPage(users.current_page + 1)" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded shadow">
              Next
          </button>
      </div>
  </div>
</template>
