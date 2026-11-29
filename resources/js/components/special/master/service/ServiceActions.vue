<script setup>

import {
    Eye,
    Pencil,
    Trash2,
} from 'lucide-vue-next'
import Swal from 'sweetalert2'
import ServicePanel from './panel/ServicePanel.vue'

const props = defineProps({
    params: {
        type: Object,
        required: true,
    },
})


/*
|--------------------------------------------------------------------------
| Service
|--------------------------------------------------------------------------
*/

const service = props.params.data

const serviceId = service?.id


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
                       serviceId,
                       readOnly = false,
                       title,
                   })
{
    window.JsPanelV4({

        component: ServicePanel,

        modal: false,

        reload: true,

        variableName:
            `jsPanelVariableService${serviceId}`,

        theme: 'info',

        position: 'center',

        z_index: 10000000,

        preFooterText:
            'در حال بارگذاری ...',

        headerTitle:
        title,

        ajaxData: {},

        props: {

            serviceId,

            readOnly,

            jsPanelVariableName:
                `jsPanelVariableService${serviceId}`,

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

function viewService()
{
    if (!serviceId)
    {
        return
    }

    openPanel({

        serviceId,

        readOnly: true,

        title: 'مشاهده خدمت',

    })
}


/*
|--------------------------------------------------------------------------
| Edit
|--------------------------------------------------------------------------
*/

function editService()
{
    if (!serviceId)
    {
        return
    }

    openPanel({

        serviceId,

        readOnly: false,

        title: 'ویرایش خدمت',

    })
}


/*
|--------------------------------------------------------------------------
| Delete
|--------------------------------------------------------------------------
*/

async function deleteService()
{
    if (!serviceId)
    {
        return
    }

    const result = await Swal.fire({

        title: 'حذف خدمت؟',

        text: 'آیا از حذف این خدمت مطمئن هستید؟',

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
        await axios.delete(
            Routes.service.destroy(serviceId)
        )

        $toast.success('خدمت با موفقیت حذف شد.')

        refreshGrid()
    }
    catch (error)
    {
        console.error(
            'خطا در حذف خدمت:',
            error
        )

        $toast.error(
            error.response?.data?.message ??
            'حذف خدمت با خطا مواجه شد.'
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
            @click="viewService"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-blue-50 hover:text-blue-600"
        >
            <Eye :size="20" />
        </button>

        <!-- ویرایش -->
        <button
            type="button"
            title="ویرایش"
            @click="editService"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-amber-50 hover:text-amber-600"
        >
            <Pencil :size="20" />
        </button>

        <!-- حذف -->
        <button
            type="button"
            title="حذف"
            @click="deleteService"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
        >
            <Trash2 :size="20" />
        </button>

    </div>

</template>