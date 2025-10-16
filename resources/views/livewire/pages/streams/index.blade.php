<?php

use App\Models\Stream;
use App\Models\Tenant;
use function Livewire\Volt\{state, mount};

state([
    'streams' => [],
    'showCreateForm' => false,
    'newStream' => [
        'name' => '',
        'capabilities' => [],
        'is_public' => false,
    ],
    'availableCapabilities' => [
        'source_location' => [
            'name' => 'Source Location',
            'type' => 'location',
            'required' => false,
            'description' => 'Starting point for transactions or events',
        ],
        'destination_location' => [
            'name' => 'Destination Location', 
            'type' => 'location',
            'required' => false,
            'description' => 'End point for transactions or events',
        ],
        'amount' => [
            'name' => 'Amount',
            'type' => 'amount',
            'required' => false,
            'description' => 'Monetary value or quantity',
        ],
        'metric_name' => [
            'name' => 'Metric Name',
            'type' => 'metric',
            'required' => false,
            'description' => 'Name of the metric being tracked',
        ],
        'value' => [
            'name' => 'Value',
            'type' => 'metric',
            'required' => false,
            'description' => 'Numeric value of the metric',
        ],
    ],
]);

mount(function () {
    $this->loadStreams();
});

$loadStreams = function () {
    $this->streams = Stream::where('tenant_id', auth()->id())->get();
};

$toggleCreateForm = function () {
    $this->showCreateForm = !$this->showCreateForm;
    if (!$this->showCreateForm) {
        $this->reset('newStream');
    }
};

$createStream = function () {
    $this->validate([
        'newStream.name' => 'required|string|max:255',
        'newStream.capabilities' => 'required|array|min:1',
        'newStream.is_public' => 'boolean',
    ]);

    $stream = Stream::create([
        'tenant_id' => auth()->id(),
        'name' => $this->newStream['name'],
        'capabilities' => $this->newStream['capabilities'],
        'is_public' => $this->newStream['is_public'],
    ]);

    $this->loadStreams();
    $this->toggleCreateForm();
    
    session()->flash('message', 'Stream created successfully!');
};

$deleteStream = function ($streamId) {
    $stream = Stream::findOrFail($streamId);
    $stream->delete();
    
    $this->loadStreams();
    session()->flash('message', 'Stream deleted successfully!');
};

$toggleCapability = function ($capability) {
    if (in_array($capability, $this->newStream['capabilities'])) {
        $this->newStream['capabilities'] = array_filter(
            $this->newStream['capabilities'],
            fn($c) => $c !== $capability
        );
    } else {
        $this->newStream['capabilities'][] = $capability;
    }
};

?>

<div>
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-gray-900">Stream Management</h1>
                <flux:button variant="primary" wire:click="toggleCreateForm">
                    Create New Stream
                </flux:button>
            </div>

            @if (session('message'))
                <flux:callout variant="success" class="mb-6">
                    {{ session('message') }}
                </flux:callout>
            @endif

            @if ($showCreateForm)
                <flux:card class="mb-6">
                    <flux:heading size="lg" class="mb-4">Create New Stream</flux:heading>
                    
                    <flux:field>
                        <flux:label>Stream Name</flux:label>
                        <flux:input wire:model="newStream.name" placeholder="Enter stream name" />
                        @error('newStream.name') <flux:error>{{ $message }}</flux:error> @enderror
                    </flux:field>

                    <flux:field class="mt-4">
                        <flux:label>Capabilities</flux:label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                            @foreach ($availableCapabilities as $key => $capability)
                                <flux:checkbox 
                                    wire:click="toggleCapability('{{ $key }}')"
                                    :checked="in_array('{{ $key }}', $newStream['capabilities'])"
                                >
                                    <div>
                                        <div class="font-medium">{{ $capability['name'] }}</div>
                                        <div class="text-sm text-gray-500">{{ $capability['description'] }}</div>
                                    </div>
                                </flux:checkbox>
                            @endforeach
                        </div>
                        @error('newStream.capabilities') <flux:error>{{ $message }}</flux:error> @enderror
                    </flux:field>

                    <flux:field class="mt-4">
                        <flux:checkbox wire:model="newStream.is_public">
                            Public Stream (accessible without authentication)
                        </flux:checkbox>
                    </flux:field>

                    <div class="flex gap-2 mt-6">
                        <flux:button variant="primary" wire:click="createStream">
                            Create Stream
                        </flux:button>
                        <flux:button variant="secondary" wire:click="toggleCreateForm">
                            Cancel
                        </flux:button>
                    </div>
                </flux:card>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($streams as $stream)
                    <flux:card>
                        <div class="flex justify-between items-start mb-4">
                            <flux:heading size="md">{{ $stream->name }}</flux:heading>
                            <flux:badge :variant="$stream->is_public ? 'success' : 'secondary'">
                                {{ $stream->is_public ? 'Public' : 'Private' }}
                            </flux:badge>
                        </div>

                        <div class="mb-4">
                            <flux:text size="sm" class="text-gray-600 mb-2">Capabilities:</flux:text>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($stream->capabilities as $capability)
                                    <flux:badge variant="outline" size="sm">
                                        {{ $availableCapabilities[$capability]['name'] ?? $capability }}
                                    </flux:badge>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-4">
                            <flux:text size="sm" class="text-gray-600">Slug:</flux:text>
                            <flux:text size="sm" class="font-mono">{{ $stream->slug }}</flux:text>
                        </div>

                        @if ($stream->stats)
                            <div class="mb-4">
                                <flux:text size="sm" class="text-gray-600">Events:</flux:text>
                                <flux:text size="sm">{{ number_format($stream->stats->event_count) }}</flux:text>
                            </div>
                        @endif

                        <div class="flex gap-2">
                            <flux:button 
                                variant="primary" 
                                size="sm"
                                href="{{ route('streams.show', $stream) }}"
                            >
                                View
                            </flux:button>
                            <flux:button 
                                variant="danger" 
                                size="sm"
                                wire:click="deleteStream({{ $stream->id }})"
                                wire:confirm="Are you sure you want to delete this stream?"
                            >
                                Delete
                            </flux:button>
                        </div>
                    </flux:card>
                @empty
                    <div class="col-span-full text-center py-12">
                        <flux:text size="lg" class="text-gray-500 mb-4">No streams found</flux:text>
                        <flux:button variant="primary" wire:click="toggleCreateForm">
                            Create Your First Stream
                        </flux:button>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>