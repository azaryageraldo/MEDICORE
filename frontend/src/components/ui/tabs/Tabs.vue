<script setup>
import { TabsRoot } from 'radix-vue'
import { useForwardPropsEmits } from 'radix-vue'

const props = defineProps(['modelValue', 'defaultValue', 'orientation', 'dir', 'activationMode', 'asChild', 'as'])
const emits = defineEmits(['update:modelValue'])

const forwarded = useForwardPropsEmits(props, emits)
</script>

<template>
  <TabsRoot v-bind="forwarded">
    <slot />
  </TabsRoot>
</template>
