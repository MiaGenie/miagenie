<script setup>
import {computed, ref} from "vue";
import useSchemaNode, {blockProps, headingKeyOf, initialOf, isMulti, toneAt, typeOf, useListItems} from "@/Composables/Genie/useSchemaNode.js";
import SchemaField from "@/Components/Genie/Strategy/SchemaField.vue";
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";
import FoldPanel from "@/Components/Genie/Strategy/Blocks/Parts/FoldPanel.vue";
import AddItemButton from "@/Components/Genie/Strategy/Blocks/Parts/AddItemButton.vue";
import RemoveItemButton from "@/Components/Genie/Strategy/Blocks/Parts/RemoveItemButton.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {structureLocked, itemMeta, isItemValueLocked} = useSchemaNode(props);

const {list, updateItem, removeItem, addItem} = useListItems(props, emit);

const items = computed(() => props.schema?.items ?? {});

const headingKey = computed(() => headingKeyOf(items.value));

/**
 * The second text property previews the item in its header, cut to one line.
 */
const subtitleKey = computed(() => {
    return Object.keys(items.value.properties ?? {})
        .find((key) => key !== headingKey.value && typeOf(items.value.properties[key]) === 'string');
});

/**
 * The header is a button, so the heading is edited in the body; a locked heading is not repeated
 * there.
 */
const bodyKeys = computed(() => {
    return Object.keys(items.value.properties ?? {})
        .filter((key) => key !== headingKey.value || !isItemValueLocked(key));
});

const opened = ref({});

const isOpen = (index) => opened.value[index] ?? index === 0;

const toggle = (index) => {
    opened.value = {...opened.value, [index]: !isOpen(index)};
};

const rotates = computed(() => isMulti(props.meta));

const remove = (index) => {
    opened.value = {};
    removeItem(index);
};
</script>
<template>
    <div class="flex flex-col gap-xs">
        <FoldPanel
            v-for="(item, index) in list"
            :key="index"
            :open="isOpen(index)"
            :class="['group', rotates ? toneAt(index) : '']"
            @toggle="toggle(index)"
        >
            <template #header>
                <span
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-(--strategy-accent-soft) text-xs font-bold text-(--strategy-accent)"
                >
                    <MdiIcon v-if="meta?.icon" :path="meta.icon" class="h-4! w-4!"/>
                    <template v-else>{{ initialOf(item?.[headingKey]) || index + 1 }}</template>
                </span>

                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-black">{{ item?.[headingKey] || '—' }}</span>
                    <span v-if="subtitleKey && item?.[subtitleKey]" class="block truncate text-xs text-gray-400">
                        {{ item[subtitleKey] }}
                    </span>
                </span>
            </template>

            <template #actions>
                <RemoveItemButton v-if="!structureLocked" @click="remove(index)"/>
            </template>

            <div class="flex flex-col gap-md">
                <SchemaField
                    v-for="key in bodyKeys"
                    :key="key"
                    :name="key"
                    :schema="items.properties[key]"
                    :model-value="item?.[key] ?? null"
                    :depth="depth + 1"
                    :read-only="readOnly"
                    :meta="itemMeta(key)"
                    :structure-only="structureOnly"
                    @update:model-value="updateItem(index, {...item, [key]: $event})"
                />
            </div>
        </FoldPanel>

        <AddItemButton v-if="!structureLocked" @click="addItem({})"/>
    </div>
</template>
