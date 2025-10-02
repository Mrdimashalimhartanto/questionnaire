@extends('layouts.app')

@section('content')
    <div class="container mx-auto p-4">
        <a href="{{ route('callback.index') }}" class="text-sm text-blue-600 mb-4 inline-block">← back</a>
        <h1 class="text-xl font-semibold">Callback #{{ $log->id }}</h1>

        <div class="mt-4">
            <p><strong>External ID:</strong> {{ $log->external_id }}</p>
            <p><strong>Method:</strong> {{ $log->method }}</p>
            <p><strong>Path:</strong> {{ $log->path }}</p>
            <p><strong>IP:</strong> {{ $log->ip }}</p>
            <p><strong>User Agent:</strong> {{ $log->user_agent }}</p>
            <p><strong>Created:</strong> {{ $log->created_at->toDateTimeString() }}</p>
        </div>

        <hr class="my-4">

        <h2 class="font-semibold">Headers</h2>
        <pre class="bg-gray-100 p-3 rounded">{{ json_encode($log->headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>

        <h2 class="font-semibold mt-4">Query</h2>
        <pre class="bg-gray-100 p-3 rounded">{{ json_encode($log->query ? json_decode($log->query) : null, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>

        <h2 class="font-semibold mt-4">Payload (raw)</h2>
        <pre class="bg-gray-100 p-3 rounded">{{ $log->payload }}</pre>
    </div>
@endsection
