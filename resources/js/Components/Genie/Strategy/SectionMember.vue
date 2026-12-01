<script setup>
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";

/**
 * A field merged into the section before it (StrategySection::MERGED): drawn inside that section's
 * card under its own name, with its style tokens around its content.
 */
defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    icon: {
        type: String,
        default: '',
    },
    styles: {
        type: String,
        default: '',
    },
});
</script>
<template>
    <section class="mt-xl scroll-mt-24">
        <p class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-gray-400">
            <MdiIcon v-if="icon" :path="icon" class="h-3.5! w-3.5! shrink-0"/>
            {{ title }}
        </p>
        <p v-if="description" class="mt-0.5 mb-0 text-sm text-gray-500">{{ description }}</p>

        <div :class="['mt-sm', styles]">
            <slot/>
        </div>
    </section>
</template>
