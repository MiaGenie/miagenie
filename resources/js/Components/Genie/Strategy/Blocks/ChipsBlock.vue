<script setup>
import {computed} from "vue";
import useSchemaNode, {blockProps, enumOf, isMulti, toneAt, useListItems} from "@/Composables/Genie/useSchemaNode.js";
import EditableValue from "@/Components/Genie/Strategy/EditableValue.vue";
import AddItemButton from "@/Components/Genie/Strategy/Blocks/Parts/AddItemButton.vue";
import AddOptionButton from "@/Components/Genie/Strategy/Blocks/Parts/AddOptionButton.vue";
import X from "@/Icons/X.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {locked, structureLocked} = useSchemaNode(props);

const {list, updateItem, removeItem, addItem} = useListItems(props, emit);

/**
 * Items with options are chosen from them, never typed: each is shown as it is, and adding one
 * offers the options not chosen yet.
 */
const itemOptions = computed(() => enumOf(props.schema));

const remainingOptions = computed(() => itemOptions.value.filter((option) => !list.value.includes(option)));

const rotates = computed(() => isMulti(props.meta));
</script>
<template>
    <div class="flex flex-wrap items-center gap-1.5">
        <span
            v-for="(item, index) in list"
            :key="index"
            :class="[
                'group inline-flex max-w-full items-center gap-0.5 rounded-full bg-(--strategy-accent-soft) px-2.5 py-0.5 text-xs font-medium text-(--strategy-accent)',
                rotates ? toneAt(index) : '',
            ]"
        >
            <EditableValue
                :model-value="item"
                :multiline="false"
                :read-only="locked || itemOptions.length > 0"
                inline
                class="min-w-0"
                @update:model-value="updateItem(index, $event)"
            />

            <button
                v-if="!structureLocked"
                type="button"
                class="shrink-0 opacity-0 transition-opacity hover:text-red-600 focus:opacity-100 group-hover:opacity-100"
                @click="removeItem(index)"
            >
                <X class="!h-3 !w-3"/>
            </button>
        </span>

        <AddOptionButton
            v-if="!structureLocked && itemOptions.length"
            :options="remainingOptions"
            @pick="addItem($event)"
        />
        <AddItemButton v-else-if="!structureLocked" @click="addItem('')"/>
    </div>
</template>
