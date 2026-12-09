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
    categories: {
        type: Array,
        default: () => [],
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
              question: {...props.record.question},
              answer: {...props.record.answer},
              categories: props.record.categories.map((category) => category.id),
              pages: props.record.pages.map((page) => page.value),
              position: props.record.position,
          }
        : {
              locale: ownLocale(props.locales),
              question: "",
              answer: "",
              categories: [],
              pages: [],
              position: null,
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
    attributes: ["question", "answer"],
    isEdit: () => isEdit.value,
    record: () => props.record,
    locales: () => props.locales,
    activeLocale: props.activeLocale,
});

const submit = () => {
    if (isCreate.value) {
        form.post(route("genie.admin.faqs.store"), {
            onError: (errors) => onError(errors, submit),
        });

        return;
    }

    form.put(route("genie.admin.faqs.update", {faq: props.record.id}), {
        preserveScroll: true,
        onError: (errors) => onError(errors, submit),
    });
};

const backToList = () => {
    router.get(route("genie.admin.faqs.index"));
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

const deleteFaq = () => {
    confirmation()
        .title($t("genie.delete_faq"))
        .description($t("genie.delete_faq_confirm"))
        .destructive()
        .onConfirm((dialog) => {
            dialog.isLoading(true);

            router.delete(route("genie.admin.faqs.delete", {faq: props.record.id}), {
                onFinish() {
                    dialog.reset();
                },
            });
        })
        .show();
};
</script>
<template>
    <Head :title="isCreate ? $t('genie.create_faq') : $t('genie.edit_faq')"/>

    <div class="w-full mx-auto row-py">
        <PageHeader :title="isCreate ? $t('genie.create_faq') : $t('genie.edit_faq')"/>

        <div class="row-px">
            <form method="post" @submit.prevent="submit">
                <Panel>
                    <template #title>{{ $t("general.details") }}</template>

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
                        class="mt-lg"
                    >
                        <template #actions>
                            <RecordTranslateButton
                                type="faq"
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
                            <label for="question">
                                {{ $t("genie.faq_question") }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <Input
                            v-model="fields.question"
                            :error="errorOf('question') !== undefined"
                            type="text"
                            id="question"
                            :autofocus="isCreate"
                        />

                        <template #footer>
                            <Error :message="errorOf('question')"/>
                        </template>
                    </VerticalGroup>

                    <VerticalGroup class="form-field mt-lg">
                        <template #title>
                            <label for="answer">
                                {{ $t("genie.faq_answer") }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <EditorClassic
                            :key="`answer-${isEdit ? currentLocale : 'create'}`"
                            :value="fields.answer"
                            @update="fields.answer = $event"
                            id="answer"
                            class="w-full"
                        />

                        <template #footer>
                            <Error :message="errorOf('answer')"/>
                        </template>
                    </VerticalGroup>
                </Panel>

                <Panel class="mt-lg">
                    <template #title>{{ $t("genie.faq_categories") }}</template>

                    <VerticalGroup class="form-field mt-lg">
                        <template #title>
                            <label for="categories">{{ $t("genie.faq_categories") }}</label>
                        </template>

                        <v-select
                            v-model="form.categories"
                            :options="categories"
                            :reduce="(category) => category.id"
                            label="name"
                            input-id="categories"
                            multiple
                            class="w-full"
                        />

                        <template #footer>
                            <Error :message="form.errors.categories"/>
                        </template>
                    </VerticalGroup>

                    <VerticalGroup class="form-field mt-lg">
                        <template #title>
                            <label for="pages">{{ $t("genie.faq_pages") }}</label>
                        </template>

                        <template #description>
                            {{ $t("genie.faq_pages_description") }}
                        </template>

                        <v-select
                            v-model="form.pages"
                            :options="pages"
                            :reduce="(page) => page.value"
                            label="title"
                            input-id="pages"
                            multiple
                            class="w-full"
                        />

                        <template #footer>
                            <Error :message="form.errors.pages"/>
                        </template>
                    </VerticalGroup>

                    <VerticalGroup class="form-field mt-lg">
                        <template #title>
                            <label for="position">{{ $t("genie.order") }}</label>
                        </template>

                        <template #description>
                            {{ $t("genie.order_description") }}
                        </template>

                        <Input v-model="form.position" type="number" min="0" id="position"/>

                        <template #footer>
                            <Error :message="form.errors.position"/>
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
                            @click="deleteFaq"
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
