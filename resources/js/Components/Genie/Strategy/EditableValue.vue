<script setup>
import { computed, nextTick, ref } from "vue";

const props = defineProps({
    modelValue: {
        default: "",
    },
    multiline: {
        type: Boolean,
        default: true,
    },
    placeholder: {
        type: String,
        default: "",
    },
    readOnly: {
        type: Boolean,
        default: false,
    },
    /**
     * A fixed list of allowed values renders as a segmented control instead of free text.
     */
    options: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(["update:modelValue"]);

const editing = ref(false);
const draft = ref("");
const input = ref(null);

const value = computed(() => props.modelValue ?? "");

/**
 * What the paragraph holds. While editing it is invisible but still sizes the cell the textarea
 * lies in, so it follows the draft.
 */
const shown = computed(() => (editing.value ? draft.value : String(value.value)));

/**
 * The character the click landed on, or the end. A long value is edited at its full height, so a
 * caret left at the end could be off screen and scroll the page on the first keystroke.
 */
const caretFor = (event) => {
    const { clientX, clientY, currentTarget } = event;
    const position = document.caretPositionFromPoint?.(clientX, clientY);
    const range = position ? null : document.caretRangeFromPoint?.(clientX, clientY);
    const node = position?.offsetNode ?? range?.startContainer;

    return node && currentTarget.contains(node) && node.textContent === String(value.value)
        ? (position?.offset ?? range.startOffset)
        : String(value.value).length;
};

const open = async (event) => {
    if (props.readOnly || props.options.length) {
        return;
    }

    const caret = caretFor(event);

    draft.value = String(value.value);
    editing.value = true;

    await nextTick();

    input.value?.focus({ preventScroll: true });
    input.value?.setSelectionRange(caret, caret);
};

/**
 * A single-line value is edited in a textarea too, so that it wraps, but takes no line breaks.
 */
const type = (event) => {
    draft.value = props.multiline
        ? event.target.value
        : event.target.value.replace(/[\r\n]+/g, " ");
};

const save = () => {
    editing.value = false;

    if (draft.value !== String(value.value)) {
        emit("update:modelValue", draft.value);
    }
};

const cancel = () => {
    draft.value = String(value.value);
    editing.value = false;
};

const onKeydown = (event) => {
    if (event.key === "Escape") {
        cancel();
        return;
    }

    if (event.key === "Enter" && (!props.multiline || !event.shiftKey)) {
        event.preventDefault();
        save();
    }
};

const choose = (option) => {
    if (props.readOnly) {
        return;
    }

    emit("update:modelValue", option);
};
</script>
<style scoped>
/* The paragraph and the textarea over it must lay the same text out the same way. */
.editable-layer {
    grid-area: 1 / 1;
    min-width: 0;
    white-space: pre-wrap;
    overflow-wrap: break-word;
}

.editable-input {
    width: 100%;
    height: 100%;
    margin: 0;
    border: 0;
    padding: 0 0.25rem;
    font: inherit;
    letter-spacing: inherit;
    color: inherit;
    resize: none;
    overflow: hidden;
}
</style>
<template>
    <div>
        <div v-if="options.length" class="flex flex-wrap gap-1">
            <button
                v-for="option in options"
                :key="option"
                type="button"
                :disabled="readOnly"
                :class="[
                    'rounded-full border px-2.5 py-0.5 text-xs font-medium transition-colors',
                    option === value
                        ? 'border-(--strategy-accent) bg-(--strategy-accent) text-(--strategy-accent-context)'
                        : 'border-stone-600 bg-white text-gray-500 hover:border-primary-200 disabled:hover:border-stone-600',
                ]"
                @click="choose(option)"
            >
                {{ option }}
            </button>
        </div>

        <!--
            The paragraph always holds the cell open and the textarea lies over it, so the editor is
            exactly the size of the text and nothing around it moves.
        -->
        <div v-else class="-mx-1 mb-2 grid grid-cols-1">
            <p
                :class="[
                    'editable-layer mb-0 rounded-lg px-1',
                    editing ? 'invisible' : 'transition-colors',
                    editing || readOnly ? '' : 'cursor-text hover:bg-stone-400',
                ]"
                @click="open"
            >
                <!-- the zero-width space gives a trailing line break the line the textarea shows -->
                <span v-if="shown.length">{{ shown }}<template v-if="editing">&#8203;</template></span>
                <span v-else class="text-xs italic text-gray-400">{{ placeholder || "—" }}</span>
            </p>

            <textarea
                v-if="editing"
                ref="input"
                rows="1"
                :value="draft"
                :placeholder="placeholder || '—'"
                class="editable-layer editable-input rounded-lg bg-primary-50 outline-none placeholder:text-xs placeholder:italic placeholder:text-gray-400 focus:ring-2 focus:ring-primary-200"
                @input="type"
                @blur="save"
                @keydown="onKeydown"
            ></textarea>
        </div>
    </div>
</template>
