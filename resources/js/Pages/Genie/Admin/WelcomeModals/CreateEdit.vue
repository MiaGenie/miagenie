<script setup>
import {inject} from "vue";
import {Head, router, useForm} from "@inertiajs/vue3";
import {useI18n} from "vue-i18n";
import useRouter from "@/Composables/useRouter";
import usePageMode from "@/Composables/usePageMode";
import useLocaleContent, {ownLocale} from "@/Composables/Genie/useLocaleContent";
import AdminLayout from "@/Layouts/Admin.vue";
import DangerButton from "@/Components/Button/DangerButton.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import PageHeader from "@/Components/DataDisplay/PageHeader.vue";
import Error from "@/Components/Form/Error.vue";
import Input from "@/Components/Form/Input.vue";
import Select from "@/Components/Form/Select.vue";
import LabelSuffix from "@/Components/Form/LabelSuffix.vue";
import VerticalGroup from "@/Components/Layout/VerticalGroup.vue";
import Panel from "@/Components/Surface/Panel.vue";
import EditorClassic from "@/Components/Package/EditorClassic.vue";
import LocaleSelect from "@/Components/Genie/Translations/LocaleSelect.vue";
import LocaleTabs from "@/Components/Genie/Translations/LocaleTabs.vue";
import RecordTranslateButton from "@/Components/Genie/Translations/RecordTranslateButton.vue";
import Save from "@/Icons/Genie/Save.vue";
import Trash from "@/Icons/Trash.vue";
import X from "@/Icons/X.vue";

defineOptions({layout: AdminLayout});

const {t: $t} = useI18n();

const props = defineProps({
    mode: {
        type: String,
        default: "create",
    },
    record: {
        type: Object,
        default: null,
    },
    pages: {
        type: Array,
        default: () => [],
    },
    locales: {
        type: Array,
        default: () => [],
    },
    activeLocale: {
        type: String,
        default: null,
    },
});

const {isCreate, isEdit} = usePageMode();
const {onError} = useRouter();
const confirmation = inject("confirmation");

const form = useForm(
    isEdit.value
        ? {
              page: props.record.page,
              title: {...props.record.title},
              content: {...props.record.content},
          }
        : {
              locale: ownLocale(props.locales),
              page: props.pages.find((page) => !page.taken)?.value ?? "",
              title: "",
              content: "",
          },
);

const {
    currentLocale,
    contentLocales,
    filledLocales,
    erroredLocales,
    fields,
    errorOf,
    applyTranslations,
} = useLocaleContent({
    form,
    attributes: ["title", "content"],
    isEdit: () => isEdit.value,
    record: () => props.record,
    locales: () => props.locales,
    activeLocale: props.activeLocale,
});

const submit = () => {
    if (isCreate.value) {
        form.post(route("genie.admin.welcome_modals.store"), {
            onError: (errors) => onError(errors, submit),
        });

        return;
    }

    form.put(route("genie.admin.welcome_modals.update", {welcome_modal: props.record.id}), {
        preserveScroll: true,
        onError: (errors) => onError(errors, submit),
    });
};

const backToList = () => {
    router.get(route("genie.admin.welcome_modals.index"));
};

const attemptClose = () => {
    if (!form.isDirty) {
        backToList();
        return;
    }

    confirmation()
        .title($t("genie.are_you_sure"))
        .description($t("genie.unsaved_will_lost"))
        .btnConfirmName($t("genie.discard"))
        .onConfirm((dialog) => {
            dialog.reset();
            backToList();
        })
        .show();
};

const deleteWelcomeModal = () => {
    confirmation()
        .title($t("genie.delete_welcome_modal"))
        .description($t("genie.delete_welcome_modal_confirm"))
        .destructive()
        .onConfirm((dialog) => {
            dialog.isLoading(true);

            router.delete(route("genie.admin.welcome_modals.delete", {welcome_modal: props.record.id}), {
                onFinish() {
                    dialog.reset();
                },
            });
        })
        .show();
};
</script>
<template>
    <Head :title="isCreate ? $t('genie.create_welcome_modal') : $t('genie.edit_welcome_modal')"/>

    <div class="w-full mx-auto row-py">
        <PageHeader :title="isCreate ? $t('genie.create_welcome_modal') : $t('genie.edit_welcome_modal')"/>

        <div class="row-px">
            <form method="post" @submit.prevent="submit">
                <Panel>
                    <template #title>{{ $t("general.details") }}</template>

                    <VerticalGroup class="form-field mt-lg">
                        <template #title>
                            <label for="page">
                                {{ $t("genie.welcome_modal_page") }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <Select v-model="form.page" :error="form.errors.page !== undefined" id="page">
                            <option
                                v-for="page in pages"
                                :key="page.value"
                                :value="page.value"
                                :disabled="page.taken"
                            >
                                {{ page.title }}<template v-if="page.taken"> — {{ $t("genie.welcome_modal_page_taken") }}</template>
                            </option>
                        </Select>

                        <template #footer>
                            <Error :message="form.errors.page"/>
                        </template>
                    </VerticalGroup>

                    <VerticalGroup v-if="isCreate" class="form-field mt-lg">
                        <template #title>
                            <label for="locale">
                                {{ $t("genie.language") }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <LocaleSelect
                            v-model="form.locale"
                            :locales="locales"
                            :error="form.errors.locale !== undefined"
                            id="locale"
                        />

                        <template #footer>
                            <Error :message="form.errors.locale"/>
                        </template>
                    </VerticalGroup>

                    <LocaleTabs
                        v-else
                        v-model="currentLocale"
                        :locales="locales"
                        :filled="filledLocales"
                        :errored="erroredLocales"
                        class="mt-xl"
                    >
                        <template #actions>
                            <RecordTranslateButton
                                type="welcome_modal"
                                :id="record.id"
                                :active-locale="currentLocale"
                                :content-locales="contentLocales"
                                :locales="locales"
                                :disabled="form.isDirty"
                                @translated="applyTranslations"
                            />
                        </template>
                    </LocaleTabs>

                    <VerticalGroup class="form-field mt-lg">
                        <template #title>
                            <label for="title">
                                {{ $t("genie.welcome_modal_title") }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <Input
                            v-model="fields.title"
                            :error="errorOf('title') !== undefined"
                            type="text"
                            id="title"
                        />

                        <template #footer>
                            <Error :message="errorOf('title')"/>
                        </template>
                    </VerticalGroup>

                    <VerticalGroup class="form-field mt-lg">
                        <template #title>
                            <label for="content">
                                {{ $t("genie.welcome_modal_content") }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <EditorClassic
                            :key="`content-${isEdit ? currentLocale : 'create'}`"
                            :value="fields.content"
                            @update="fields.content = $event"
                            id="content"
                            class="w-full"
                        />

                        <template #footer>
                            <Error :message="errorOf('content')"/>
                        </template>
                    </VerticalGroup>
                </Panel>

                <div class="flex flex-row items-center justify-between mt-lg">
                    <div class="flex gap-6">
                        <PrimaryButton
                            type="submit"
                            :isLoading="form.processing"
                            :disabled="form.processing"
                            :hidden-text-on-small-screen="true"
                        >
                            {{ isCreate ? $t("general.create") : $t("general.update") }}
                            <template #icon>
                                <Save/>
                            </template>
                        </PrimaryButton>

                        <SecondaryButton
                            @click="attemptClose"
                            type="button"
                            :disabled="form.processing"
                            :hidden-text-on-small-screen="true"
                        >
                            {{ $t("general.close") }}
                            <template #icon>
                                <X/>
                            </template>
                        </SecondaryButton>
                    </div>

                    <div v-if="isEdit">
                        <DangerButton
                            @click="deleteWelcomeModal"
                            :disabled="form.processing"
                            :hidden-text-on-small-screen="true"
                        >
                            {{ $t("general.delete") }}
                            <template #icon>
                                <Trash/>
                            </template>
                        </DangerButton>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
