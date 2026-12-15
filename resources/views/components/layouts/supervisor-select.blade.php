@props(['id', 'supervisors', 'form' => null])

<div class="min-w-0 text-left">
    <label for="{{ $id }}" class="mb-1 block text-xs font-semibold text-slate-700">Atas nama Supervisor</label>
    <select id="{{ $id }}" name="supervisor_id" @if($form) form="{{ $form }}" @endif required
        class="w-full min-w-0 max-w-[15rem] rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
        <option value="">{{ $supervisors->isEmpty() ? 'Belum ada Supervisor aktif' : 'Pilih Supervisor' }}</option>
        @foreach($supervisors as $supervisor)
            <option value="{{ $supervisor->id }}">{{ $supervisor->name }}</option>
        @endforeach
    </select>
</div>
