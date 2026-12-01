<script setup>
import { ref } from 'vue'
import FeedbackPanel from './FeedbackPanel.vue'
import FeedbackActions from './FeedbackActions.vue'

const emit = defineEmits(['changed'])

const dataTable_ref = ref(null)
const API_URL = Routes.feedbacks.datatable

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function escapeHtml(value)
{
    return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;')
}

function truncate(text, max = 90)
{
    const str = String(text ?? '')
    return str.length > max ? str.slice(0, max) + '…' : str
}

const formatDate = (params) =>
{
    if (!params.value)
    {
        return '—'
    }

    return new Date(params.value).toLocaleDateString('fa-IR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    })
}

const TYPES = {
    critique: { label: 'انتقاد', cls: 'bg-orange-100 text-orange-700' },
    suggestion: { label: 'پیشنهاد', cls: 'bg-sky-100 text-sky-700' },
    report: { label: 'گزارش', cls: 'bg-violet-100 text-violet-700' },
}

const STATUSES = {
    pending: { label: 'در انتظار', cls: 'bg-amber-100 text-amber-700' },
    approved: { label: 'تأیید شده', cls: 'bg-emerald-100 text-emerald-700' },
    rejected: { label: 'رد شده', cls: 'bg-rose-100 text-rose-700' },
}

const badge = (map, value) =>
{
    const item = map[value]

    if (!item)
    {
        return escapeHtml(value ?? '—')
    }

    return `<span class="rounded-md px-2 py-1 text-[11px] font-bold ${item.cls}">${item.label}</span>`
}

const refreshAll = () =>
{
    dataTable_ref.value?.refreshGrid()
    emit('changed')
}

/*
|--------------------------------------------------------------------------
| Renderers
|--------------------------------------------------------------------------
*/

const senderRenderer = (params) =>
{
    const { name, anonymous } = params.data ?? {}
    const text = anonymous || !name ? 'ناشناس' : name

    const hidden = anonymous
        ? `<span class="ms-2 rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">مخفی</span>`
        : ''

    return `
        <span class="cursor-pointer font-medium text-teal-600 transition-colors hover:text-teal-800">
            ${escapeHtml(text)}
        </span>${hidden}
    `
}

const mobileRenderer = (params) =>
{
    if (!params.value)
    {
        return '—'
    }

    return `<span dir="ltr" class="text-slate-600">${escapeHtml(params.value)}</span>`
}

const messageRenderer = (params) =>
{
    return `<span class="text-xs text-slate-500">${escapeHtml(truncate(params.value))}</span>`
}

const typeRenderer = (params) => badge(TYPES, params.value)
const statusRenderer = (params) => badge(STATUSES, params.value)

/*
|--------------------------------------------------------------------------
| Column Definitions
|--------------------------------------------------------------------------
*/

const columnDefs = ref([
    {
        field: 'name',
        headerName: 'فرستنده',
        minWidth: 170,
        flex: 1.2,
        sortable: true,
        cellClass: 'selectable-cell',
        cellRenderer: senderRenderer,
        onCellClicked: (params) => openPanel(params.data?.id),
    },
    {
        field: 'mobile',
        headerName: 'موبایل',
        minWidth: 130,
        flex: 0.9,
        sortable: false,
        cellRenderer: mobileRenderer,
    },
    {
        field: 'type',
        headerName: 'نوع',
        minWidth: 100,
        flex: 0.7,
        sortable: true,
        cellRenderer: typeRenderer,
    },
    {
        field: 'message',
        headerName: 'پیام',
        minWidth: 300,
        flex: 2.5,
        sortable: false,
        filter: false,
        cellClass: 'selectable-cell',
        cellRenderer: messageRenderer,
        onCellClicked: (params) => openPanel(params.data?.id),
    },
    {
        field: 'status',
        headerName: 'وضعیت',
        minWidth: 120,
        flex: 0.8,
        sortable: true,
        cellRenderer: statusRenderer,
    },
    {
        field: 'created_at',
        headerName: 'تاریخ ثبت',
        minWidth: 140,
        flex: 1,
        sortable: true,
        valueFormatter: formatDate,
    },
    {
        headerName: 'عملیات',
        field: 'actions',
        minWidth: 150,
        width: 150,
        sortable: false,
        filter: false,
        cellRenderer: FeedbackActions,
        cellRendererParams: {
            refresh: refreshAll,
            openDetail: (id) => openPanel(id),
        },
    },
])

/*
|--------------------------------------------------------------------------
| Panel
|--------------------------------------------------------------------------
*/

function openPanel(feedbackId)
{
    if (!feedbackId)
    {
        return
    }

    const name = `jsPanelVariableFeedback${feedbackId}`

    window.JsPanelV4({
        component: FeedbackPanel,
        modal: false,
        reload: true,
        variableName: name,
        theme: 'info',
        position: 'center',
        z_index: 10000000,
        preFooterText: 'در حال بارگذاری ...',
        headerTitle: 'جزئیات بازخورد',
        ajaxData: {},
        props: {
            feedbackId,
            jsPanelVariableName: name,
            onSaved: refreshAll,
        },
        onclose_function: false,
        just_one_panel: true,
        container: 'window',
    })
}

defineExpose({
    refreshGrid: () => dataTable_ref.value?.refreshGrid(),
})
</script>

<template>
    <Datatable
        ref="dataTable_ref"
        :api-url="API_URL"
        :column-defs="columnDefs"
        :row-height="58"
    />
</template>

<style>
.ag-cell.selectable-cell {
    user-select: text;
    -webkit-user-select: text;
    cursor: text;
}
</style>