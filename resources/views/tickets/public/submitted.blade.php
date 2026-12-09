<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket submitted · SmartDesk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="min-h-screen flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-xl bg-white shadow-sm border border-slate-200 rounded-lg p-8 text-center">
            <p class="text-sm uppercase tracking-wide text-slate-500">SmartDesk</p>
            <h1 class="text-3xl font-semibold mt-2">Ticket received</h1>
            <p class="mt-4 text-slate-600">Thank you, {{ $ticket->customer_name }}. Keep this reference for follow-up:</p>
            <p class="mt-4 text-2xl font-mono font-semibold tracking-wide">{{ $ticket->reference }}</p>
            <p class="mt-6 text-sm text-slate-500">We are classifying your ticket automatically. An agent will reply by email.</p>
            <a href="{{ route('home') }}" class="inline-flex mt-8 px-4 py-2 bg-slate-900 text-white rounded hover:bg-slate-800">Submit another ticket</a>
        </div>
    </div>
</body>
</html>
