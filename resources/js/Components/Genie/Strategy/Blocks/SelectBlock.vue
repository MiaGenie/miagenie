<script setup>
import {computed} from "vue";
import useSchemaNode, {blockProps, enumOf, typeOf} from "@/Composables/Genie/useSchemaNode.js";
import OptionPicker from "@/Components/Genie/Strategy/OptionPicker.vue";

/**
 * A value, or a list of values, chosen from its options: only what is chosen, the options in a dropdown.
 */
const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {locked} = useSchemaNode(props);

const multiple = computed(() => typeOf(props.schema) === 'array');
</script>
<template>
    <OptionPicker
        :model-value="modelValue"
        :options="enumOf(schema)"
        :multiple="multiple"
        mode="list"
        :read-only="locked"
        class="text-sm text-gray-700"
        @update:model-value="emit('update:modelValue', $event)"
    />
</template>
