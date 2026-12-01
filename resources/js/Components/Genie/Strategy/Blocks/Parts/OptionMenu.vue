<script setup>
import Check from "@/Icons/Check.vue";

/**
 * The options of a dropdown picker, the chosen ones ticked. Picking one closes the dropdown around
 * it (Dropdown closes on a click in its content).
 */
defineProps({
    options: {
        type: Array,
        default: () => [],
    },
    chosen: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['pick']);
</script>
<template>
    <div class="max-h-72 overflow-y-auto py-1" role="listbox">
        <button
            v-for="option in options"
            :key="option"
            type="button"
            role="option"
            :aria-selected="chosen.includes(option)"
            class="flex w-full items-center justify-between gap-sm px-sm py-1.5 text-left text-sm text-gray-700 transition-colors hover:bg-primary-50"
            @click="emit('pick', option)"
        >
            <span class="min-w-0 break-words">{{ option }}</span>
            <Check v-if="chosen.includes(option)" class="!h-4 !w-4 shrink-0 text-primary-500"/>
        </button>

        <p v-if="!options.length" class="mb-0 px-sm py-1.5 text-xs italic text-gray-400">
            {{ $t('genie.strategy_options_all_chosen') }}
        </p>
    </div>
</template>
