<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Create Course</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form action="{{ route('courses.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="code" value="Course Code" />
                        <x-text-input id="code" name="code" type="text" class="mt-1 block w-full" :value="old('code')" required />
                        <x-input-error :messages="$errors->get('code')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="title" value="Course Title" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>

                    @role('admin')
                        <div>
                            <x-input-label for="lecturer_id" value="Lecturer" />
                            <select id="lecturer_id" name="lecturer_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                                <option value="">-- Select Lecturer --</option>
                                @foreach ($lecturers as $lecturer)
                                    <option value="{{ $lecturer->id }}" @selected(old('lecturer_id') == $lecturer->id)>
                                        {{ $lecturer->name }} ({{ $lecturer->email }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('lecturer_id')" class="mt-1" />
                        </div>
                    @endrole

                    <div>
                        <x-input-label for="description" value="Description" />
                        <textarea id="description" name="description" rows="3"
                                  class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-1" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('courses.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                        <x-primary-button>Save Course</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>