@extends('layouts.app')

@section('content')
    <div class="container mx-auto p-4">
        <h1 class="text-2xl font-semibold mb-4">Callback Logs</h1>

        @if (session('status'))
            <div class="bg-green-100 p-2 mb-4">{{ session('status') }}</div>
        @endif

        <form method="GET" class="flex gap-2 mb-4">
            <input name="q" value="{{ request('q') }}" placeholder="search payload/headers" class="border p-2 flex-1" />
            <input name="external_id" value="{{ request('external_id') }}" placeholder="external_id" class="border p-2" />
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Search</button>
        </form>

        <form method="POST" action="{{ route('callback.clear') }}" onsubmit="return confirm('Clear all callback logs?');">
            @csrf
            <button class="mb-2 text-sm text-red-600">Clear all logs</button>
        </form>

        <table class="min-w-full bg-white border">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>External ID</th>
                    <th>Method</th>
                    <th>IP</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr class="border-t">
                        <td class="p-2">{{ $log->id }}</td>
                        <td class="p-2">{{ $log->external_id }}</td>
                        <td class="p-2">{{ $log->method }}</td>
                        <td class="p-2">{{ $log->ip }}</td>
                        <td class="p-2">{{ $log->created_at->toDateTimeString() }}</td>
                        <td class="p-2"><a href="{{ route('callback.show', $log->id) }}" class="text-blue-600">view</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </div>
@endsection
