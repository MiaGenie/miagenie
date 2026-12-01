<script setup>
import {computed} from "vue";
import useSchemaNode, {blockProps, isHex, typeOf, useListItems} from "@/Composables/Genie/useSchemaNode.js";
import SchemaField from "@/Components/Genie/Strategy/SchemaField.vue";
import EditableValue from "@/Components/Genie/Strategy/EditableValue.vue";
import AddItemButton from "@/Components/Genie/Strategy/Blocks/Parts/AddItemButton.vue";
import RemoveItemButton from "@/Components/Genie/Strategy/Blocks/Parts/RemoveItemButton.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {structureLocked, itemMeta, isItemValueLocked} = useSchemaNode(props);

const {list, updateItem, removeItem, addItem} = useListItems(props, emit);

const items = computed(() => props.schema?.items ?? {});

const textKeys = computed(() => {
    return Object.keys(items.value.properties ?? {})
        .filter((key) => typeOf(items.value.properties[key]) === 'string');
});

/**
 * The property holding the colour: the one whose value is a hex code, or, while the item has none
 * yet, the one whose name says so.
 */
const hexKey = (item) => {
    return textKeys.value.find((key) => isHex(item?.[key]))
        ?? textKeys.value.find((key) => /hex|colou?r/i.test(key));
};

const nameKey = (item) => textKeys.value.find((key) => key !== hexKey(item));

const otherKeys = (item) => {
    return Object.keys(items.value.properties ?? {})
        .filter((key) => key !== hexKey(item) && key !== nameKey(item));
};

const update = (index, item, key, value) => updateItem(index, {...item, [key]: value});
</script>
<template>
    <div class="flex flex-col gap-xs">
        <div class="grid gap-sm sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="(item, index) in list"
                :key="index"
                class="group flex flex-col gap-xs rounded-xl border border-stone-600 bg-white p-sm"
            >
                <div class="flex items-start gap-sm">
                    <span
                        class="h-10 w-10 shrink-0 rounded-lg border border-stone-600"
                        :style="{backgroundColor: isHex(item?.[hexKey(item)]) ? item[hexKey(item)] : 'transparent'}"
                    ></span>

                    <div class="min-w-0 flex-1">
                        <EditableValue
                            v-if="nameKey(item)"
                            :model-value="item?.[nameKey(item)] ?? ''"
                            :options="items.properties[nameKey(item)]?.enum ?? []"
                            choice="list"
                            :multiline="false"
                            :read-only="isItemValueLocked(nameKey(item))"
                            class="text-sm font-semibold text-black"
                            @update:model-value="update(index, item, nameKey(item), $event)"
                        />
                        <EditableValue
                            v-if="hexKey(item)"
                            :model-value="item?.[hexKey(item)] ?? ''"
                            :options="items.properties[hexKey(item)]?.enum ?? []"
                            choice="list"
                            :multiline="false"
                            :read-only="isItemValueLocked(hexKey(item))"
                            class="font-mono text-xs text-gray-500"
                            @update:model-value="update(index, item, hexKey(item), $event)"
                        />
                    </div>

                    <RemoveItemButton v-if="!structureLocked" @click="removeItem(index)"/>
                </div>

                <SchemaField
                    v-for="key in otherKeys(item)"
                    :key="key"
                    :name="key"
                    :schema="items.properties[key]"
                    :model-value="item?.[key] ?? null"
                    :depth="depth + 1"
                    :read-only="readOnly"
                    :meta="itemMeta(key)"
                    :structure-only="structureOnly"
                    @update:model-value="update(index, item, key, $event)"
                />
            </div>
        </div>

        <AddItemButton v-if="!structureLocked" @click="addItem({})"/>
    </div>
</template>
