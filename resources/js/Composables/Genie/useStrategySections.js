/**
 * Folds strategy fields into the sections the strategy pages draw: a field whose `block` is
 * `merged` (StrategySection::MERGED) joins the section before it instead of opening its own, so
 * several fields can read as one card. A merged field with nothing before it leads its own section.
 *
 * @returns {Array<{lead: Object, members: Array<Object>}>}
 */
export const groupSections = (fields) => {
    return fields.reduce((groups, field) => {
        if (field.block === "merged" && groups.length) {
            groups[groups.length - 1].members.push(field);

            return groups;
        }

        groups.push({lead: field, members: []});

        return groups;
    }, []);
};

/**
 * The top-level entries of the strategy presentation: sections, and the groups headed by visual
 * fields (`is_group`, FormFieldType::isHeading()).
 *
 * A heading opens a group, and the fields right after it whose `block` is `grouped`
 * (StrategySection::GROUPED) become its sections; a `merged` field joins the last section, inside a
 * group or not. Any other field closes the group. A grouped field with no heading before it is a
 * plain section, and a heading with neither sections nor a description is left out.
 *
 * @returns {Array<{kind: 'section', section: {lead: Object, members: Array<Object>}}
 *     | {kind: 'group', heading: Object, layout: string, sections: Array<{lead: Object, members: Array<Object>}>}>}
 */
export const groupEntries = (fields) => {
    const entries = [];
    let group = null;

    const lastSection = () => {
        if (group) {
            return group.sections[group.sections.length - 1] ?? null;
        }

        const last = entries[entries.length - 1];

        return last?.kind === "section" ? last.section : null;
    };

    for (const field of fields) {
        if (field.is_group) {
            group = {kind: "group", heading: field, layout: field.block || "stack", sections: []};
            entries.push(group);

            continue;
        }

        if (field.block === "merged" && lastSection()) {
            lastSection().members.push(field);

            continue;
        }

        if (group && (field.block === "grouped" || field.block === "merged")) {
            group.sections.push({lead: field, members: []});

            continue;
        }

        group = null;
        entries.push({kind: "section", section: {lead: field, members: []}});
    }

    return entries.filter((entry) => {
        return entry.kind === "section" || entry.sections.length > 0 || Boolean(entry.heading.description);
    });
};

/**
 * The SectionCard variant of a section's lead field; a leading merged field, and a grouped one, is
 * a plain card.
 */
export const sectionVariant = (field) => {
    return !field.block || field.block === "merged" || field.block === "grouped" ? "card" : field.block;
};

export const fieldsOf = (group) => [group.lead, ...group.members];

/**
 * Every field an entry draws, so the page can tell whether any of them was edited.
 */
export const entryFields = (entry) => {
    if (entry.kind === "section") {
        return fieldsOf(entry.section);
    }

    return entry.sections.flatMap(fieldsOf);
};

/**
 * The field an entry is named and anchored by.
 */
export const entryField = (entry) => (entry.kind === "section" ? entry.section.lead : entry.heading);

/**
 * Whether the presentation draws a field's title: its "Show Title" switch (`display_title`), on
 * unless set off. The step review always shows titles.
 */
export const showsTitle = (field) => field?.display_title == null || Boolean(Number(field.display_title));
