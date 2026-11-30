<script setup>
import {computed, ref} from "vue";
import useSchemaNode, {blockProps, isMulti, labelOf, rotatedTone, toneOf, typeOf} from "@/Composables/Genie/useSchemaNode.js";
import SchemaNode from "@/Components/Genie/Strategy/SchemaNode.vue";
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";
import FoldPanel from "@/Components/Genie/Strategy/Blocks/Parts/FoldPanel.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {childMeta} = useSchemaNode(props);

const properties = computed(() => props.schema?.properties ?? {});

const keys = computed(() => Object.keys(properties.value));

const opened = ref({});

/**
 * Only the first panel starts open.
 */
const isOpen = (key) => opened.value[key] ?? key === keys.value[0];

const toggle = (key) => {
    opened.value = {...opened.value, [key]: !isOpen(key)};
};

/**
 * A panel takes its child's style tokens; a child with a tone of its own is tinted throughout, while
 * a rotated tone (Multicolour) only colours its marker.
 */
const panelClass = (key) => [
    childMeta(key)?.class,
    rotatedTone(childMeta(key), keys.value.indexOf(key), isMulti(props.meta)),
    toneOf(childMeta(key)) ? '[&>div:first-child]:bg-(--strategy-accent-soft)' : '',
];

/**
 * An object child is summed up by its first text, shown after the label while it fits.
 */
const summary = (key) => {
    const child = properties.value[key];

    if (typeOf(child) !== 'object') {
        return '';
    }

    const first = Object.keys(child.properties ?? {})
        .find((entry) => typeOf(child.properties[entry]) === 'string' && props.modelValue?.[key]?.[entry]);

    return first ? props.modelValue[key][first] : '';
};

const updateProperty = (key, value) => {
    emit('update:modelValue', {...(props.modelValue ?? {}), [key]: value});
};
</script>
<template>
    <div class="flex flex-col gap-xs">
        <FoldPanel
            v-for="(child, key) in properties"
            :key="key"
            :open="isOpen(key)"
            :class="panelClass(key)"
            @toggle="toggle(key)"
        >
            <template #header>
                <MdiIcon
                    v-if="childMeta(key)?.icon"
                    :path="childMeta(key).icon"
                    class="h-4! w-4! shrink-0 text-(--strategy-accent)"
                />
                <span v-else class="h-2 w-2 shrink-0 rounded-full bg-(--strategy-accent)"></span>

                <span class="shrink-0 text-sm font-semibold text-black">{{ labelOf(key, child) }}</span>

                <span v-if="summary(key)" class="hidden min-w-0 truncate text-xs text-gray-400 sm:inline">
                    — {{ summary(key) }}
                </span>
            </template>

            <SchemaNode
                :schema="child"
                :model-value="modelValue?.[key] ?? null"
                :depth="depth + 1"
                :read-only="readOnly"
                :meta="childMeta(key)"
                :structure-only="structureOnly"
                :styled="false"
                @update:model-value="updateProperty(key, $event)"
            />
        </FoldPanel>
    </div>
</template>
