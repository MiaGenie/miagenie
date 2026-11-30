<script setup>
import useSchemaNode, {blockProps, useListItems} from "@/Composables/Genie/useSchemaNode.js";
import EditableValue from "@/Components/Genie/Strategy/EditableValue.vue";
import AddItemButton from "@/Components/Genie/Strategy/Blocks/Parts/AddItemButton.vue";
import RemoveItemButton from "@/Components/Genie/Strategy/Blocks/Parts/RemoveItemButton.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {locked, structureLocked} = useSchemaNode(props);

const {list, updateItem, removeItem, addItem} = useListItems(props, emit);
</script>
<template>
    <div class="flex flex-col gap-xs">
        <div
            v-for="(item, index) in list"
            :key="index"
            class="group flex items-start gap-xs"
        >
            <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-(--strategy-accent)"></span>

            <EditableValue
                :model-value="item"
                :multiline="false"
                :read-only="locked"
                class="min-w-0 flex-1 text-sm text-gray-700"
                @update:model-value="updateItem(index, $event)"
            />

            <RemoveItemButton v-if="!structureLocked" class="mt-0.5" @click="removeItem(index)"/>
        </div>

        <AddItemButton v-if="!structureLocked" @click="addItem('')"/>
    </div>
</template>
