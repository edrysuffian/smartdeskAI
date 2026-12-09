<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SmartDesk AI Ticket</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="min-h-screen flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-2xl bg-white shadow-sm border border-slate-200 rounded-lg p-8">
            <div class="mb-8">
                <p class="text-sm uppercase tracking-wide text-slate-500">SmartDesk</p>
                <h1 class="text-3xl font-semibold mt-1">Submit a support ticket</h1>
                <p class="text-slate-600 mt-2">No account needed. We classify your request automatically and route it to an agent.</p>
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <ul class="list-disc ms-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('tickets.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium mb-1" for="customer_name">Name</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required
                           class="w-full rounded border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="customer_email">Email</label>
                    <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email') }}" required
                           class="w-full rounded border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="subject">Subject</label>
                    <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="200"
                           class="w-full rounded border border-gray-300 shadow-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="category">Category</label>
                    <select id="category" name="category" required
                            class="w-full rounded border border-gray-300 shadow-sm bg-white"
                            style="appearance:auto;background:#fff;padding:0.5rem 0.75rem;">
                        <option value="" disabled @selected(old('category', '') === '')>Select a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected(old('category') === $category->value)>
                                {{ $category->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="message">Message</label>
                    <textarea id="message" name="message" rows="7" required minlength="20" maxlength="5000"
                              class="w-full rounded border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">{{ old('message') }}</textarea>
                    <p class="text-xs text-slate-500 mt-1">20–5,000 characters</p>
                </div>

                <div class="flex items-center justify-between gap-4 pt-4">
                    <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">Agent login</a>
                    <button type="submit"
                            class="inline-flex items-center px-5 py-2.5 bg-gray-900 text-white text-sm font-semibold rounded-md hover:bg-gray-800"
                            style="background:#111827;color:#fff;padding:0.65rem 1.25rem;border:0;border-radius:0.375rem;cursor:pointer;font-weight:600;">
                        Submit ticket
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
