<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">User &amp; Role Management</h2>
                <p class="text-sm text-gray-500">Manage accounts and assign Admin, Lecturer, or Student roles</p>
            </div>
            <a href="{{ route('admin.users.create') }}"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                + New User
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-md text-sm">
                {{ session('success') }}
            </div>
            @endif

            @if (session('error'))
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-md text-sm">
                {{ session('error') }}
            </div>
            @endif

            <!-- Search & Role Filter -->
            <form method="GET" action="{{ route('admin.users.index') }}"
                class="bg-white p-4 shadow-sm sm:rounded-lg flex flex-col sm:flex-row gap-4 items-end">
                <div class="w-full sm:flex-1">
                    <label for="search" class="block text-xs font-semibold uppercase text-gray-600">Search</label>
                    <input id="search" name="search" type="text" value="{{ $search }}"
                        placeholder="Search by name or email..."
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm" />
                </div>

                <div class="w-full sm:w-48">
                    <label for="role" class="block text-xs font-semibold uppercase text-gray-600">Role</label>
                    <select id="role" name="role" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All Roles</option>
                        @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected($roleFilter===$role)>
                            {{ ucfirst($role) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit"
                        class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                        Filter
                    </button>
                    <a href="{{ route('admin.users.index') }}"
                        class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200">
                        Reset
                    </a>
                </div>
            </form>

            <!-- Users Table -->
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                        <tr>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Email</th>
                            <th class="px-6 py-3">Role</th>
                            <th class="px-6 py-3">Joined</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($users as $user)
                        @php
                        $roleName = $user->getRoleNames()->first() ?? 'none';
                        $badgeClass = match ($roleName) {
                        'admin' => 'bg-purple-100 text-purple-800',
                        'lecturer' => 'bg-indigo-100 text-indigo-800',
                        'student' => 'bg-emerald-100 text-emerald-800',
                        default => 'bg-gray-100 text-gray-700',
                        };
                        @endphp
                        <tr>
                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                <span class="ml-1 text-xs text-gray-400">(You)</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $user->email }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-0.5 text-xs rounded-full font-medium {{ $badgeClass }}">
                                    {{ ucfirst($roleName) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-500">{{ $user->created_at->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <a href="{{ route('admin.users.edit', $user) }}" class="text-amber-600 hover:underline">Edit</a>
                                @if ($user->id !== auth()->id())
                                <button
                                    type="button"
                                    x-data=""
                                    x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion-{{ $user->id }}')"
                                    class="text-red-600 hover:underline">
                                    Delete
                                </button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">No users matched your filter.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $users->links() }}
            </div>
        </div>
    </div>
    @foreach ($users as $user)
        @if ($user->id !== auth()->id())
            <x-modal name="confirm-user-deletion-{{ $user->id }}" focusable>
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="p-6">
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900">
                        Delete user {{ $user->name }}?
                    </h2>

                    <p class="mt-2 text-sm text-gray-600">
                        This will permanently delete this account and remove their related records. This action cannot be undone.
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button type="button" x-on:click="$dispatch('close')">
                            Cancel
                        </x-secondary-button>

                        <x-danger-button type="submit">
                            Delete User
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach
</x-app-layout>