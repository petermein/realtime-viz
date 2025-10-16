<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Stream\StreamAggregateRoot;
use App\Projections\StreamEventsProjector;
use App\Projections\StreamStatsProjector;
use EventSauce\EventSourcing\AggregateRootRepository;
use EventSauce\EventSourcing\EventSourcedAggregateRootRepository;
use EventSauce\EventSourcing\MessageRepository;
use EventSauce\EventSourcing\Serialization\ConstructingMessageSerializer;
use EventSauce\EventSourcing\Serialization\MessageSerializer;
use EventSauce\EventSourcing\Serialization\ObjectMapperPayloadSerializer;
use EventSauce\IdEncoding\BinaryUuidIdEncoder;
use EventSauce\MessageRepository\IlluminateMessageRepository\IlluminateMessageRepository;
use Illuminate\Support\ServiceProvider;

final class EventSauceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MessageSerializer::class, function () {
            return new ConstructingMessageSerializer(
                payloadSerializer: new ObjectMapperPayloadSerializer
            );
        });

        $this->app->singleton(MessageRepository::class, function ($app) {
            return new IlluminateMessageRepository(
                connection: $app['db']->connection(),
                tableName: 'domain_messages',
                serializer: $app[MessageSerializer::class],
                aggregateRootIdEncoder: new BinaryUuidIdEncoder,
                eventIdEncoder: new BinaryUuidIdEncoder,
            );
        });

        $this->app->singleton(AggregateRootRepository::class, function ($app) {
            return new EventSourcedAggregateRootRepository(
                StreamAggregateRoot::class,
                $app[MessageRepository::class],
            );
        });

        // Register projectors
        $this->app->singleton(StreamEventsProjector::class);
        $this->app->singleton(StreamStatsProjector::class);
    }

    public function boot(): void
    {
        // Register projectors as event consumers
        $this->app->make(StreamEventsProjector::class);
        $this->app->make(StreamStatsProjector::class);
    }
}
