<table>
    <thead>
        <tr>
            <th>Client Name</th>
            <th>Service Availed</th>
            <th>Rating</th>
            <th>Remarks</th>
            <th>Date</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($feedbacks as $f)
            <tr>
                <td>{{ $f->client_name }}</td>
                <td>{{ $f->service }}</td>
                <td>{{ $f->rating }}</td>
                <td>{{ $f->remarks }}</td>
                <td>{{ $f->created_at->format('Y-m-d') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
