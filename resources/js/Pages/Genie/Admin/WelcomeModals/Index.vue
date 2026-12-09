<script setup>
import {useI18n} from "vue-i18n";
import {Head, router} from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/Admin.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import PageHeader from "@/Components/DataDisplay/PageHeader.vue";
import Table from "@/Components/DataDisplay/Table.vue";
import TableRow from "@/Components/DataDisplay/TableRow.vue";
import TableCell from "@/Components/DataDisplay/TableCell.vue";
import Pagination from "@/Components/Navigation/Pagination.vue";
import Panel from "@/Components/Surface/Panel.vue";
import NoResult from "@/Components/Util/NoResult.vue";
import AdminRowActions from "@/Components/Genie/Help/AdminRowActions.vue";
import LocaleChips from "@/Components/Genie/Translations/LocaleChips.vue";
import Plus from "@/Icons/Plus.vue";

defineOptions({layout: AdminLayout});

const {t: $t} = useI18n();

defineProps({
    records: {
        type: Object,
        default: () => ({}),
    },
    locales: {
        type: Array,
        default: () => [],
    },
});

const createWelcomeModal = () => {
    router.get(route("genie.admin.welcome_modals.create"));
};
</script>
<template>
    <Head :title="$t('genie.welcome_modals')"/>

    <div class="w-full mx-auto row-py">
        <PageHeader :title="$t('genie.welcome_modals')"/>

        <div class="w-full row-px row-mb mt-lg">
            <PrimaryButton @click="createWelcomeModal" :hiddenTextOnSmallScreen="true" size="sm">
                <template #icon>
                    <Plus/>
                </template>
                {{ $t("genie.create_welcome_modal") }}
            </PrimaryButton>
        </div>

        <div class="w-full row-px">
            <Panel :with-padding="false" class="mt-lg">
                <Table>
                    <template #head>
                        <TableRow>
                            <TableCell component="th" scope="col">
                                {{ $t("genie.welcome_modal_title") }}
                            </TableCell>

                            <TableCell component="th" scope="col" class="hidden lg:table-cell">
                                {{ $t("genie.welcome_modal_page") }}
                            </TableCell>

                            <TableCell component="th" scope="col" class="hidden lg:table-cell">
                                {{ $t("genie.welcome_modal_views") }}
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

                            <TableCell class="hidden lg:table-cell">{{ item.page_title }}</TableCell>

                            <TableCell class="hidden lg:table-cell">{{ item.views_count }}</TableCell>

                            <TableCell class="hidden md:table-cell">
                                <LocaleChips :locales="locales" :written="item.content_locales"/>
                            </TableCell>

                            <TableCell>
                                <AdminRowActions
                                    :edit-url="route('genie.admin.welcome_modals.edit', {welcome_modal: item.id})"
                                    :delete-url="route('genie.admin.welcome_modals.delete', {welcome_modal: item.id})"
                                    :delete-title="$t('genie.delete_welcome_modal')"
                                    :delete-description="$t('genie.delete_welcome_modal_confirm')"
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
