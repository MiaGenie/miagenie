<script setup>
import {computed} from "vue";
import {labelOf, resolveBlock} from "@/Composables/Genie/useSchemaNode.js";
import SchemaNode from "@/Components/Genie/Strategy/SchemaNode.vue";
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";

/**
 * One labelled property of an object node: its label (with the sub-field's icon) above its value.
 *
 * The sub-field's style tokens land here rather than on the value, so a callout or a tone wraps the
 * label too. A block that draws its own label (the hero banner) is handed it instead.
 */
const props = defineProps({
    name: {
        type: String,
        required: true,
    },
    schema: {
        type: Object,
        default: () => ({}),
    },
    modelValue: {
        default: null,
    },
    depth: {
        type: Number,
        default: 0,
    },
    readOnly: {
        type: Boolean,
        default: false,
    },
    meta: {
        type: Object,
        default: null,
    },
    structureOnly: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const SELF_LABELLED = ['hero'];

const label = computed(() => labelOf(props.name, props.schema));

const drawsOwnLabel = computed(() => SELF_LABELLED.includes(resolveBlock(props.schema, props.meta)));
</script>
<template>
    <div :class="meta?.class">
        <p
            v-if="!drawsOwnLabel"
            class="mb-xs flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-(--strategy-label)"
        >
            <MdiIcon v-if="meta?.icon" :path="meta.icon" class="h-3.5! w-3.5! shrink-0"/>
            {{ label }}
        </p>

        <SchemaNode
            :schema="schema"
            :model-value="modelValue"
            :label="drawsOwnLabel ? label : ''"
            :depth="depth"
            :read-only="readOnly"
            :meta="meta"
            :structure-only="structureOnly"
            :styled="false"
            @update:model-value="emit('update:modelValue', $event)"
        />
    </div>
</template>
