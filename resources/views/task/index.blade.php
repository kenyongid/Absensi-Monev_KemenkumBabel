<x-layouts.layout :title="$title" :active="$active">
    <div class="p-2">
        <div class="flex items-center justify-between w-full pb-2 mb-3">
            <div class="flex w-[40%] sm:gap-x-3 xs:gap-x-1.5">
                <div class="w-fit relative z-20">
                    <button id="dropdown-button-projects" class="inline-flex items-center w-full px-2 sm:py-1 xs:py-1.5 sm:text-sm xs:text-[12px] font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm z-20" onclick="taskManager.toggleDropdown('projects-dropdown', 'projects-icon', event)">
                        <span class="mr-auto" id="project-value">Projects</span>
                        <svg id="projects-icon" xmlns="http://www.w3.org/2000/svg"
                             class="sm:w-5 sm:h-5 xs:w-4 xs:h-4 ml-2 transform transition-transform duration-500" viewBox="0 0 20 20"
                             fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd"
                                  d="M6.293 9.293a1 1 0 011.414 0L10 11.586l2.293-2.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z"
                                  clip-rule="evenodd" />
                        </svg>
                    </button>
                    <ul id="projects-dropdown"
                        class="w-fit absolute right-0 left-0 mt-2 rounded-md shadow-lg bg-white p-1 space-y-1 transform opacity-0 scale-95 -translate-y-2 hidden transition-all duration-300 ease-out origin-top">
                    </ul>
                </div>
                <div class="w-fit">
                    <input type="date" name="date-filter" id="date-filter"
                           class="w-full px-2 sm:py-[1.5px] xs:py-1.5 rounded-md border sm:text-[100%] xs:text-[12px]" onchange="taskManager.fetchTasks(this.value)"
                           value="{{ date('Y-m-d') }}">
                </div>
            </div>
            @if ($errors->has('error'))
                <div class="flex justify-center items-center mx-4">
                    <div class="flex flex-row justify-center items-center bg-red-100 rounded-lg p-2 sm:text-xs xs:text-[11px] text-red-700 w-fit whitespace-nowrap" role="alert">
                        <svg class="w-4 h-4 inline mr-3" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                        </svg>
                        <div>
                            Something went wrong. Please try again or contact support
                        </div>
                    </div>
                </div>
            @endif
            <div class="w-[30%] flex justify-end space-x-4">
                @if (auth()->user()->employee)
                    <div class="w-1/3 hidden sm:block">
                        <button id="openModalCreateBtn" class="bg-primary-black flex items-center justify-center w-full text-xs text-white px-4 py-2 rounded-md hover:bg-zinc-700 whitespace-nowrap">
                            <svg class="size-4 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7 7V5" />
                            </svg>
                            Create task
                        </button>
                    </div>
                @endif

                @if (auth()->user()->role === 'admin' || auth()->user()->employee?->role?->name === 'Project Director')
                    <div class="w-1/3 hidden sm:block">
                        <button id="openModalTransferBtn"
                                class="bg-primary-black flex items-center justify-center w-full text-xs text-white px-4 py-2 rounded-md hover:bg-zinc-700 whitespace-nowrap">
                            <svg class="size-3 text-white mr-1" viewBox="0 0 18 18" fill="none"
                                 xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M17.4117 2.44334C17.8288 1.28955 16.7108 0.171484 15.557 0.589552L1.45567 5.68939C0.298018 6.10843 0.158019 7.68801 1.22298 8.30497L5.7242 10.9109L9.74364 6.89146C9.92573 6.71558 10.1696 6.61826 10.4228 6.62046C10.6759 6.62266 10.9181 6.72421 11.0971 6.90322C11.2761 7.08223 11.3777 7.3244 11.3799 7.57755C11.3821 7.83071 11.2847 8.0746 11.1089 8.25669L7.08944 12.2761L9.69633 16.7773C10.3123 17.8423 11.8919 17.7013 12.3109 16.5447L17.4117 2.44334Z"
                                    fill="white" />
                            </svg>
                            Transfer task
                        </button>
                    </div>

                    <div class="sm:w-1/3">
                        <a href="{{ route('tasks.allTask') }}"
                           class="bg-primary-black flex items-center justify-center w-full text-xs text-white px-4 sm:py-2 xs:py-1.5 rounded-md hover:bg-zinc-700 whitespace-nowrap">
                            See All Task
                        </a>
                    </div>
                    {{-- Mobile Layout --}}
                    <div class="sm:hidden xs:flex absolute bottom-[9vh] right-0 left-auto m-0 bg-white w-full justify-center gap-4 p-5 rounded-t-xl shadow-[0px_0px_5px_5px_rgba(0,0,0,0.02)]">
                        <div class="w-1/2">
                            <button id="openModalTransferBtnMobile"
                                    class="bg-primary-black flex items-center justify-center w-full text-xs text-white px-4 py-2 rounded-md hover:bg-zinc-700 whitespace-nowrap">
                                <svg class="size-3 text-white mr-1" viewBox="0 0 18 18" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <path d="M17.4117 2.44334C17.8288 1.28955 16.7108 0.171484 15.557 0.589552L1.45567 5.68939C0.298018 6.10843 0.158019 7.68801 1.22298 8.30497L5.7242 10.9109L9.74364 6.89146C9.92573 6.71558 10.1696 6.61826 10.4228 6.62046C10.6759 6.62266 10.9181 6.72421 11.0971 6.90322C11.2761 7.08223 11.3777 7.3244 11.3799 7.57755C11.3821 7.83071 11.2847 8.0746 11.1089 8.25669L7.08944 12.2761L9.69633 16.7773C10.3123 17.8423 11.8919 17.7013 12.3109 16.5447L17.4117 2.44334Z"
                                        fill="white" />
                                </svg>
                                Transfer task
                            </button>
                        </div>

                        <div class="w-1/2 hidden sm:block">
                            <button id="openModalCreateBtn"
                                    class="bg-primary-black flex items-center justify-center w-full text-xs text-white px-4 py-2 rounded-md hover:bg-zinc-700 whitespace-nowrap">
                                <svg class="size-4 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                     width="24" height="24" fill="none" viewBox="0 0 24 24">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M5 12h14m-7 7V5" />
                                </svg>
                                Create task
                            </button>
                        </div>
                        {{-- Mobile Layout--}}
                        <div class="w-1/2 block sm:hidden">
                            <button id="openModalCreateBtnMobile"
                                    class="bg-primary-black flex items-center justify-center w-full text-xs text-white px-4 py-2 rounded-md hover:bg-zinc-700 whitespace-nowrap">
                                <svg class="size-4 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                     width="24" height="24" fill="none" viewBox="0 0 24 24">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M5 12h14m-7 7V5" />
                                </svg>
                                Create task
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @include('task.partials.board')
    </div>

    @include('task.partials.create-modal')
    @include('task.partials.transfer-modal')
    @include('task.partials.detail-modals')
    @include('task.partials.scripts')
</x-layouts.layout>
