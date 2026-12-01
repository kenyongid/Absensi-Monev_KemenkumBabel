<div id="modalTransfer"
     class="fixed inset-0 z-[999] flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">
    {{-- Modal Content --}}
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md h-fit pb-10">
        {{-- Modal Header --}}
        <div class="flex justify-between items-center border-b px-4">
            <h2 class="sm:text-[16px] xs:text-[14px] font-semibold">Transfer Task</h2>
            <button id="closeModalTransferBtn" class="text-gray-500 hover:text-gray-700 text-[32px]">&times;</button>
        </div>
        <form action="{{ route('tasks.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            {{-- Modal Body --}}
            <div class="py-4 px-8 space-y-3">
                {{-- Task Name --}}
                <div class="space-y-1">
                    <label class="block sm:text-sm xs:text-[10px] text-gray-700" for="name">Task</label>
                    <input type="text" placeholder="Task name..." name="name" id="name"
                           class="w-full bg-primary-white border border-primary-white px-3 py-1 sm:text-sm xs:text-[12px] rounded focus:outline-none">

                </div>

                {{-- Project --}}
                <div class="space-y-1 relative">
                    <label class="block sm:text-sm xs:text-[10px] text-gray-700" for="project_id">Project</label>
                    <button id="dropdown-transfer-task"
                            class="inline-flex items-center w-full px-3 py-1 sm:text-sm xs:text-[12px] bg-primary-white border border-primary-white rounded-md shadow-sm"
                            onclick="taskManager.toggleDropdown('trasfer-task-dropdown', 'trasfer-task-icon', event)">
                        <span class="mr-auto sm:text-sm xs:text-[12px]" id="trasfer-task-value">Select Projects</span>
                        <svg id="trasfer-task-icon" class="w-5 h-5 ml-2 transform transition-transform duration-500"
                             viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd"
                                  d="M6.293 9.293a1 1 0 011.414 0L10 11.586l2.293-2.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z"
                                  clip-rule="evenodd" />
                        </svg>
                    </button>
                    <ul id="trasfer-task-dropdown"
                        class="w-full absolute right-0 mt-2 rounded-md shadow-lg bg-primary-white border p-1 space-y-1 transform opacity-0 scale-95 -translate-y-2 hidden transition-all duration-300 ease-out origin-top z-50">
                        @foreach ($projects as $project)
                            <li class="block px-4 py-2 text-black hover:bg-[#C3C3C3] cursor-pointer rounded-md sm:text-sm xs:text-[12px]"
                                onclick="taskManager.listOnClick(event, 'trasfer-task-value', 'trasfer-task-dropdown', 'trasfer-task-icon', 'project_id_transfer', {{ $project->id }})">
                                {{ $project->name }}
                            </li>
                        @endforeach
                    </ul>
                    @error('project_id_transfer')
                    <span class="text-red-600 sm:text-sm xs:text-[12px]">{{ $message }}</span>
                    @enderror
                    <input type="hidden" name="project_id" id="project_id_transfer">
                </div>

                {{-- Send to --}}
                @if (auth()->user()->role === 'admin' || auth()->user()->employee?->role?->name === 'Project Director')
                    <div class="space-y-1 relative">
                        <label class="block sm:text-sm xs:text-[10px] text-gray-700" for="assigned_project_employee_id">Send to</label>
                        <button id="dropdown-transfer-employee"
                                class="inline-flex items-center w-full px-3 py-1 sm:text-sm xs:text-[12px] bg-primary-white border rounded-md shadow-sm"
                                onclick="taskManager.toggleDropdown('trasfer-employee-dropdown', 'trasfer-employee-icon', event)"
                                disabled>
                            <span class="mr-auto sm:text-sm xs:text-[12px]" id="trasfer-employee-value">Select employee</span>
                            <svg id="trasfer-employee-icon"
                                 class="w-5 h-5 ml-2 transform transition-transform duration-500" viewBox="0 0 20 20"
                                 fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd"
                                      d="M6.293 9.293a1 1 0 011.414 0L10 11.586l2.293-2.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z"
                                      clip-rule="evenodd" />
                            </svg>
                        </button>
                        <ul id="trasfer-employee-dropdown"
                            class="w-full absolute right-0 border mt-2 rounded-md shadow-lg bg-primary-white p-1 space-y-1 transform opacity-0 scale-95 -translate-y-2 hidden transition-all duration-300 ease-out origin-top z-50 sm:text-sm xs:text-[12px]">
                        </ul>
                        @error('assigned_project_employee_id')
                        <span class="text-red-600 sm:text-sm xs:text-[12px]">{{ $message }}</span>
                        @enderror
                        <input type="hidden" name="assigned_project_employee_id" id="assigned_project_employee_id">
                    </div>
                @endif

                {{-- Task Level --}}
                <div>
                    <div class="flex items-center sm:justify-normal xs:justify-between">
                        <label class="block sm:text-sm xs:text-[10px] text-gray-700 mr-3">Task Level</label>
                        <div class="flex space-x-4 items-center">
                            <label class="flex items-center sm:text-sm xs:text-[12px]">
                                <input type="radio" name="task_level_id" class="mr-2 accent-yellow-500 w-3 h-3 rounded-full checked:bg-yellow-500 checked:border-0 checked:appearance-none" value="1" /> Low
                            </label>
                            <label class="flex items-center sm:text-sm xs:text-[12px]">
                                <input type="radio" name="task_level_id" class="mr-2 accent-yellow-500 w-3 h-3 rounded-full checked:bg-yellow-500 checked:border-0 checked:appearance-none" value="2" /> Medium
                            </label>
                            <label class="flex items-center sm:text-sm xs:text-[12px]">
                                <input type="radio" name="task_level_id" class="mr-2 accent-yellow-500 w-3 h-3 rounded-full checked:bg-yellow-500 checked:border-0 checked:appearance-none" value="3" /> High
                            </label>
                        </div>
                    </div>
                    <p class="sm:text-xs xs:text-[10px] bg-primary-white py-1 px-3 rounded text-slate-600 mt-2 sm:space-x-6 xs:space-x-10 xs:text-center sm:text-left">
                        <span class="task-level">Low</span> : &lt; 2 hours
                        <span class="task-level">Medium</span> : &lt; 6 hours
                        <span class="task-level">High</span> : &gt; 6 hours
                    </p>
                </div>
            </div>

            {{-- Task status default --}}
            <div>
                <input type="hidden" value="1" name="task_status_id">
            </div>

            {{-- Modal Footer --}}
            <div class="flex w-full px-8">
                <button id="submitBtn" type="submit"
                        class="bg-primary-black w-full sm:text-sm xs:text-[12px] text-white px-4 py-2 rounded hover:bg-zinc-700">
                    Submit
                </button>
            </div>
        </form>
    </div>
</div>
