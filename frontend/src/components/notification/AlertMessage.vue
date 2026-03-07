<script setup>
import { AlertCircle, CheckCircle2, Info, XCircle } from "lucide-vue-next";
import { computed } from "vue";

const props = defineProps({
  type: {
    type: String,
    default: "info", // info, success, warning, error
    validator: (value) =>
      ["info", "success", "warning", "error"].includes(value),
  },
  title: {
    type: String,
    required: true,
  },
  description: {
    type: String,
    default: "",
  },
});

const styles = computed(() => {
  switch (props.type) {
    case "success":
      return {
        bg: "bg-teal-50",
        border: "border-teal-200",
        text: "text-teal-800",
        iconColor: "text-teal-600",
        icon: CheckCircle2,
      };
    case "error":
      return {
        bg: "bg-red-50",
        border: "border-red-200",
        text: "text-red-800",
        iconColor: "text-red-600",
        icon: XCircle,
      };
    case "warning":
      return {
        bg: "bg-amber-50",
        border: "border-amber-200",
        text: "text-amber-800",
        iconColor: "text-amber-600",
        icon: AlertCircle,
      };
    default:
      return {
        bg: "bg-blue-50",
        border: "border-blue-200",
        text: "text-blue-800",
        iconColor: "text-blue-600",
        icon: Info,
      };
  }
});
</script>

<template>
  <div
    :class="[
      'rounded-lg border p-4 flex gap-3',
      styles.bg,
      styles.border,
      styles.text,
    ]"
  >
    <component
      :is="styles.icon"
      :class="['h-5 w-5 shrink-0 mt-0.5', styles.iconColor]"
    />
    <div class="flex flex-col gap-1">
      <h5 class="font-medium leading-none tracking-tight">{{ title }}</h5>
      <p v-if="description" class="text-sm opacity-90 mt-1 leading-relaxed">
        {{ description }}
      </p>
    </div>
  </div>
</template>
