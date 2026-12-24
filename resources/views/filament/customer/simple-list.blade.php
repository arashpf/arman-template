<x-filament-panels::page>
    @php $data = $this->getRows(); @endphp
    <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:16px;padding:20px;overflow-x:auto">
        @if(!empty($data['note']))
            <p style="margin:0 0 16px;opacity:.85;line-height:2">{{ $data['note'] }}</p>
        @endif
        @if(empty($data['rows']))
            <p style="margin:0;opacity:.7">هنوز موردی ثبت نشده است.</p>
        @else
            <table style="width:100%;border-collapse:collapse;min-width:560px">
                <thead>
                    <tr>
                        @foreach($data['columns'] as $col)
                            <th style="text-align:right;padding:10px 12px;border-bottom:1px solid rgba(255,255,255,.14);white-space:nowrap">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($data['rows'] as $row)
                        <tr>
                            @foreach($row as $cell)
                                <td style="padding:10px 12px;border-bottom:1px solid rgba(255,255,255,.06)">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-filament-panels::page>
