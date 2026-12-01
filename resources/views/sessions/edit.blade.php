<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Session — {{ $session->course->code }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form action="{{ route('sessions.update', $session) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="title" value="Session Title" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $session->title)" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="started_at" value="Start Time" />
                            <x-text-input id="started_at" name="started_at" type="datetime-local" class="mt-1 block w-full"
                                          :value="old('started_at', optional($session->started_at)->format('Y-m-d\TH:i'))" />
                            <x-input-error :messages="$errors->get('started_at')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="ended_at" value="End Time" />
                            <x-text-input id="ended_at" name="ended_at" type="datetime-local" class="mt-1 block w-full"
                                          :value="old('ended_at', optional($session->ended_at)->format('Y-m-d\TH:i'))" />
                            <x-input-error :messages="$errors->get('ended_at')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            @foreach (['scheduled', 'active', 'completed'] as $status)
                                <option value="{{ $status }}" @selected(old('status', $session->status) === $status)>
                                    {{ ucfirst($status) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-1" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('courses.show', $session->course) }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                        <x-primary-button>Update Session</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>