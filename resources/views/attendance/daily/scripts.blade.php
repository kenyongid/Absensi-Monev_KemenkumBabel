<script src="{{ asset('js/attendance-daily.js') }}?v={{ filemtime(public_path('js/attendance-daily.js')) }}" defer
    data-latitude="{{ $office->latitude }}"
    data-longitude="{{ $office->longitude }}"
    data-wfa="{{ $schedule === 'wfa' && !$securityShifts ? 'true' : 'false' }}"
    data-radius="{{ $office->radius_meters }}"
    @if($user->role === 'admin') data-calibrate-url="{{ route('attendance.calibrate', [], false) }}" @endif></script>
@if($user->canSubmitAttendance())
    <script src="{{ asset('js/monev-camera.js') }}?v={{ filemtime(public_path('js/monev-camera.js')) }}" defer></script>
@endif
