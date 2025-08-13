<script setup>
import { Link, Head, useForm } from '@inertiajs/vue3'
defineProps({ execomAgendas: Object })
</script>

<template>
    <Head title="EXECOM" />
    <div class="mt-4">
        <h2 class="text-2xl font-bold text-blue-800">LIST OF EXECOM AGENDAS</h2>
        <hr/>
    </div>
    <div class="p-4">
        <div class="flex justify-between mb-4">
            <div></div>
            <Link href="/admin/execom-gendas/create" class="bg-blue-600 text-white px-4 py-2 rounded">+ New</Link>
        </div>

        <table class="w-full border-collapse border">
            <thead>
                <tr class="bg-blue-600 text-white">
                    <th class="border p-2 cursor-pointer">ID</th>
                    <th class="border p-2 cursor-pointer">Title</th>
                    <th class="border p-2 cursor-pointer">Enabled</th>
                    <th class="border p-2 cursor-pointer">Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr  class="border-t" v-for="agenda in execomAgendas.data" :key="agenda.id">
                    <td class="border p-2">{{ agenda.id }}</td>
                    <td class="border p-2">{{ agenda.title }}</td>
                    <td class="border p-2">{{ agenda.enabled ? 'YES' : 'NO' }}</td>
                    <td class="border p-2">
                        <Link :href="`/admin/execom-gendas/${agenda.id}/edit`" class="text-blue-500"><font-awesome-icon icon="edit" /></Link> |
                        <Link as="button" method="delete" :href="`/admin/execom-gendas/${agenda.id}`" class="text-red-500"><font-awesome-icon icon="trash" /></Link>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
