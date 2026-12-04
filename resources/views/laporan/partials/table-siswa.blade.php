<div id="laporan-siswa-wrapper" class="overflow-x-auto">
    <table id="laporan-siswa-table" class="w-full min-w-[720px] border-collapse text-left text-xs">
        <thead id="laporan-siswa-thead">
            <tr id="laporan-siswa-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                <th class="py-3 pl-5 pr-3 sm:pl-6">No</th>
                <th class="px-3 py-3">NIS</th>
                <th class="px-3 py-3">Nama Siswa</th>
                <th class="px-3 py-3">Rombel / Rayon</th>
                <th class="px-3 py-3">Status Akun</th>
                <th class="px-3 py-3 text-right">Jml Setoran</th>
                <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Total Infak</th>
            </tr>
        </thead>
        <tbody id="laporan-siswa-tbody" class="divide-y divide-[#DDD5C7]"></tbody>
        <tfoot>
            <tr id="laporan-siswa-total-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF3E5]">
                <th colspan="6" class="py-3.5 pl-5 pr-3 text-left text-xs font-extrabold uppercase tracking-wider text-[#1E252B] sm:pl-6">
                    TOTAL ({{ $report['totals']['contributing_count'] }}/{{ $report['totals']['student_count'] }} Siswa Berinfak)
                </th>
                <td id="laporan-siswa-total-amount" class="tabular-nums py-3.5 pl-3 pr-5 text-right text-sm font-extrabold text-[#4E6330] sm:pr-6">
                    Rp {{ number_format($report['totals']['total_amount'], 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>
