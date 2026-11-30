<script setup>
import {computed} from "vue";
import useSchemaNode, {blockProps} from "@/Composables/Genie/useSchemaNode.js";
import SchemaField from "@/Components/Genie/Strategy/SchemaField.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {childMeta} = useSchemaNode(props);

const properties = computed(() => props.schema?.properties ?? {});

const updateProperty = (key, value) => {
    emit('update:modelValue', {...(props.modelValue ?? {}), [key]: value});
};
</script>
<template>
    <div class="grid gap-sm sm:grid-cols-2">
        <SchemaField
            v-for="(child, key) in properties"
            :key="key"
            :name="key"
            :schema="child"
            :model-value="modelValue?.[key] ?? null"
            :depth="depth + 1"
            :read-only="readOnly"
            :meta="childMeta(key)"
            :structure-only="structureOnly"
            class="rounded-2xl border border-stone-600 bg-white p-md"
            @update:model-value="updateProperty(key, $event)"
        />
    </div>
</template>
