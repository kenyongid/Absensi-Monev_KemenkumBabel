@vite('resources/js/task.js')
<script>
    window.employeeId = @js(auth()->user()->employee?->id ?? null );

</script>
