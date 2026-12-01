<script setup>
import {computed, inject} from "vue";
import {Link} from "@inertiajs/vue3";
import useWorkspace from "@/Composables/useWorkspace.js";
import Sparkles from "@/Icons/Sparkles.vue";
import ExclamationCircle from "@/Icons/ExclamationCircle.vue";
import ArrowRight from "@/Icons/ArrowRight.vue";

const props = defineProps({
    stage: {
        type: String,
        required: true,
    },
});

const workspaceCtx = inject('workspaceCtx');
const {isWorkspaceEditorRole} = useWorkspace();

/**
 * What the customer should do next at each stage. The briefing wizard is the only target a viewer
 * cannot open; the strategy pages and the ideas list are readable by every member.
 */
const stages = {
    briefing: {tone: 'violet', route: 'genie.briefings.wizard', editorOnly: true},
    generate: {tone: 'violet', route: 'genie.strategies.overview'},
    running: {tone: 'violet', route: 'genie.strategies.overview'},
    review: {tone: 'violet', route: 'genie.strategies.step_review'},
    error: {tone: 'red', route: 'genie.strategies.overview'},
    approval: {tone: 'violet', route: 'genie.strategies.presentation'},
    ideas: {tone: 'green', route: 'genie.ideas.index'},
    production: {tone: 'green', route: 'mixpost.calendar'},
};

const tones = {
    violet: {
        box: 'border-violet-200 bg-linear-to-r from-violet-50 to-fuchsia-50',
        icon: 'bg-violet-100 text-violet-600',
        button: 'bg-violet-600 hover:bg-violet-700',
    },
    green: {
        box: 'border-green-200 bg-green-50',
        icon: 'bg-green-100 text-green-600',
        button: 'bg-green-600 hover:bg-green-700',
    },
    red: {
        box: 'border-red-200 bg-red-50',
        icon: 'bg-red-100 text-red-600',
        button: 'bg-red-600 hover:bg-red-700',
    },
};

const current = computed(() => stages[props.stage] ?? stages.briefing);

const tone = computed(() => tones[current.value.tone]);

const showAction = computed(() => !current.value.editorOnly || isWorkspaceEditorRole.value);

/**
 * Getting started reads as a call to action under the text; once the strategy is approved the
 * banner is a status line with its button on the side.
 */
const stacked = computed(() => current.value.tone === 'violet');
</script>
<template>
    <div :class="tone.box" class="rounded-xl border-2 p-lg shadow-sm">
        <div class="flex gap-md" :class="stacked ? 'items-start' : 'flex-col md:flex-row md:items-center'">
            <div class="flex flex-1 items-start gap-md" :class="{'md:items-center': !stacked}">
                <div :class="tone.icon" class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl">
                    <ExclamationCircle v-if="current.tone === 'red'" class="!h-7 !w-7"/>
                    <Sparkles v-else class="!h-7 !w-7"/>
                </div>

                <div class="min-w-0">
                    <div class="text-xl font-semibold text-gray-900">
                        {{ $t(`genie.home.hero.${stage}.title`) }}
                    </div>
                    <p class="mt-1 text-gray-600">
                        {{ $t(`genie.home.hero.${stage}.text`) }}
                    </p>

                    <Link
                        v-if="stacked && showAction"
                        :href="route(current.route, {workspace: workspaceCtx.id})"
                        :class="tone.button"
                        class="mt-md inline-flex items-center gap-sm rounded-md px-lg py-sm font-medium text-white transition-colors duration-200"
                    >
                        {{ $t(`genie.home.hero.${stage}.action`) }}
                        <ArrowRight class="!h-5 !w-5"/>
                    </Link>
                </div>
            </div>

            <Link
                v-if="!stacked && showAction"
                :href="route(current.route, {workspace: workspaceCtx.id})"
                :class="tone.button"
                class="inline-flex shrink-0 items-center gap-sm self-start rounded-md px-lg py-sm font-medium text-white transition-colors duration-200 md:self-center"
            >
                {{ $t(`genie.home.hero.${stage}.action`) }}
                <ArrowRight class="!h-5 !w-5"/>
            </Link>
        </div>
    </div>
</template>
