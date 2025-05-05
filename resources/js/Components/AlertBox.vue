<template>
  <div
    v-if="visible"
    :class="[
      'relative border-l-4 text-center p-2 rounded',
      bgColor,
      borderColor,
      textColor,
      margin,
      padding
    ]"
  >
    <!-- Close button -->
    <button
      @click="visible = false"
      class="absolute top-1 right-2 text-xl font-bold focus:outline-none hover:opacity-70"
      aria-label="Close"
    >
      <font-awesome-icon icon="close" />
    </button>
    <div class="mr-6 text-left">
      <slot />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  type: {
    type: String,
    default: 'info',
  },
  margin: {
    type: String,
    default: 'm-2',
  },
  padding: {
    type: String,
    default: 'p-2',
  }
})

const visible = ref(true)

const colors = {
  info: {
    bg: 'bg-blue-200',
    border: 'border-blue-400',
    text: 'text-blue-800',
  },
  warning: {
    bg: 'bg-yellow-100',
    border: 'border-yellow-500',
    text: 'text-yellow-700',
  },
  error: {
    bg: 'bg-red-100',
    border: 'border-red-500',
    text: 'text-red-700',
  },
  success: {
    bg: 'bg-green-100',
    border: 'border-green-500',
    text: 'text-green-700',
  },
}

const bgColor = colors[props.type]?.bg || colors.info.bg
const borderColor = colors[props.type]?.border || colors.info.border
const textColor = colors[props.type]?.text || colors.info.text
</script>
