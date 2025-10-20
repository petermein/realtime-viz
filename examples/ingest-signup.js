const axios = require('axios');

/**
 * Example Node.js script to ingest signup statistics to a stats visual stream
 * 
 * This script demonstrates how to send metric data for real-time statistics
 * visualization with counters and charts.
 */

// Configuration
const API_URL = 'http://localhost:8000/api/streams/signup-stats/ingest';
const API_TOKEN = 'your-api-token-here'; // Replace with actual API token

// Sample signup data
const signupEvents = [
    {
        metric_name: 'user_signups',
        value: 1,
        category: 'organic',
        metadata: {
            timestamp: new Date().toISOString(),
            source: 'website',
            country: 'US'
        }
    },
    {
        metric_name: 'user_signups',
        value: 1,
        category: 'social',
        metadata: {
            timestamp: new Date().toISOString(),
            source: 'facebook',
            country: 'CA'
        }
    },
    {
        metric_name: 'revenue',
        value: 99.99,
        category: 'subscription',
        metadata: {
            timestamp: new Date().toISOString(),
            plan: 'premium',
            currency: 'USD'
        }
    },
    {
        metric_name: 'page_views',
        value: 1,
        category: 'landing',
        metadata: {
            timestamp: new Date().toISOString(),
            page: '/pricing',
            referrer: 'google'
        }
    }
];

// Function to send data to the API
async function sendMetric(metricData) {
    try {
        const response = await axios.post(API_URL, metricData, {
            headers: {
                'Authorization': `Bearer ${API_TOKEN}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });
        
        return {
            success: true,
            status: response.status,
            data: response.data
        };
    } catch (error) {
        return {
            success: false,
            status: error.response?.status || 0,
            error: error.response?.data || error.message
        };
    }
}

// Function to generate random signup data
function generateRandomSignup() {
    const categories = ['organic', 'social', 'paid', 'referral'];
    const sources = ['website', 'facebook', 'twitter', 'google', 'email'];
    const countries = ['US', 'CA', 'UK', 'DE', 'FR', 'JP', 'AU'];
    
    return {
        metric_name: 'user_signups',
        value: 1,
        category: categories[Math.floor(Math.random() * categories.length)],
        metadata: {
            timestamp: new Date().toISOString(),
            source: sources[Math.floor(Math.random() * sources.length)],
            country: countries[Math.floor(Math.random() * countries.length)]
        }
    };
}

// Function to generate random revenue data
function generateRandomRevenue() {
    const plans = ['basic', 'premium', 'enterprise'];
    const currencies = ['USD', 'EUR', 'GBP', 'CAD'];
    
    return {
        metric_name: 'revenue',
        value: Math.floor(Math.random() * 500) + 50, // Random amount between 50-550
        category: 'subscription',
        metadata: {
            timestamp: new Date().toISOString(),
            plan: plans[Math.floor(Math.random() * plans.length)],
            currency: currencies[Math.floor(Math.random() * currencies.length)]
        }
    };
}

// Main function to send sample data
async function sendSampleData() {
    console.log('Sending sample signup statistics to Visual Stream API...\n');
    
    // Send initial sample data
    for (let i = 0; i < signupEvents.length; i++) {
        const event = signupEvents[i];
        console.log(`Sending event ${i + 1}: ${event.metric_name}`);
        
        const result = await sendMetric(event);
        
        if (result.success) {
            console.log(`✓ ${event.metric_name} sent successfully`);
            console.log(`  Value: ${event.value}`);
            console.log(`  Category: ${event.category}`);
        } else {
            console.log(`✗ Failed to send ${event.metric_name}`);
            console.log(`  Status: ${result.status}`);
            console.log(`  Error: ${JSON.stringify(result.error)}`);
        }
        
        console.log('');
        
        // Wait 1 second between events
        await new Promise(resolve => setTimeout(resolve, 1000));
    }
    
    console.log('Sample data sent! Starting continuous data generation...\n');
    console.log('Press Ctrl+C to stop\n');
    
    // Send random data every 3 seconds
    setInterval(async () => {
        const randomEvent = Math.random() > 0.5 ? generateRandomSignup() : generateRandomRevenue();
        
        const result = await sendMetric(randomEvent);
        
        if (result.success) {
            console.log(`✓ ${randomEvent.metric_name}: ${randomEvent.value} (${randomEvent.category})`);
        } else {
            console.log(`✗ Failed to send ${randomEvent.metric_name}`);
        }
    }, 3000);
}

// Handle graceful shutdown
process.on('SIGINT', () => {
    console.log('\n\nStopping data generation...');
    process.exit(0);
});

// Start sending data
sendSampleData().catch(console.error);



