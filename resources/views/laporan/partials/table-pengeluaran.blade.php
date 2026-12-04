<div id="laporan-pengeluaran-wrapper" class="overflow-x-auto">
    <table id="laporan-pengeluaran-table" class="w-full min-w-[720px] border-collapse text-left text-xs">
        <thead id="laporan-pengeluaran-thead">
            <tr id="laporan-pengeluaran-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                <th class="py-3 pl-5 pr-3 sm:pl-6">No</th>
                <th class="px-3 py-3">Tanggal</th>
                <th class="px-3 py-3">No. Nota</th>
                <th class="px-3 py-3">Uraian Pengeluaran</th>
                <th class="px-3 py-3">Sumber Dana</th>
                <th class="px-3 py-3">Penerima</th>
                <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Nominal</th>
            </tr>
        </thead>
        <tbody id="laporan-pengeluaran-tbody" class="divide-y divide-[#DDD5C7]"></tbody>
        <tfoot>
            <tr id="laporan-pengeluaran-total-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF3E5]">
                <th colspan="6" class="py-3.5 pl-5 pr-3 text-left text-xs font-extrabold uppercase tracking-wider text-[#1E252B] sm:pl-6">
                    TOTAL ({{ $report['totals']['count'] }} Pengeluaran)
                </th>
                <td id="laporan-pengeluaran-total-amount" class="tabular-nums py-3.5 pl-3 pr-5 text-right text-sm font-extrabold text-[#A84628] sm:pr-6">
                    Rp {{ number_format($report['totals']['total_amount'], 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>
