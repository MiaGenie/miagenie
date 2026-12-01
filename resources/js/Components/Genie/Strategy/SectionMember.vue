<script setup>
import {computed, inject} from "vue";
import {toneOf} from "@/Composables/Genie/useSchemaNode.js";
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";

/**
 * A field merged into the section before it (StrategySection::MERGED): drawn inside that section's
 * card under its own name, with its style tokens around its content.
 */
const props = defineProps({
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
    /**
     * Off when the field's "Show Title" is off on the presentation.
     */
    showTitle: {
        type: Boolean,
        default: true,
    },
});

/**
 * The colour of the card it sits in.
 */
const cardTone = inject('sectionTone', computed(() => ''));

/**
 * The icon follows the field's own tone when it picks one (its CSS Class), otherwise the card's.
 */
const iconTone = computed(() => toneOf({class: props.styles}) || cardTone.value);
</script>
<template>
    <section class="mt-xl scroll-mt-24">
        <p v-if="showTitle" class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-gray-400">
            <MdiIcon v-if="icon" :path="icon" :class="['h-3.5! w-3.5! shrink-0 text-(--strategy-accent)', iconTone]"/>
            {{ title }}
        </p>
        <p v-if="description" class="mt-0.5 mb-0 text-sm text-gray-500">{{ description }}</p>

        <div :class="['mt-sm', styles]">
            <slot/>
        </div>
    </section>
</template>
