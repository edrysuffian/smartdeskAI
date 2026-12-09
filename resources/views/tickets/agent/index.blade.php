<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Agent dashboard</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
            @endif

            <div class="bg-white border border-gray-200 rounded p-4">
                <h3 class="font-semibold mb-3">Stats</h3>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-sm">
                    @foreach ($categories as $category)
                        <div class="border rounded p-3">
                            <div class="text-gray-500">{{ $category->label() }}</div>
                            <div class="text-xl font-semibold">{{ $stats['by_category'][$category->value] ?? 0 }}</div>
                        </div>
                    @endforeach
                    <div class="border rounded p-3">
                        <div class="text-gray-500">Agent re-classified</div>
                        <div class="text-xl font-semibold">
                            @php
                                $share = $stats['total_classified'] > 0
                                    ? round(($stats['reclassified'] / $stats['total_classified']) * 100, 1)
                                    : 0;
                            @endphp
                            {{ $stats['reclassified'] }} ({{ $share }}%)
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded p-4">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                    <div>
                        <label for="filter-q" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                        <input id="filter-q" type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                               placeholder="Subject or message"
                               class="w-full rounded-md border border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label for="filter-category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <select id="filter-category" name="category"
                                class="w-full rounded-md border border-gray-300 shadow-sm bg-white">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>
                                    {{ $category->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filter-priority" class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
                        <select id="filter-priority" name="priority"
                                class="w-full rounded-md border border-gray-300 shadow-sm bg-white">
                            <option value="">All priorities</option>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>
                                    {{ $priority->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filter-status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select id="filter-status" name="status"
                                class="w-full rounded-md border border-gray-300 shadow-sm bg-white">
                            <option value="">All statuses</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-md bg-gray-900 text-white px-4 py-2 h-[42px]">Filter</button>
                </form>
            </div>

            <div class="bg-white border border-gray-200 rounded overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left">
                        <tr>
                            <th class="px-4 py-3">Reference</th>
                            <th class="px-4 py-3">Subject</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Priority</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">AI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr class="border-t hover:bg-gray-50">
                                <td class="px-4 py-3 font-mono">
                                    <a class="text-blue-700 hover:underline" href="{{ route('agent.tickets.show', $ticket) }}">{{ $ticket->reference }}</a>
                                </td>
                                <td class="px-4 py-3">{{ $ticket->subject }}</td>
                                <td class="px-4 py-3">{{ $ticket->category?->label() ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $ticket->priority?->label() ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $ticket->status->label() }}</td>
                                <td class="px-4 py-3">{{ $ticket->ai_status->label() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">No tickets found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $tickets->links() }}</div>
        </div>
    </div>
</x-app-layout>
