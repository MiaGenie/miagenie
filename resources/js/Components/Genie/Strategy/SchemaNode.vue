<script setup>
import {computed} from "vue";
import {blockProps, resolveBlock} from "@/Composables/Genie/useSchemaNode.js";
import AccordionBlock from "@/Components/Genie/Strategy/Blocks/AccordionBlock.vue";
import BulletsBlock from "@/Components/Genie/Strategy/Blocks/BulletsBlock.vue";
import CardsBlock from "@/Components/Genie/Strategy/Blocks/CardsBlock.vue";
import CheckboxBlock from "@/Components/Genie/Strategy/Blocks/CheckboxBlock.vue";
import ChipsBlock from "@/Components/Genie/Strategy/Blocks/ChipsBlock.vue";
import ChoicesBlock from "@/Components/Genie/Strategy/Blocks/ChoicesBlock.vue";
import CollapsibleBlock from "@/Components/Genie/Strategy/Blocks/CollapsibleBlock.vue";
import ColumnsBlock from "@/Components/Genie/Strategy/Blocks/ColumnsBlock.vue";
import HeroBlock from "@/Components/Genie/Strategy/Blocks/HeroBlock.vue";
import HighlightsBlock from "@/Components/Genie/Strategy/Blocks/HighlightsBlock.vue";
import NumberedCardsBlock from "@/Components/Genie/Strategy/Blocks/NumberedCardsBlock.vue";
import OptionsBlock from "@/Components/Genie/Strategy/Blocks/OptionsBlock.vue";
import QuadrantsBlock from "@/Components/Genie/Strategy/Blocks/QuadrantsBlock.vue";
import SelectBlock from "@/Components/Genie/Strategy/Blocks/SelectBlock.vue";
import StackBlock from "@/Components/Genie/Strategy/Blocks/StackBlock.vue";
import SwatchesBlock from "@/Components/Genie/Strategy/Blocks/SwatchesBlock.vue";
import TabsBlock from "@/Components/Genie/Strategy/Blocks/TabsBlock.vue";
import TextBlock from "@/Components/Genie/Strategy/Blocks/TextBlock.vue";
import TilesBlock from "@/Components/Genie/Strategy/Blocks/TilesBlock.vue";
import TimelineBlock from "@/Components/Genie/Strategy/Blocks/TimelineBlock.vue";

const props = defineProps({
    ...blockProps,
    /**
     * Whether the node's style tokens land on the block it is drawn with. A labelled property
     * (SchemaField) carries them on its wrapper instead, so they cover the label as well.
     */
    styled: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:modelValue']);

/**
 * One component per StrategyBlock value (app/Enums/StrategyBlock.php). A node is drawn with the
 * block its sub-field names when that block fits the schema, otherwise with the one the schema's
 * shape suggests.
 */
const blocks = {
    stack: StackBlock,
    cards: CardsBlock,
    choices: ChoicesBlock,
    bullets: BulletsBlock,
    numbered_cards: NumberedCardsBlock,
    checkbox: CheckboxBlock,
    text: TextBlock,
    hero: HeroBlock,
    chips: ChipsBlock,
    tiles: TilesBlock,
    highlights: HighlightsBlock,
    swatches: SwatchesBlock,
    quadrants: QuadrantsBlock,
    columns: ColumnsBlock,
    collapsible: CollapsibleBlock,
    accordion: AccordionBlock,
    timeline: TimelineBlock,
    tabs: TabsBlock,
    options: OptionsBlock,
    select: SelectBlock,
};

const block = computed(() => blocks[resolveBlock(props.schema, props.meta)]);

const bindings = computed(() => {
    const {styled, ...rest} = props;

    return rest;
});
</script>
<template>
    <component
        :is="block"
        v-bind="bindings"
        :class="styled ? meta?.class : null"
        @update:model-value="emit('update:modelValue', $event)"
    />
</template>
