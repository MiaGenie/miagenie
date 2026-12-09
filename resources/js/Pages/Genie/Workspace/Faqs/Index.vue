<script setup>
import {ref} from "vue";
import {Head} from "@inertiajs/vue3";
import {useI18n} from "vue-i18n";
import PageHeader from "@/Components/DataDisplay/PageHeader.vue";
import Tabs from "@/Components/Navigation/Tabs.vue";
import Tab from "@/Components/Navigation/Tab.vue";
import Panel from "@/Components/Surface/Panel.vue";
import NoResult from "@/Components/Util/NoResult.vue";
import FoldPanel from "@/Components/Genie/Strategy/Blocks/Parts/FoldPanel.vue";
import FaqAccordion from "@/Components/Genie/Help/FaqAccordion.vue";

const {t: $t} = useI18n();

/**
 * Every FAQ written in the user's locale, by category: tabs on desktop, an accordion of the
 * categories on mobile.
 */
const props = defineProps({
    groups: {
        type: Array,
        default: () => [],
    },
});

const activeGroup = ref(props.groups[0]?.id ?? null);
const openGroup = ref(props.groups[0]?.id ?? null);

const toggleGroup = (id) => {
    openGroup.value = openGroup.value === id ? null : id;
};
</script>
<template>
    <Head :title="$t('genie.faqs')"/>

    <div class="w-full mx-auto row-py">
        <PageHeader :title="$t('genie.faqs')">
            <template #description>{{ $t("genie.faqs_description") }}</template>
        </PageHeader>

        <div class="row-px">
            <Panel v-if="!groups.length">
                <NoResult>{{ $t("genie.faqs_empty") }}</NoResult>
            </Panel>

            <template v-else>
                <div class="hidden md:block">
                    <Tabs>
                        <Tab
                            v-for="group in groups"
                            :key="group.id"
                            :active="activeGroup === group.id"
                            @click="activeGroup = group.id"
                        >
                            {{ group.name }}
                        </Tab>
                    </Tabs>

                    <div
                        v-for="group in groups"
                        v-show="activeGroup === group.id"
                        :key="group.id"
                        role="tabpanel"
                        class="mt-lg"
                    >
                        <p v-if="group.description" class="mb-md text-gray-500">{{ group.description }}</p>

                        <FaqAccordion :faqs="group.faqs"/>
                    </div>
                </div>

                <div class="flex flex-col gap-md md:hidden">
                    <FoldPanel
                        v-for="group in groups"
                        :key="group.id"
                        :open="openGroup === group.id"
                        @toggle="toggleGroup(group.id)"
                    >
                        <template #header>
                            <span class="font-semibold text-gray-900">{{ group.name }}</span>
                            <span class="text-sm text-gray-400">{{ group.faqs.length }}</span>
                        </template>

                        <p v-if="group.description" class="mb-md text-gray-500">{{ group.description }}</p>

                        <FaqAccordion :faqs="group.faqs"/>
                    </FoldPanel>
                </div>
            </template>
        </div>
    </div>
</template>
