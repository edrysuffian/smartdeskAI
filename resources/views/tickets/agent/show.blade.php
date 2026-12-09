<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $ticket->reference }}</h2>
            <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900">Back to dashboard</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white border border-gray-200 rounded p-5 space-y-3">
                        <h3 class="font-semibold text-lg">{{ $ticket->subject }}</h3>
                        <p class="text-sm text-gray-500">
                            From {{ $ticket->customer_name }} &lt;{{ $ticket->customer_email }}&gt;
                            · {{ $ticket->created_at?->diffForHumans() }}
                        </p>
                        <div class="whitespace-pre-wrap text-gray-800 border-t pt-4">{{ $ticket->message }}</div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="font-semibold">Draft reply</h3>
                            <div class="flex gap-2">
                                <button id="generate-draft" type="button" class="px-3 py-2 rounded bg-gray-900 text-white text-sm">Generate draft</button>
                                <button id="stream-draft" type="button" class="px-3 py-2 rounded border border-gray-300 text-sm">Stream draft</button>
                            </div>
                        </div>
                        <p id="draft-status" class="text-sm text-gray-500"></p>
                        <form method="POST" action="{{ route('agent.tickets.reply', $ticket) }}">
                            @csrf
                            <textarea id="reply" name="reply" rows="10" class="w-full rounded border-gray-300" required>{{ old('reply', $ticket->reply ?? $ticket->draft_reply) }}</textarea>
                            <div class="mt-3 flex justify-end">
                                <button class="px-4 py-2 rounded bg-emerald-700 text-white">Save reply</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white border border-gray-200 rounded p-5 space-y-3">
                        <h3 class="font-semibold">AI status</h3>
                        <p>
                            <span @class([
                                'inline-flex px-2 py-1 rounded text-sm',
                                'bg-amber-100 text-amber-800' => $ticket->ai_status->value === 'pending',
                                'bg-green-100 text-green-800' => $ticket->ai_status->value === 'done',
                                'bg-red-100 text-red-800' => $ticket->ai_status->value === 'failed',
                            ])>
                                {{ $ticket->ai_status->label() }}
                            </span>
                        </p>
                        @if ($ticket->summary)
                            <p class="text-sm text-gray-700"><strong>Summary:</strong> {{ $ticket->summary }}</p>
                        @endif
                        <p class="text-sm"><strong>Sentiment:</strong> {{ $ticket->sentiment?->label() ?? '—' }}</p>
                        <p class="text-sm"><strong>Language:</strong> {{ $ticket->language ?? '—' }}</p>
                        @if ($ticket->ai_status->value === 'failed')
                            <form method="POST" action="{{ route('agent.tickets.retry', $ticket) }}">
                                @csrf
                                <button class="mt-2 px-3 py-2 rounded bg-red-700 text-white text-sm">Retry classification</button>
                            </form>
                        @endif
                    </div>

                    <div class="bg-white border border-gray-200 rounded p-5">
                        <h3 class="font-semibold mb-3">Manual override</h3>
                        <form method="POST" action="{{ route('agent.tickets.classification', $ticket) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="override-category" class="block text-sm font-medium text-gray-700 mb-1">
                                    Category <span class="text-gray-500 font-normal">(source: {{ $ticket->category_source?->label() ?? '—' }})</span>
                                </label>
                                <select id="override-category" name="category"
                                        class="w-full rounded-md border border-gray-300 shadow-sm bg-white" required>
                                    <option value="" disabled @selected($ticket->category === null)>Select category</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->value }}" @selected($ticket->category?->value === $category->value)>
                                            {{ $category->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="override-priority" class="block text-sm font-medium text-gray-700 mb-1">
                                    Priority <span class="text-gray-500 font-normal">(source: {{ $ticket->priority_source?->label() ?? '—' }})</span>
                                </label>
                                <select id="override-priority" name="priority"
                                        class="w-full rounded-md border border-gray-300 shadow-sm bg-white" required>
                                    <option value="" disabled @selected($ticket->priority === null)>Select priority</option>
                                    @foreach ($priorities as $priority)
                                        <option value="{{ $priority->value }}" @selected($ticket->priority?->value === $priority->value)>
                                            {{ $priority->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="px-3 py-2 rounded bg-gray-900 text-white text-sm">Save classification</button>
                        </form>
                    </div>

                    <div class="bg-white border border-gray-200 rounded p-5">
                        <h3 class="font-semibold mb-3">Status</h3>
                        <form method="POST" action="{{ route('agent.tickets.status', $ticket) }}" class="flex gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="w-full rounded border-gray-300">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected($ticket->status->value === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                            <button class="px-3 py-2 rounded border border-gray-300 text-sm">Update</button>
                        </form>
                    </div>

                    <div class="bg-white border border-gray-200 rounded p-5">
                        <h3 class="font-semibold mb-3">Similar tickets</h3>
                        @forelse ($similarTickets as $similar)
                            <a href="{{ route('agent.tickets.show', $similar) }}" class="block border rounded p-3 mb-2 hover:bg-gray-50">
                                <div class="font-mono text-xs text-gray-500">{{ $similar->reference }}</div>
                                <div class="text-sm">{{ $similar->subject }}</div>
                            </a>
                        @empty
                            <p class="text-sm text-gray-500">No similar tickets yet. Embeddings are stored when using a real OpenAI provider.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const reply = document.getElementById('reply');
        const statusEl = document.getElementById('draft-status');

        document.getElementById('generate-draft').addEventListener('click', async () => {
            statusEl.textContent = 'Generating draft...';
            const response = await fetch(@json(route('agent.tickets.draft', $ticket)), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({}),
            });

            const data = await response.json();
            if (!response.ok) {
                statusEl.textContent = data.message || 'Draft generation failed.';
                return;
            }

            reply.value = data.draft;
            statusEl.textContent = 'Draft ready. Edit if needed, then save.';
        });

        document.getElementById('stream-draft').addEventListener('click', async () => {
            statusEl.textContent = 'Streaming draft...';
            reply.value = '';
            const source = new EventSource(@json(route('agent.tickets.draft.stream', $ticket)));

            source.onmessage = (event) => {
                const payload = JSON.parse(event.data);
                if (payload.error) {
                    statusEl.textContent = payload.error;
                    source.close();
                    return;
                }
                if (payload.done) {
                    statusEl.textContent = 'Stream complete. Edit if needed, then save.';
                    source.close();
                    return;
                }
                if (payload.chunk) {
                    reply.value += payload.chunk;
                }
            };

            source.onerror = () => {
                statusEl.textContent = 'Stream interrupted.';
                source.close();
            };
        });
    </script>
</x-app-layout>
