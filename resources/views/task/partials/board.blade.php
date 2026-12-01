<div class="container mx-auto max-w-full">
    <div class="sm:flex xs:grid xs:grid-cols-2 sm:space-x-4 xs:gap-3 sm:gap-0 w-full" id="kanban-board">
        {{-- To Do Column --}}
        <div class="sm:w-1/4 xs:w-full h-fit pb-4">
            <div class="bg-white rounded-lg sm:shadow-none xs:shadow-[0px_0px_0px_2px_rgba(0,0,0,0.03)]">
                <div class="bg-primary-red text-white pt-2 rounded-t-lg">
                    <div class="sm:text-[16px] xs:text-[16px] primary-black font-semibold bg-white px-3 sm:pt-2 xs:pt-1">To do</div>
                </div>
                <div id="todo" class="p-4 connectedSortable">
                </div>
            </div>
        </div>

        {{-- In Progress Column --}}
        <div class="sm:w-1/4 xs:w-full h-fit pb-8">
            <div class="bg-white rounded-lg sm:shadow-none xs:shadow-[0px_0px_0px_2px_rgba(0,0,0,0.03)]">
                <div class="bg-primary-orange text-white pt-2 rounded-t-lg">
                    <div class="sm:text-[16px] xs:text-[16px] primary-black font-semibold bg-white px-3 sm:pt-2 xs:pt-1">In progres</div>
                </div>
                <div id="in_progress" class="p-4 connectedSortable" ondrop="taskManager.drop(event)"
                     ondragover="taskManager.allowDrop(event)">
                </div>
            </div>
        </div>

        {{-- Review Column --}}
        <div class="sm:w-1/4 xs:w-full h-fit">
            <div class="bg-white rounded-lg sm:shadow-none xs:shadow-[0px_0px_0px_2px_rgba(0,0,0,0.03)]">
                <div class="bg-sky-blue text-white pt-2 rounded-t-lg">
                    <div class="sm:text-[16px] xs:text-[16px] primary-black font-semibold bg-white px-3 sm:pt-2 xs:pt-1">Riview</div>
                </div>
                <div id="review" class="p-4 connectedSortable" ondrop="taskManager.drop(event)"
                     ondragover="taskManager.allowDrop(event)">
                </div>
            </div>
        </div>

        {{-- Completed Column --}}
        <div class="sm:w-1/4 xs:w-full h-fit">
            <div class="bg-white rounded-lg sm:shadow-none xs:shadow-[0px_0px_0px_2px_rgba(0,0,0,0.03)]">
                <div class="bg-primary-green text-white pt-2 rounded-t-lg">
                    <div class="sm:text-[16px] xs:text-[16px] primary-black font-semibold bg-white px-3 sm:pt-2 xs:pt-1">Completed</div>
                </div>
                <div id="completed" class="p-4 connectedSortable" ondrop="taskManager.drop(event)"
                     ondragover="taskManager.allowDrop(event)">
                </div>
            </div>
        </div>
    </div>
</div>
<div id="loading" class="hidden">
    <div class="flex items-center justify-center w-full h-full">
        <div class="flex justify-center items-center space-x-1 text-sm text-gray-700">

            <svg fill='none' class="w-6 h-6 animate-spin" viewBox="0 0 32 32"
                 xmlns='http://www.w3.org/2000/svg'>
                <path clip-rule='evenodd'
                      d='M15.165 8.53a.5.5 0 01-.404.58A7 7 0 1023 16a.5.5 0 011 0 8 8 0 11-9.416-7.874.5.5 0 01.58.404z'
                      fill='currentColor' fill-rule='evenodd' />
            </svg>


            <div>Loading ...</div>
        </div>
    </div>
</div>
<div id="no_tasks" class="hidden sm:mt-0 xs:mt-3">
    <div class="flex items-center justify-center w-full h-full">
        <div class="flex justify-center items-center space-x-1 text-sm text-gray-700">
            <div class="sm:text-xl xs:text-[18px]">Tidak ada tasks untuk tanggal ini</div>
        </div>
    </div>
</div>
