<script setup>
import { ref } from 'vue'
import ServiceActions from './ServiceActions.vue'
import ServicePanel from './panel/ServicePanel.vue'
import ServiceStatusCell from './ServiceStatusCell.vue'
import ServiceDemandCell from './ServiceDemandCell.vue'

const dataTable_ref = ref(null)

const props = defineProps({
    apiUrl: {
        type: String,
        default: () => Routes.service.datatable,
    },
})


/*
|--------------------------------------------------------------------------
| Renderers & Formatters
|--------------------------------------------------------------------------
*/

const linkRenderer = (colorClass) => (params) =>
{
    if (params.value === null || params.value === undefined || params.value === '')
    {
        return '—'
    }

    return `
        <span class="cursor-pointer font-medium transition-colors ${colorClass}">
            ${params.value}
        </span>
    `
}

const serviceTitleRenderer = linkRenderer('text-teal-600 hover:text-teal-800')
const imageRenderer = (params) =>
{
    const url = params.value

    if (!url)
    {
        return `
            <div class="mt-1 flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-100 text-slate-400">
                <i class="fa-regular fa-image"></i>
            </div>
        `
    }

    return `
        <img
            src="${escapeHtml(url)}"
            alt="${escapeHtml(params.data?.title ?? '')}"
            loading="lazy"
            class="mt-1 h-10 w-10 rounded-lg border border-slate-200 object-cover"
        />
    `
}
const formatNumber = (params) =>
{
    if (params.value === null || params.value === undefined || params.value === '')
    {
        return '—'
    }

    return Number(params.value).toLocaleString('fa-IR')
}

function escapeHtml(value)
{
    return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;')
}
/*
|--------------------------------------------------------------------------
| Column Definitions
|--------------------------------------------------------------------------
*/

const columnDefs = ref([
    {
        field: 'cover_image',
        headerName: 'تصویر',
        minWidth: 80,
        width: 80,
        maxWidth: 80,
        sortable: false,
        filter: false,
        cellClass: 'selectable-cell flex items-center',
        cellRenderer: imageRenderer,
        onCellClicked: (params) => openServicePanel(params.data?.id),
    },
    {
        field: 'slug',
        headerName: 'نامک (Slug)',
        minWidth: 170,
        flex: 1.2,
        sortable: true,
        cellClass: 'selectable-cell ltr',
    },
    {
        field: 'title',
        headerName: 'عنوان خدمت',
        minWidth: 250,
        flex: 2.5,
        sortable: true,
        cellClass: 'selectable-cell',
        cellRenderer: serviceTitleRenderer,
        onCellClicked: (params) => openServicePanel(params.data?.id),
    },
    {
        headerName: 'دسته‌بندی',
        field: 'category',
        minWidth: 150,
        flex: 1.2,
        sortable: false,
        valueGetter: (params) => params.data?.category?.title ?? '—',
    },
    {
        headerName: 'برچسب',
        field: 'tag',
        minWidth: 130,
        flex: 1,
        sortable: false,
        valueGetter: (params) => params.data?.tag ?? '—',
    },
    {
        field: 'sort_order',
        headerName: 'ترتیب نمایش',
        minWidth: 120,
        flex: 0.8,
        sortable: true,
        valueFormatter: formatNumber,
    },
    {
        field: 'is_in_demand',
        headerName: 'پرتقاضا',
        minWidth: 130,
        flex: 1,
        sortable: true,
        cellRenderer: ServiceDemandCell,
    },
    {
        field: 'status_label',
        headerName: 'وضعیت انتشار',
        minWidth: 130,
        flex: 1,
        sortable: true,
        cellRenderer: ServiceStatusCell,
    },
    {
        headerName: 'عملیات',
        field: 'actions',
        minWidth: 110,
        width: 110,
        sortable: false,
        filter: false,
        cellRenderer: ServiceActions,
        cellRendererParams: {
            refresh: () =>
            {
                dataTable_ref.value?.refreshGrid()
            },
            openService: (service) => openServicePanel(service?.id),
        },
    },
])


/*
|--------------------------------------------------------------------------
| Open Panels
|--------------------------------------------------------------------------
*/

const openPanel = ({component, name, title, panelProps, panelSize = null}) =>
{
    const config = {
        component,
        modal: false,
        reload: true,
        variableName: name,
        theme: 'info',
        position: 'center',
        z_index: 10000000,
        preFooterText: 'در حال بارگذاری ...',
        headerTitle: title,
        ajaxData: {},
        props: {
            jsPanelVariableName: name,
            onSaved: () =>
            {
                dataTable_ref.value?.refreshGrid()
            },
            ...panelProps,
        },
        onclose_function: false,
        just_one_panel: true,
        container: 'window',
    }

    if (panelSize)
    {
        config.panelSize = panelSize
    }

    window.JsPanelV4(config)
}

const openServicePanel = (serviceId) =>
{
    if (!serviceId) return

    openPanel({
        component: ServicePanel,
        name: `jsPanelVariableEditService${serviceId}`,
        title: 'ویرایش خدمت',
        panelProps: {serviceId},
    })
}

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
        :row-height="58"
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