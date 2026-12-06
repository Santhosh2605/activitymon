@extends('layout')

@section('content')
<div class="head">
    <div>
        <h1>{{ $history ? 'Activity history' : 'Maintenance overview' }}</h1>
        <p>{{ $history ? 'Review completed and cancelled ISP maintenance activities.' : 'Monitor upcoming ISP maintenance and keep your teams informed.' }}</p>
    </div>
    @if(!$history && auth()->user()->role === 'administrator')
        <button class="primary" type="button" onclick="document.getElementById('add').showModal()">+ Add activity</button>
    @endif
</div>

@if(!$history)
    <div class="cards">
        <div class="card">Total activities<strong>{{ $total }}</strong><small>Active maintenance activities</small></div>
        <div class="card amber">Due within 5 days<strong>{{ $five }}</strong><small>Includes activities due within 2 days</small></div>
        <div class="card red">Due within 2 days<strong>{{ $two }}</strong><small>Upcoming activities requiring attention</small></div>
    </div>
@endif

<div class="panel">
    <div class="head">
        <div>
            <h2>{{ $history ? 'Activity history' : 'Scheduled activities' }}</h2>
            <p>Times are displayed in the server's configured timezone.</p>
        </div>
        <form method="get"><input name="search" placeholder="Search activities..." value="{{ request('search') }}"></form>
    </div>
    <div class="scroll">
        <table>
            <colgroup>
                <col style="width:10%"><col style="width:9%"><col style="width:11%"><col style="width:11%">
                <col style="width:18%"><col style="width:9%"><col style="width:11%"><col style="width:21%">
            </colgroup>
            <thead>
                <tr><th>ISP</th><th>Ticket no</th><th>Client</th><th>Location</th><th>Scheduled window</th><th>Downtime</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($activities as $a)
                    <tr>
                        <td><b>{{ $a->isp }}</b></td>
                        <td>{{ $a->ticket }}</td>
                        <td>{{ $a->client }}</td>
                        <td>{{ $a->location }}</td>
                        <td>{{ $a->start_at->format('d M Y, H:i') }}<br><span class="hint">to {{ $a->end_at->format('d M Y, H:i') }}</span></td>
                        <td>{{ $a->downtime }}</td>
                        <td>
                            @if($history)
                                <span class="badge">{{ ucfirst($a->status) }}</span>
                            @elseif($a->start_at->isPast())
                                <span class="badge urgent">Overdue</span>
                            @elseif($a->start_at->lt(now()->addDays(2)))
                                <span class="badge urgent">&lt; 2 days</span>
                            @elseif($a->start_at->lt(now()->addDays(5)))
                                <span class="badge soon">&lt; 5 days</span>
                            @else
                                <span class="badge">Scheduled</span>
                            @endif
                        </td>
                        <td>
                            <div class="actions">
                                <a class="icon-button" href="{{ $history ? route('history.show', $a) : route('activities.show', $a) }}" aria-label="View activity" title="View activity">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                                @if(!$history && auth()->user()->role === 'administrator')
                                    <button class="icon-button" type="button" aria-label="Edit or reschedule activity" title="Edit or reschedule" onclick="document.getElementById('edit-{{ $a->id }}').showModal()">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.5-1 10-10a2.12 2.12 0 0 0-3-3l-10 10L4 20Z"/><path d="M13 20h7"/></svg>
                                    </button>
                                    <button class="icon-button complete-icon" type="button" aria-label="Complete activity and add remarks" title="Complete activity" onclick="document.getElementById('complete-{{ $a->id }}').showModal()">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                    </button>
                                    <button class="icon-button cancel-icon" type="button" aria-label="Cancel activity and add remarks" title="Cancel activity" onclick="document.getElementById('cancel-{{ $a->id }}').showModal()">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                    </button>
                                    <form method="post" action="{{ route('activities.destroy', $a) }}" onsubmit="return confirm('Remove this activity permanently?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="icon-button danger-icon" type="submit" aria-label="Remove activity permanently" title="Remove activity">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">No activities found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($activities->hasPages())
        <div class="pagination">{{ $activities->links() }}</div>
    @endif
</div>

@if(!$history && auth()->user()->role === 'administrator')
    <dialog id="add">
        <h2>Add activity</h2>
        <form method="post" action="{{ route('activities.store') }}">
            @csrf
            @include('activity_form', ['activity' => null])
            <div class="foot"><button type="button" onclick="this.closest('dialog').close()">Cancel</button><button class="primary">Add activity</button></div>
        </form>
    </dialog>

    @foreach($activities as $a)
        <dialog id="edit-{{ $a->id }}">
            <h2>Edit / reschedule activity</h2>
            <form method="post" action="{{ route('activities.update', $a) }}">
                @csrf
                @method('PUT')
                @include('activity_form', ['activity' => $a])
                <div class="foot"><button type="button" onclick="this.closest('dialog').close()">Cancel</button><button class="primary">Save changes</button></div>
            </form>
        </dialog>
        @foreach(['complete' => 'completed', 'cancel' => 'cancelled'] as $action => $status)
            <dialog id="{{ $action }}-{{ $a->id }}">
                <h2>{{ $action === 'complete' ? 'Complete activity' : 'Cancel activity' }}</h2>
                <p>Add a remark to record why this activity was {{ $status }}.</p>
                <form method="post" action="{{ route('activities.' . $action, $a) }}">
                    @csrf
                    @method('PATCH')
                    <label for="{{ $action }}-remarks-{{ $a->id }}">Remarks <span aria-hidden="true">*</span></label>
                    <textarea id="{{ $action }}-remarks-{{ $a->id }}" name="remarks" required maxlength="5000" rows="4" placeholder="Enter the completion or cancellation remarks"></textarea>
                    <div class="foot"><button type="button" onclick="this.closest('dialog').close()">Back</button><button class="primary">{{ $action === 'complete' ? 'Complete activity' : 'Cancel activity' }}</button></div>
                </form>
            </dialog>
        @endforeach
    @endforeach
@endif
@endsection
