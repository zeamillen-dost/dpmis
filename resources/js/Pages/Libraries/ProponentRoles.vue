<script setup>
import { onMounted, ref } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import AddnewButton from '@/Components/AddnewButton.vue';

const roles = ref([])
const editingId = ref(null)
const editedTitle = ref('')

onMounted(fetchRoles)

async function fetchRoles() {
  try {
const response = await axios.get('/api/proponent_roles_with_count')
    roles.value = response.data
  } catch (err) {
    console.error('Error fetching roles:', err)
  }
}

function startEditing(role) {
  editingId.value = role.role_id
  editedTitle.value = role.title
}

function cancelEditing() {
  editingId.value = null
  editedTitle.value = ''
}

async function saveEdit(role_id) {
  try {
    await axios.put(`/api/proponent_roles/${role_id}`, {
      title: editedTitle.value
    })
    await fetchRoles()
    cancelEditing()
    Swal.fire('Updated!', 'Role updated successfully.', 'success')
  } catch (err) {
    console.error(err)
    Swal.fire('Error', 'Failed to update role.', 'error')
  }
}

function createNewRole() {
  Swal.fire({
    title: 'Enter new role title',
    input: 'text',
    showCancelButton: true,
    confirmButtonText: 'Create',
    preConfirm: async (title) => {
      try {
        await axios.post('/api/proponent_roles', { title })
        await fetchRoles()
        Swal.fire('Created!', 'New role added.', 'success')
      } catch (err) {
        console.error(err)
        Swal.showValidationMessage('Failed to create role')
      }
    }
  })
}


</script>

<template>
  <div class="p-6">
    <h3 class="text-3xl font-bold mb-4 text-blue-600">Proponent Roles</h3>
    <AddnewButton @click="createNewRole" class=" mb-4">
     New Role
    </AddnewButton>
    <div v-if="roles.length">
      <table class="min-w-full text-sm bg-white border border-gray-300">
        <thead class="bg-blue-100 text-left">
          <tr>
            <th class="px-4 py-2 border-b">ID</th>
            <th class="px-4 py-2 border-b">Role</th>
             <th class="px-4 py-2 border-b">Number of Users</th>
            <th class="px-4 py-2 border-b">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="role in roles" :key="role.role_id" class="border-t">
            <td class="px-4 py-2">{{ role.role_id }}</td>
            <td class="px-4 py-2">
              <template v-if="editingId === role.role_id">
                <input v-model="editedTitle" class="border px-2 py-1 w-full rounded" />
              </template>
              <template v-else>
                {{ role.title }}
              </template>
            </td>
            <td class="px-4 py-2">{{ role.users_count }}</td>
            <td class="px-4 py-2">
              <template v-if="editingId === role.role_id">
                <button @click="saveEdit(role.role_id)" class="bg-blue-600 text-white px-2 py-1 rounded mr-2 hover:bg-blue-700">
                  Save
                </button>
                <button @click="cancelEditing" class="bg-gray-400 text-white px-2 py-1 rounded hover:bg-gray-500">
                  Cancel
                </button>
              </template>
              <template v-else>
                <button @click="startEditing(role)" class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600">
                  Edit
                </button>
              </template>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else>Loading...</div>
  </div>
</template>
