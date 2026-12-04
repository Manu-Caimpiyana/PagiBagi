<div id="laporan-setoran-wrapper" class="overflow-x-auto">
    <table id="laporan-setoran-table" class="w-full min-w-[720px] border-collapse text-left text-xs">
        <thead id="laporan-setoran-thead">
            <tr id="laporan-setoran-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                <th class="py-3 pl-5 pr-3 sm:pl-6">No</th>
                <th class="px-3 py-3">Tanggal Jumat</th>
                <th class="px-3 py-3">Rombel</th>
                <th class="px-3 py-3">Verifikator</th>
                <th class="px-3 py-3">Rincian Dana Sah</th>
                <th class="px-3 py-3 text-right">Digital (Pembanding)</th>
                <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Total Terverifikasi</th>
            </tr>
        </thead>
        <tbody id="laporan-setoran-tbody" class="divide-y divide-[#DDD5C7]"></tbody>
        <tfoot>
            <tr id="laporan-setoran-total-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF3E5]">
                <th colspan="5" class="py-3.5 pl-5 pr-3 text-left text-xs font-extrabold uppercase tracking-wider text-[#1E252B] sm:pl-6">
                    TOTAL ({{ $report['totals']['count'] }} Setoran)
                </th>
                <td id="laporan-setoran-total-digital" class="tabular-nums px-3 py-3.5 text-right text-xs font-bold text-[#7C7A72]">
                    Rp {{ number_format($report['totals']['digital_total'], 0, ',', '.') }}
                </td>
                <td id="laporan-setoran-total-verified" class="tabular-nums py-3.5 pl-3 pr-5 text-right text-sm font-extrabold text-[#4E6330] sm:pr-6">
                    Rp {{ number_format($report['totals']['verified_total'], 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>
