<script setup>
import { ref } from 'vue'
import ServiceRequestActions from './ServiceRequestActions.vue'

const dataTable_ref = ref(null)

const props = defineProps({
    apiUrl: {
        type: String,
        default: () => Routes.service.requests.datatable,
    },
})

const emit = defineEmits(['view-request'])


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

function formatDate(value)
{
    if (!value) return '—'

    const date = new Date(value)
    if (isNaN(date.getTime())) return value

    return date.toLocaleString('fa-IR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    })
}

const STATUS_META = {
    new: { label: 'جدید', class: 'bg-rose-100 text-rose-700' },
    contacted: { label: 'در حال پیگیری', class: 'bg-amber-100 text-amber-700' },
    done: { label: 'انجام شد', class: 'bg-emerald-100 text-emerald-700' },
    cancelled: { label: 'لغو شد', class: 'bg-slate-200 text-slate-600' },
}


/*
|--------------------------------------------------------------------------
| Renderers
|--------------------------------------------------------------------------
*/

const nameRenderer = (params) =>
{
    if (!params.value) return '—'

    return `
        <span class="inline-flex cursor-pointer items-center font-medium text-teal-600 transition-colors hover:text-teal-800">
            ${escapeHtml(params.value)}
        </span>
    `
}

const statusRenderer = (params) =>
{
    const meta = STATUS_META[params.value] ?? {
        label: params.value ?? '—',
        class: 'bg-slate-100 text-slate-600',
    }

    return `
        <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-bold ${meta.class}">
            ${escapeHtml(meta.label)}
        </span>
    `
}


/*
|--------------------------------------------------------------------------
| Column Definitions
|--------------------------------------------------------------------------
*/

const columnDefs = ref([
    {
        field: 'id',
        headerName: '#',
        minWidth: 70,
        width: 70,
        maxWidth: 90,
        sortable: true,
        cellClass: 'ltr',
    },
    {
        field: 'name',
        headerName: 'نام',
        minWidth: 160,
        flex: 1.2,
        sortable: true,
        cellClass: 'selectable-cell',
        cellRenderer: nameRenderer,
        onCellClicked: (params) => emit('view-request', params.data),
    },
    {
        field: 'phone',
        headerName: 'شماره موبایل',
        minWidth: 140,
        flex: 1,
        sortable: true,
        cellClass: 'selectable-cell ltr',
    },
    {
        headerName: 'خدمت',
        field: 'service',
        minWidth: 180,
        flex: 1.5,
        sortable: false,
        valueGetter: (params) =>
            params.data?.service?.title ?? params.data?.service_slug ?? '—',
    },
    {
        field: 'message',
        headerName: 'پیام',
        minWidth: 200,
        flex: 2,
        sortable: false,
        cellClass: 'selectable-cell',
        valueFormatter: (params) =>
        {
            const text = String(params.value ?? '').trim()
            if (!text) return '—'
            return text.length > 60 ? text.slice(0, 60) + '…' : text
        },
        tooltipValueGetter: (params) => params.value ?? '',
    },
    {
        field: 'status',
        headerName: 'وضعیت',
        minWidth: 130,
        flex: 1,
        sortable: true,
        cellRenderer: statusRenderer,
    },
    {
        field: 'created_at',
        headerName: 'تاریخ ثبت',
        minWidth: 160,
        flex: 1.2,
        sortable: true,
        valueFormatter: (params) => formatDate(params.value),
    },
    {
        headerName: 'عملیات',
        field: 'actions',
        minWidth: 110,
        width: 110,
        sortable: false,
        filter: false,
        cellRenderer: ServiceRequestActions,
        cellRendererParams: {
            refresh: () =>
            {
                dataTable_ref.value?.refreshGrid()
            },
        },
    },
])

defineExpose({
    refreshGrid: () =>
    {
        dataTable_ref.value?.refreshGrid()
    },
})
</script>

<template>
    <Datatable
        ref="dataTable_ref"
        :api-url="props.apiUrl"
        :column-defs="columnDefs"
        :row-height="56"
    />
</template>

<style>
.ag-cell.selectable-cell {
    user-select: text;
    -webkit-user-select: text;
    cursor: text;
}

.ag-cell.ltr {
    direction: ltr;
}
</style>