/**
 * Smart Disaster Response System - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle
    initSidebar();
    
    // Initialize tooltips and popovers
    initBootstrapComponents();
    
    // Auto-refresh for real-time data
    initAutoRefresh();
});

/**
 * Sidebar Toggle Functionality
 */
function initSidebar() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('show');
            
            // Save state to localStorage
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
        
        // Restore state from localStorage
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
        }
        
        // Close sidebar on mobile when clicking outside
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 992) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
    }
}

/**
 * Initialize Bootstrap Components
 */
function initBootstrapComponents() {
    // Tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
    
    // Popovers
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    popoverTriggerList.forEach(el => new bootstrap.Popover(el));
}

/**
 * Auto-refresh functionality
 */
function initAutoRefresh() {
    // Refresh dashboard stats every 30 seconds
    if (document.querySelector('.stat-card')) {
        setInterval(refreshStats, 30000);
    }
}

/**
 * Refresh Stats via AJAX
 */
function refreshStats() {
    fetch('api/get_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStatCards(data.stats);
            }
        })
        .catch(error => console.log('Stats refresh error:', error));
}

/**
 * Update Stat Cards
 */
function updateStatCards(stats) {
    Object.keys(stats).forEach(key => {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            element.textContent = stats[key];
        }
    });
}

/**
 * Initialize Leaflet Map
 */
function initMap(containerId, options = {}) {
    const defaultOptions = {
        center: [23.8103, 90.4125], // Bangladesh center
        zoom: 7,
        scrollWheelZoom: true
    };
    
    const mapOptions = { ...defaultOptions, ...options };
    const map = L.map(containerId, mapOptions);
    
    // Add tile layer
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    
    return map;
}

/**
 * Add Sensor Markers to Map
 */
function addSensorMarkers(map, sensors) {
    const markers = [];
    
    sensors.forEach(sensor => {
        const markerColor = getMarkerColor(sensor.status);
        const icon = L.divIcon({
            className: 'custom-marker',
            html: `<div style="background-color: ${markerColor}; width: 24px; height: 24px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>`,
            iconSize: [24, 24],
            iconAnchor: [12, 12]
        });
        
        const marker = L.marker([sensor.latitude, sensor.longitude], { icon })
            .addTo(map)
            .bindPopup(createSensorPopup(sensor));
        
        markers.push(marker);
    });
    
    return markers;
}

/**
 * Get marker color based on status
 */
function getMarkerColor(status) {
    const colors = {
        'online': '#27ae60',
        'offline': '#e74c3c',
        'maintenance': '#f39c12',
        'error': '#e74c3c'
    };
    return colors[status] || '#6c757d';
}

/**
 * Create Sensor Popup Content
 */
function createSensorPopup(sensor) {
    return `
        <div class="sensor-popup">
            <h6><i class="fas ${getSensorIcon(sensor.type)} me-2"></i>${sensor.name}</h6>
            <p class="mb-1"><strong>Code:</strong> ${sensor.sensor_code}</p>
            <p class="mb-1"><strong>Type:</strong> ${sensor.type.replace('_', ' ')}</p>
            <p class="mb-1"><strong>Status:</strong> <span class="badge bg-${sensor.status === 'online' ? 'success' : 'danger'}">${sensor.status}</span></p>
            ${sensor.latest_value ? `<p class="mb-1"><strong>Reading:</strong> ${sensor.latest_value} ${sensor.unit}</p>` : ''}
            <p class="mb-0"><strong>Battery:</strong> ${sensor.battery_level}%</p>
        </div>
    `;
}

/**
 * Get sensor icon class
 */
function getSensorIcon(type) {
    const icons = {
        'water_level': 'fa-water',
        'rainfall': 'fa-cloud-rain',
        'seismic': 'fa-house-crack',
        'temperature': 'fa-temperature-high',
        'humidity': 'fa-droplet',
        'wind_speed': 'fa-wind'
    };
    return icons[type] || 'fa-microchip';
}

/**
 * Add Zone Circles to Map
 */
function addZoneCircles(map, zones) {
    zones.forEach(zone => {
        const color = getRiskColor(zone.risk_level);
        
        L.circle([zone.latitude, zone.longitude], {
            color: color,
            fillColor: color,
            fillOpacity: 0.2,
            radius: zone.radius_km * 1000
        }).addTo(map)
        .bindPopup(`
            <div class="zone-popup">
                <h6>${zone.name}</h6>
                <p class="mb-1"><strong>Risk Level:</strong> <span class="badge" style="background-color: ${color}">${zone.risk_level}</span></p>
                <p class="mb-0"><strong>Population:</strong> ${formatNumber(zone.population)}</p>
            </div>
        `);
    });
}

/**
 * Get risk level color
 */
function getRiskColor(level) {
    const colors = {
        'low': '#27ae60',
        'moderate': '#f39c12',
        'high': '#fd7e14',
        'critical': '#e74c3c'
    };
    return colors[level] || '#6c757d';
}

/**
 * Format number with suffix
 */
function formatNumber(num) {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num.toLocaleString();
}

/**
 * Initialize Line Chart
 */
function initLineChart(ctx, data, options = {}) {
    const defaultOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        }
    };
    
    return new Chart(ctx, {
        type: 'line',
        data: data,
        options: { ...defaultOptions, ...options }
    });
}

/**
 * Initialize Doughnut Chart
 */
function initDoughnutChart(ctx, data, options = {}) {
    const defaultOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        cutout: '60%'
    };
    
    return new Chart(ctx, {
        type: 'doughnut',
        data: data,
        options: { ...defaultOptions, ...options }
    });
}

/**
 * Show Alert/Toast
 */
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toastContainer') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
}

/**
 * Create Toast Container
 */
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    container.style.zIndex = '1100';
    document.body.appendChild(container);
    return container;
}

/**
 * Confirm Dialog
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Format Date
 */
function formatDate(dateString) {
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

/**
 * Time Ago
 */
function timeAgo(dateString) {
    const seconds = Math.floor((new Date() - new Date(dateString)) / 1000);
    
    const intervals = {
        year: 31536000,
        month: 2592000,
        week: 604800,
        day: 86400,
        hour: 3600,
        minute: 60
    };
    
    for (const [unit, secondsInUnit] of Object.entries(intervals)) {
        const interval = Math.floor(seconds / secondsInUnit);
        if (interval >= 1) {
            return interval + ' ' + unit + (interval === 1 ? '' : 's') + ' ago';
        }
    }
    
    return 'Just now';
}

/**
 * Export functions for global use
 */
window.DisasterApp = {
    initMap,
    addSensorMarkers,
    addZoneCircles,
    initLineChart,
    initDoughnutChart,
    showToast,
    confirmAction,
    formatDate,
    timeAgo,
    formatNumber
};
