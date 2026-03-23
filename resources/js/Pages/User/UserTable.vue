<script setup>

  import { ref, onMounted } from 'vue'
  import axios from 'axios'
  import { router } from '@inertiajs/vue3';
  // import '@fortawesome/fontawesome-free/css/all.css';
  import SendEmailModal from './SendEmailModal.vue';
  import EditUserModal from './EditUserModal.vue'
  import ExportButton from '@/Components/ExportButton.vue';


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
  router.visit(`/admin/users/${id}`, {
    data: { back: '/admin/users-management' },
    preserveState: true,
  })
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
  if (!dateString) return '';
  const date = new Date(dateString);
  return date.toLocaleString('en-PH', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
};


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

  const showEmailModal = ref(false)
  const selectedUserEmail = ref('')

  const openEmailModal = (user) => {
    selectedUserEmail.value = user.email
    showEmailModal.value = true
  }

  const closeEmailModal = () => {
    showEmailModal.value = false
  }

  const sendEmail = async (user) => {
    const message = prompt(`Enter your message to ${user.name}:`)
    if (!message) return

    try {
      await axios.post(`/admin/users/${user.id}/send-email`, {
        message: message,
      })
      alert('Email sent successfully!')
    } catch (error) {
      console.error('Failed to send email:', error)
      alert('Failed to send email. Please check the console for more details.')
    }
  }



const showEditModal = ref(false)
const selectedUser = ref(null)

const openEditModal = async (user) => {
  try {
    const { data } = await axios.get(`/admin/users/${user.id}/edit`) 
    selectedUser.value = data.user
    showEditModal.value = true
  } catch (error) {
    console.error('Failed to fetch full user:', error)
    Swal.fire('Error', 'Failed to load full user details.', 'error')
  }
}


const reloadUsers = async () => {
  await fetchUsers(); 
};

const enrollRole = ref('')
const selectedUserIds = ref([])

const enrollSelectedUsers = async () => {
  if (!enrollRole.value || selectedUserIds.value.length === 0) {
    alert('Please select both users and a role to enroll.');
    return;
  }

  try {
    await axios.post('/admin/users/enroll', {
      user_ids: selectedUserIds.value,
      role_id: enrollRole.value,
    });
    alert('Users enrolled successfully!');
    fetchUsers();
    selectedUserIds.value = [];
    enrollRole.value = '';
  } catch (error) {
    console.error('Enrollment failed:', error);
    alert('Failed to enroll users.');
  }
}

const toggleSelectAll = (event) => {
  if (event.target.checked) {
    selectedUserIds.value = users.value.data.map(user => user.id)
  } else {
    selectedUserIds.value = []
  }
}

const showEnrollForm = ref(false)
const deleteSelectedUsers = async () => {
  if (!selectedUserIds.value.length) {
    alert("Please select users to delete.");
    return;
  }

  if (confirm('Are you sure you want to delete the selected user(s)?')) {
    try {
      await axios.post('/admin/users/delete', {
        user_ids: selectedUserIds.value
      });
      alert('Deleted successfully!');
      fetchUsers();
      selectedUserIds.value = [];
    } catch (error) {
      console.error('Delete failed:', error);
    }
  }
}
const resendVerificationEmail = async (user) => {
  if (!confirm(`Resend verification email to ${user.name}?`)) return

  try {
    const { data } = await axios.post(`/admin/users/${user.id}/resend-verification`)
    alert(data.message || 'Verification email resent successfully!')
  } catch (error) {
    console.error('Failed to resend verification email:', error)
    alert(error.response?.data?.message || 'Failed to resend verification email.')
  }
}
</script>
<template>
  <div class="flex flex-wrap justify-between items-center mb-4">
    <!-- Left: Filters & Controls -->
    <div class="flex flex-wrap gap-2 items-center mb-2">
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
      <ExportButton @click="exportUsers">
        Export
      </ExportButton>
    </div>
  </div>
    <!-- Action Buttons Row -->
  <div class="flex gap-2 items-center mb-4">
    <button @click="showEnrollForm = !showEnrollForm"
      class="border border-gray-400 text-sm px-4 py-1 rounded-full hover:bg-blue-100 flex items-center gap-1">
      <font-awesome-icon  icon="search"/>Enroll
    </button>

    <button @click="deleteSelectedUsers"
      class="border border-gray-400 text-sm px-4 py-1 rounded-full hover:bg-red-100 flex items-center gap-1">
      <font-awesome-icon  icon="times"/> Delete
    </button>
  </div>
  <div v-if="showEnrollForm" class="flex gap-2 items-center mb-4">
    <label class="text-sm font-medium text-gray-700">Enroll As</label>
    <select v-model="enrollRole"
      class="border border-gray-300 rounded text-sm shadow-sm px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
      <option disabled value="">Select Role</option>
      <option v-for="role in roles" :key="role.role_id" :value="role.role_id">{{ role.title }}</option>
    </select>
    <button @click="enrollSelectedUsers"
      class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">Enroll</button>
  </div>

    <div>
        <table class="min-w-full border border-gray-300 text-sm text-left">
          <thead class="bg-blue-100">
              <tr>
              <th class="px-4 py-2 border-b border-gray-300">
                <input type="checkbox" @change="toggleSelectAll($event)" />
              </th>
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
              <tr v-for="user in users.data" :key="user.id" class="border-b border-gray-200 hover:bg-gray-50">
                <td class="px-4 py-2">
                  <input type="checkbox" v-model="selectedUserIds" :value="user.id" />
                </td>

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
                  <div class="flex items-center gap-1.5">

                    <button @click="viewProfile(user.id)" class="bg-green-600 text-white p-2 rounded hover:bg-green-700 transition" title="View Profile">
                      <!-- <i class="fas fa-eye h-5 w-5"></i> -->
                      <font-awesome-icon  icon="eye"/> 
                    </button>
                    <button v-if="authUser.roles.some(role => role.role_id === 1 )" @click="loginAs(user.id)" class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700 transition" title="Login As">
                      <font-awesome-icon  icon="sign-in-alt"/> 
                    </button>
                    <button
                      v-if="authUser.roles.some(role => role.role_id === 1 || role.role_id === 3)"
                      @click="toggleBlockUser(user)"
                      :class="[
                        user.block
                          ? 'bg-green-600 hover:bg-green-700'   // blocked -> enable
                          : 'bg-red-600 hover:bg-red-700',      // active -> block
                        'text-white p-2 rounded transition'
                      ]"
                      :title="user.block ? 'Unblock / Enable User' : 'Block User'"
                    >
                      <font-awesome-icon :icon="user.block ? 'fa-user-check' : 'fa-user-slash'" />
                    </button>
                    <button v-if="authUser.roles.some(role => role.role_id === 1 || role.role_id === 3)" @click="openEmailModal(user)" class="bg-purple-600 text-white p-2 rounded hover:bg-purple-700 transition" title="Send Email">
                      <font-awesome-icon  icon="fa-envelope"/> 
                    </button>
                    <button v-if="authUser.roles.some(role => role.role_id === 1 || role.role_id === 3)" @click="openEditModal(user)" class="bg-indigo-600 text-white p-2 rounded hover:bg-indigo-700 transition" title="Edit User">
                      <font-awesome-icon  icon="fa-edit"/> 
                    </button>
                    <button
                      v-if="!user.email_verified_at"
                      @click="resendVerificationEmail(user)"
                      class="bg-amber-500 text-white px-2 py-2 rounded hover:bg-amber-600 transition text-xs"
                      title="Resend Verification Email"
                    >
                      Resend Verification
                    </button>
                  </div>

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
    <SendEmailModal v-if="showEmailModal" :userEmail="selectedUserEmail" @close="closeEmailModal" />
    <EditUserModal v-if="showEditModal" :user="selectedUser" @close="showEditModal = false" @updated="reloadUsers"/>


</template>


