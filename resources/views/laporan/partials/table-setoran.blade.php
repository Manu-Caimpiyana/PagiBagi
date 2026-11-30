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
        <tbody id="laporan-setoran-tbody" class="divide-y divide-[#DDD5C7]">
            @forelse ($report['rows'] as $index => $row)
                <tr id="laporan-setoran-row-{{ $loop->index }}" class="hover:bg-[#FAF5EB]/45">
                    <td class="tabular-nums py-3 pl-5 pr-3 font-semibold text-[#7C7A72] sm:pl-6">{{ $index + 1 }}</td>
                    <td class="tabular-nums whitespace-nowrap px-3 py-3 font-semibold text-[#1E252B]">{{ $row['collection_date_formatted'] }}</td>
                    <td class="px-3 py-3">
                        <span id="laporan-setoran-rombel-{{ $loop->index }}" class="font-bold text-[#1E252B]">{{ $row['rombel_name'] }}</span>
                        <span id="laporan-setoran-year-{{ $loop->index }}" class="block text-[11px] text-[#7C7A72]">TA {{ $row['academic_year'] }}</span>
                    </td>
                    <td class="px-3 py-3 text-[#4E565E]">{{ $row['verifier_name'] }}</td>
                    <td class="px-3 py-3 text-[#4E565E]">{{ $row['breakdown_summary'] }}</td>
                    <td class="tabular-nums px-3 py-3 text-right text-[#7C7A72]">Rp {{ number_format($row['digital_total'], 0, ',', '.') }}</td>
                    <td class="tabular-nums py-3 pl-3 pr-5 text-right font-extrabold text-[#1E252B] sm:pr-6">
                        Rp {{ number_format($row['verified_total'], 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr id="laporan-setoran-empty-row">
                    <td colspan="7" class="py-10 text-center text-xs text-[#7C7A72]">
                        Tidak ada setoran terverifikasi pada periode dan filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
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
