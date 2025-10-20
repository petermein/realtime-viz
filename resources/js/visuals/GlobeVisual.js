import * as THREE from 'three';
import BaseVisual from './BaseVisual.js';

/**
 * Globe Visual - 3D globe with animated transaction arcs
 * Required capabilities: source_location, destination_location
 * Optional metadata: amount, label, color
 */
class GlobeVisual extends BaseVisual {
    constructor(container, config) {
        super(container, config);
        this.scene = null;
        this.camera = null;
        this.renderer = null;
        this.globe = null;
        this.arcs = [];
        this.particles = [];
        this.animationId = null;
    }

    async initializeVisual() {
        this.setupScene();
        this.createGlobe();
        this.setupCamera();
        this.setupRenderer();
        this.setupControls();
        this.setupLighting();
        this.renderInitialData();
        this.startAnimation();
    }

    setupScene() {
        this.scene = new THREE.Scene();
        this.scene.background = new THREE.Color(0x000011);
    }

    createGlobe() {
        const geometry = new THREE.SphereGeometry(2, 64, 64);
        const material = new THREE.MeshPhongMaterial({
            color: 0x0066cc,
            transparent: true,
            opacity: 0.8,
        });
        
        this.globe = new THREE.Mesh(geometry, material);
        this.scene.add(this.globe);

        // Add wireframe
        const wireframe = new THREE.WireframeGeometry(geometry);
        const wireframeMaterial = new THREE.LineBasicMaterial({ color: 0xffffff, opacity: 0.3 });
        const wireframeMesh = new THREE.LineSegments(wireframe, wireframeMaterial);
        this.scene.add(wireframeMesh);
    }

    setupCamera() {
        this.camera = new THREE.PerspectiveCamera(
            75,
            this.container.clientWidth / this.container.clientHeight,
            0.1,
            1000
        );
        this.camera.position.set(0, 0, 5);
    }

    setupRenderer() {
        this.renderer = new THREE.WebGLRenderer({ antialias: true });
        this.renderer.setSize(this.container.clientWidth, this.container.clientHeight);
        this.renderer.shadowMap.enabled = true;
        this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        this.container.appendChild(this.renderer.domElement);
    }

    setupControls() {
        // Simple mouse controls
        let isMouseDown = false;
        let mouseX = 0, mouseY = 0;
        let targetRotationX = 0, targetRotationY = 0;
        let rotationX = 0, rotationY = 0;

        this.renderer.domElement.addEventListener('mousedown', (event) => {
            isMouseDown = true;
            mouseX = event.clientX;
            mouseY = event.clientY;
        });

        this.renderer.domElement.addEventListener('mousemove', (event) => {
            if (!isMouseDown) return;

            const deltaX = event.clientX - mouseX;
            const deltaY = event.clientY - mouseY;

            targetRotationY += deltaX * 0.01;
            targetRotationX += deltaY * 0.01;

            mouseX = event.clientX;
            mouseY = event.clientY;
        });

        this.renderer.domElement.addEventListener('mouseup', () => {
            isMouseDown = false;
        });

        // Smooth rotation
        const animateRotation = () => {
            rotationX += (targetRotationX - rotationX) * 0.1;
            rotationY += (targetRotationY - rotationY) * 0.1;
            
            this.globe.rotation.x = rotationX;
            this.globe.rotation.y = rotationY;
            
            requestAnimationFrame(animateRotation);
        };
        animateRotation();
    }

    setupLighting() {
        const ambientLight = new THREE.AmbientLight(0x404040, 0.4);
        this.scene.add(ambientLight);

        const directionalLight = new THREE.DirectionalLight(0xffffff, 0.8);
        directionalLight.position.set(5, 5, 5);
        directionalLight.castShadow = true;
        this.scene.add(directionalLight);
    }

    renderInitialData() {
        this.initialData.forEach(event => {
            this.addTransactionArc(event.event_data);
        });
    }

    addTransactionArc(eventData) {
        const { data, capabilities } = eventData;
        
        if (!capabilities.source_location || !capabilities.destination_location) {
            return;
        }

        const source = this.latLngToVector3(
            capabilities.source_location.lat,
            capabilities.source_location.lng
        );
        const destination = this.latLngToVector3(
            capabilities.destination_location.lat,
            capabilities.destination_location.lng
        );

        // Create arc geometry
        const arcGeometry = new THREE.BufferGeometry();
        const points = this.createArcPoints(source, destination);
        arcGeometry.setFromPoints(points);

        const arcMaterial = new THREE.LineBasicMaterial({
            color: capabilities.color || 0xff6600,
            linewidth: 2,
        });

        const arc = new THREE.Line(arcGeometry, arcMaterial);
        this.scene.add(arc);
        this.arcs.push(arc);

        // Add particle effect
        this.addParticleEffect(source, destination, capabilities.color || 0xff6600);
    }

    latLngToVector3(lat, lng) {
        const phi = (90 - lat) * (Math.PI / 180);
        const theta = (lng + 180) * (Math.PI / 180);

        return new THREE.Vector3(
            -(Math.sin(phi) * Math.cos(theta)),
            Math.cos(phi),
            Math.sin(phi) * Math.sin(theta)
        ).multiplyScalar(2.1);
    }

    createArcPoints(start, end) {
        const points = [];
        const midPoint = new THREE.Vector3().addVectors(start, end).multiplyScalar(0.5);
        const height = start.distanceTo(end) * 0.3;
        midPoint.normalize().multiplyScalar(2.1 + height);

        for (let i = 0; i <= 20; i++) {
            const t = i / 20;
            const point = new THREE.Vector3().lerpVectors(start, midPoint, t);
            points.push(point);
        }
        
        for (let i = 0; i <= 20; i++) {
            const t = i / 20;
            const point = new THREE.Vector3().lerpVectors(midPoint, end, t);
            points.push(point);
        }

        return points;
    }

    addParticleEffect(start, end, color) {
        const particleCount = 50;
        const geometry = new THREE.BufferGeometry();
        const positions = new Float32Array(particleCount * 3);
        const colors = new Float32Array(particleCount * 3);

        for (let i = 0; i < particleCount; i++) {
            const t = i / particleCount;
            const point = new THREE.Vector3().lerpVectors(start, end, t);
            
            positions[i * 3] = point.x;
            positions[i * 3 + 1] = point.y;
            positions[i * 3 + 2] = point.z;

            colors[i * 3] = color >> 16 & 0xff;
            colors[i * 3 + 1] = color >> 8 & 0xff;
            colors[i * 3 + 2] = color & 0xff;
        }

        geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
        geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));

        const material = new THREE.PointsMaterial({
            size: 0.05,
            vertexColors: true,
        });

        const particles = new THREE.Points(geometry, material);
        this.scene.add(particles);
        this.particles.push(particles);
    }

    updateVisual(event) {
        this.addTransactionArc(event);
        
        // Limit number of arcs to prevent performance issues
        if (this.arcs.length > 100) {
            const oldArc = this.arcs.shift();
            this.scene.remove(oldArc);
        }
        
        if (this.particles.length > 100) {
            const oldParticles = this.particles.shift();
            this.scene.remove(oldParticles);
        }
    }

    startAnimation() {
        const animate = () => {
            this.animationId = requestAnimationFrame(animate);
            
            // Rotate globe slowly
            this.globe.rotation.y += 0.001;
            
            this.renderer.render(this.scene, this.camera);
        };
        animate();
    }

    cleanup() {
        if (this.animationId) {
            cancelAnimationFrame(this.animationId);
        }
        
        if (this.renderer) {
            this.container.removeChild(this.renderer.domElement);
            this.renderer.dispose();
        }
        
        // Clean up geometries and materials
        this.scene.traverse((object) => {
            if (object.geometry) object.geometry.dispose();
            if (object.material) {
                if (Array.isArray(object.material)) {
                    object.material.forEach(material => material.dispose());
                } else {
                    object.material.dispose();
                }
            }
        });
    }
}

export default GlobeVisual;



