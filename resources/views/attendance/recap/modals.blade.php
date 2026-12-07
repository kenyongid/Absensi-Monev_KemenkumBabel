<dialog id="monevModal" aria-labelledby="recap-monev-title"
    class="m-auto max-h-[90vh] w-[calc(100%_-_2rem)] max-w-2xl rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-black/60">
    <div class="sticky top-0 flex items-center justify-between gap-3 border-b border-indigo-100 bg-indigo-50 p-4">
        <h2 id="recap-monev-title" class="font-bold text-indigo-950">Detail Monev</h2>
        <form method="dialog">
            <button class="app-action app-action-secondary">Tutup</button>
        </form>
    </div>
    <div id="mActivitiesList" class="p-4"></div>
</dialog>

<dialog id="photoModal" aria-labelledby="photoModalTitle"
    class="m-auto max-h-[90vh] w-[calc(100%_-_2rem)] max-w-xl rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-black/80">
    <div class="flex items-center justify-between gap-3 border-b bg-gray-50 p-4">
        <h2 id="photoModalTitle" class="text-sm font-bold text-gray-800">Pratinjau foto</h2>
        <form method="dialog">
            <button class="app-action app-action-secondary">Tutup</button>
        </form>
    </div>
    <div class="flex justify-center bg-black p-2 sm:p-4">
        <img id="photoModalImg" alt="" class="max-h-[72dvh] w-full object-contain">
    </div>
</dialog>
