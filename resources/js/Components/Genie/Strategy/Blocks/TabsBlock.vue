<script setup>
import {computed, ref, useId} from "vue";
import useSchemaNode, {blockProps, headingKeyOf, useListItems} from "@/Composables/Genie/useSchemaNode.js";
import SchemaField from "@/Components/Genie/Strategy/SchemaField.vue";
import AddItemButton from "@/Components/Genie/Strategy/Blocks/Parts/AddItemButton.vue";
import RemoveItemButton from "@/Components/Genie/Strategy/Blocks/Parts/RemoveItemButton.vue";

const props = defineProps(blockProps);

const emit = defineEmits(['update:modelValue']);

const {structureLocked, itemMeta} = useSchemaNode(props);

const {list, updateItem, removeItem, addItem} = useListItems(props, emit);

const items = computed(() => props.schema?.items ?? {});

const headingKey = computed(() => headingKeyOf(items.value));

const keys = computed(() => Object.keys(items.value.properties ?? {}));

const selected = ref(0);

/**
 * The selected tab, kept within the list as items are removed.
 */
const current = computed(() => Math.min(selected.value, Math.max(list.value.length - 1, 0)));

const baseId = useId();

const tabId = (index) => `${baseId}-tab-${index}`;

const panelId = (index) => `${baseId}-panel-${index}`;

/**
 * Arrow keys move along the tab strip, as a tab list is expected to.
 */
const onKeydown = (event) => {
    const step = {ArrowRight: 1, ArrowLeft: -1}[event.key];

    if (!step || !list.value.length) {
        return;
    }

    event.preventDefault();

    selected.value = (current.value + step + list.value.length) % list.value.length;

    document.getElementById(tabId(selected.value))?.focus();
};

const add = () => {
    addItem({});
    selected.value = list.value.length;
};

const remove = () => {
    removeItem(current.value);
    selected.value = Math.max(current.value - 1, 0);
};
</script>
<template>
    <div class="flex flex-col gap-xs">
        <div class="flex items-stretch gap-xs overflow-x-auto" role="tablist" @keydown="onKeydown">
            <button
                v-for="(item, index) in list"
                :id="tabId(index)"
                :key="index"
                type="button"
                role="tab"
                :aria-selected="index === current"
                :aria-controls="panelId(index)"
                :tabindex="index === current ? 0 : -1"
                :class="[
                    'flex min-w-32 flex-1 basis-0 flex-col rounded-xl border px-md py-sm text-left transition-colors',
                    index === current
                        ? 'border-(--strategy-accent) bg-(--strategy-accent-soft)'
                        : 'border-stone-600 bg-white hover:border-primary-200',
                ]"
                @click="selected = index"
            >
                <span class="text-[11px] font-bold uppercase tracking-wider text-(--strategy-accent)">
                    {{ String(index + 1).padStart(2, '0') }}
                </span>
                <span class="text-sm font-semibold break-words text-black">{{ item?.[headingKey] || '—' }}</span>
            </button>

            <AddItemButton v-if="!structureLocked" class="self-center" @click="add"/>
        </div>

        <div
            v-if="list.length"
            :id="panelId(current)"
            role="tabpanel"
            :aria-labelledby="tabId(current)"
            class="group flex flex-col gap-md rounded-2xl border border-stone-600 p-md"
        >
            <SchemaField
                v-for="key in keys"
                :key="`${current}-${key}`"
                :name="key"
                :schema="items.properties[key]"
                :model-value="list[current]?.[key] ?? null"
                :depth="depth + 1"
                :read-only="readOnly"
                :meta="itemMeta(key)"
                :structure-only="structureOnly"
                @update:model-value="updateItem(current, {...list[current], [key]: $event})"
            />

            <RemoveItemButton v-if="!structureLocked" class="self-end opacity-100!" @click="remove"/>
        </div>
    </div>
</template>
