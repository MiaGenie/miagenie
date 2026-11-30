<script setup>
import {computed} from "vue";
import useSchemaNode, {blockProps, headingKeyOf, useListItems} from "@/Composables/Genie/useSchemaNode.js";
import SchemaField from "@/Components/Genie/Strategy/SchemaField.vue";
import EditableValue from "@/Components/Genie/Strategy/EditableValue.vue";
import AddItemButton from "@/Components/Genie/Strategy/Blocks/Parts/AddItemButton.vue";
import RemoveItemButton from "@/Components/Genie/Strategy/Blocks/Parts/RemoveItemButton.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {structureLocked, itemMeta, isItemValueLocked} = useSchemaNode(props);

const {list, updateItem, removeItem, addItem} = useListItems(props, emit);

const items = computed(() => props.schema?.items ?? {});

const headingKey = computed(() => headingKeyOf(items.value));

const itemHeading = (item) => {
    if (typeof item === 'string') {
        return item;
    }

    return headingKey.value ? item?.[headingKey.value] : '';
};

const isHeadingEditable = computed(() => Boolean(headingKey.value) && !isItemValueLocked(headingKey.value));

const itemBodyKeys = computed(() => {
    return Object.keys(items.value.properties ?? {}).filter((entry) => entry !== headingKey.value);
});
</script>
<template>
    <div class="flex flex-col gap-sm">
        <div
            v-for="(item, index) in list"
            :key="index"
            class="group relative rounded-2xl border border-stone-600 bg-white p-md"
        >
            <div class="mb-sm flex items-start justify-between gap-xs">
                <div class="flex min-w-0 flex-1 items-baseline gap-1.5 text-sm font-semibold text-black">
                    <span class="text-xs font-bold text-(--strategy-accent)">{{ index + 1 }}</span>

                    <EditableValue
                        v-if="isHeadingEditable"
                        :model-value="item?.[headingKey] ?? ''"
                        :multiline="false"
                        :options="items.properties[headingKey].enum ?? []"
                        class="min-w-0 flex-1"
                        @update:model-value="updateItem(index, {...item, [headingKey]: $event})"
                    />
                    <p v-else class="min-w-0">{{ itemHeading(item) || '—' }}</p>
                </div>

                <RemoveItemButton v-if="!structureLocked" @click="removeItem(index)"/>
            </div>

            <div class="flex flex-col gap-sm">
                <SchemaField
                    v-for="key in itemBodyKeys"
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
        </div>

        <AddItemButton v-if="!structureLocked" @click="addItem({})"/>
    </div>
</template>
