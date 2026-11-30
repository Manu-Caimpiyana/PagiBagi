<div id="laporan-saldo-wrapper" class="overflow-x-auto">
    <table id="laporan-saldo-table" class="w-full min-w-[680px] border-collapse text-left text-xs">
        <thead id="laporan-saldo-thead">
            <tr id="laporan-saldo-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                <th class="py-3 pl-5 pr-3 sm:pl-6">No</th>
                <th class="px-3 py-3">Kode</th>
                <th class="px-3 py-3">Nama Dana</th>
                <th class="px-3 py-3 text-right">Saldo Awal</th>
                <th class="px-3 py-3 text-right">Masuk Periode</th>
                <th class="px-3 py-3 text-right">Keluar Periode</th>
                <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody id="laporan-saldo-tbody" class="divide-y divide-[#DDD5C7]">
            @forelse ($report['rows'] as $index => $row)
                <tr id="laporan-saldo-row-{{ $loop->index }}" class="hover:bg-[#FAF5EB]/45">
                    <td class="tabular-nums py-3 pl-5 pr-3 font-semibold text-[#7C7A72] sm:pl-6">{{ $index + 1 }}</td>
                    <td class="tabular-nums whitespace-nowrap px-3 py-3 font-mono font-bold text-[#7C7A72]">{{ $row['fund_code'] }}</td>
                    <td class="px-3 py-3 font-bold text-[#1E252B]">{{ $row['fund_name'] }}</td>
                    <td class="tabular-nums px-3 py-3 text-right text-[#4E565E]">Rp {{ number_format($row['opening_balance'], 0, ',', '.') }}</td>
                    <td class="tabular-nums px-3 py-3 text-right font-semibold text-[#4E6330]">+Rp {{ number_format($row['period_in'], 0, ',', '.') }}</td>
                    <td class="tabular-nums px-3 py-3 text-right font-semibold text-[#A84628]">-Rp {{ number_format($row['period_out'], 0, ',', '.') }}</td>
                    <td class="tabular-nums py-3 pl-3 pr-5 text-right font-extrabold text-[#1E252B] sm:pr-6">
                        Rp {{ number_format($row['closing_balance'], 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr id="laporan-saldo-empty-row">
                    <td colspan="7" class="py-10 text-center text-xs text-[#7C7A72]">
                        Tidak ada data dana.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr id="laporan-saldo-total-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF3E5]">
                <th colspan="3" class="py-3.5 pl-5 pr-3 text-left text-xs font-extrabold uppercase tracking-wider text-[#1E252B] sm:pl-6">
                    TOTAL SALDO
                </th>
                <td id="laporan-saldo-total-opening" class="tabular-nums px-3 py-3.5 text-right text-xs font-extrabold text-[#1E252B]">
                    Rp {{ number_format($report['totals']['opening_balance'], 0, ',', '.') }}
                </td>
                <td id="laporan-saldo-total-in" class="tabular-nums px-3 py-3.5 text-right text-xs font-extrabold text-[#4E6330]">
                    Rp {{ number_format($report['totals']['period_in'], 0, ',', '.') }}
                </td>
                <td id="laporan-saldo-total-out" class="tabular-nums px-3 py-3.5 text-right text-xs font-extrabold text-[#A84628]">
                    Rp {{ number_format($report['totals']['period_out'], 0, ',', '.') }}
                </td>
                <td id="laporan-saldo-total-closing" class="tabular-nums py-3.5 pl-3 pr-5 text-right text-sm font-extrabold text-[#1E252B] sm:pr-6">
                    Rp {{ number_format($report['totals']['closing_balance'], 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>
