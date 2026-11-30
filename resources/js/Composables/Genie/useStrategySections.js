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
 * The SectionCard variant of a section's lead field; a leading merged field is a plain card.
 */
export const sectionVariant = (field) => (!field.block || field.block === "merged" ? "card" : field.block);

export const fieldsOf = (group) => [group.lead, ...group.members];
