<script setup>
import Select from "@/Components/Form/Select.vue";

/**
 * The locale a create form writes its content in.
 */
defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    locales: {
        type: Array,
        required: true,
    },
    error: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);
</script>
<template>
    <Select
        :model-value="modelValue"
        :error="error"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <option
            v-for="locale in locales"
            :key="locale.long"
            :value="locale.long"
        >
            {{ locale.english }} - {{ locale.native }} ({{ locale.long }})
        </option>
    </Select>
</template>
