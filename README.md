# Visual Data Streaming System

A multi-tenant visual streaming platform built with Laravel, EventSauce, and Three.js/D3.js for real-time data visualization.

## Features

- **Event-Sourced Architecture**: Built with EventSauce for reliable event storage and replay
- **Multi-Tenant Support**: Isolated streams per tenant with API token authentication
- **Real-Time Visualizations**: 
  - 3D Globe with animated transaction arcs (Three.js)
  - Live statistics dashboard with charts (D3.js)
- **Configurable Capabilities**: Define what data each stream accepts
- **Embeddable Visuals**: Embed visuals in any website via iframe
- **Admin Interface**: Livewire Volt pages for stream management

## Quick Start

### 1. Installation

```bash
# Install dependencies
composer install
npm install

# Set up environment
cp .env.example .env
php artisan key:generate

# Run migrations
php artisan migrate

# Seed sample data
php artisan db:seed

# Build frontend assets
npm run build
```

### 2. Start the Application

```bash
# Start Laravel server
php artisan serve

# In another terminal, start Vite for frontend
npm run dev
```

### 3. Access the Application

- **Admin Interface**: http://localhost:8000/streams
- **Sample Globe**: http://localhost:8000/embed/transaction-globe
- **Sample Stats**: http://localhost:8000/embed/signup-stats

## API Documentation

### Authentication

All API endpoints require authentication via Bearer token in the Authorization header:

```
Authorization: Bearer your-api-token-here
```

### Data Ingestion

**POST** `/api/streams/{stream-slug}/ingest`

Send data points to a stream for real-time visualization.

#### Request Body

The request body should contain data matching the stream's configured capabilities:

```json
{
  "source_location": {
    "lat": 40.7128,
    "lng": -74.0060,
    "label": "New York"
  },
  "destination_location": {
    "lat": 51.5074,
    "lng": -0.1278,
    "label": "London"
  },
  "amount": {
    "value": 1500,
    "currency": "USD"
  },
  "metadata": {
    "transaction_id": "TXN-001",
    "type": "wire_transfer",
    "color": "#ff6600"
  }
}
```

#### Response

```json
{
  "status": "accepted",
  "message": "Data point received successfully"
}
```

**Status Code**: `202 Accepted`

### Data Retrieval

#### Get Recent Events

**GET** `/api/streams/{stream-slug}/events?limit=100`

Returns recent events for initial visual load.

```json
{
  "stream_id": "123",
  "stream_slug": "transaction-globe",
  "events": [
    {
      "id": 1,
      "data": {
        "source_location": {...},
        "destination_location": {...}
      },
      "occurred_at": "2024-01-15T10:30:00.000Z"
    }
  ],
  "total": 1
}
```

#### Get Stream Statistics

**GET** `/api/streams/{stream-slug}/stats`

Returns aggregated statistics for the stream.

```json
{
  "stream_id": "123",
  "stream_slug": "transaction-globe",
  "event_count": 150,
  "last_event_at": "2024-01-15T10:30:00.000Z",
  "aggregate_stats": {
    "amount": {
      "count": 150,
      "sum": 225000,
      "unique_values": {...}
    }
  }
}
```

#### Get Stream Configuration

**GET** `/api/streams/{stream-slug}/config`

Returns stream configuration and capabilities.

```json
{
  "stream_id": "123",
  "stream_slug": "transaction-globe",
  "name": "Global Transaction Flow",
  "capabilities": {
    "source_location": {"required": true},
    "destination_location": {"required": true},
    "amount": {"required": false}
  },
  "settings": {...},
  "is_public": true,
  "visuals": [...]
}
```

## Capability Types

### Location Capabilities

For globe visualizations:

```json
{
  "source_location": {
    "lat": 40.7128,
    "lng": -74.0060,
    "label": "New York"
  },
  "destination_location": {
    "lat": 51.5074,
    "lng": -0.1278,
    "label": "London"
  }
}
```

### Metric Capabilities

For statistics dashboards:

```json
{
  "metric_name": "user_signups",
  "value": 1,
  "category": "organic"
}
```

### Amount Capabilities

For monetary values:

```json
{
  "amount": {
    "value": 1500,
    "currency": "USD"
  }
}
```

## Visual Types

### Globe Visual

- **Required Capabilities**: `source_location`, `destination_location`
- **Optional Capabilities**: `amount`, `metadata`
- **Features**: 3D globe with animated arcs, particle effects, camera controls

### Stats Visual

- **Required Capabilities**: `metric_name`, `value`
- **Optional Capabilities**: `category`, `timestamp`
- **Features**: Real-time counters, line charts, bar charts

## Embedding Visuals

### Auto-Detect Visual Type

```html
<iframe src="http://localhost:8000/embed/transaction-globe" 
        width="100%" 
        height="400px" 
        frameborder="0">
</iframe>
```

### Specify Visual Type

```html
<iframe src="http://localhost:8000/embed/transaction-globe?type=globe" 
        width="100%" 
        height="400px" 
        frameborder="0">
</iframe>
```

## Example Scripts

### PHP Example

```bash
php examples/ingest-transaction.php
```

### Node.js Example

```bash
node examples/ingest-signup.js
```

## Testing

```bash
# Run all tests
php artisan test

# Run specific test
php artisan test --filter=StreamIngestTest

# Run with coverage
php artisan test --coverage
```

## Architecture

### Event Sourcing

- **Aggregate Root**: `StreamAggregateRoot` manages stream state
- **Domain Events**: `StreamCreated`, `DataPointReceived`, `VisualAttached`, `VisualDetached`
- **Projections**: `StreamEventsProjector`, `StreamStatsProjector`

### Real-Time Updates

- **Broadcasting**: Laravel Echo with Pusher
- **Channels**: `stream.{streamId}` for real-time updates
- **Events**: `data.received` event with payload

### Multi-Tenancy

- **Tenants**: Isolated data per tenant
- **API Tokens**: Bearer token authentication
- **Streams**: Belong to tenants with configurable capabilities

## Development

### Adding New Visual Types

1. Create visual class extending `BaseVisual`
2. Register in `VisualLoader`
3. Add to capability definitions
4. Update admin interface

### Adding New Capabilities

1. Define in `CapabilityDefinition`
2. Create value object if needed
3. Update validation logic
4. Add to admin interface

## License

MIT License



