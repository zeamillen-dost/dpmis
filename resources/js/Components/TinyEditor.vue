<script setup>
import { Editor } from '@tinymce/tinymce-vue';
import { defineProps, defineEmits } from 'vue';

// Required for local TinyMCE
import 'tinymce/tinymce';
import 'tinymce/themes/silver';
import 'tinymce/icons/default';

// Plugins you're using
import 'tinymce/plugins/advlist';
import 'tinymce/plugins/anchor';
import 'tinymce/plugins/autolink';
import 'tinymce/plugins/charmap';
import 'tinymce/plugins/code';
import 'tinymce/plugins/codesample';
import 'tinymce/plugins/fullscreen';
import 'tinymce/plugins/image';
import 'tinymce/plugins/insertdatetime';
import 'tinymce/plugins/link';
import 'tinymce/plugins/lists';
import 'tinymce/plugins/media';
import 'tinymce/plugins/nonbreaking';
import 'tinymce/plugins/preview';
import 'tinymce/plugins/searchreplace';
import 'tinymce/plugins/table';
import 'tinymce/plugins/visualblocks';
import 'tinymce/plugins/visualchars';
import 'tinymce/plugins/wordcount';
import 'tinymce/plugins/emoticons';
import 'tinymce/plugins/directionality';

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  }
})

const emit = defineEmits(['update:modelValue']);
</script>


<template>
    
  <div class="border border-black rounded-md overflow-hidden">
    <Editor
      :model-value="modelValue"
      @update:model-value="emit('update:modelValue', $event)"
      :init="{
        license_key: 'gpl',
        height: 300,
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
        file_picker_callback: (cb, value, meta) => {
            if (meta.filetype === 'image') {
                const input = document.createElement('input')
                input.setAttribute('type', 'file')
                input.setAttribute('accept', 'image/*')
                input.onchange = function () {
                    const file = this.files[0]
                    const reader = new FileReader()
                    reader.onload = function () {
                    const id = 'blobid' + new Date().getTime()
                    const blobCache = tinymce.activeEditor.editorUpload.blobCache
                    const base64 = reader.result.split(',')[1]
                    const blobInfo = blobCache.create(id, file, base64)
                    blobCache.add(blobInfo)
                    cb(blobInfo.blobUri(), { title: file.name })
                    }
                    reader.readAsDataURL(file)
                }
                input.click()
            }
        },
        paste_data_images: false,
        images_upload_handler: (blobInfo, success, failure) => {
            success(blobInfo.blobUri()) // Replace with upload handler if needed
        },
      }"
    />
  </div>
</template>

<style>
.tox-promotion {
  display: none !important;
}
</style>
