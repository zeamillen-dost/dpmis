<script setup>
// @ts-nocheck
import Editor from '@tinymce/tinymce-vue'
import { defineProps, defineEmits, computed } from 'vue'

const props = defineProps({
  modelValue: String,
  showImage: { type: Boolean, default: false },
  submissionId: [Number, String]
})

const emit = defineEmits(['update:modelValue'])

// --- helper: hide only the “Source” field
function hideSourceField() {
  const interval = setInterval(() => {
    document.querySelectorAll('.tox-label').forEach(label => {
      if (label.textContent.trim() === 'Source') {
        const sourceField = label.closest('.tox-form__group')
        if (sourceField) sourceField.style.display = 'none'
        clearInterval(interval)
      }
    })
  }, 200)
}

// --- upload to Laravel
async function uploadImage(file, submissionId) {
  const formData = new FormData()
  formData.append('image', file)
  if (submissionId) formData.append('submission_id', submissionId)

  const token = document.querySelector('meta[name="csrf-token"]')?.content || ''

  const res = await fetch('/editor-image-upload', {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': token },
    body: formData
  })
  return res.json()
}

// --- handle manual picker
function handleFilePicker(cb, submissionId) {
  const input = document.createElement('input')
  input.type = 'file'
  input.accept = 'image/*'
  input.onchange = async () => {
    const file = input.files[0]
    try {
      const data = await uploadImage(file, submissionId)
      if (data.location) cb(data.location, { title: file.name })
      else alert('Upload failed — no image URL returned.')
    } catch (err) {
      console.error('Image upload failed:', err)
      alert('Image upload failed. Check console.')
    }
  }
  input.click()
}

// --- build TinyMCE config outside template to avoid syntax confusion
const editorConfig = computed(() => {
  const plugins = [
    'advlist',
    'anchor',
    'autolink',
    'charmap',
    'code',
    'codesample',
    'fullscreen',
    'link',
    'lists',
   
    'nonbreaking',
    'preview',
    'searchreplace',
    'table',
    'visualblocks',
    'visualchars',
    'wordcount',
    'emoticons',
    'directionality'
  ]

  const toolbar =
    'bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | ' +
    'styleselect | formatselect fontselect fontsizeselect | searchreplace | ' +
    'bullist numlist | outdent indent | undo redo | link unlink anchor image | ' +
    'code forecolor backcolor fullscreen table subscript superscript charmap emoticons  hr ltr rtl | ' +
    'cut copy paste pastetext visualchars visualblocks nonbreaking blockquote template print preview codesample insertdatetime removeformat'

  const cleanToolbar = toolbar.replace('image |', '')
  const enabledPlugins = props.showImage ? [...plugins, 'image'] : plugins

  return {
    license_key: 'gpl',
    height: 300,
    branding: false,
    automatic_uploads: props.showImage,
    file_picker_types: props.showImage ? 'image' : '',
    skin: 'oxide',
    content_css: 'default',
    entity_encoding: 'raw',
    relative_urls: true,
    convert_urls: false,
    resize: true,
    menubar: 'edit insert view format table tools',
    plugins: enabledPlugins,
    toolbar: props.showImage ? toolbar : cleanToolbar,

// only enable image handlers when allowed
...(props.showImage
  ? {
      file_picker_callback: (cb, value, meta) => {
        if (meta.filetype === 'image') {
          const input = document.createElement('input')
          input.type = 'file'
          input.accept = 'image/*'
          input.onchange = async () => {
            const file = input.files[0]
            try {
              const data = await uploadImage(file, props.submissionId)
              if (data.location) {
                cb(data.location, { alt: file.name })
              } else {
                alert('Upload failed — no image URL returned.')
              }
            } catch (err) {
              console.error('Image upload failed:', err)
              alert('Image upload failed.')
            }
          }
          input.click()
        }
      },

      images_upload_handler: async (blobInfo, success, failure) => {
        try {
          const data = await uploadImage(blobInfo.blob(), props.submissionId)
          if (data.location) success(data.location)
          else failure('Upload failed — no image URL returned.')
        } catch (err) {
          console.error('Image upload failed:', err)
          failure('Image upload failed.')
        }
      },

      setup: (editor) => {
        // overwrite image button
        editor.ui.registry.addButton('image', {
          icon: 'image',
          tooltip: 'Insert image',
          onAction: () => {
            const input = document.createElement('input')
            input.type = 'file'
            input.accept = 'image/*'
            input.onchange = async () => {
              const file = input.files[0]
              try {
                const data = await uploadImage(file, props.submissionId)
                if (data.location) {
                  editor.insertContent(`<img src="${data.location}" alt="${file.name}" />`)
                }
              } catch (err) {
                console.error(err)
              }
            }
            input.click()
          }
        })
      }
    }
  : {
      // 🚫 BLOCK IMAGE PASTE
      setup: (editor) => {
        editor.on('paste', (e) => {
          const clipboard = e.clipboardData || e.originalEvent?.clipboardData
          if (!clipboard) return

          const items = clipboard.items || []

          for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
              e.preventDefault()
              alert('Pasting images is not allowed here.')
              return false
            }
          }
        })
      }
    })
  }
})

</script>

<template>
  <div class="border border-black rounded-md overflow-hidden">
    <Editor
     :key="showImage ? 'editor-with-image' : 'editor-no-image'"
      :model-value="modelValue"
      @update:model-value="emit('update:modelValue', $event)"
      :tinymce-script-src="'/tinymce/tinymce.min.js'"
      :init="editorConfig"
    />
  </div>
</template>

<style>
.tox-promotion {
  display: none !important;
}
</style>
