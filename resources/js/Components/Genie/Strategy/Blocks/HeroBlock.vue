<script setup>
import useSchemaNode, {blockProps} from "@/Composables/Genie/useSchemaNode.js";
import EditableValue from "@/Components/Genie/Strategy/EditableValue.vue";
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {locked} = useSchemaNode(props);
</script>
<template>
    <div
        class="flex items-start gap-md rounded-2xl bg-linear-to-r from-(--strategy-accent) to-(--strategy-accent-strong) px-lg py-md text-(--strategy-accent-context) [&_input]:text-gray-800 [&_textarea]:text-gray-800"
    >
        <span
            v-if="meta?.icon"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15"
        >
            <MdiIcon :path="meta.icon" class="h-6! w-6!"/>
        </span>

        <div class="min-w-0 flex-1">
            <p v-if="label" class="mb-1 text-[11px] font-bold uppercase tracking-wider opacity-75">{{ label }}</p>

            <EditableValue
                :model-value="modelValue"
                :options="schema.enum ?? []"
                choice="list"
                :read-only="locked"
                :placeholder="schema.description ?? ''"
                class="font-title text-lg font-bold leading-snug"
                @update:model-value="emit('update:modelValue', $event)"
            />
        </div>
    </div>
</template>
