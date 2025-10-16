<?php

namespace Tests\Feature;

use Tests\TestCase;

class SimulateDataCommandTest extends TestCase
{
    public function test_simulate_data_command_help_displays_correctly(): void
    {
        $this->artisan('simulate:data --help')
            ->assertExitCode(0);
    }

    public function test_simulate_data_command_with_default_options(): void
    {
        $this->artisan('simulate:data')
            ->expectsOutput('Starting data simulation...')
            ->expectsOutput('Type: globe')
            ->expectsOutput('Count: 10')
            ->expectsOutput('Delay: 1s')
            ->expectsOutput('API URL: http://localhost:8000')
            ->expectsOutput('Using stream: Globe Stream (transaction-globe)')
            ->expectsOutput('Note: Using demo API token for testing')
            ->assertExitCode(0);
    }

    public function test_simulate_data_command_with_custom_options(): void
    {
        $this->artisan('simulate:data --count=5 --delay=2 --type=stats --stream=my-stream')
            ->expectsOutput('Starting data simulation...')
            ->expectsOutput('Type: stats')
            ->expectsOutput('Count: 5')
            ->expectsOutput('Delay: 2s')
            ->expectsOutput('API URL: http://localhost:8000')
            ->expectsOutput('Using stream: Custom Stream (my-stream)')
            ->expectsOutput('Note: Using demo API token for testing')
            ->assertExitCode(0);
    }

    public function test_simulate_data_command_generates_globe_data(): void
    {
        $this->artisan('simulate:data --count=1 --type=globe')
            ->expectsOutput('Generating datapoint 1/1...')
            ->assertExitCode(0);
    }

    public function test_simulate_data_command_generates_stats_data(): void
    {
        $this->artisan('simulate:data --count=1 --type=stats')
            ->expectsOutput('Generating datapoint 1/1...')
            ->assertExitCode(0);
    }
}
