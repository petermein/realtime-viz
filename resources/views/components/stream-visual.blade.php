@props(['streamId', 'visualType' => null, 'width' => '100%', 'height' => '600px'])

<div 
    id="stream-visual-{{ $streamId }}" 
    class="stream-visual-container"
    style="width: {{ $width }}; height: {{ $height }};"
    data-stream-id="{{ $streamId }}"
    data-visual-type="{{ $visualType }}"
>
    <div class="visual-loading" style="
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        background: #f8f9fa;
        color: #6c757d;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    ">
        <div style="text-align: center;">
            <div style="
                width: 40px;
                height: 40px;
                border: 4px solid #e9ecef;
                border-top: 4px solid #007bff;
                border-radius: 50%;
                animation: spin 1s linear infinite;
                margin: 0 auto 20px;
            "></div>
            <p>Loading visual...</p>
        </div>
    </div>
</div>

<style>
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('stream-visual-{{ $streamId }}');
    const streamId = container.dataset.streamId;
    const visualType = container.dataset.visualType;
    
    // Import and initialize visual
    import('/js/visuals/VisualLoader.js').then(({ default: VisualLoader }) => {
        VisualLoader.mountVisual(container, streamId, visualType)
            .then(visual => {
                console.log('Visual loaded successfully:', visual);
            })
            .catch(error => {
                console.error('Failed to load visual:', error);
            });
    }).catch(error => {
        console.error('Failed to import VisualLoader:', error);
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
            ">
                <div>
                    <h3>Visual Loading Error</h3>
                    <p>Failed to load visual components</p>
                    <small>Please refresh the page and try again.</small>
                </div>
            </div>
        `;
    });
});
</script>



