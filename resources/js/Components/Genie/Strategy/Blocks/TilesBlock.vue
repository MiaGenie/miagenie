<script setup>
import {computed} from "vue";
import useSchemaNode, {blockProps, isMulti, toneAt, useListItems} from "@/Composables/Genie/useSchemaNode.js";
import EditableValue from "@/Components/Genie/Strategy/EditableValue.vue";
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";
import AddItemButton from "@/Components/Genie/Strategy/Blocks/Parts/AddItemButton.vue";
import RemoveItemButton from "@/Components/Genie/Strategy/Blocks/Parts/RemoveItemButton.vue";
import Check from "@/Icons/Check.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {locked, structureLocked} = useSchemaNode(props);

const {list, updateItem, removeItem, addItem} = useListItems(props, emit);

const rotates = computed(() => isMulti(props.meta));
</script>
<template>
    <div class="flex flex-col gap-xs">
        <div class="grid gap-xs sm:grid-cols-2">
            <div
                v-for="(item, index) in list"
                :key="index"
                :class="[
                    'group flex items-start gap-xs rounded-xl border border-stone-600 bg-(--strategy-accent-soft) px-md py-sm',
                    rotates ? toneAt(index) : '',
                ]"
            >
                <MdiIcon v-if="meta?.icon" :path="meta.icon" class="mt-0.5 h-4! w-4! shrink-0 text-(--strategy-accent)"/>
                <Check v-else class="mt-0.5 !h-4 !w-4 shrink-0 text-(--strategy-accent)"/>

                <EditableValue
                    :model-value="item"
                    :multiline="false"
                    :read-only="locked"
                    class="min-w-0 flex-1 text-sm text-gray-700"
                    @update:model-value="updateItem(index, $event)"
                />

                <RemoveItemButton v-if="!structureLocked" @click="removeItem(index)"/>
            </div>
        </div>

        <AddItemButton v-if="!structureLocked" @click="addItem('')"/>
    </div>
</template>
