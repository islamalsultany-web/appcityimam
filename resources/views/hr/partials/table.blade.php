@if ($rows === [])
    <p>لا توجد سجلات.</p>
@else
    <div class="table-wrap" role="region" aria-label="جدول البيانات" tabindex="0">
    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ \App\Support\DisplayDate::value($cell) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
@endif
