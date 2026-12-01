{{-- modal edit task --}}
<div id="modalShow"
     class="fixed inset-0 z-[999] flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">
    {{-- Modal Content --}}
    <div class="bg-white rounded-lg shadow-lg w-full max-w-xl h-fit pb-10">
        {{-- Modal Header --}}
        <div class="flex justify-between items-center border-b px-4">
            <h2 class="text-md font-semibold">Task</h2>
            <div class="flex mr-1 space-x-2">
                <button class="text-white hover:stroke-slate-400 text-[32px]" id="editTaskBtn">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 21 22" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10 2.5H3C2.46957 2.5 1.96086 2.71071 1.58579 3.08579C1.21071 3.46086 1 3.96957 1 4.5V18.5C1 19.0304 1.21071 19.5391 1.58579 19.9142C1.96086 20.2893 2.46957 20.5 3 20.5H17C17.5304 20.5 18.0391 20.2893 18.4142 19.9142C18.7893 19.5391 19 19.0304 19 18.5V11.5" stroke="#7D7D7D" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M16.3751 2.12523C16.7729 1.7274 17.3125 1.50391 17.8751 1.50391C18.4377 1.50391 18.9773 1.7274 19.3751 2.12523C19.7729 2.52305 19.9964 3.06262 19.9964 3.62523C19.9964 4.18784 19.7729 4.7274 19.3751 5.12523L10.3621 14.1392C10.1246 14.3765 9.8313 14.5501 9.50909 14.6442L6.63609 15.4842C6.55005 15.5093 6.45883 15.5108 6.372 15.4886C6.28517 15.4663 6.20592 15.4212 6.14254 15.3578C6.07916 15.2944 6.03398 15.2151 6.01174 15.1283C5.98949 15.0415 5.991 14.9503 6.01609 14.8642L6.85609 11.9912C6.95062 11.6693 7.12463 11.3763 7.36209 11.1392L16.3751 2.12523Z" stroke="#7D7D7D" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <button id="closeModalTransferBtn" class="text-gray-500 hover:text-gray-700 text-[32px]" onclick="taskManager.closeModalShow('modalShow')">&times;</button>
            </div>
        </div>
        <div id="modalShowBody" class="py-5 px-8 space-y-3 mx-auto items-center justify-center flex flex-col">

        </div>
    </div>
</div>

<div id="modalEdit"
     class="fixed inset-0 z-[999] flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">
    {{-- Modal Content --}}
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md h-fit pb-10">
        {{-- Modal Header --}}
        <div class="flex justify-between items-center border-b px-4">
            <h2 class="text-md font-semibold">Edit Task</h2>
            <button class="text-gray-500 hover:text-gray-700 text-[32px]" onclick="taskManager.closeModalShow('modalEdit')">&times;</button>
        </div>
        <div id="modalEditBody" class="">

        </div>
    </div>
</div>
