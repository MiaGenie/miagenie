<script setup>
import Dropdown from "@/Components/Dropdown/Dropdown.vue";
import OptionMenu from "@/Components/Genie/Strategy/Blocks/Parts/OptionMenu.vue";
import Plus from "@/Icons/Plus.vue";

/**
 * Adds an item to a list whose items are chosen from options: the options not chosen yet, in a
 * dropdown, instead of a blank item to type into.
 */
defineProps({
    options: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['pick']);
</script>
<template>
    <Dropdown placement="bottom-start" width-classes="w-64" :content-classes="['bg-white']">
        <template #trigger>
            <button
                type="button"
                class="inline-flex w-fit items-center gap-1 rounded-full border border-dashed border-stone-600 px-2 py-0.5 text-xs text-gray-400 transition-colors hover:border-primary-200 hover:text-primary-500"
            >
                <Plus class="!h-3 !w-3"/>
            </button>
        </template>

        <template #content>
            <OptionMenu :options="options" @pick="emit('pick', $event)"/>
        </template>
    </Dropdown>
</template>
