@props(['values'])

<dl class="report-summary">
    @foreach($values as $label => $value)
        <div>
            <dt>{{ $label }}</dt>
            <dd>{{ $value }}</dd>
        </div>
    @endforeach
</dl>
