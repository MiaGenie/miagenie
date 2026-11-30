<script setup>
import {useId} from "vue";
import ChevronDown from "@/Icons/ChevronDown.vue";

/**
 * One fold-out panel of a collapsible or accordion block: a header button that opens and closes
 * the body below it. What the header shows is up to the block (`header` slot); the body is the
 * default slot.
 */
defineProps({
    open: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['toggle']);

const bodyId = useId();
</script>
<template>
    <div class="overflow-hidden rounded-xl border border-stone-600 bg-white">
        <div class="flex items-center gap-xs pr-md">
            <button
                type="button"
                :aria-expanded="open"
                :aria-controls="bodyId"
                class="flex min-w-0 flex-1 items-center gap-sm px-md py-sm text-left"
                @click="emit('toggle')"
            >
                <slot name="header"/>

                <ChevronDown
                    :class="['ml-auto !h-4 !w-4 shrink-0 text-gray-400 transition-transform', open ? 'rotate-180' : '']"
                />
            </button>

            <slot name="actions"/>
        </div>

        <div v-show="open" :id="bodyId" class="border-t border-stone-600 px-md py-md">
            <slot/>
        </div>
    </div>
</template>
