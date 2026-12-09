import {computed, reactive, ref, watch} from "vue";
import {usePage} from "@inertiajs/vue3";

/**
 * The admin's own locale when it is configured, else the first configured one: what a create
 * form for per-locale content starts on.
 *
 * @param {Array<Object>} locales the configured locales ({long, english, …})
 */
export const ownLocale = (locales) => {
    const own = usePage().props.mixpost?.settings?.locale;
    const codes = locales.map((locale) => locale.long);

    return codes.includes(own) ? own : codes[0];
};

/**
 * Admin forms for content written per locale (FAQs, FAQ categories, welcome modals).
 *
 * The create form writes one locale, picked with `form.locale`; each attribute is a plain text.
 * The edit form holds each attribute as `{locale: text}` and shows one locale tab at a time.
 *
 * @param {Object} options
 * @param {Object} options.form the page's useForm()
 * @param {Array<string>} options.attributes the form's translatable attributes
 * @param {Function} options.isEdit getter: whether the page edits a saved record
 * @param {Function} options.record getter of the record prop (null when creating)
 * @param {Function} options.locales getter of the configured locales
 * @param {string|null} options.activeLocale the tab the edit page opens on
 */
const useLocaleContent = ({form, attributes, isEdit, record, locales, activeLocale = null}) => {
    const currentLocale = ref(activeLocale ?? ownLocale(locales()));

    /**
     * The locales the saved record is written in: what translation can read from.
     */
    const contentLocales = ref([...(record()?.content_locales ?? [])]);

    watch(() => record()?.content_locales, (value) => {
        contentLocales.value = [...(value ?? [])];
    });

    const hasText = (value) => typeof value === 'string'
        && value.replace(/<(?!img)[^>]*>/g, '').replace(/&nbsp;|\s/g, '') !== '';

    /**
     * The locales the form currently has any text in, for the tab markers.
     */
    const filledLocales = computed(() => locales()
        .map((locale) => locale.long)
        .filter((locale) => attributes.some((attribute) => hasText(form[attribute]?.[locale]))));

    const erroredLocales = computed(() => locales()
        .map((locale) => locale.long)
        .filter((locale) => attributes.some((attribute) => form.errors[`${attribute}.${locale}`])));

    /**
     * A v-model for an attribute: the plain text when creating, the shown locale's text when
     * editing.
     */
    const field = (attribute) => computed({
        get: () => (isEdit() ? form[attribute]?.[currentLocale.value] : form[attribute]) ?? '',
        set: (value) => {
            if (isEdit()) {
                form[attribute] = {...form[attribute], [currentLocale.value]: value};
            } else {
                form[attribute] = value;
            }
        },
    });

    /**
     * Every attribute's v-model, e.g. `v-model="fields.question"`.
     */
    const fields = reactive(Object.fromEntries(attributes.map((attribute) => [attribute, field(attribute)])));

    /**
     * The error of an attribute in the shown locale, or of the attribute as a whole.
     */
    const errorOf = (attribute) => form.errors[`${attribute}.${currentLocale.value}`] ?? form.errors[attribute];

    /**
     * Take the translations the server stored as the form's saved state.
     */
    const applyTranslations = (data) => {
        attributes.forEach((attribute) => {
            form[attribute] = {...(data.translations[attribute] ?? {})};
        });

        form.defaults();
        contentLocales.value = [...(data.content_locales ?? [])];
    };

    return {
        currentLocale,
        contentLocales,
        filledLocales,
        erroredLocales,
        fields,
        errorOf,
        applyTranslations,
    };
};

export default useLocaleContent;
