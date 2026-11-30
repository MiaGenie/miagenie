<script setup>
import {computed} from "vue";
import useSchemaNode, {
    badgeKeyOf,
    badgeTone,
    blockProps,
    headingKeyOf,
    isMulti,
    toneAt,
    useListItems,
} from "@/Composables/Genie/useSchemaNode.js";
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

const badgeKey = computed(() => badgeKeyOf(items.value, headingKey.value));

const bodyKeys = computed(() => {
    return Object.keys(items.value.properties ?? {})
        .filter((key) => key !== headingKey.value && key !== badgeKey.value);
});

const rotates = computed(() => isMulti(props.meta));

const update = (index, item, key, value) => updateItem(index, {...item, [key]: value});
</script>
<template>
    <div class="flex flex-col">
        <ol class="relative flex flex-col gap-sm">
            <li
                v-for="(item, index) in list"
                :key="index"
                :class="['group relative pl-xl', rotates ? toneAt(index) : '']"
            >
                <span
                    v-if="index < list.length - 1"
                    class="absolute top-4 -bottom-3 left-[0.4375rem] w-0.5 bg-(--strategy-accent-soft)"
                    aria-hidden="true"
                ></span>
                <span
                    class="absolute top-3 left-0 h-4 w-4 rounded-full border-4 border-(--strategy-accent-soft) bg-(--strategy-accent)"
                    aria-hidden="true"
                ></span>

                <div class="rounded-xl border border-stone-600 bg-white px-md py-sm">
                    <div class="flex items-start gap-xs">
                        <EditableValue
                            v-if="headingKey"
                            :model-value="item?.[headingKey] ?? ''"
                            :read-only="isItemValueLocked(headingKey)"
                            class="min-w-0 flex-1 text-sm font-semibold text-black"
                            @update:model-value="update(index, item, headingKey, $event)"
                        />

                        <EditableValue
                            v-if="badgeKey"
                            :model-value="item?.[badgeKey] ?? ''"
                            :options="isItemValueLocked(badgeKey) ? [] : items.properties[badgeKey].enum"
                            :read-only="isItemValueLocked(badgeKey)"
                            :class="[
                                'shrink-0 rounded-full px-1.5 text-[10px] font-bold uppercase',
                                isItemValueLocked(badgeKey) ? 'bg-(--strategy-accent-soft) text-(--strategy-accent)' : '',
                                badgeTone(items.properties[badgeKey], item?.[badgeKey]),
                            ]"
                            @update:model-value="update(index, item, badgeKey, $event)"
                        />

                        <RemoveItemButton v-if="!structureLocked" @click="removeItem(index)"/>
                    </div>

                    <div v-if="bodyKeys.length" class="mt-xs flex flex-col gap-xs">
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
                            @update:model-value="update(index, item, key, $event)"
                        />
                    </div>
                </div>
            </li>
        </ol>

        <AddItemButton v-if="!structureLocked" class="mt-sm" @click="addItem({})"/>
    </div>
</template>
