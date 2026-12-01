import { computed } from "vue";

const HEX = /^#[0-9a-f]{3,8}$/i;

/**
 * The props every strategy block takes, so `SchemaNode` can hand a node to whichever block draws it.
 */
export const blockProps = {
    schema: {
        type: Object,
        default: () => ({}),
    },
    modelValue: {
        default: null,
    },
    label: {
        type: String,
        default: "",
    },
    depth: {
        type: Number,
        default: 0,
    },
    readOnly: {
        type: Boolean,
        default: false,
    },
    /**
     * What the sub-field tree says about this node, shaped like the schema:
     * `{editable, block?, class?, properties?, items?}`. Absent means nothing is locked and
     * nothing is styled.
     */
    meta: {
        type: Object,
        default: null,
    },
    /**
     * Apply `editable` to structure only — no adding or removing items — and leave values alone.
     * The step review runs this way: it is where the customer corrects what the model wrote.
     */
    structureOnly: {
        type: Boolean,
        default: false,
    },
};

/**
 * Optional properties are emitted as a union with null, so the meaningful type is the one that
 * is not "null".
 */
export const typeOf = (schema) => {
    const type = schema?.type;

    return Array.isArray(type) ? type.find((entry) => entry !== "null") : type;
};

export const labelOf = (key, schema) => schema?.title || key.replace(/_/g, " ");

export const isHex = (value) => typeof value === "string" && HEX.test(value.trim());

const childTypes = (schema) => Object.values(schema?.properties ?? {}).map(typeOf);

const itemsAreObjects = (schema) => typeOf(schema?.items) === "object";

/**
 * The options a value is chosen from: a string's own, or the items' of a list of strings.
 */
export const enumOf = (schema) => {
    const options = typeOf(schema) === "array" ? schema?.items?.enum : schema?.enum;

    return (options ?? []).filter((option) => option !== null);
};

/**
 * The tones a block hands its children or items in turn when its node asks for `strategy-tone-multi`
 * (and a quadrant grid always): the SWOT colours first. Full class names, so Tailwind keeps them.
 */
export const TONES = [
    "strategy-tone-green",
    "strategy-tone-red",
    "strategy-tone-blue",
    "strategy-tone-orange",
    "strategy-tone-lilac",
    "strategy-tone-pink",
];

export const toneAt = (index) => TONES[index % TONES.length];

const tokensOf = (meta) => String(meta?.class ?? "").split(/\s+/).filter(Boolean);

/**
 * The node's own tone token, if it picked one.
 */
export const toneOf = (meta) => tokensOf(meta).find((token) => token.startsWith("strategy-tone-")) ?? "";

export const isMulti = (meta) => toneOf(meta) === "strategy-tone-multi";

/**
 * The tone of one child or item: its own when it picked one, otherwise the next of the rotation when
 * the block rotates, otherwise none (it keeps the accent around it).
 */
export const rotatedTone = (ownMeta, index, rotate) => {
    if (toneOf(ownMeta)) {
        return "";
    }

    return rotate ? toneAt(index) : "";
};

/**
 * The first text property of an object item, which stands in as its heading.
 */
export const headingKeyOf = (itemsSchema) => {
    return Object.keys(itemsSchema?.properties ?? {})
        .find((key) => typeOf(itemsSchema.properties[key]) === "string");
};

/**
 * The first text property with a fixed list of values, other than the heading: drawn as a badge.
 */
export const badgeKeyOf = (itemsSchema, except = null) => {
    return Object.keys(itemsSchema?.properties ?? {})
        .find((key) => key !== except
            && typeOf(itemsSchema.properties[key]) === "string"
            && (itemsSchema.properties[key].enum ?? []).length > 0);
};

/**
 * A badge is coloured by the value's place in its list: the lists run from most to least urgent, so
 * the first value is red, the second orange and the rest neutral.
 */
export const badgeTone = (schema, value) => {
    const position = (schema?.enum ?? []).indexOf(value);

    if (position === 0) {
        return "strategy-tone-red";
    }

    return position === 1 ? "strategy-tone-orange" : "strategy-tone-neutral";
};

export const initialOf = (value) => String(value ?? "").trim().charAt(0).toUpperCase();

/**
 * The layout a node is drawn with when its sub-field names none: the schema's shape decides.
 *
 * A value with a list of options is chosen from them. An object whose children are all booleans is
 * a multiple choice — the shape a CHECKBOX field compiles to now that its options live in the
 * sub-field tree — and one whose children are all objects reads best as a grid of cards rather
 * than a stack.
 */
export const inferBlock = (schema) => {
    const type = typeOf(schema);
    const children = childTypes(schema);

    // A value with options is chosen from them, all of them in view.
    if (enumOf(schema).length && (type === "string" || (type === "array" && !itemsAreObjects(schema)))) {
        return "options";
    }

    if (type === "object") {
        if (children.length > 0 && children.every((child) => child === "boolean")) {
            return "choices";
        }

        if (children.length > 1 && children.every((child) => child === "object")) {
            return "cards";
        }

        return "stack";
    }

    if (type === "array") {
        return typeOf(schema?.items) === "object" ? "numbered_cards" : "bullets";
    }

    if (type === "boolean") {
        return "checkbox";
    }

    return "text";
};

/**
 * Whether a block can draw this schema. The server only sends a block that fits the sub-field
 * tree (StrategyBlock::fits), but the schema the page gets is compiled separately, so it is
 * checked again rather than drawn wrong.
 */
export const fits = (block, schema) => {
    const type = typeOf(schema);
    const children = childTypes(schema);

    switch (block) {
        case "stack":
        case "cards":
            return type === "object";
        case "choices":
            return type === "object" && children.length > 0 && children.every((child) => child === "boolean");
        case "bullets":
            return type === "array" && !itemsAreObjects(schema);
        case "numbered_cards":
            return type === "array" && itemsAreObjects(schema);
        case "checkbox":
            return type === "boolean";
        case "text":
        case "hero":
            return !["object", "array", "boolean"].includes(type);
        case "quadrants":
        case "columns":
        case "collapsible":
            return type === "object";
        case "chips":
        case "tiles":
        case "highlights":
            return type === "array" && !itemsAreObjects(schema);
        case "swatches":
        case "accordion":
        case "timeline":
        case "tabs":
            return type === "array" && itemsAreObjects(schema);
        case "options":
        case "select":
            return enumOf(schema).length > 0
                && (type === "string" || (type === "array" && !itemsAreObjects(schema)));
        default:
            return false;
    }
};

export const resolveBlock = (schema, meta) => (fits(meta?.block, schema) ? meta.block : inferBlock(schema));

/**
 * Whether a block's node may be changed, and whether its shape may be.
 *
 * An unlocked page is the first condition of both: `readOnly` is the strategy being approved, or
 * some ancestor page-level lock, and nothing below it is editable regardless of the tree.
 */
const useSchemaNode = (props) => {
    const locked = computed(() => props.readOnly || (!props.structureOnly && props.meta?.editable === false));

    const structureLocked = computed(() => props.readOnly || props.meta?.editable === false);

    const childMeta = (key) => props.meta?.properties?.[key] ?? null;

    const itemMeta = (key) => props.meta?.items?.properties?.[key] ?? null;

    /**
     * Whether a value of an object item may not be changed: it follows its own sub-field's
     * `editable` flag on the strategy page, while the step review (`structureOnly`) leaves every
     * value editable.
     */
    const isItemValueLocked = (key) => props.readOnly || (!props.structureOnly && itemMeta(key)?.editable === false);

    return {
        locked,
        structureLocked,
        childMeta,
        itemMeta,
        isItemValueLocked,
    };
};

/**
 * The list a block of items draws, and the edits it sends up: every change emits the whole new list.
 */
export const useListItems = (props, emit) => {
    const list = computed(() => (Array.isArray(props.modelValue) ? props.modelValue : []));

    const updateItem = (index, value) => {
        const next = [...list.value];

        next[index] = value;

        emit("update:modelValue", next);
    };

    const removeItem = (index) => {
        emit("update:modelValue", list.value.filter((item, entry) => entry !== index));
    };

    const addItem = (blank) => {
        emit("update:modelValue", [...list.value, blank]);
    };

    return {
        list,
        updateItem,
        removeItem,
        addItem,
    };
};

export default useSchemaNode;
