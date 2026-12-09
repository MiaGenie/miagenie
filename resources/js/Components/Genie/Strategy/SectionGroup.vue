<script setup>
import {computed, ref, useId} from "vue";
import {initialOf, toneOf} from "@/Composables/Genie/useSchemaNode.js";
import {fieldsOf, showsTitle} from "@/Composables/Genie/useStrategySections.js";
import SectionCard from "@/Components/Genie/Strategy/SectionCard.vue";
import SectionContent from "@/Components/Genie/Strategy/SectionContent.vue";
import FoldPanel from "@/Components/Genie/Strategy/Blocks/Parts/FoldPanel.vue";
import DialogModal from "@/Components/Modal/DialogModal.vue";
import MdiIcon from "@/Components/DataDisplay/Genie/MdiIcon.vue";
import ChevronRight from "@/Icons/ChevronRight.vue";

/**
 * A visual field (a heading) with the sections grouped under it, laid out as its block says
 * (StrategyGroupLayout): stacked cards under a heading band, or one card holding tabs, an accordion
 * or a grid of tiles that each open their section in a modal.
 *
 * A grouped field whose "Show Title" is off shows only its icon (or, on a tab or tile without one,
 * its initial) beside its tab, panel or tile, keeping its name for screen readers; its title then
 * heads its content instead (the tab's panel, the panel's body, the tile's modal). Stacked, it
 * keeps its card header as any card.
 */
const props = defineProps({
    heading: {
        type: Object,
        required: true,
    },
    layout: {
        type: String,
        default: 'stack',
    },
    sections: {
        type: Array,
        default: () => [],
    },
    index: {
        type: Number,
        default: 0,
    },
    schemas: {
        type: Object,
        default: () => ({}),
    },
    meta: {
        type: Object,
        default: () => ({}),
    },
    content: {
        type: Object,
        default: () => ({}),
    },
    readOnly: {
        type: Boolean,
        default: false,
    },
    /**
     * Whether a field's value differs from the one stored, keyed by code name.
     */
    isEdited: {
        type: Function,
        default: () => false,
    },
});

const emit = defineEmits(['update']);

const accents = [
    'strategy-tone-primary',
    'strategy-tone-miagenie',
    'strategy-tone-cyan',
    'strategy-tone-orange',
];

const number = computed(() => String(props.index + 1).padStart(2, '0'));

/**
 * The heading's own tone, or the rotating accent the section cards use.
 */
const headingTone = computed(() => toneOf({class: props.heading.class}) || accents[props.index % accents.length]);

/**
 * A grouped field's colour: its own tone when it picks one (its CSS Class), otherwise the group's.
 * Its icon, tab, tile and markers follow it.
 */
const sectionTone = (section) => toneOf({class: section.lead.class}) || headingTone.value;

const isSectionEdited = (section) => fieldsOf(section).some((field) => props.isEdited(field.code_name));

const isAnyEdited = computed(() => props.sections.some(isSectionEdited));

const update = (codeName, value) => emit('update', codeName, value);

// Tabs
const selected = ref(0);
const baseId = useId();

const onTabKeydown = (event) => {
    const step = {ArrowRight: 1, ArrowLeft: -1}[event.key];

    if (!step || !props.sections.length) {
        return;
    }

    event.preventDefault();

    selected.value = (selected.value + step + props.sections.length) % props.sections.length;

    document.getElementById(`section-${props.sections[selected.value].lead.code_name}`)?.focus();
};

// Accordion: only the first panel starts open.
const opened = ref({});

const isOpen = (index) => opened.value[index] ?? index === 0;

const toggle = (index) => {
    opened.value = {...opened.value, [index]: !isOpen(index)};
};

// Tiles
const shown = ref(null);

const shownSection = computed(() => props.sections.find((section) => section.lead.code_name === shown.value) ?? null);
</script>
<template>
    <!-- Stacked: a heading band, then each section as its own card. -->
    <div v-if="layout === 'stack'" class="flex flex-col gap-lg">
        <div
            v-if="showsTitle(heading)"
            :id="`section-${heading.code_name}`"
            :class="['scroll-mt-24 overflow-hidden rounded-2xl', headingTone, heading.class]"
        >
            <div class="flex items-center gap-sm bg-linear-to-r from-(--strategy-accent) to-(--strategy-accent-strong) px-lg py-xl text-white">
                <span v-if="heading.icon_path" class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white/15">
                    <MdiIcon :path="heading.icon_path" class="h-8! w-8!"/>
                </span>

                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-white/70">{{ number }}</p>
                    <h2 class="font-title text-2xl font-bold text-white">{{ heading.name }}</h2>
                    <p v-if="heading.description" class="mt-xs mb-0 text-sm text-white/80">{{ heading.description }}</p>
                </div>
            </div>
        </div>

        <SectionCard
            v-for="(section, position) in sections"
            :id="`section-${section.lead.code_name}`"
            :key="section.lead.code_name"
            :title="section.lead.name"
            :description="section.lead.description ?? ''"
            :icon="section.lead.icon_path ?? ''"
            :index="index"
            :number="`${number}.${position + 1}`"
            :accent="index"
            :edited="isSectionEdited(section)"
            :styles="section.lead.class ?? ''"
        >
            <template #badge>{{ $t('general.edit') }}</template>

            <SectionContent
                :section="section"
                :schemas="schemas"
                :meta="meta"
                :content="content"
                :read-only="readOnly"
                presentation
                @update="update"
            />
        </SectionCard>
    </div>

    <!-- Tabs, accordion and tiles: one card for the whole group. -->
    <SectionCard
        v-else
        :id="`section-${heading.code_name}`"
        :title="heading.name"
        :description="heading.description ?? ''"
        :icon="heading.icon_path ?? ''"
        :index="index"
        :accent="index"
        :edited="isAnyEdited"
        :styles="heading.class ?? ''"
        :show-title="showsTitle(heading)"
    >
        <template #badge>{{ $t('general.edit') }}</template>

        <!-- Tabs -->
        <div v-if="layout === 'tabs'" class="flex flex-col gap-md">
            <!-- The tabs wrap onto more rows rather than squeezing a channel's name. -->
            <div class="flex flex-wrap items-stretch gap-xs" role="tablist" @keydown="onTabKeydown">
                <button
                    v-for="(section, position) in sections"
                    :id="`section-${section.lead.code_name}`"
                    :key="section.lead.code_name"
                    type="button"
                    role="tab"
                    :aria-selected="position === selected"
                    :aria-controls="`${baseId}-panel`"
                    :tabindex="position === selected ? 0 : -1"
                    :class="[
                        'flex flex-[1_1_10rem] items-center gap-xs rounded-xl border px-md py-sm text-left transition-colors',
                        showsTitle(section.lead) ? '' : 'justify-center',
                        sectionTone(section),
                        position === selected
                            ? 'border-(--strategy-accent) bg-(--strategy-accent-soft)'
                            : 'border-stone-600 bg-white hover:border-primary-200',
                    ]"
                    @click="selected = position"
                >
                    <MdiIcon v-if="section.lead.icon_path" :path="section.lead.icon_path" class="h-5! w-5! shrink-0 text-(--strategy-accent)"/>
                    <span v-else-if="!showsTitle(section.lead)" class="text-sm font-bold text-(--strategy-accent)">{{ initialOf(section.lead.name) }}</span>
                    <span v-if="showsTitle(section.lead)" class="min-w-0 flex-1 text-sm font-semibold text-black">{{ section.lead.name }}</span>
                    <span v-else class="sr-only">{{ section.lead.name }}</span>
                    <span v-if="isSectionEdited(section)" class="h-1.5 w-1.5 shrink-0 rounded-full bg-(--strategy-accent)"></span>
                </button>
            </div>

            <div
                v-if="sections[selected]"
                :id="`${baseId}-panel`"
                role="tabpanel"
                :aria-labelledby="`section-${sections[selected].lead.code_name}`"
                :class="['rounded-2xl border border-stone-600 p-md', sections[selected].lead.class]"
            >
                <!-- A tab that shows only its icon names its field here. -->
                <div v-if="!showsTitle(sections[selected].lead)" class="mb-md">
                    <h3 class="font-title text-lg font-bold text-black">{{ sections[selected].lead.name }}</h3>
                    <p v-if="sections[selected].lead.description" class="mt-0.5 mb-0 text-sm text-gray-500">
                        {{ sections[selected].lead.description }}
                    </p>
                </div>

                <SectionContent
                    :key="sections[selected].lead.code_name"
                    :section="sections[selected]"
                    :schemas="schemas"
                    :meta="meta"
                    :content="content"
                    :read-only="readOnly"
                    presentation
                    @update="update"
                />
            </div>
        </div>

        <!-- Accordion -->
        <div v-else-if="layout === 'accordion'" class="flex flex-col gap-xs">
            <FoldPanel
                v-for="(section, position) in sections"
                :id="`section-${section.lead.code_name}`"
                :key="section.lead.code_name"
                :open="isOpen(position)"
                :class="['scroll-mt-24', section.lead.class]"
                @toggle="toggle(position)"
            >
                <template #header>
                    <MdiIcon v-if="section.lead.icon_path" :path="section.lead.icon_path" :class="['h-5! w-5! shrink-0 text-(--strategy-accent)', sectionTone(section)]"/>
                    <span v-else :class="['h-2 w-2 shrink-0 rounded-full bg-(--strategy-accent)', sectionTone(section)]"></span>

                    <span v-if="showsTitle(section.lead)" class="min-w-0 text-sm font-semibold text-black">{{ section.lead.name }}</span>
                    <span v-else class="sr-only">{{ section.lead.name }}</span>

                    <span v-if="isSectionEdited(section)" :class="['h-1.5 w-1.5 shrink-0 rounded-full bg-(--strategy-accent)', sectionTone(section)]"></span>
                </template>

                <!-- A panel that shows only its icon names its field here. -->
                <div v-if="!showsTitle(section.lead)" class="mb-md">
                    <h3 class="font-title text-lg font-bold text-black">{{ section.lead.name }}</h3>
                    <p v-if="section.lead.description" class="mt-0.5 mb-0 text-sm text-gray-500">{{ section.lead.description }}</p>
                </div>

                <SectionContent
                    :section="section"
                    :schemas="schemas"
                    :meta="meta"
                    :content="content"
                    :read-only="readOnly"
                    presentation
                    @update="update"
                />
            </FoldPanel>
        </div>

        <!-- Tile grid: each tile opens its section in a modal. -->
        <div v-else class="grid gap-sm sm:grid-cols-2">
            <button
                v-for="section in sections"
                :id="`section-${section.lead.code_name}`"
                :key="section.lead.code_name"
                type="button"
                :class="[
                    'group flex scroll-mt-24 items-start gap-sm rounded-xl border border-stone-600 bg-white p-md text-left transition-colors hover:border-(--strategy-accent)',
                    sectionTone(section),
                    section.lead.class,
                ]"
                @click="shown = section.lead.code_name"
            >
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-(--strategy-accent-soft) text-(--strategy-accent)">
                    <MdiIcon v-if="section.lead.icon_path" :path="section.lead.icon_path" class="h-5! w-5!"/>
                    <span v-else class="text-sm font-bold">{{ initialOf(section.lead.name) }}</span>
                </span>

                <span class="min-w-0 flex-1">
                    <span class="flex items-center gap-xs">
                        <span v-if="showsTitle(section.lead)" class="truncate text-sm font-semibold text-black">{{ section.lead.name }}</span>
                        <span v-else class="sr-only">{{ section.lead.name }}</span>
                        <span v-if="isSectionEdited(section)" class="h-1.5 w-1.5 shrink-0 rounded-full bg-(--strategy-accent)"></span>
                    </span>
                    <span v-if="section.lead.description" class="mt-0.5 line-clamp-2 text-xs text-gray-500">
                        {{ section.lead.description }}
                    </span>
                </span>

                <ChevronRight class="mt-0.5 !h-4 !w-4 shrink-0 text-gray-300 transition-colors group-hover:text-(--strategy-accent)"/>
            </button>

            <DialogModal
                :show="shownSection !== null"
                max-width="3xl"
                z-index-class="z-40"
                @close="shown = null"
            >
                <template #header>
                    <div v-if="shownSection" class="flex min-w-0 items-center gap-sm">
                        <MdiIcon
                            v-if="shownSection.lead.icon_path"
                            :path="shownSection.lead.icon_path"
                            :class="['h-6! w-6! shrink-0 text-(--strategy-accent)', sectionTone(shownSection)]"
                        />
                        <span class="truncate font-title font-bold text-black">{{ shownSection.lead.name }}</span>
                    </div>
                </template>

                <template #body>
                    <div v-if="shownSection" :class="shownSection.lead.class">
                        <p v-if="shownSection.lead.description" class="mb-md text-sm text-gray-500">
                            {{ shownSection.lead.description }}
                        </p>

                        <SectionContent
                            :section="shownSection"
                            :schemas="schemas"
                            :meta="meta"
                            :content="content"
                            :read-only="readOnly"
                            presentation
                            @update="update"
                        />
                    </div>
                </template>
            </DialogModal>
        </div>
    </SectionCard>
</template>
