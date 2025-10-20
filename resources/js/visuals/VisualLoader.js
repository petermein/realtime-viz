import BaseVisual from './BaseVisual.js';
import GlobeVisual from './GlobeVisual.js';
import StatsVisual from './StatsVisual.js';

/**
 * Visual Loader - Factory pattern to instantiate correct visual type
 */
class VisualLoader {
    constructor() {
        this.visualTypes = {
            'globe': GlobeVisual,
            'stats': StatsVisual,
        };
    }

    /**
     * Load visual configuration from API
     */
    async loadVisualConfig(streamId) {
        try {
            const response = await fetch(`/api/streams/${streamId}/config`);
            if (!response.ok) {
                throw new Error(`Failed to load visual config: ${response.statusText}`);
            }
            
            const config = await response.json();
            return config;
        } catch (error) {
            console.error('Error loading visual config:', error);
            throw error;
        }
    }

    /**
     * Mount visual to DOM element
     */
    async mountVisual(container, streamId, visualType = null) {
        try {
            // Load visual configuration
            const config = await this.loadVisualConfig(streamId);
            
            // Determine visual type
            const type = visualType || this.determineVisualType(config);
            
            // Get visual class
            const VisualClass = this.visualTypes[type];
            if (!VisualClass) {
                throw new Error(`Unknown visual type: ${type}`);
            }

            // Create visual instance
            const visualConfig = {
                streamId: streamId,
                ...config,
            };

            const visual = new VisualClass(container, visualConfig);
            
            // Initialize visual
            await visual.init();
            
            return visual;
        } catch (error) {
            console.error('Error mounting visual:', error);
            this.showError(container, error.message);
            throw error;
        }
    }

    /**
     * Determine visual type based on stream capabilities
     */
    determineVisualType(config) {
        const capabilities = config.capabilities || {};
        
        // Check for location-based capabilities (globe visual)
        if (capabilities.source_location || capabilities.destination_location) {
            return 'globe';
        }
        
        // Check for metric-based capabilities (stats visual)
        if (capabilities.metric_name || capabilities.value) {
            return 'stats';
        }
        
        // Default to stats visual
        return 'stats';
    }

    /**
     * Show error message in container
     */
    showError(container, message) {
        container.innerHTML = `
            <div style="
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100%;
                background: #f8f9fa;
                color: #dc3545;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                text-align: center;
                padding: 20px;
                border-radius: 8px;
                border: 2px dashed #dc3545;
            ">
                <div>
                    <h3>Visual Loading Error</h3>
                    <p>${message}</p>
                    <small>Please check the stream configuration and try again.</small>
                </div>
            </div>
        `;
    }

    /**
     * Register a new visual type
     */
    registerVisualType(type, VisualClass) {
        if (!VisualClass.prototype instanceof BaseVisual) {
            throw new Error('Visual class must extend BaseVisual');
        }
        
        this.visualTypes[type] = VisualClass;
    }

    /**
     * Get available visual types
     */
    getAvailableTypes() {
        return Object.keys(this.visualTypes);
    }

    /**
     * Check if visual type is supported
     */
    isTypeSupported(type) {
        return type in this.visualTypes;
    }
}

// Create global instance
window.VisualLoader = new VisualLoader();

export default VisualLoader;



