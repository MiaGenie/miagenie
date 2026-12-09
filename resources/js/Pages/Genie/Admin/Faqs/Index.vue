<script setup>
import {ref, watch} from "vue";
import {useI18n} from "vue-i18n";
import {Head, router} from "@inertiajs/vue3";
import {pickBy} from "lodash";
import AdminLayout from "@/Layouts/Admin.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import PageHeader from "@/Components/DataDisplay/PageHeader.vue";
import Table from "@/Components/DataDisplay/Table.vue";
import TableRow from "@/Components/DataDisplay/TableRow.vue";
import TableCell from "@/Components/DataDisplay/TableCell.vue";
import Badge from "@/Components/DataDisplay/Badge.vue";
import Tabs from "@/Components/Navigation/Tabs.vue";
import Tab from "@/Components/Navigation/Tab.vue";
import Pagination from "@/Components/Navigation/Pagination.vue";
import Panel from "@/Components/Surface/Panel.vue";
import NoResult from "@/Components/Util/NoResult.vue";
import AdminRowActions from "@/Components/Genie/Help/AdminRowActions.vue";
import LocaleChips from "@/Components/Genie/Translations/LocaleChips.vue";
import Plus from "@/Icons/Plus.vue";

defineOptions({layout: AdminLayout});

const {t: $t} = useI18n();

const props = defineProps({
    records: {
        type: Object,
        default: () => ({}),
    },
    categories: {
        type: Array,
        default: () => [],
    },
    filter: {
        type: Object,
        default: () => ({category: ''}),
    },
    locales: {
        type: Array,
        default: () => [],
    },
});

/**
 * The tab of FAQs without a category; matches FaqsController::UNCATEGORIZED.
 */
const UNCATEGORIZED = 'none';

const category = ref(props.filter.category ?? '');

watch(category, (value) => {
    router.get(route("genie.admin.faqs.index"), pickBy({category: value}), {
        preserveState: true,
        only: ["records", "filter"],
    });
});

const createFaq = () => {
    router.get(route("genie.admin.faqs.create"));
};
</script>
<template>
    <Head :title="$t('genie.faqs')"/>

    <div class="w-full mx-auto row-py">
        <PageHeader :title="$t('genie.faqs')"/>

        <div class="w-full row-px row-mb mt-lg">
            <PrimaryButton @click="createFaq" :hiddenTextOnSmallScreen="true" size="sm">
                <template #icon>
                    <Plus/>
                </template>
                {{ $t("genie.create_faq") }}
            </PrimaryButton>
        </div>

        <div class="w-full row-px">
            <Tabs>
                <Tab :active="category === ''" @click="category = ''">
                    {{ $t("genie.faq_all") }}
                </Tab>

                <Tab
                    v-for="item in categories"
                    :key="item.id"
                    :active="category === item.id"
                    @click="category = item.id"
                >
                    {{ item.name }}
                </Tab>

                <Tab :active="category === UNCATEGORIZED" @click="category = UNCATEGORIZED">
                    {{ $t("genie.faq_none") }}
                </Tab>
            </Tabs>
        </div>

        <div class="w-full row-px">
            <Panel :with-padding="false" class="mt-lg">
                <Table>
                    <template #head>
                        <TableRow>
                            <TableCell component="th" scope="col">
                                {{ $t("genie.faq_question") }}
                            </TableCell>

                            <TableCell component="th" scope="col" class="hidden lg:table-cell">
                                {{ $t("genie.faq_categories") }}
                            </TableCell>

                            <TableCell component="th" scope="col" class="hidden lg:table-cell">
                                {{ $t("genie.faq_pages") }}
                            </TableCell>

                            <TableCell component="th" scope="col" class="hidden md:table-cell">
                                {{ $t("genie.content_locales") }}
                            </TableCell>

                            <TableCell component="th" scope="col"/>
                        </TableRow>
                    </template>

                    <template #body>
                        <TableRow v-for="item in records.data" :key="item.id" :hoverable="true">
                            <TableCell>{{ item.label }}</TableCell>

                            <TableCell class="hidden lg:table-cell">
                                <div class="flex flex-wrap gap-xs">
                                    <Badge v-for="itemCategory in item.categories" :key="itemCategory.id" variant="info">
                                        {{ itemCategory.name }}
                                    </Badge>
                                </div>
                            </TableCell>

                            <TableCell class="hidden lg:table-cell">
                                {{ item.pages.map((page) => page.title).join(", ") }}
                            </TableCell>

                            <TableCell class="hidden md:table-cell">
                                <LocaleChips :locales="locales" :written="item.content_locales"/>
                            </TableCell>

                            <TableCell>
                                <AdminRowActions
                                    :edit-url="route('genie.admin.faqs.edit', {faq: item.id})"
                                    :delete-url="route('genie.admin.faqs.delete', {faq: item.id})"
                                    :delete-title="$t('genie.delete_faq')"
                                    :delete-description="$t('genie.delete_faq_confirm')"
                                />
                            </TableCell>
                        </TableRow>
                    </template>
                </Table>

                <NoResult v-if="!records.meta.total" class="py-md px-md"/>
            </Panel>

            <div v-if="records.meta.links.length > 3" class="mt-lg">
                <Pagination :meta="records.meta" :links="records.links"/>
            </div>
        </div>
    </div>
</template>
