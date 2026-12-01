<script setup>
import {computed} from "vue";
import Dropdown from "@/Components/Dropdown/Dropdown.vue";
import OptionMenu from "@/Components/Genie/Strategy/Blocks/Parts/OptionMenu.vue";
import AddOptionButton from "@/Components/Genie/Strategy/Blocks/Parts/AddOptionButton.vue";
import ChevronDown from "@/Icons/ChevronDown.vue";
import X from "@/Icons/X.vue";

/**
 * A value chosen from a fixed list of options (a sub-field's `enum_values`), never typed: one value,
 * or several when `multiple`.
 *
 * `pills` shows every option and a click chooses it (or, with several, switches it on and off);
 * `list` shows only what is chosen and offers the options in a dropdown. Locked, it shows only what
 * is chosen. A stored value that is not an option is still shown and kept; it is just never offered.
 */
const props = defineProps({
    modelValue: {
        default: null,
    },
    options: {
        type: Array,
        default: () => [],
    },
    multiple: {
        type: Boolean,
        default: false,
    },
    mode: {
        type: String,
        default: 'pills',
    },
    readOnly: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const single = computed(() => (typeof props.modelValue === 'string' ? props.modelValue : ''));

const chosen = computed(() => {
    if (props.multiple) {
        return Array.isArray(props.modelValue) ? props.modelValue.filter((value) => typeof value === 'string') : [];
    }

    return single.value ? [single.value] : [];
});

/**
 * The pills: every option, after any chosen value that is not one so it still shows.
 */
const pills = computed(() => [
    ...chosen.value.filter((value) => !props.options.includes(value)),
    ...props.options,
]);

const remaining = computed(() => props.options.filter((option) => !chosen.value.includes(option)));

const isChosen = (option) => chosen.value.includes(option);

const choose = (option) => {
    if (props.readOnly) {
        return;
    }

    if (!props.multiple) {
        if (option !== single.value) {
            emit('update:modelValue', option);
        }

        return;
    }

    emit('update:modelValue', isChosen(option)
        ? chosen.value.filter((value) => value !== option)
        : [...chosen.value, option]);
};

const remove = (option) => emit('update:modelValue', chosen.value.filter((value) => value !== option));
</script>
<template>
    <div>
        <!-- Locked: only what is chosen. -->
        <div v-if="readOnly" class="flex flex-wrap items-center gap-1">
            <template v-if="chosen.length">
                <span
                    v-for="value in chosen"
                    :key="value"
                    :class="mode === 'list' && !multiple
                        ? ''
                        : 'rounded-full bg-(--strategy-accent-soft) px-2.5 py-0.5 text-xs font-medium text-(--strategy-accent)'"
                >
                    {{ value }}
                </span>
            </template>
            <span v-else class="text-xs italic text-gray-400">—</span>
        </div>

        <!-- Pills: every option in view. -->
        <div v-else-if="mode === 'pills'" class="flex flex-wrap gap-1">
            <button
                v-for="option in pills"
                :key="option"
                type="button"
                :aria-pressed="isChosen(option)"
                :class="[
                    'rounded-full border px-2.5 py-0.5 text-xs font-medium transition-colors',
                    isChosen(option)
                        ? 'border-(--strategy-accent) bg-(--strategy-accent) text-(--strategy-accent-context)'
                        : 'border-stone-600 bg-white text-gray-500 hover:border-primary-200',
                ]"
                @click="choose(option)"
            >
                {{ option }}
            </button>
        </div>

        <!-- Dropdown, one value: the value opens the list. -->
        <Dropdown
            v-else-if="!multiple"
            placement="bottom-start"
            width-classes="w-64"
            :content-classes="['bg-white']"
        >
            <template #trigger>
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg px-1 text-left [text-transform:inherit] ring-1 ring-transparent transition-colors ring-inset hover:bg-(--strategy-editable-hover) hover:ring-(--strategy-editable-ring)"
                >
                    <span v-if="single" class="break-words">{{ single }}</span>
                    <span v-else class="text-xs italic text-gray-400">—</span>
                    <ChevronDown class="!h-[1.1em] !w-[1.1em] shrink-0 opacity-60"/>
                </button>
            </template>

            <template #content>
                <OptionMenu :options="options" :chosen="chosen" @pick="choose"/>
            </template>
        </Dropdown>

        <!-- Dropdown, several values: the chosen ones, and the rest to add. -->
        <div v-else class="flex flex-wrap items-center gap-1.5">
            <span
                v-for="value in chosen"
                :key="value"
                class="inline-flex items-center gap-0.5 rounded-full bg-(--strategy-accent-soft) px-2.5 py-0.5 text-xs font-medium text-(--strategy-accent)"
            >
                {{ value }}
                <button type="button" class="hover:text-red-600" @click="remove(value)">
                    <X class="!h-3 !w-3"/>
                </button>
            </span>

            <AddOptionButton :options="remaining" @pick="choose"/>
        </div>
    </div>
</template>
