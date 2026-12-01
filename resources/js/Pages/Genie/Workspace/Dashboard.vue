<script setup>
import {computed, inject} from "vue";
import {Head} from '@inertiajs/vue3';
import {useI18n} from "vue-i18n";
import DashboardHero from "@/Components/Genie/Dashboard/DashboardHero.vue";
import DashboardStat from "@/Components/Genie/Dashboard/DashboardStat.vue";
import DashboardShortcut from "@/Components/Genie/Dashboard/DashboardShortcut.vue";
import DashboardPostList from "@/Components/Genie/Dashboard/DashboardPostList.vue";
import Sparkles from "@/Icons/Sparkles.vue";
import DocumentIcon from "@/Icons/Document.vue";
import Lamp from "@/Icons/Genie/Lamp.vue";
import ExclamationCircle from "@/Icons/ExclamationCircle.vue";
import Clock from "@/Icons/Clock.vue";
import Photo from "@/Icons/Photo.vue";
import ChartBar from "@/Icons/ChartBar.vue";
import Exclamation from "@/Icons/Exclamation.vue";

const {t: $t} = useI18n()

const props = defineProps({
    greeting: {
        type: Object,
        required: true,
    },
    stage: {
        type: String,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    urgent_tasks: {
        type: Array,
        required: true,
    },
    recent_posts: {
        type: Array,
        required: true,
    },
})

const workspaceCtx = inject('workspaceCtx');

const workspaceRoute = (name, query = {}) => route(name, {workspace: workspaceCtx.id, ...query});

/**
 * Until the briefing is finished the strategy card says so; afterwards it shows how far the
 * strategy has got.
 */
const strategyStat = computed(() => {
    if (props.stage === 'briefing') {
        return {
            label: $t('genie.home.stats.briefing_missing'),
            tone: 'amber',
            href: workspaceRoute('genie.briefings.wizard'),
        };
    }

    const tone = {
        error: 'red',
        ideas: 'green',
        production: 'green',
    }[props.stage] ?? 'violet';

    return {
        label: $t('genie.home.stats.strategy'),
        tone,
        href: workspaceRoute('genie.strategies.overview'),
    };
});

/**
 * IdeaStatus::PENDING_REVIEW; the ideas list filters by the status value.
 */
const IDEA_PENDING_REVIEW = 1;
</script>
<template>
    <Head :title="$t('dashboard.dashboard')"/>

    <div class="row-py">
        <div class="row-px">
            <h1 class="text-3xl font-bold text-gray-900">
                {{ $t('genie.home.greeting', {name: greeting.name}) }}
            </h1>

            <div class="mt-xs flex flex-wrap items-center gap-sm text-lg text-gray-500">
                <span>
                    {{ $t('genie.home.working_on') }}
                    <span class="font-medium text-gray-800">{{ greeting.workspace }}</span>
                </span>

                <span
                    v-if="greeting.plan"
                    class="rounded-md border border-gray-200 bg-white px-sm py-0.5 text-sm font-medium text-gray-800"
                >
                    {{ greeting.plan }}
                </span>
            </div>
        </div>

        <div class="row-px mt-xl">
            <DashboardHero :stage="stage"/>
        </div>

        <div class="row-px mt-xl grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-4">
            <DashboardStat
                :label="strategyStat.label"
                :value="$t(`genie.home.strategy_stage.${stage}`)"
                :tone="strategyStat.tone"
                :href="strategyStat.href"
            >
                <template #icon>
                    <DocumentIcon v-if="stage === 'briefing'" class="!h-5 !w-5"/>
                    <Sparkles v-else class="!h-5 !w-5"/>
                </template>
            </DashboardStat>

            <DashboardStat
                :label="$t('genie.home.stats.ideas_pending')"
                :value="stats.ideas_pending"
                tone="green"
                :href="workspaceRoute('genie.ideas.index', {status: IDEA_PENDING_REVIEW})"
            >
                <template #icon>
                    <Lamp class="!h-5 !w-5"/>
                </template>
            </DashboardStat>

            <DashboardStat
                :label="$t('genie.home.stats.posts_pending')"
                :value="stats.posts_pending"
                :tone="stats.posts_pending > 0 ? 'red' : 'orange'"
                :href="workspaceRoute('mixpost.posts.index')"
            >
                <template #icon>
                    <ExclamationCircle class="!h-5 !w-5"/>
                </template>
            </DashboardStat>

            <DashboardStat
                :label="$t('genie.home.stats.posts_scheduled')"
                :value="stats.posts_scheduled"
                tone="blue"
                :href="workspaceRoute('mixpost.posts.index', {status: 'scheduled'})"
            >
                <template #icon>
                    <Clock class="!h-5 !w-5"/>
                </template>
            </DashboardStat>
        </div>

        <div class="row-px mt-2xl">
            <h2 class="text-xl font-semibold text-gray-900">{{ $t('genie.home.quick_access') }}</h2>

            <div class="mt-md grid grid-cols-1 gap-md md:grid-cols-3">
                <DashboardShortcut
                    :title="$t('genie.home.shortcuts.ideas.title')"
                    :text="$t('genie.home.shortcuts.ideas.text')"
                    tone="orange"
                    :href="workspaceRoute('genie.ideas.index')"
                >
                    <template #icon>
                        <Lamp/>
                    </template>
                </DashboardShortcut>

                <DashboardShortcut
                    :title="$t('genie.home.shortcuts.posts.title')"
                    :text="$t('genie.home.shortcuts.posts.text')"
                    tone="pink"
                    :href="workspaceRoute('mixpost.posts.index')"
                >
                    <template #icon>
                        <Photo/>
                    </template>
                </DashboardShortcut>

                <DashboardShortcut
                    :title="$t('genie.home.shortcuts.metrics.title')"
                    :text="$t('genie.home.shortcuts.metrics.text')"
                    tone="green"
                    :href="workspaceRoute('genie.dashboard.metrics')"
                >
                    <template #icon>
                        <ChartBar/>
                    </template>
                </DashboardShortcut>
            </div>
        </div>

        <div class="row-px mt-2xl grid grid-cols-1 gap-xl lg:grid-cols-2">
            <DashboardPostList
                :title="$t('genie.home.recent_content')"
                :items="recent_posts"
                :empty="$t('genie.home.recent_content_empty')"
            >
                <template #icon>
                    <Photo class="!h-5 !w-5"/>
                </template>
            </DashboardPostList>

            <DashboardPostList
                :title="$t('genie.home.urgent_tasks')"
                :items="urgent_tasks"
                :empty="$t('genie.home.urgent_tasks_empty')"
                tone="urgent"
            >
                <template #icon>
                    <Exclamation class="!h-5 !w-5"/>
                </template>
            </DashboardPostList>
        </div>
    </div>
</template>
