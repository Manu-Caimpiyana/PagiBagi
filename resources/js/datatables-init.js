import $ from 'jquery';
import DataTable from 'datatables.net';

window.$ = $;
window.jQuery = $;
window.DataTable = DataTable;

const INDONESIAN_LANGUAGE = {
    processing: '<span class="pb-dt-loading">Memuat data...</span>',
    search: 'Cari:',
    searchPlaceholder: 'Ketik kata kunci...',
    lengthMenu: 'Tampilkan _MENU_ baris',
    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
    infoEmpty: 'Menampilkan 0 data',
    infoFiltered: '(disaring dari _MAX_ total data)',
    loadingRecords: 'Memuat data...',
    zeroRecords: 'Tidak ada data yang sesuai dengan filter saat ini.',
    emptyTable: 'Belum ada data yang tercatat.',
    paginate: {
        first: '&laquo;',
        previous: '&larr; Sebelumnya',
        next: 'Berikutnya &rarr;',
        last: '&raquo;',
    },
    aria: {
        sortAscending: ': urutkan menaik',
        sortDescending: ': urutkan menurun',
    },
};

const pendingInitializers = [];
let domReady = document.readyState !== 'loading';

function flushPending() {
    domReady = true;
    while (pendingInitializers.length > 0) {
        const fn = pendingInitializers.shift();
        if (typeof fn === 'function') {
            fn();
        }
    }
}

if (!domReady) {
    document.addEventListener('DOMContentLoaded', flushPending, { once: true });
}

/**
 * Inisialisasi Yajra DataTables bergaya Warm Editorial PagiBagi.
 *
 * @param {string|HTMLElement} selector
 * @param {object} options
 * @returns {DataTable|null}
 */
export function initPagiBagiDataTable(selector, options = {}) {
    const element = typeof selector === 'string' ? document.querySelector(selector) : selector;
    if (!element) {
        return null;
    }

    if (DataTable.isDataTable(element)) {
        return new DataTable(element);
    }

    const customLanguage = options.language || {};
    const mergedOptions = {
        processing: true,
        serverSide: true,
        autoWidth: false,
        responsive: false,
        pageLength: 10,
        lengthMenu: [
            [10, 15, 25, 50, 100],
            [10, 15, 25, 50, 100],
        ],
        layout: {
            topStart: 'pageLength',
            topEnd: options.searching === false ? null : 'search',
            bottomStart: 'info',
            bottomEnd: 'paging',
        },
        ...options,
        language: {
            ...INDONESIAN_LANGUAGE,
            ...customLanguage,
            paginate: {
                ...INDONESIAN_LANGUAGE.paginate,
                ...(customLanguage.paginate || {}),
            },
        },
    };

    const instance = new DataTable(element, mergedOptions);
    const wrapper = element.closest('.dt-container');
    if (wrapper) {
        wrapper.classList.add('pb-dt-wrapper');
    }

    return instance;
}

/**
 * Jalankan callback setelah modul DataTables dan DOM siap.
 */
export function onPagiBagiDataTableReady(callback) {
    if (domReady) {
        callback();
    } else {
        pendingInitializers.push(callback);
    }
}

window.initPagiBagiDataTable = initPagiBagiDataTable;
window.onPagiBagiDataTableReady = onPagiBagiDataTableReady;

// Flush queue jika ada inline script yang mendaftar lebih awal via window.__pbDtQueue
if (Array.isArray(window.__pbDtQueue)) {
    const queued = window.__pbDtQueue.splice(0);
    queued.forEach((fn) => onPagiBagiDataTableReady(fn));
}
