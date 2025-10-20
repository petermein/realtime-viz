/**
 * Base Visual Class
 * Abstract base class for all visual components
 */
class BaseVisual {
    constructor(container, config) {
        this.container = container;
        this.config = config;
        this.streamId = config.streamId;
        this.echo = window.Echo;
        this.isInitialized = false;
        this.eventListeners = [];
    }

    /**
     * Initialize the visual
     */
    async init() {
        if (this.isInitialized) {
            return;
        }

        try {
            // Fetch initial data
            await this.fetchInitialData();
            
            // Set up real-time listeners
            this.setupRealtimeListeners();
            
            // Initialize visual-specific components
            await this.initializeVisual();
            
            this.isInitialized = true;
            console.log(`Visual ${this.constructor.name} initialized`);
        } catch (error) {
            console.error(`Failed to initialize visual:`, error);
            throw error;
        }
    }

    /**
     * Fetch initial data from API
     */
    async fetchInitialData() {
        const response = await fetch(`/api/streams/${this.streamId}/events?limit=100`);
        if (!response.ok) {
            throw new Error(`Failed to fetch initial data: ${response.statusText}`);
        }
        
        const data = await response.json();
        this.initialData = data.events;
    }

    /**
     * Set up real-time event listeners
     */
    setupRealtimeListeners() {
        const channel = this.echo.channel(`stream.${this.streamId}`);
        
        channel.listen('data.received', (event) => {
            this.handleRealtimeUpdate(event);
        });

        this.eventListeners.push({
            channel: channel,
            event: 'data.received'
        });
    }

    /**
     * Handle real-time data updates
     */
    handleRealtimeUpdate(event) {
        console.log('Real-time update received:', event);
        this.updateVisual(event);
    }

    /**
     * Initialize visual-specific components (to be implemented by subclasses)
     */
    async initializeVisual() {
        throw new Error('initializeVisual must be implemented by subclass');
    }

    /**
     * Update visual with new data (to be implemented by subclasses)
     */
    updateVisual(event) {
        throw new Error('updateVisual must be implemented by subclass');
    }

    /**
     * Destroy the visual and clean up resources
     */
    destroy() {
        // Remove event listeners
        this.eventListeners.forEach(({ channel, event }) => {
            channel.stopListening(event);
        });
        
        this.eventListeners = [];
        
        // Call subclass cleanup
        this.cleanup();
        
        this.isInitialized = false;
        console.log(`Visual ${this.constructor.name} destroyed`);
    }

    /**
     * Cleanup visual-specific resources (to be implemented by subclasses)
     */
    cleanup() {
        // Override in subclasses
    }
}

export default BaseVisual;



