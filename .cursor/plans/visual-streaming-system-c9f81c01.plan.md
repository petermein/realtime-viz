<!-- c9f81c01-1203-4739-83e7-5a94f19a3be8 32226fa1-b7d4-4d3f-bd11-9827f546f035 -->
# Visual Data Streaming System Implementation

## Architecture Overview

Build a multi-tenant visual streaming platform where:

- **Streams** are the core aggregate (event-sourced with EventSauce)
- Each stream has configurable **capabilities** (location, amount, metadata, etc.)
- **Projections** provide fast read access to stream data
- **Visuals** (Three.js/D3.js) connect to streams via API + Laravel Echo
- Data ingestion via REST API endpoints with JSON payloads

## Phase 1: Foundation & Dependencies

### Install EventSauce

- Add `eventsauce/eventsauce` and `eventsauce/message-repository-for-illuminate` to composer.json
- Configure EventSauce in a new config file `config/eventsauce.php`
- Set up database tables for event storage and message outbox

### Configure Broadcasting

- Install Laravel Reverb for WebSocket support (or configure Pusher)
- Update broadcasting configuration for real-time events
- Set up Laravel Echo in frontend (`resources/js/echo.js`)

### Database Schema

Create migrations for:

- `tenants` - Multi-tenancy support (id, name, api_token, etc.)
- `streams` - Stream configuration (id, tenant_id, name, slug, capabilities JSON, settings JSON)
- `stream_visuals` - Visual assignments (id, stream_id, visual_type, config JSON)
- `domain_messages` - EventSauce event storage
- `projections_stream_events` - Projection for recent stream events (id, stream_id, event_data JSON, occurred_at)
- `projections_stream_stats` - Projection for stream statistics (stream_id, event_count, last_event_at)

## Phase 2: Event Sourcing Core

### Stream Aggregate

- Create `app/Domain/Stream/StreamAggregateRoot.php` extending EventSauce's AggregateRoot
- Define domain events:
- `StreamCreated` (stream_id, tenant_id, name, capabilities)
- `DataPointReceived` (stream_id, data, capabilities, metadata, timestamp)
- `VisualAttached` (stream_id, visual_type, config)
- `VisualDetached` (stream_id, visual_id)

### Event Store Repository

- Set up EventSauce message repository using Illuminate adapter
- Configure in `app/Providers/EventSauceServiceProvider.php`
- Register aggregate root with repository

### Capability System

- Create `app/Domain/Capabilities/CapabilityDefinition.php` - defines available capabilities
- Create value objects for common capabilities:
- `SourceLocation` (lat, lng, label)
- `DestinationLocation` (lat, lng, label)
- `Amount` (value, currency)
- `Metadata` (key-value pairs)
- Validation logic to ensure data matches stream's required capabilities

## Phase 3: Projections

### Event Projectors

- Create `app/Projections/StreamEventsProjector.php` - stores recent events for replay
- Create `app/Projections/StreamStatsProjector.php` - maintains aggregate statistics
- Register projectors to listen to domain events
- Implement retention policy (e.g., keep last 1000 events or 24 hours)

### Projection Models

- `app/Models/StreamEvent.php` - Eloquent model for projected events
- `app/Models/StreamStats.php` - Eloquent model for statistics
- Relationships and scopes for efficient querying

## Phase 4: API Layer

### Tenant & Stream Management

- `app/Models/Tenant.php` - Eloquent model with API token generation
- `app/Models/Stream.php` - Eloquent model for stream configuration
- `app/Models/StreamVisual.php` - Eloquent model for visual assignments

### API Routes (`routes/api.php`)

- `POST /api/streams/{stream}/ingest` - Ingest data points (authenticated by tenant API token)
- `GET /api/streams/{stream}/events` - Fetch recent events for initial load
- `GET /api/streams/{stream}/stats` - Fetch stream statistics
- `GET /api/streams/{stream}/config` - Get stream configuration and capabilities

### Controllers

- `app/Http/Controllers/Api/StreamIngestController.php` - Handle data ingestion
- Validate against stream capabilities
- Dispatch domain event via aggregate root
- Return 202 Accepted
- `app/Http/Controllers/Api/StreamDataController.php` - Serve projection data
- Query projections for recent events
- Return paginated results

### Form Requests

- `app/Http/Requests/IngestDataRequest.php` - Validation for incoming data points
- Validate required capabilities
- Validate metadata structure

### Middleware

- `app/Http/Middleware/AuthenticateTenantApiToken.php` - API token authentication
- Rate limiting for ingestion endpoints

## Phase 5: Real-time Broadcasting

### Broadcast Events

- Create `app/Events/StreamDataReceived.php` implements ShouldBroadcast
- Broadcasts to channel `stream.{streamId}`
- Includes event data, capabilities, timestamp
- Dispatch from projector after storing event

### Channel Authorization (`routes/channels.php`)

- Define authorization for `stream.{streamId}` channel
- Public streams: always authorize
- Private streams: check tenant/user permissions

## Phase 6: Frontend Visuals

### Base Visual Infrastructure

- Create `resources/js/visuals/BaseVisual.js` - Abstract base class for all visuals
- Initialize Echo listener for stream
- Fetch initial data from API
- Handle real-time updates
- Lifecycle methods (init, update, destroy)

### Globe Visual (Three.js)

- Create `resources/js/visuals/GlobeVisual.js`
- Render 3D globe using Three.js
- Animate arcs from source to destination locations
- Particle effects for transactions
- Camera controls and interactions
- Required capabilities: `source_location`, `destination_location`
- Optional metadata: `amount`, `label`, `color`

### Stats Dashboard Visual (D3.js)

- Create `resources/js/visuals/StatsVisual.js`
- Real-time counters with animations
- Line charts for trends over time
- Bar charts for categorical data
- Required capabilities: `metric_name`, `value`
- Optional metadata: `timestamp`, `category`

### Visual Loader

- Create `resources/js/visuals/VisualLoader.js`
- Factory pattern to instantiate correct visual type
- Load visual configuration from API
- Mount visual to DOM element

### Blade Components

- Create `resources/views/components/stream-visual.blade.php`
- Accepts stream ID and visual type as props
- Renders container div
- Initializes JavaScript visual loader
- Create `resources/views/components/embed-visual.blade.php`
- Standalone embeddable version with minimal chrome
- Include necessary CSS/JS assets

## Phase 7: Admin Interface (Livewire Volt)

### Stream Management

- Create Volt page `resources/views/pages/streams/index.blade.php`
- List all streams for authenticated tenant
- Create new stream with capability selection
- Create Volt page `resources/views/pages/streams/show.blade.php`
- View stream details and statistics
- Configure attached visuals
- Generate embed code
- Test data ingestion

### Visual Configuration

- Create Volt component `resources/views/livewire/stream-visual-configurator.blade.php`
- Select visual type (globe, stats, etc.)
- Configure visual-specific settings
- Preview visual with sample data

## Phase 8: Testing

### Feature Tests

- `tests/Feature/StreamIngestTest.php` - Test data ingestion API
- Valid data ingestion
- Validation failures
- API token authentication
- Rate limiting
- `tests/Feature/StreamProjectionTest.php` - Test projections
- Events are projected correctly
- Statistics are updated
- Retention policy works
- `tests/Feature/StreamBroadcastTest.php` - Test broadcasting
- Events are broadcast to correct channels
- Channel authorization works

### Unit Tests

- `tests/Unit/Domain/StreamAggregateRootTest.php` - Test aggregate behavior
- `tests/Unit/Domain/CapabilityValidationTest.php` - Test capability validation

## Phase 9: Documentation & Examples

### API Documentation

- Document ingestion endpoint with example payloads for each capability type
- Document authentication (API token in Bearer header)
- Document rate limits

### Example Implementations

- Create example scripts in `examples/` directory:
- `examples/ingest-transaction.php` - Sample PHP ingestion script
- `examples/ingest-signup.js` - Sample Node.js ingestion script

### Seeder with Sample Data

- Update `database/seeders/DatabaseSeeder.php`
- Create sample tenant
- Create sample streams (transaction globe, signup stats)
- Generate sample events for testing visuals

## Technical Decisions

**Event Sourcing**: EventSauce provides lightweight event sourcing without excessive complexity. Events are stored in `domain_messages` table and replayed through projections.

**Broadcasting**: Using Pusher (already installed) for WebSocket connections. Laravel Echo handles client-side subscriptions.

**Capabilities**: Stored as JSON in streams table. Validation happens at ingestion time using custom validator that checks against capability definitions.

**Projections**: Two main projections - recent events (for initial visual load) and statistics (for dashboards). Projections are eventually consistent.

**Multi-tenancy**: Simple tenant model with API tokens. Each stream belongs to a tenant. Row-level security via Eloquent global scopes.

**Visuals**: Framework-agnostic JavaScript classes that can be embedded anywhere. Communication via API + Echo only.

### To-dos

- [ ] Install EventSauce, configure broadcasting, and set up database schema
- [ ] Implement Stream aggregate root, domain events, and EventSauce repository
- [ ] Create projectors for stream events and statistics with retention policies
- [ ] Build API endpoints for data ingestion and stream data retrieval
- [ ] Set up real-time broadcasting of stream events via Laravel Echo
- [ ] Create Three.js globe visual and D3.js stats visual with base infrastructure
- [ ] Build Livewire Volt pages for stream and visual management
- [ ] Write feature and unit tests for all components
- [ ] Create API documentation, examples, and seed sample data