<script setup>
import { computed } from "vue";

const props = defineProps({
  label: { type: String, required: true },
  id: { type: String, required: true },
  error: { type: String, default: "" },
  required: { type: Boolean, default: false },
});
</script>

<template>
  <div class="space-y-1.5 w-full">
    <label
      :for="id"
      class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70 text-slate-700"
    >
      {{ label }}
      <span v-if="required" class="text-red-500 ml-0.5">*</span>
    </label>

    <slot :id="id" :aria-invalid="!!error"></slot>

    <p v-if="error" class="text-[0.8rem] font-medium text-red-500">
      {{ error }}
    </p>
  </div>
</template>
