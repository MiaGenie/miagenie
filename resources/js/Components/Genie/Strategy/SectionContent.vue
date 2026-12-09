<script setup>
import {showsTitle} from "@/Composables/Genie/useStrategySections.js";
import SchemaNode from "@/Components/Genie/Strategy/SchemaNode.vue";
import SectionMember from "@/Components/Genie/Strategy/SectionMember.vue";

/**
 * What one section draws: its lead field's value, then each field merged into it under its own
 * name. Shared by the cards, the groups and the step review.
 */
defineProps({
    section: {
        type: Object,
        required: true,
    },
    schemas: {
        type: Object,
        default: () => ({}),
    },
    meta: {
        type: Object,
        default: () => ({}),
    },
    content: {
        type: Object,
        default: () => ({}),
    },
    readOnly: {
        type: Boolean,
        default: false,
    },
    /**
     * The step review: every value stays editable, only the structure follows `editable`.
     */
    structureOnly: {
        type: Boolean,
        default: false,
    },
    /**
     * The presentation, where a merged field whose "Show Title" is off is drawn without its title.
     */
    presentation: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update']);
</script>
<template>
    <div>
        <SchemaNode
            :schema="schemas[section.lead.code_name] ?? {}"
            :meta="meta[section.lead.code_name]"
            :model-value="content[section.lead.code_name]"
            :read-only="readOnly"
            :structure-only="structureOnly"
            @update:model-value="emit('update', section.lead.code_name, $event)"
        />

        <SectionMember
            v-for="field in section.members"
            :id="`section-${field.code_name}`"
            :key="field.code_name"
            :title="field.name"
            :description="field.description ?? ''"
            :icon="field.icon_path ?? ''"
            :styles="field.class ?? ''"
            :show-title="!presentation || showsTitle(field)"
        >
            <SchemaNode
                :schema="schemas[field.code_name] ?? {}"
                :meta="meta[field.code_name]"
                :model-value="content[field.code_name]"
                :read-only="readOnly"
                :structure-only="structureOnly"
                @update:model-value="emit('update', field.code_name, $event)"
            />
        </SectionMember>
    </div>
</template>
