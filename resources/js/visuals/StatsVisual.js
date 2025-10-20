import * as d3 from 'd3';
import BaseVisual from './BaseVisual.js';

/**
 * Stats Visual - Real-time statistics dashboard
 * Required capabilities: metric_name, value
 * Optional metadata: timestamp, category
 */
class StatsVisual extends BaseVisual {
    constructor(container, config) {
        super(container, config);
        this.metrics = new Map();
        this.charts = new Map();
        this.timeWindow = 300; // 5 minutes in seconds
        this.updateInterval = null;
    }

    async initializeVisual() {
        this.setupContainer();
        this.setupMetrics();
        this.renderInitialData();
        this.startRealTimeUpdates();
    }

    setupContainer() {
        this.container.innerHTML = `
            <div class="stats-visual">
                <div class="metrics-grid" id="metrics-grid"></div>
                <div class="charts-container" id="charts-container"></div>
            </div>
        `;
        
        // Add basic styling
        const style = document.createElement('style');
        style.textContent = `
            .stats-visual {
                width: 100%;
                height: 100%;
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                overflow: hidden;
            }
            
            .metrics-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                padding: 20px;
            }
            
            .metric-card {
                background: rgba(255, 255, 255, 0.1);
                border-radius: 10px;
                padding: 20px;
                text-align: center;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
                transition: transform 0.3s ease;
            }
            
            .metric-card:hover {
                transform: translateY(-5px);
            }
            
            .metric-value {
                font-size: 2.5em;
                font-weight: bold;
                margin: 10px 0;
                background: linear-gradient(45deg, #ff6b6b, #4ecdc4);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }
            
            .metric-label {
                font-size: 1.1em;
                opacity: 0.8;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .metric-change {
                font-size: 0.9em;
                margin-top: 10px;
                padding: 5px 10px;
                border-radius: 15px;
                display: inline-block;
            }
            
            .metric-change.positive {
                background: rgba(76, 175, 80, 0.3);
                color: #4caf50;
            }
            
            .metric-change.negative {
                background: rgba(244, 67, 54, 0.3);
                color: #f44336;
            }
            
            .charts-container {
                padding: 20px;
                height: 60%;
            }
            
            .chart {
                background: rgba(255, 255, 255, 0.1);
                border-radius: 10px;
                padding: 20px;
                margin-bottom: 20px;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
            }
            
            .chart-title {
                font-size: 1.2em;
                margin-bottom: 15px;
                text-align: center;
                opacity: 0.9;
            }
        `;
        document.head.appendChild(style);
    }

    setupMetrics() {
        // Initialize metrics from initial data
        this.initialData.forEach(event => {
            this.updateMetric(event.event_data);
        });
    }

    updateMetric(eventData) {
        const { data, capabilities, metadata } = eventData;
        
        if (!capabilities.metric_name || !capabilities.value) {
            return;
        }

        const metricName = capabilities.metric_name;
        const value = parseFloat(capabilities.value);
        const timestamp = new Date(metadata.timestamp || Date.now());
        const category = metadata.category || 'default';

        if (!this.metrics.has(metricName)) {
            this.metrics.set(metricName, {
                name: metricName,
                category: category,
                values: [],
                currentValue: 0,
                previousValue: 0,
                change: 0,
                changePercent: 0,
            });
        }

        const metric = this.metrics.get(metricName);
        
        // Update values array (keep only recent data)
        metric.values.push({ value, timestamp });
        metric.values = metric.values.filter(d => 
            timestamp.getTime() - d.timestamp.getTime() < this.timeWindow * 1000
        );

        // Update current and previous values
        metric.previousValue = metric.currentValue;
        metric.currentValue = value;
        
        // Calculate change
        if (metric.previousValue !== 0) {
            metric.change = value - metric.previousValue;
            metric.changePercent = (metric.change / metric.previousValue) * 100;
        }

        this.renderMetric(metric);
    }

    renderMetric(metric) {
        const grid = document.getElementById('metrics-grid');
        let card = document.getElementById(`metric-${metric.name}`);
        
        if (!card) {
            card = document.createElement('div');
            card.id = `metric-${metric.name}`;
            card.className = 'metric-card';
            grid.appendChild(card);
        }

        const changeClass = metric.change >= 0 ? 'positive' : 'negative';
        const changeSymbol = metric.change >= 0 ? '+' : '';
        
        card.innerHTML = `
            <div class="metric-label">${metric.name}</div>
            <div class="metric-value">${this.formatValue(metric.currentValue)}</div>
            <div class="metric-change ${changeClass}">
                ${changeSymbol}${this.formatValue(metric.change)} (${changeSymbol}${metric.changePercent.toFixed(1)}%)
            </div>
        `;

        // Add animation
        card.style.transform = 'scale(1.05)';
        setTimeout(() => {
            card.style.transform = 'scale(1)';
        }, 200);
    }

    formatValue(value) {
        if (value >= 1000000) {
            return (value / 1000000).toFixed(1) + 'M';
        } else if (value >= 1000) {
            return (value / 1000).toFixed(1) + 'K';
        } else {
            return value.toFixed(0);
        }
    }

    renderInitialData() {
        // Render all metrics
        this.metrics.forEach(metric => {
            this.renderMetric(metric);
        });

        // Create charts for metrics with time series data
        this.createCharts();
    }

    createCharts() {
        const chartsContainer = document.getElementById('charts-container');
        
        this.metrics.forEach(metric => {
            if (metric.values.length > 1) {
                this.createLineChart(metric);
            }
        });
    }

    createLineChart(metric) {
        const chartsContainer = document.getElementById('charts-container');
        
        const chartDiv = document.createElement('div');
        chartDiv.id = `chart-${metric.name}`;
        chartDiv.className = 'chart';
        
        chartDiv.innerHTML = `
            <div class="chart-title">${metric.name} Trend</div>
            <svg id="svg-${metric.name}" width="100%" height="200"></svg>
        `;
        
        chartsContainer.appendChild(chartDiv);

        const svg = d3.select(`#svg-${metric.name}`);
        const width = chartDiv.clientWidth - 40;
        const height = 200;
        
        svg.attr('width', width).attr('height', height);

        const margin = { top: 20, right: 30, bottom: 30, left: 40 };
        const innerWidth = width - margin.left - margin.right;
        const innerHeight = height - margin.top - margin.bottom;

        const xScale = d3.scaleTime()
            .domain(d3.extent(metric.values, d => d.timestamp))
            .range([0, innerWidth]);

        const yScale = d3.scaleLinear()
            .domain(d3.extent(metric.values, d => d.value))
            .range([innerHeight, 0]);

        const line = d3.line()
            .x(d => xScale(d.timestamp))
            .y(d => yScale(d.value))
            .curve(d3.curveMonotoneX);

        const g = svg.append('g')
            .attr('transform', `translate(${margin.left},${margin.top})`);

        // Add gradient
        const gradient = svg.append('defs')
            .append('linearGradient')
            .attr('id', `gradient-${metric.name}`)
            .attr('gradientUnits', 'userSpaceOnUse')
            .attr('x1', 0).attr('y1', 0)
            .attr('x2', 0).attr('y2', innerHeight);

        gradient.append('stop')
            .attr('offset', '0%')
            .attr('stop-color', '#4ecdc4')
            .attr('stop-opacity', 0.8);

        gradient.append('stop')
            .attr('offset', '100%')
            .attr('stop-color', '#4ecdc4')
            .attr('stop-opacity', 0.1);

        // Add area
        const area = d3.area()
            .x(d => xScale(d.timestamp))
            .y0(innerHeight)
            .y1(d => yScale(d.value))
            .curve(d3.curveMonotoneX);

        g.append('path')
            .datum(metric.values)
            .attr('fill', `url(#gradient-${metric.name})`)
            .attr('d', area);

        // Add line
        g.append('path')
            .datum(metric.values)
            .attr('fill', 'none')
            .attr('stroke', '#4ecdc4')
            .attr('stroke-width', 2)
            .attr('d', line);

        // Add axes
        g.append('g')
            .attr('transform', `translate(0,${innerHeight})`)
            .call(d3.axisBottom(xScale).tickFormat(d3.timeFormat('%H:%M')));

        g.append('g')
            .call(d3.axisLeft(yScale).tickFormat(d => this.formatValue(d)));

        this.charts.set(metric.name, { svg, g, xScale, yScale, line, area });
    }

    updateVisual(event) {
        this.updateMetric(event);
        
        // Update charts
        const metric = this.metrics.get(event.capabilities.metric_name);
        if (metric && this.charts.has(metric.name)) {
            this.updateChart(metric);
        }
    }

    updateChart(metric) {
        const chart = this.charts.get(metric.name);
        if (!chart) return;

        // Update scales
        chart.xScale.domain(d3.extent(metric.values, d => d.timestamp));
        chart.yScale.domain(d3.extent(metric.values, d => d.value));

        // Update line
        chart.g.select('path[stroke="#4ecdc4"]')
            .datum(metric.values)
            .transition()
            .duration(500)
            .attr('d', chart.line);

        // Update area
        chart.g.select('path[fill]')
            .datum(metric.values)
            .transition()
            .duration(500)
            .attr('d', chart.area);

        // Update axes
        chart.g.select('.x-axis')
            .transition()
            .duration(500)
            .call(d3.axisBottom(chart.xScale).tickFormat(d3.timeFormat('%H:%M')));

        chart.g.select('.y-axis')
            .transition()
            .duration(500)
            .call(d3.axisLeft(chart.yScale).tickFormat(d => this.formatValue(d)));
    }

    startRealTimeUpdates() {
        // Update charts every 5 seconds
        this.updateInterval = setInterval(() => {
            this.metrics.forEach(metric => {
                if (this.charts.has(metric.name)) {
                    this.updateChart(metric);
                }
            });
        }, 5000);
    }

    cleanup() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
        }
        
        // Clean up D3 selections
        this.charts.forEach(chart => {
            chart.svg.remove();
        });
        this.charts.clear();
    }
}

export default StatsVisual;



