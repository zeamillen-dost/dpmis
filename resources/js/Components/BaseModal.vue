<template>
  <transition name="modal-fade">
    <div
      v-if="show"
      class="fixed inset-0 z-50 flex items-center justify-center backdrop-blur-sm bg-black/40"
    >
      <div
        class="bg-white w-full max-w-3xl rounded-xl shadow-2xl overflow-hidden transform transition-all scale-100 flex flex-col max-h-[90vh]"
      >
        <!-- Header -->
        <div
          class="px-6 py-4 bg-blue-700 text-white font-semibold text-xl flex items-center justify-between sticky top-0 z-20"
        >
          <slot name="header">Modal Title</slot>
          <button
            @click="$emit('close')"
            class="text-white text-3xl hover:text-red-300 transition"
            aria-label="Close"
          >
            &times;
          </button>
        </div>

        <!-- Body -->
        <div class="overflow-y-auto px-6 py-4 flex-1 bg-white">
          <slot>Default content</slot>
        </div>

        <!-- Footer -->
        <div
          class="px-6 py-3 bg-gray-100 border-t flex justify-end gap-2 sticky bottom-0 z-10"
        >
          <slot name="footer">
            <button
              @click="$emit('close')"
              class="px-4 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400 transition"
            >
              Close
            </button>
          </slot>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
defineProps({
  show: Boolean
})
defineEmits(['close'])
</script>

<style scoped>
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: all 0.25s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
  transform: scale(0.95);
}
</style>
