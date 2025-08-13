<script setup>
    import { ref } from 'vue'
    import { router } from '@inertiajs/vue3'
    import axios from 'axios'
    import Editor from '@tinymce/tinymce-vue'

    const props = defineProps({ mode: { type: String, required: true }, execomAgenda: Object })
    const form = ref({
        title: props.execomAgenda?.title || '',
        content: props.execomAgenda?.content || '',
        enabled: props.execomAgenda?.enabled ?? true
    })

    const errors = ref({})
    const loading = ref(false)

    async function submit(action) {
        errors.value = {}
        loading.value = true

        try {
            if (props.mode === 'edit' && props.execomAgenda) {
                await axios.put(`/admin/execom-gendas/${props.execomAgenda.id}`, form.value)
            } else {
                await axios.post('/admin/execom-gendas', form.value)
            }

            if (action === 'close') {
                router.visit('/admin/execom-gendas') // back to index
            }
            // if action === 'stay', just remain here
        } catch (error) {
            if (error.response?.status === 422) {
                errors.value = error.response.data.errors
            }
        } finally {
            loading.value = false
        }
    }

    function cancel() {
        router.visit('/admin/execom-gendas')
    }
</script>

<template>
    <Head title="EXECOM" />
    <div class="mt-4">
        <h2 class="text-2xl font-bold text-blue-800">
             {{ mode === 'edit' ? 'Edit Execom Agenda' : 'Create Execom Agenda' }}
        </h2>
        <hr/>
    </div>
    <div class="p-6">
        <form @submit.prevent="submit" class="space-y-4">
            <!-- Title -->
            <div>
                <label class="block">Title</label>
                <input v-model="form.title" class="border p-2 w-full" />
                <div v-if="errors.title" class="text-red-500 text-sm">{{ errors.title[0] }}</div>
            </div>

            <!-- Content -->
            <div>
                <label class="block">Content</label>
                <Editor
                :tinymce-script-src="'/tinymce/tinymce.min.js'"
                v-model="form.content"
                :init="{
                    license_key: 'gpl',
                    height: 800,
                    branding: false,
                    image_title: true,
                    automatic_uploads: true,
                    file_picker_types: 'image',
                    image_class_list: [],
                    image_dimensions: false,
                    image_caption: false,
                    image_description: false,
                    image_advtab: false,
                    skin: 'oxide',
                    content_css: 'default',
                    entity_encoding: 'raw',
                    directionality: 'ltr',
                    relative_urls: true,
                    convert_urls: false,
                    remove_script_host: false,
                    resize: true,
                    elementpath: true,
                    menubar: 'edit insert view format table tools',
                    plugins: [
                        'advlist', 'anchor', 'autolink', 'charmap', 'code', 'codesample', 'fullscreen',
                        'image', 'insertdatetime', 'link', 'lists', 'media', 'nonbreaking',
                        'preview', 'searchreplace', 'table', 'visualblocks',
                        'visualchars', 'wordcount', 'emoticons', 'directionality'
                    ].join(' '),
                    toolbar: [
                        'bold italic underline strikethrough | alignleft aligncenter alignright alignjustify |',
                        'styleselect | formatselect fontselect fontsizeselect | searchreplace |',
                        'bullist numlist | outdent indent | undo redo |',
                        'link unlink anchor image | code | forecolor backcolor | fullscreen | table |',
                        'subscript superscript | charmap emoticons media hr ltr rtl |',
                        'cut copy paste pastetext | visualchars visualblocks nonbreaking blockquote template |',
                        'print preview codesample insertdatetime removeformat'
                    ].join(' '),
                }"
                />
                <div v-if="errors.content" class="text-red-500 text-sm">{{ errors.content[0] }}</div>
            </div>

            <div>
                <label>
                    <input type="checkbox" v-model="form.enabled" /> Enabled
                </label>
            </div>

            <!-- Buttons -->
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" @click="submit('close')" :disabled="loading" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                    Save and Close
                </button>

                <button type="button" @click="submit('stay')" :disabled="loading" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    Save Only
                </button>

                <button type="button" @click="cancel" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</template>
