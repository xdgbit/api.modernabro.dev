<script setup>
import axios from 'axios'
import {
    Eye,
    Pencil,
    Trash2,
} from 'lucide-vue-next'

import ServiceCategoryPanel from './ServiceCategoryPanel.vue'
import Swal from "sweetalert2";

const props = defineProps({
    params: {
        type: Object,
        required: true,
    },
})


/*
|--------------------------------------------------------------------------
| Category
|--------------------------------------------------------------------------
*/

const category = props.params.data

const categoryId = category?.id


/*
|--------------------------------------------------------------------------
| Refresh Grid
|--------------------------------------------------------------------------
*/

function refreshGrid()
{
    props.params.refresh?.()
}


/*
|--------------------------------------------------------------------------
| Open Panel
|--------------------------------------------------------------------------
*/

function openPanel({
                       categoryId,
                       readOnly = false,
                       title,
                   })
{
    window.JsPanelV4({

        component: ServiceCategoryPanel,

        modal: false,

        reload: true,

        variableName:
            `jsPanelVariableServiceCategory${categoryId}`,

        theme: 'info',

        position: 'center',

        z_index: 10000000,

        preFooterText:
            'در حال بارگذاری ...',

        headerTitle:
        title,

        ajaxData: {},

        props: {

            categoryId,

            readOnly,

            jsPanelVariableName:
                `jsPanelVariableServiceCategory${categoryId}`,

            onSaved: () =>
            {
                refreshGrid()
            },

        },

        onclose_function: false,

        just_one_panel: true,

        container: 'window',
    })
}


/*
|--------------------------------------------------------------------------
| View
|--------------------------------------------------------------------------
*/

function viewCategory()
{
    if (!categoryId)
    {
        return
    }
    openPanel({
        categoryId,
        readOnly: true,
        title: 'مشاهده دسته‌بندی خدمات',
    })
}
function editCategory()
{
    if (!categoryId)
    {
        return
    }
    openPanel({
        categoryId,
        readOnly: false,
        title: 'ویرایش دسته‌بندی خدمات',
    })
}
async function deleteCategory()
{
    if (!categoryId)
    {
        return
    }
    const result = await Swal.fire({
        title: 'حذف دسته‌بندی خدمات؟',
        text: 'آیا از حذف این دسته‌بندی خدمات مطمئن هستید؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'بله، حذف کن',
        cancelButtonText: 'لغو',
        confirmButtonColor: '#d33',
        reverseButtons: true,
    })

    if (!result.isConfirmed)
    {
        return
    }

    try
    {
        await axios.delete(Routes.service.categories.destroy(categoryId))
        $toast.success('دسته‌بندی خدمات با موفقیت حذف شد.')
        refreshGrid()
    } catch (error)
    {
        console.error(
            'خطا در حذف  دسته‌بندی خدمات:',
            error
        )
        $toast.error(
            error.response?.data?.message ??
            'حذف دسته‌بندی خدما با خطا مواجه شد.'
        )
    }
}

</script>


<template>

    <div class="flex items-center justify-center whitespace-nowrap mt-2">

        <!-- مشاهده -->
        <button
            type="button"
            title="مشاهده"
            @click="viewCategory"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-blue-50 hover:text-blue-600"
        >
            <Eye :size="20"/>
        </button>

        <!-- ویرایش -->
        <button
            type="button"
            title="ویرایش"
            @click="editCategory"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-amber-50 hover:text-amber-600"
        >
            <Pencil :size="20"/>
        </button>

        <!-- حذف -->
        <button
            type="button"
            title="حذف"
            @click="deleteCategory"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
        >
            <Trash2 :size="20"/>
        </button>

    </div>

</template>