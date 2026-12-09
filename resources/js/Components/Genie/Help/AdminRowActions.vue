<script setup>
import {inject} from "vue";
import {router} from "@inertiajs/vue3";
import {useI18n} from "vue-i18n";
import useRouter from "@/Composables/useRouter";
import Dropdown from "@/Components/Dropdown/Dropdown.vue";
import DropdownButton from "@/Components/Dropdown/DropdownButton.vue";
import DropdownItem from "@/Components/Dropdown/DropdownItem.vue";
import PureButton from "@/Components/Button/PureButton.vue";
import PureButtonLink from "@/Components/Button/PureButtonLink.vue";
import PencilSquare from "@/Icons/PencilSquare.vue";
import Trash from "@/Icons/Trash.vue";

const {t: $t} = useI18n();

/**
 * Edit and delete actions of an admin list row (FAQs, FAQ categories, welcome modals).
 */
const props = defineProps({
    editUrl: {
        type: String,
        required: true,
    },
    deleteUrl: {
        type: String,
        required: true,
    },
    deleteTitle: {
        type: String,
        required: true,
    },
    deleteDescription: {
        type: String,
        required: true,
    },
});

const confirmation = inject("confirmation");
const {onError} = useRouter();

const confirmDelete = () => {
    confirmation()
        .title(props.deleteTitle)
        .description(props.deleteDescription)
        .destructive()
        .onConfirm((dialog) => deleteAfterConfirmed(dialog))
        .show();
};

const deleteAfterConfirmed = (dialog) => {
    dialog.isLoading(true);

    router.delete(props.deleteUrl, {
        preserveScroll: true,
        onSuccess() {
            dialog.reset();
        },
        onError(errors) {
            onError(errors, () => deleteAfterConfirmed(dialog));
        },
        onFinish() {
            dialog.isLoading(false);
        },
    });
};
</script>
<template>
    <div>
        <div class="flex flex-row items-center justify-end gap-xs sm:hidden">
            <Dropdown placement="bottom-end">
                <template #trigger>
                    <DropdownButton/>
                </template>

                <template #content>
                    <DropdownItem :href="editUrl">
                        <template #icon>
                            <PencilSquare/>
                        </template>
                        {{ $t("general.edit") }}
                    </DropdownItem>

                    <DropdownItem @click="confirmDelete" as="button">
                        <template #icon>
                            <Trash class="text-red-500"/>
                        </template>
                        {{ $t("general.delete") }}
                    </DropdownItem>
                </template>
            </Dropdown>
        </div>

        <div class="flex-row items-center justify-end gap-lg hidden sm:flex">
            <PureButtonLink :href="editUrl" v-tooltip="$t('general.edit')">
                <PencilSquare/>
            </PureButtonLink>

            <PureButton @click="confirmDelete" v-tooltip="$t('general.delete')">
                <Trash class="text-red-500"/>
            </PureButton>
        </div>
    </div>
</template>
