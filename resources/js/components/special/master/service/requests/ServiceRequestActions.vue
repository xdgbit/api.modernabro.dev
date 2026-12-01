<script setup>
import axios from 'axios'
import { Eye, Trash2 } from 'lucide-vue-next'
import Swal from 'sweetalert2'

import ServiceRequestPanel from './ServiceRequestPanel.vue'

const props = defineProps({
    params: {
        type: Object,
        required: true,
    },
})


/*
|--------------------------------------------------------------------------
| Request
|--------------------------------------------------------------------------
*/

const request = props.params.data
const requestId = request?.id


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

function openPanel(requestId)
{
    window.JsPanelV4({
        component: ServiceRequestPanel,
        modal: false,
        reload: true,
        variableName: `jsPanelVariableServiceRequest${requestId}`,
        theme: 'info',
        position: 'center',
        z_index: 10000000,
        preFooterText: 'در حال بارگذاری ...',
        headerTitle: 'جزئیات درخواست خدمت',
        ajaxData: {},
        props: {
            requestId,
            jsPanelVariableName: `jsPanelVariableServiceRequest${requestId}`,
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

function viewRequest()
{
    if (!requestId) return
    openPanel(requestId)
}


/*
|--------------------------------------------------------------------------
| Delete (soft delete)
|--------------------------------------------------------------------------
*/

async function deleteRequest()
{
    if (!requestId) return

    const result = await Swal.fire({
        title: 'حذف درخواست؟',
        text: 'درخواست به سطل زباله منتقل می‌شود.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'بله، حذف کن',
        cancelButtonText: 'لغو',
        confirmButtonColor: '#d33',
        reverseButtons: true,
    })

    if (!result.isConfirmed) return

    try
    {
        await axios.delete(Routes.service.requests.destroy(requestId))
        $toast.success('درخواست با موفقیت حذف شد.')
        refreshGrid()
    }
    catch (error)
    {
        console.error('خطا در حذف درخواست خدمت:', error)
        $toast.error(
            error.response?.data?.message ??
            'حذف درخواست با خطا مواجه شد.'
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
            @click="viewRequest"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-blue-50 hover:text-blue-600"
        >
            <Eye :size="20" />
        </button>

        <!-- حذف -->
        <button
            type="button"
            title="حذف"
            @click="deleteRequest"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
        >
            <Trash2 :size="20" />
        </button>

    </div>
</template>