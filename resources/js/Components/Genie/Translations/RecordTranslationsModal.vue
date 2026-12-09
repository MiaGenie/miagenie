<script setup>
import {computed, inject, ref, watch} from "vue";
import {useI18n} from "vue-i18n";
import useNotifications from "@/Composables/useNotifications";
import useTranslations from "@/Composables/Genie/useTranslations";
import DialogModal from "@/Components/Modal/DialogModal.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import Select from "@/Components/Form/Select.vue";
import VerticalGroup from "@/Components/Layout/VerticalGroup.vue";
import Flex from "@/Components/Layout/Flex.vue";
import Sparkles from "@/Icons/Sparkles.vue";
import X from "@/Icons/X.vue";

const {t: $t} = useI18n();

/**
 * Translate a record written per locale, around the locale tab the editor shows:
 * "translate to" sends the active locale's content into all or one other locale; "translate
 * from" fills the active locale from another locale that has content. Both read what is saved.
 */
const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    type: {
        type: String,
        required: true,
    },
    id: {
        type: String,
        required: true,
    },
    activeLocale: {
        type: String,
        required: true,
    },
    contentLocales: {
        type: Array,
        default: () => [],
    },
    locales: {
        type: Array,
        required: true,
    },
});

const emit = defineEmits(['close', 'translated']);

const ALL = 'all';

const confirmation = inject('confirmation');
const {notify} = useNotifications();
const {translateRecord} = useTranslations();

const target = ref(ALL);
const source = ref('');
const pending = ref(null);

const nameOf = (code) => {
    const locale = props.locales.find((item) => item.long === code);

    return locale ? `${locale.english} (${locale.long})` : code;
};

const otherLocales = computed(() => props.locales.filter((locale) => locale.long !== props.activeLocale));
const sourceLocales = computed(() => otherLocales.value.filter((locale) => props.contentLocales.includes(locale.long)));
const activeHasContent = computed(() => props.contentLocales.includes(props.activeLocale));
const isBusy = computed(() => pending.value !== null);

watch(() => props.show, (shown) => {
    if (shown) {
        target.value = ALL;
        source.value = sourceLocales.value[0]?.long ?? '';
    }
});

const run = (direction, from, to) => {
    pending.value = direction;

    translateRecord(props.type, props.id, from, to)
        .then((data) => {
            notify('success', data.message);
            emit('translated', data);
            emit('close');
        })
        .catch(() => {})
        .finally(() => {
            pending.value = null;
        });
};

/**
 * Ask before replacing content already written in any of the locales.
 */
const confirmOverwrite = (locales, onConfirm) => {
    const overwritten = locales.filter((locale) => props.contentLocales.includes(locale));

    if (overwritten.length === 0) {
        onConfirm();
        return;
    }

    confirmation()
        .title($t('genie.are_you_sure'))
        .description($t('genie.translate_record_overwrite', {locales: overwritten.map(nameOf).join(', ')}))
        .btnConfirmName($t('genie.translate'))
        .onConfirm((dialog) => {
            dialog.reset();
            onConfirm();
        })
        .show();
};

const translateTo = () => {
    const to = target.value === ALL ? otherLocales.value.map((locale) => locale.long) : [target.value];

    confirmOverwrite(to, () => run('to', props.activeLocale, to));
};

const translateFrom = () => {
    confirmOverwrite([props.activeLocale], () => run('from', source.value, [props.activeLocale]));
};
</script>
<template>
    <DialogModal
        :show="show"
        max-width="lg"
        :closeable="!isBusy"
        @close="emit('close')"
    >
        <template #header>
            {{ $t('genie.translations') }} — {{ nameOf(activeLocale) }}
        </template>

        <template #body>
            <VerticalGroup class="form-field">
                <template #title>
                    <label for="translate_to">{{ $t('genie.translate_record_to') }}</label>
                </template>

                <template #description>
                    {{ $t('genie.translate_record_to_hint', {locale: nameOf(activeLocale)}) }}
                </template>

                <p v-if="!activeHasContent" class="text-sm text-gray-500">
                    {{ $t('genie.translate_record_active_empty', {locale: nameOf(activeLocale)}) }}
                </p>

                <Flex v-else class="items-center gap-sm w-full" :responsive="false">
                    <Select v-model="target" id="translate_to" :disabled="isBusy">
                        <option :value="ALL">{{ $t('genie.translate_record_all') }}</option>
                        <option v-for="locale in otherLocales" :key="locale.long" :value="locale.long">
                            {{ locale.english }} ({{ locale.long }})
                        </option>
                    </Select>

                    <PrimaryButton
                        :is-loading="pending === 'to'"
                        :disabled="isBusy"
                        class="shrink-0"
                        @click="translateTo"
                    >
                        <template #icon>
                            <Sparkles/>
                        </template>
                        {{ $t('genie.translate') }}
                    </PrimaryButton>
                </Flex>
            </VerticalGroup>

            <VerticalGroup class="form-field mt-lg">
                <template #title>
                    <label for="translate_from">{{ $t('genie.translate_record_from') }}</label>
                </template>

                <template #description>
                    {{ $t('genie.translate_record_from_hint', {locale: nameOf(activeLocale)}) }}
                </template>

                <p v-if="sourceLocales.length === 0" class="text-sm text-gray-500">
                    {{ $t('genie.translate_record_no_sources') }}
                </p>

                <Flex v-else class="items-center gap-sm w-full" :responsive="false">
                    <Select v-model="source" id="translate_from" :disabled="isBusy">
                        <option v-for="locale in sourceLocales" :key="locale.long" :value="locale.long">
                            {{ locale.english }} ({{ locale.long }})
                        </option>
                    </Select>

                    <PrimaryButton
                        :is-loading="pending === 'from'"
                        :disabled="isBusy || !source"
                        class="shrink-0"
                        @click="translateFrom"
                    >
                        <template #icon>
                            <Sparkles/>
                        </template>
                        {{ $t('genie.translate') }}
                    </PrimaryButton>
                </Flex>
            </VerticalGroup>

            <p class="text-sm text-gray-500 mt-lg">{{ $t('genie.translate_record_ai_hint') }}</p>
        </template>

        <template #footer>
            <SecondaryButton :disabled="isBusy" @click="emit('close')">
                {{ $t('general.close') }}
                <template #icon>
                    <X/>
                </template>
            </SecondaryButton>
        </template>
    </DialogModal>
</template>
