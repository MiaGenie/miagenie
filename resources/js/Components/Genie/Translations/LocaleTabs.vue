<script setup>
import {useI18n} from "vue-i18n";
import Tabs from "@/Components/Navigation/Tabs.vue";
import Tab from "@/Components/Navigation/Tab.vue";

const {t: $t} = useI18n();

/**
 * One tab per configured locale for an edit form whose content is written per locale. A tab is
 * marked when the form has text in that locale, and red when one of its fields has an error.
 */
defineProps({
    modelValue: {
        type: String,
        required: true,
    },
    locales: {
        type: Array,
        required: true,
    },
    filled: {
        type: Array,
        default: () => [],
    },
    errored: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['update:modelValue']);
</script>
<template>
    <div class="flex items-end justify-between gap-md">
        <Tabs>
            <Tab
                v-for="locale in locales"
                :key="locale.long"
                :active="modelValue === locale.long"
                v-tooltip="filled.includes(locale.long) ? $t('genie.locale_written') : $t('genie.locale_missing')"
                @click="emit('update:modelValue', locale.long)"
            >
                <span
                    :class="{
                        'bg-red-500': errored.includes(locale.long),
                        'bg-lime-500': !errored.includes(locale.long) && filled.includes(locale.long),
                        'bg-gray-300': !errored.includes(locale.long) && !filled.includes(locale.long),
                    }"
                    class="inline-block w-2 h-2 rounded-full mr-xs rtl:mr-0 rtl:ml-xs"
                    aria-hidden="true"
                />
                {{ locale.english }}
            </Tab>
        </Tabs>

        <div v-if="$slots.actions" class="shrink-0 pb-xs">
            <slot name="actions"/>
        </div>
    </div>
</template>
