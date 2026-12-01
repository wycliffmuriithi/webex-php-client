@if (empty($people))
    <p class="muted">{{ $empty }}</p>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th>@if ($showStatus ?? false)<th>Status</th><th>Registered</th>@endif</tr></thead>
            <tbody>
            @foreach ($people as $person)
                <tr>
                    <td>{{ trim(($person['firstName'] ?? '').' '.($person['lastName'] ?? '')) ?: ($person['displayName'] ?? '—') }}</td>
                    <td>{{ $person['email'] ?? '—' }}</td>
                    @if ($showStatus ?? false)
                        <td>{{ $person['status'] ?? '—' }}</td>
                        <td>{{ \App\Services\WebexClient::displayTime($person['registrationTime'] ?? null) }}</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
