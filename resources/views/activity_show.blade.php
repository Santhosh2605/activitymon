@extends('layout')

@section('content')
<div class="head">
    <div>
        <h1>Activity details</h1>
        <p>Maintenance information and scheduled window</p>
    </div>
    <a class="button" href="{{ $history ? '/history' : '/' }}">Back</a>
</div>

<div class="panel">
    <div class="grid">
        @foreach([
            'ISP' => $activity->isp,
            'Ticket number' => $activity->ticket,
            'Client' => $activity->client,
            'Location' => $activity->location,
            'Window start' => $activity->start_at->format('d M Y, H:i'),
            'Window end' => $activity->end_at->format('d M Y, H:i'),
            'Expected downtime' => $activity->downtime,
            'Status' => $history ? ucfirst($activity->status) : 'Active',
            'Closed at' => $history ? $activity->closed_at->format('d M Y, H:i') : '—',
            'Description' => $activity->description ?: '—',
        ] as $label => $value)
            <div>
                <label>{{ $label }}</label>
                <div style="white-space:pre-wrap">{{ $value }}</div>
            </div>
        @endforeach
        @if($history)
            <div class="full">
                <label>Completion / cancellation remarks</label>
                <div style="white-space:pre-wrap">{{ $activity->remarks ?: '—' }}</div>
            </div>
        @endif
    </div>
</div>
@endsection
