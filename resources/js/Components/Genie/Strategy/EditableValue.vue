<script setup>
import { computed, nextTick, ref } from "vue";
import OptionPicker from "@/Components/Genie/Strategy/OptionPicker.vue";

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
     * A fixed list of allowed values: the value is then chosen from them (OptionPicker), never typed.
     */
    options: {
        type: Array,
        default: () => [],
    },
    /**
     * How the options are offered: `pills` (all in view) or `list` (a dropdown).
     */
    choice: {
        type: String,
        default: "pills",
    },
    /**
     * Drawn inside something small, such as a chip: no padding around the text and no offset to
     * line it up with the paragraphs around it.
     */
    inline: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["update:modelValue"]);

const editing = ref(false);
const draft = ref("");
const input = ref(null);

const value = computed(() => props.modelValue ?? "");

/**
 * The value as a textarea holds it. A textarea reads every line break as a line feed, so a stored
 * CRLF would otherwise put the caret one character off per line, and read as an edit when the
 * editor is closed unchanged.
 */
const text = computed(() => String(value.value).replace(/\r\n?/g, "\n"));

/**
 * What the paragraph holds. While editing it is invisible but still sizes the cell the textarea
 * lies in, so it follows the draft.
 */
const shown = computed(() => (editing.value ? draft.value : text.value));

/**
 * The character the click landed on, or the end. A long value is edited at its full height, so a
 * caret left at the end could be off screen and scroll the page on the first keystroke.
 */
const caretFor = (event) => {
    const { clientX, clientY, currentTarget } = event;
    const position = document.caretPositionFromPoint?.(clientX, clientY);
    const range = position ? null : document.caretRangeFromPoint?.(clientX, clientY);
    const node = position?.offsetNode ?? range?.startContainer;
    const offset = position?.offset ?? range?.startOffset;

    if (!node || !currentTarget.contains(node) || currentTarget.textContent !== text.value) {
        return text.value.length;
    }

    // Counted as the text before the point: some browsers answer a click beside the text with the
    // span or paragraph around it, whose offset is a child index rather than a character.
    const before = document.createRange();

    before.setStart(currentTarget, 0);
    before.setEnd(node, offset);

    return before.toString().length;
};

const open = async (event) => {
    if (props.readOnly || props.options.length) {
        return;
    }

    const caret = caretFor(event);

    draft.value = text.value;
    editing.value = true;

    await nextTick();

    input.value?.focus({ preventScroll: true });
    input.value?.setSelectionRange(caret, caret);
};

/**
 * A single-line value is edited in a textarea too, so that it wraps, but takes no line breaks: a
 * pasted one becomes a space. The field is corrected in place, with the caret where the paste left
 * it, since a value Vue had to write back would send the caret to the end.
 */
const type = (event) => {
    const field = event.target;

    if (!props.multiline && /[\r\n]/.test(field.value)) {
        const caret = field.value.slice(0, field.selectionStart).replace(/[\r\n]+/g, " ").length;

        field.value = field.value.replace(/[\r\n]+/g, " ");
        field.setSelectionRange(caret, caret);
    }

    draft.value = field.value;
};

const save = () => {
    editing.value = false;

    if (draft.value !== text.value) {
        emit("update:modelValue", draft.value);
    }
};

const cancel = () => {
    draft.value = text.value;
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
    padding: 0.25rem;
    font: inherit;
    letter-spacing: inherit;
    color: inherit;
    resize: none;
    overflow: hidden;
}

/* Matches the paragraph when inline (no padding), so the text does not move when editing starts. */
.editable-input-inline {
    padding: 0;
}
</style>
<template>
    <div>
        <OptionPicker
            v-if="options.length"
            :model-value="modelValue"
            :options="options"
            :mode="choice"
            :read-only="readOnly"
            @update:model-value="emit('update:modelValue', $event)"
        />

        <!--
            The paragraph always holds the cell open and the textarea lies over it, so the editor is
            exactly the size of the text and nothing around it moves.
        -->
        <div v-else :class="['grid grid-cols-1', inline ? '' : '-mx-1 -mt-1 mb-1']">
            <p
                :class="[
                    'editable-layer mb-0 rounded-lg',
                    inline ? '' : 'px-1 py-1',
                    editing ? 'invisible' : 'transition-colors',
                    editing || readOnly ? '' : 'cursor-text ring-1 ring-inset ring-transparent hover:bg-(--strategy-editable-hover) hover:ring-(--strategy-editable-ring)',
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
                :class="[
                    'editable-layer editable-input rounded-lg bg-primary-50 outline-none placeholder:text-xs placeholder:italic placeholder:text-gray-400 focus:ring-2 focus:ring-primary-200',
                    inline ? 'editable-input-inline' : '',
                ]"
                @input="type"
                @blur="save"
                @keydown="onKeydown"
            ></textarea>
        </div>
    </div>
</template>
