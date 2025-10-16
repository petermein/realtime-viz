<?php

use App\Models\Stream;
use App\Models\StreamVisual;
use function Livewire\Volt\{state, mount};

state([
    'stream' => null,
    'stats' => null,
    'visuals' => [],
    'showVisualForm' => false,
    'newVisual' => [
        'visual_type' => 'globe',
        'config' => [],
    ],
    'testData' => [],
    'showTestForm' => false,
]);

mount(function (Stream $stream) {
    $this->stream = $stream;
    $this->loadData();
});

$loadData = function () {
    $this->stats = $this->stream->stats;
    $this->visuals = $this->stream->visuals()->where('is_active', true)->get();
};

$toggleVisualForm = function () {
    $this->showVisualForm = !$this->showVisualForm;
    if (!$this->showVisualForm) {
        $this->reset('newVisual');
    }
};

$addVisual = function () {
    $this->validate([
        'newVisual.visual_type' => 'required|string|in:globe,stats',
        'newVisual.config' => 'array',
    ]);

    StreamVisual::create([
        'stream_id' => $this->stream->id,
        'visual_type' => $this->newVisual['visual_type'],
        'config' => $this->newVisual['config'],
    ]);

    $this->loadData();
    $this->toggleVisualForm();
    
    session()->flash('message', 'Visual added successfully!');
};

$removeVisual = function ($visualId) {
    StreamVisual::findOrFail($visualId)->delete();
    
    $this->loadData();
    session()->flash('message', 'Visual removed successfully!');
};

$toggleTestForm = function () {
    $this->showTestForm = !$this->showTestForm;
    if (!$this->showTestForm) {
        $this->reset('testData');
    }
};

$sendTestData = function () {
    $this->validate([
        'testData' => 'required|array',
    ]);

    // Send test data to the stream
    $response = \Http::withHeaders([
        'Authorization' => 'Bearer ' . auth()->user()->api_token,
        'Content-Type' => 'application/json',
    ])->post("/api/streams/{$this->stream->slug}/ingest", $this->testData);

    if ($response->successful()) {
        session()->flash('message', 'Test data sent successfully!');
        $this->loadData(); // Refresh stats
    } else {
        session()->flash('error', 'Failed to send test data: ' . $response->body());
    }
};

$generateEmbedCode = function ($visualType = null) {
    $visualType = $visualType ?: 'auto';
    $embedUrl = route('embed', ['stream' => $this->stream->slug, 'type' => $visualType]);
    
    return "<iframe src=\"{$embedUrl}\" width=\"100%\" height=\"400px\" frameborder=\"0\"></iframe>";
};

?>

<div>
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">{{ $stream->name }}</h1>
                    <flux:text size="sm" class="text-gray-600 mt-1">Slug: {{ $stream->slug }}</flux:text>
                </div>
                <flux:badge :variant="$stream->is_public ? 'success' : 'secondary'">
                    {{ $stream->is_public ? 'Public' : 'Private' }}
                </flux:badge>
            </div>

            @if (session('message'))
                <flux:callout variant="success" class="mb-6">
                    {{ session('message') }}
                </flux:callout>
            @endif

            @if (session('error'))
                <flux:callout variant="danger" class="mb-6">
                    {{ session('error') }}
                </flux:callout>
            @endif

            <!-- Stream Stats -->
            @if ($stats)
                <flux:card class="mb-6">
                    <flux:heading size="lg" class="mb-4">Stream Statistics</flux:heading>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="text-center">
                            <flux:text size="2xl" class="font-bold text-blue-600">{{ number_format($stats->event_count) }}</flux:text>
                            <flux:text size="sm" class="text-gray-600">Total Events</flux:text>
                        </div>
                        <div class="text-center">
                            <flux:text size="2xl" class="font-bold text-green-600">
                                {{ $stats->last_event_at ? $stats->last_event_at->diffForHumans() : 'Never' }}
                            </flux:text>
                            <flux:text size="sm" class="text-gray-600">Last Event</flux:text>
                        </div>
                        <div class="text-center">
                            <flux:text size="2xl" class="font-bold text-purple-600">{{ count($visuals) }}</flux:text>
                            <flux:text size="sm" class="text-gray-600">Active Visuals</flux:text>
                        </div>
                    </div>
                </flux:card>
            @endif

            <!-- Visuals Section -->
            <flux:card class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <flux:heading size="lg">Visuals</flux:heading>
                    <flux:button variant="primary" wire:click="toggleVisualForm">
                        Add Visual
                    </flux:button>
                </div>

                @if ($showVisualForm)
                    <div class="border rounded-lg p-4 mb-4 bg-gray-50">
                        <flux:field>
                            <flux:label>Visual Type</flux:label>
                            <flux:select wire:model="newVisual.visual_type">
                                <option value="globe">Globe (3D Transaction Visualization)</option>
                                <option value="stats">Stats Dashboard</option>
                            </flux:select>
                        </flux:field>

                        <div class="flex gap-2 mt-4">
                            <flux:button variant="primary" wire:click="addVisual">
                                Add Visual
                            </flux:button>
                            <flux:button variant="secondary" wire:click="toggleVisualForm">
                                Cancel
                            </flux:button>
                        </div>
                    </div>
                @endif

                @forelse ($visuals as $visual)
                    <div class="border rounded-lg p-4 mb-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <flux:text size="lg" class="font-medium">{{ ucfirst($visual->visual_type) }} Visual</flux:text>
                                <flux:text size="sm" class="text-gray-600">ID: {{ $visual->id }}</flux:text>
                            </div>
                            <div class="flex gap-2">
                                <flux:button 
                                    variant="secondary" 
                                    size="sm"
                                    onclick="navigator.clipboard.writeText('{{ $generateEmbedCode($visual->visual_type) }}')"
                                >
                                    Copy Embed Code
                                </flux:button>
                                <flux:button 
                                    variant="danger" 
                                    size="sm"
                                    wire:click="removeVisual({{ $visual->id }})"
                                    wire:confirm="Are you sure you want to remove this visual?"
                                >
                                    Remove
                                </flux:button>
                            </div>
                        </div>
                    </div>
                @empty
                    <flux:text class="text-gray-500">No visuals configured</flux:text>
                @endforelse
            </flux:card>

            <!-- Test Data Section -->
            <flux:card class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <flux:heading size="lg">Test Data</flux:heading>
                    <flux:button variant="secondary" wire:click="toggleTestForm">
                        Send Test Data
                    </flux:button>
                </div>

                @if ($showTestForm)
                    <div class="border rounded-lg p-4 mb-4 bg-gray-50">
                        <flux:text size="sm" class="text-gray-600 mb-4">
                            Send test data to this stream. Make sure to include the required capabilities:
                        </flux:text>
                        
                        <div class="mb-4">
                            <flux:text size="sm" class="font-medium">Required Capabilities:</flux:text>
                            <div class="flex flex-wrap gap-1 mt-1">
                                @foreach ($stream->capabilities as $capability)
                                    <flux:badge variant="outline" size="sm">{{ $capability }}</flux:badge>
                                @endforeach
                            </div>
                        </div>

                        <flux:field>
                            <flux:label>Test Data (JSON)</flux:label>
                            <flux:textarea 
                                wire:model="testData" 
                                placeholder='{"source_location": {"lat": 40.7128, "lng": -74.0060, "label": "New York"}, "destination_location": {"lat": 51.5074, "lng": -0.1278, "label": "London"}, "amount": {"value": 1000, "currency": "USD"}, "metadata": {"test": true}}'
                                rows="8"
                            />
                            @error('testData') <flux:error>{{ $message }}</flux:error> @enderror
                        </flux:field>

                        <div class="flex gap-2 mt-4">
                            <flux:button variant="primary" wire:click="sendTestData">
                                Send Test Data
                            </flux:button>
                            <flux:button variant="secondary" wire:click="toggleTestForm">
                                Cancel
                            </flux:button>
                        </div>
                    </div>
                @endif

                <div class="bg-gray-100 rounded-lg p-4">
                    <flux:text size="sm" class="font-medium mb-2">API Endpoint:</flux:text>
                    <flux:text size="sm" class="font-mono bg-white p-2 rounded border">
                        POST /api/streams/{{ $stream->slug }}/ingest
                    </flux:text>
                    
                    <flux:text size="sm" class="font-medium mb-2 mt-4">Authentication:</flux:text>
                    <flux:text size="sm" class="font-mono bg-white p-2 rounded border">
                        Authorization: Bearer {{ auth()->user()->api_token }}
                    </flux:text>
                </div>
            </flux:card>

            <!-- Embed Code Section -->
            <flux:card>
                <flux:heading size="lg" class="mb-4">Embed Code</flux:heading>
                
                <flux:field>
                    <flux:label>Auto-detect Visual Type</flux:label>
                    <flux:textarea 
                        readonly
                        onclick="this.select()"
                        rows="3"
                    >{{ $generateEmbedCode() }}</flux:textarea>
                </flux:field>

                @if (count($visuals) > 0)
                    @foreach ($visuals as $visual)
                        <flux:field class="mt-4">
                            <flux:label>{{ ucfirst($visual->visual_type) }} Visual</flux:label>
                            <flux:textarea 
                                readonly
                                onclick="this.select()"
                                rows="3"
                            >{{ $generateEmbedCode($visual->visual_type) }}</flux:textarea>
                        </flux:field>
                    @endforeach
                @endif
            </flux:card>
        </div>
    </div>
</div>