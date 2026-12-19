var highlightLayer;

// Helper functions for popup styling
function getHazardIcon(type) {
    const icons = {
        'fire': 'fa-fire',
        'flood': 'fa-water',
        'earthquake': 'fa-house-crack',
        'landslide': 'fa-mountain',
        'accident prone': 'fa-car-crash'
    };
    return icons[type.toLowerCase()] || 'fa-exclamation-triangle';
}

function getStatusClass(status) {
    const statusClasses = {
        'active': 'status-active',
        'resolved': 'status-resolved',
        'pending': 'status-pending'
    };
    return statusClasses[status.toLowerCase()] || 'status-default';
}

function highlightFeature(e) {
    highlightLayer = e.target;

    if (e.target.feature.geometry.type === 'LineString' || e.target.feature.geometry.type === 'MultiLineString') {
        highlightLayer.setStyle({
        color: '#ffff00',
        });
    } else {
        highlightLayer.setStyle({
        fillColor: '#ffff00',
        fillOpacity: 1
        });
    }
}

// Load Leaflet map
var map = L.map('citizenMap', {
    zoomControl: false,
    maxZoom: 20,
    minZoom: 13,
    scrollWheelZoom: true,
    wheelDebounceTime: 150,     // Increased debounce time
    wheelPxPerZoomLevel: 120,   // Increased pixels per zoom level
    zoomSnap: 0.5,
    zoomDelta: 0.5,
    preferCanvas: true,         // Use Canvas renderer for better performance
    updateWhenZooming: false,   // Delay update until zoom ends
    updateWhenIdle: true,       // Only update when map is idle
    markerZoomAnimation: true,
    bounceAtZoomLimits: false,
    maxBoundsViscosity: 1.0
});

// Always fit to Padre Garcia boundary
map.setView([13.8723, 121.2475], 13);

// Force reset view on page load
window.addEventListener('load', function() {
    map.setView([13.8723, 121.2475], 13);
    // Trigger resize to ensure proper centering
    map.invalidateSize();
});

// Debounce function to limit how often a function can be called
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Create a ResizeObserver to handle container size changes
const mapContainer = document.getElementById('citizenMap');
const resizeObserver = new ResizeObserver(debounce(entries => {
    for (let entry of entries) {
        // Get the current center and zoom before resize
        // const center = map.getCenter();
        // const zoom = map.getZoom();
        
        // Trigger resize
        map.invalidateSize();
        
        // Restore the view
        // map.setView(center, zoom);
    }
}, 300)); // Only run every 300ms

// Start observing the map container
resizeObserver.observe(mapContainer);

var userLayer = L.layerGroup().addTo(map); // Layer for user-added markers
var selectedLatLng = null; // Store clicked location
var hash = new L.Hash(map);
var lastClickedBarangay = null; // Store the last barangay clicked

map.attributionControl.setPrefix(
    '<a href="https://github.com/tomchadwin/qgis2web" target="_blank" rel="noopener noreferrer">qgis2web</a> | ' +
    '<a href="https://leafletjs.com" target="_blank" rel="noopener noreferrer">Leaflet</a> | ' +
    '<a href="https://qgis.org" target="_blank" rel="noopener noreferrer">QGIS</a> | ' +
    'Base map &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors | ' +
    'GIS Data &copy; Municipality of Padre Garcia - MDRRMO ' + new Date().getFullYear()
);

(function(){
    function applyAttributionStyles() {
        var c = map.attributionControl && map.attributionControl._container;
        if (!c) return;
        c.style.whiteSpace = 'normal';
        c.style.overflowWrap = 'break-word';
        c.style.lineHeight = '1.2';
        c.style.fontSize = '11px';
        c.style.maxWidth = (window.innerWidth < 480) ? '180px' : '320px';
    }
    applyAttributionStyles();
    window.addEventListener('resize', debounce(applyAttributionStyles, 150));
})();

var autolinker = new Autolinker({truncate: {length: 30, location: 'smart'}});

// remove popup's row if "visible-with-data"
function removeEmptyRowsFromPopupContent(content, feature) {
    var tempDiv = document.createElement('div');
    tempDiv.innerHTML = content;
    var rows = tempDiv.querySelectorAll('tr');
    for (var i = 0; i < rows.length; i++) {
        var td = rows[i].querySelector('td.visible-with-data');
        var key = td ? td.id : '';
        if (td && td.classList.contains('visible-with-data') && feature.properties[key] == null) {
            rows[i].parentNode.removeChild(rows[i]);
        }
    }
    return tempDiv.innerHTML;
}

// add class to format popup if it contains media
function addClassToPopupIfMedia(content, popup) {
    var tempDiv = document.createElement('div');
    tempDiv.innerHTML = content;
    if (tempDiv.querySelector('td img')) {
        popup._contentNode.classList.add('media');
            // Delay to force the redraw
            setTimeout(function() {
                popup.update();
            }, 10);
    } else {
        popup._contentNode.classList.remove('media');
    }
}
var zoomControl = L.control.zoom({
    position: 'topleft'
}).addTo(map);
L.control.locate({locateOptions: {maxZoom: 19}}).addTo(map);
var measureControl = new L.Control.Measure({
    position: 'topleft',
    primaryLengthUnit: 'feet',
    secondaryLengthUnit: 'miles',
    primaryAreaUnit: 'sqfeet',
    secondaryAreaUnit: 'sqmiles'
});
measureControl.addTo(map);
document.getElementsByClassName('leaflet-control-measure-toggle')[0].innerHTML = '';
document.getElementsByClassName('leaflet-control-measure-toggle')[0].className += ' fas fa-ruler';
var bounds_group = new L.featureGroup([]);
function setBounds() {
}
map.createPane('pane_OpenStreetMap_0');
map.getPane('pane_OpenStreetMap_0').style.zIndex = 400;

var layer_OpenStreetMap_0 = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    pane: 'pane_OpenStreetMap_0',
    opacity: 1.0,
    // attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors',
    minZoom: 13,
    maxZoom: 20,
    maxNativeZoom: 19,
    updateWhenIdle: true,
    updateWhenZooming: false,
    keepBuffer: 2,
    tileSize: 256, // Standard OSM tile size
    zoomOffset: 0, // No offset for standard tiles
    crossOrigin: true,
    noWrap: true,
    subdomains: 'abc'
});
// layer_OpenStreetMap_0;
map.addLayer(layer_OpenStreetMap_0);

function pop_PG_Brgy_Boundary_Cadastral_edited_1(feature, layer) {
    layer.on({
        mouseout: function(e) {
            for (var i in e.target._eventParents) {
                if (typeof e.target._eventParents[i].resetStyle === 'function') {
                    e.target._eventParents[i].resetStyle(e.target);
                }
            }
        },
        mouseover: highlightFeature,
    });
    var popupContent = '<table>\
            <tr>\
                <td colspan="2">' + (feature.properties['Barangay'] !== null ? autolinker.link(String(feature.properties['Barangay']).replace(/'/g, '\'').toLocaleString()) : '') + '</td>\
            </tr>\
            <tr>\
                <td colspan="2">' + (feature.properties['Area_ha'] !== null ? autolinker.link(String(feature.properties['Area_ha']).replace(/'/g, '\'').toLocaleString()) : '') + '</td>\
            </tr>\
        </table>';
    var content = removeEmptyRowsFromPopupContent(popupContent, feature);
    layer.on('popupopen', function(e) {
        addClassToPopupIfMedia(content, e.popup);
    });
    layer.bindPopup(content, { maxHeight: 400 });
}

function style_PG_Brgy_Boundary_Cadastral_edited_1_0() {
    return {
        pane: 'pane_PG_Brgy_Boundary_Cadastral_edited_1',
        opacity: 1,
        color: 'rgba(48,18,59,1.0)',
        dashArray: '',
        lineCap: 'square',
        lineJoin: 'bevel',
        weight: 2.0,
        fillOpacity: 0,
        interactive: true,
    }
}

map.createPane('pane_PG_Brgy_Boundary_Cadastral_edited_1');
map.getPane('pane_PG_Brgy_Boundary_Cadastral_edited_1').style.zIndex = 401;
map.getPane('pane_PG_Brgy_Boundary_Cadastral_edited_1').style['mix-blend-mode'] = 'normal';

// Add this variable at the top of your file with other variables
var activeBarangayLayer = null;

// Add this near the top of your file with other variables
const HIGHLIGHT_STYLE = {
    transform: 'translate3d(0,0,0)',
    fillColor: 'rgba(4, 194, 35, 0.4)',
    fillOpacity: 0.5,
    color: 'green',             
    weight: 3
};

function zoomToBarangay(e, feature) {
    var barangayName = feature.properties.Barangay || "Unknown Barangay";
    var layer = e.target;

    if (lastClickedBarangay === barangayName) {
        // console.log("Already zoomed to this barangay, ignoring.");
        return;
    }

    lastClickedBarangay = barangayName;
    var bounds = layer.getBounds();
    
    // First pan to the clicked location
    map.panTo(e.latlng, {
        animate: true,
        duration: 0.6,
        easeLinearity: 0.25
    });

    // Then after pan completes, fly to the bounds
    setTimeout(() => {
        map.flyToBounds(bounds, {
            padding: [50, 50],
            maxZoom: 16,
            animate: true,
            duration: 0.6,       // Keep short so it feels like one flow
            easeLinearity: 0.3
        });
    }, 100); // Match delay to pan duration
}

// Handle Barangay Boundary Clicks
var layer_PG_Brgy_Boundary_Cadastral_edited_1 = new L.geoJson(json_PG_Brgy_Boundary_Cadastral_edited_1, {
    attribution: '',
    interactive: true,
    dataVar: 'json_PG_Brgy_Boundary_Cadastral_edited_1',
    layerName: 'layer_PG_Brgy_Boundary_Cadastral_edited_1',
    pane: 'pane_PG_Brgy_Boundary_Cadastral_edited_1',
    style: style_PG_Brgy_Boundary_Cadastral_edited_1_0,
    renderer: L.svg({ 
        padding: 0.5,
        optimizeSpeed: true,
        vectorEffect: true,
        smoothFactor: 2.0
    }),
    maxZoom: 20,
    smoothFactor: 2.0,  // Reduce number of points rendered
    tolerance: 5,        // Increase tolerance for better performance
    onEachFeature: function (feature, layer) {
        layer.on({
            mouseover: function (e) {
                // e.target.setStyle({ fillColor: 'rgba(0, 0, 255, 0.4)', fillOpacity: 0.5 });
                if (activeBarangayLayer !== layer) {
                    layer.setStyle(HIGHLIGHT_STYLE);
                }
            },
            mouseout: function (e) {
                // layer.setStyle(style_PG_Brgy_Boundary_Cadastral_edited_1_0()); // Reset style on mouseout
                if (activeBarangayLayer !== layer) {
                    layer.setStyle(style_PG_Brgy_Boundary_Cadastral_edited_1_0());
                }
            },
            click: function (e) {

                // console.log("Barangay clicked at:", e.latlng);
                if (isClickInsideFetchedHazard(e.latlng)) {
                    return;
                }

                // Reset previous active barangay
                if (activeBarangayLayer && activeBarangayLayer !== layer) {
                    activeBarangayLayer.setStyle(style_PG_Brgy_Boundary_Cadastral_edited_1_0());
                }

                // Set new active barangay
                activeBarangayLayer = layer;
                layer.setStyle(HIGHLIGHT_STYLE);


                zoomToBarangay(e, feature);

                var lat = e.latlng.lat;
                var lng = e.latlng.lng;
                var streetViewUrl = `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${lat},${lng}`;

                L.popup({
                    className: 'custom-popup',
                    maxWidth: 300,
                    closeButton: true,
                    autoClose: false
                })
                    .setLatLng(e.latlng)
                    .setContent(`
                        <div class="popup-content">
                            <div class="popup-header">
                                <div class="popup-icon">
                                    <i class="fa-solid fa-map-marker-alt text-white-500"></i>
                                </div>
                                <div class="popup-title">
                                    <h3 class="text-lg font-semibold text-gray-800">${feature.properties.Barangay || "Unknown Barangay"}</h3>
                                </div>
                            </div>
                            <div class="popup-body">
                                <div class="popup-actions">
                                    <div class="popup-buttons-row">
                                        <a href="${streetViewUrl}" target="_blank" class="popup-button">
                                            <i class="fa-solid fa-street-view mr-2"></i>
                                            Street View
                                        </a>
                                        <a href="https://www.google.com/maps/dir/?api=1&destination=${lat}%2C${lng}"
                                            target="_blank" 
                                            class="popup-button">
                                            <i class="fa-solid fa-directions mr-2"></i>
                                            Get Directions
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `)
                    .openOn(map);
            }
        });
    }
});

bounds_group.addLayer(layer_PG_Brgy_Boundary_Cadastral_edited_1);
map.addLayer(layer_PG_Brgy_Boundary_Cadastral_edited_1);
function style_Buildings_2_0() {
    return {
        pane: 'pane_Buildings_2',
        opacity: 1,
        color: '#aaaaaa',
        dashArray: '',
        lineCap: 'butt',
        lineJoin: 'miter',
        weight: 1.0, 
        fill: true,
        fillOpacity: 1,
        fillColor: '#e6e6e6',
        interactive: true,
        clickable: true,
    }
}
map.createPane('pane_Buildings_2');
map.getPane('pane_Buildings_2').style.zIndex = 403;
map.getPane('pane_Buildings_2').style['mix-blend-mode'] = 'normal';

// Define zoom level thresholds
const BUILDINGS_MIN_ZOOM = 15; // Minimum zoom level to show buildings
const BUILDINGS_MAX_ZOOM = 20; // Maximum zoom level to show buildings

var layer_Buildings_2 = new L.geoJson(json_Buildings_2, {
    attribution: '',
    interactive: true,
    dataVar: 'json_Buildings_2',
    layerName: 'layer_Buildings_2',
    pane: 'pane_Buildings_2',
    // onEachFeature: pop_Buildings_2,
    style: style_Buildings_2_0,
});

// Zoom level based visibility
function updateBuildingsVisibility() {
    const currentZoom = map.getZoom();
    if (currentZoom >= BUILDINGS_MIN_ZOOM) {
        if (!map.hasLayer(layer_Buildings_2)) {
            map.addLayer(layer_Buildings_2);
        }
    } else {
        if (map.hasLayer(layer_Buildings_2)) {
            map.removeLayer(layer_Buildings_2);
        }
    }
}

// Add these event listeners after map initialization
map.on('zoomend', updateBuildingsVisibility);
map.on('moveend', updateBuildingsVisibility);

// Initialize visibility based on current zoom level
updateBuildingsVisibility();
bounds_group.addLayer(layer_Buildings_2);
map.addLayer(layer_Buildings_2);
setBounds();

var i = 0;
layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(layer) {
    var context = {
        feature: layer.feature,
        variables: {}
    };
    layer.bindTooltip((layer.feature.properties['Barangay'] !== null?String('<div style="color: #30123b; font-size: 12pt; font-family: \'Open Sans\', sans-serif;">' + layer.feature.properties['Barangay']) + '</div>':''), {permanent: true, offset: [-0, -16], className: 'css_PG_Brgy_Boundary_Cadastral_edited_1'});
    labels.push(layer);
    totalMarkers += 1;
        layer.added = true;
        addLabel(layer, i);
        i++;
});

// map.addControl(new L.Control.Search({
//     layer: layer_Buildings_2,
//     initial: false,
//     hideMarkerOnCollapse: true,
//     propertyName: 'name',
// }));
// document.getElementsByClassName('search-button')[0].className +=
//     ' fa fa-search';

// --- Building Search Logic ---
const searchInput = document.getElementById('search-input');
const suggestionsBox = document.getElementById('search-suggestions');
const searchIcon = document.getElementById('search-icon');
const clearIcon = document.getElementById('clear-icon');
let buildingNames = [];

// Collect building names and their layers
layer_Buildings_2.eachLayer(function (layer) {
    if (layer.feature && layer.feature.properties && layer.feature.properties.name) {
        buildingNames.push({
            name: layer.feature.properties.name,
            layer: layer
        });
    }
});

// Show suggestions as user types
searchInput.addEventListener('input', function () {
    suggestionsBox.innerHTML = '';

    // Toggle icons using inline style, not class
    if (searchInput.value.trim() !== '') {
        searchIcon.style.display = 'none';
        clearIcon.style.display = '';
    } else {
        searchIcon.style.display = '';
        clearIcon.style.display = 'none';
    }

    const query = searchInput.value.trim().toLowerCase();

    if (!query) {
        suggestionsBox.style.display = 'none';
        return;
    }
    const matches = buildingNames.filter(b => b.name.toLowerCase().includes(query));
    if (matches.length === 0) {
        // Show "No building found." as a suggestion
        const noResultDiv = document.createElement('div');
        noResultDiv.className = 'search-suggestion-item no-result';
        noResultDiv.textContent = 'No building found.';
        noResultDiv.style.cursor = 'default';
        suggestionsBox.appendChild(noResultDiv);
        suggestionsBox.style.display = 'block';
        suggestionsBox.style.height = '49px'; // Only 49px for no result
        return;
    }
    matches.forEach(b => {
        const div = document.createElement('div');
        div.className = 'search-suggestion-item';
        div.textContent = b.name;
        div.onclick = function () {
            searchInput.value = b.name;
            suggestionsBox.style.display = 'none';

            const bounds = b.layer.getBounds ? b.layer.getBounds() : b.layer.getLatLng().toBounds(100);
            map.fitBounds(bounds, { maxZoom: 18, padding: [50, 50] });                

            b.layer.openPopup && b.layer.openPopup();
            b.layer.setStyle && b.layer.setStyle({ color: '#232A67', weight: 3 });
            // --- Add red pinpoint marker ---
            if (window.searchMarker) {
                map.removeLayer(window.searchMarker);
            }
            let latlng;
            if (b.layer.getBounds) {
                latlng = b.layer.getBounds().getCenter();
            } else if (b.layer.getLatLng) {
                latlng = b.layer.getLatLng();
            }
            window.searchMarker = L.circleMarker(latlng, {
                radius: 10,
                color: '#d32f2f',
                fillColor: '#d32f2f',
                fillOpacity: 1,
                weight: 2
            }).addTo(map);
            setTimeout(() => {
                if (window.searchMarker) {
                    map.removeLayer(window.searchMarker);
                    window.searchMarker = null;
                }
            }, 1500);
            setTimeout(() => {
                b.layer.setStyle && b.layer.setStyle(style_Buildings_2_0());
            }, 2000);
        };
        suggestionsBox.appendChild(div);
    });
    suggestionsBox.style.display = 'block';
    // Height logic for results
    if (matches.length > 7) {
        suggestionsBox.style.height = '350px';
    } else {
        suggestionsBox.style.height = 'auto';
    }
});

// Hide suggestions when clicking outside
document.addEventListener('click', function (e) {
    if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
        suggestionsBox.style.display = 'none';
    }
});

// Search button click triggers first suggestion
document.getElementById('search-btn').addEventListener('click', function (e) {
    if (searchIcon.style.display !== 'none') {
        // Normal search (already handled)
        const query = searchInput.value.trim().toLowerCase();
        if (!query) {
            suggestionsBox.style.display = 'none';
            return;
        }
        const matches = buildingNames.filter(b => b.name.toLowerCase().includes(query));
        if (matches.length === 0) {
            suggestionsBox.innerHTML = '';
            const noResultDiv = document.createElement('div');
            noResultDiv.className = 'search-suggestion-item no-result';
            noResultDiv.textContent = 'No building found.';
            noResultDiv.style.cursor = 'default';
            suggestionsBox.appendChild(noResultDiv);
            suggestionsBox.style.display = 'block';
            suggestionsBox.style.height = '49px';
            return;
        }
        // If found, trigger the first suggestion's click
        suggestionsBox.querySelector('.search-suggestion-item').click();
        return;
    }
    // If X is visible, clear input and suggestions
    searchInput.value = '';
    suggestionsBox.innerHTML = '';
    suggestionsBox.style.display = 'none';
    searchIcon.style.display = '';
    clearIcon.style.display = 'none';
    searchInput.focus();
    e.preventDefault();
});

// Optional: Enter key triggers search
searchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        document.getElementById('search-btn').click();
    }
});

// Initialize Leaflet.draw
var drawnItems = new L.FeatureGroup();
map.addLayer(drawnItems);

// Initialize feature group for hazards
var fetchedHazards = new L.FeatureGroup().addTo(map);

// Hazard colors mapping
var hazardColors = {
    "fire": "red",
    "flood": "blue",
    "earthquake": "orange",
    "landslide": "brown",
    "accident prone": "#ff6106"
};

// Add this function near the top with other helper functions
function isClickInsideFetchedHazard(latlng) {
    let clickedPoint = turf.point([latlng.lng, latlng.lat]);
    let inside = false;

    fetchedHazards.eachLayer(function(layer) {
        if (layer.hazardData && layer.hazardData.geometry) {
            let hazardGeoJSON = layer.hazardData.geometry;
            let polygon = turf.polygon(hazardGeoJSON.coordinates);

            if (turf.booleanPointInPolygon(clickedPoint, polygon)) {
                inside = true;
                
                // Create popup
                L.popup({
                    className: 'custom-popup hazard-popup',
                    maxWidth: 350,
                    closeButton: true,
                    autoClose: false
                })
                    .setLatLng(latlng)
                    .setContent(`
                        <div class="popup-content">
                            <div class="popup-header">
                                <div class="popup-icon hazard-icon">
                                    <i class="fa-solid ${getHazardIcon(layer.hazardData.type)} text-white"></i>
                                </div>
                                <div class="popup-title">
                                    <h3 class="text-lg font-semibold text-gray-800">${layer.hazardData.type}</h3>
                                    <span class="status-badge ${getStatusClass(layer.hazardData.status)}">${layer.hazardData.status}</span>
                                </div>
                            </div>
                            <div class="popup-body">
                                <div class="popup-info">
                                    <div class="info-item">
                                        <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                        <span class="text-gray-700">${layer.hazardData.description}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `)
                    .openOn(map);
            }
        }
    });

    return inside;
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// Function to fetch hazards
function fetchHazards() {
    fetch("php/hazards/fetch_citizen_hazards.php")
        .then((response) => {
            if (!response.ok) throw new Error("Network response was not ok");
            return response.json();
        })
        .then((data) => {
            if (data.hazards && Array.isArray(data.hazards)) {
                // Clear existing hazards and legends
                fetchedHazards.clearLayers();

                // Create hazard pane with appropriate z-index
                if (!map.getPane('hazardPane')) {
                    map.createPane('hazardPane');
                }
                map.getPane('hazardPane').style.zIndex = 450;

                // Add new hazards
                data.hazards.forEach((hazard) => {
                    try {
                        let parsedLocation = JSON.parse(hazard.location);
                        let hazardType = hazard.hazard_type.toLowerCase();
                        let color = hazardColors[hazardType] || "green";

                        // Create hazard layer with interaction
                        var hazardLayer = L.geoJSON(parsedLocation, {
                            style: {
                                color: color,
                                fillColor: color,
                                fillOpacity: 0.3,
                                weight: 2,
                                className: 'hazard-layer' // Add a class for styling
                            },
                            interactive: true,
                            pane: "hazardPane"
                        });

                        // Store hazard data before adding to map
                        hazardLayer.hazardData = {
                            id: hazard.hazard_id,
                            type: hazard.hazard_type,
                            status: hazard.status,
                            description: hazard.description,
                            geometry: parsedLocation,
                            affected_barangays: hazard.affected_barangays
                        };

                        // Add click handler to the entire GeoJSON layer
                        hazardLayer.on('click', function(e) {
                            L.DomEvent.stopPropagation(e);
                            
                            L.popup({
                                className: 'custom-popup hazard-popup',
                                maxWidth: 350,
                                closeButton: true,
                                autoClose: false
                            })
                                .setLatLng(e.latlng)
                                .setContent(`
                                    <div class="popup-content">
                                        <div class="popup-header">
                                            <div class="popup-icon hazard-icon">
                                                <i class="fa-solid ${getHazardIcon(hazard.hazard_type)} text-white"></i>
                                            </div>
                                            <div class="popup-title">
                                                <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(hazard.hazard_type)}</h3>
                                                <span class="status-badge ${getStatusClass(hazard.status)}">${escapeHtml(hazard.status)}</span>
                                            </div>
                                        </div>
                                        <div class="popup-body">
                                            <div class="popup-info">
                                                <div class="info-item">
                                                    <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                                    <span class="text-gray-700">${escapeHtml(hazard.description)}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                `)
                                .openOn(map);
                        });

                        // Add to feature group
                        fetchedHazards.addLayer(hazardLayer);

                        // Update legend
                        updateLegend(hazardType, color);
                    } catch (err) {
                        console.error("Error parsing hazard location:", err);
                    }
                });

                // Ensure hazard layer is above other layers
                fetchedHazards.bringToFront();

                // Update all legends
                updateAllLegends();
                
                // Update filter dropdown
                updateFilterDropdown();
            }

        })
        .catch((error) => {
            console.error("Error fetching hazards:", error);
            setTimeout(fetchHazards, 3000);
    });
}

// Legend management
var legendItems = {};

// Filter functionality
let activeHazardFilter = null;

// Helper function to get hazard count by type
function getHazardCount(type) {
    let count = 0;
    fetchedHazards.eachLayer(layer => {
        if (layer.hazardData && layer.hazardData.type && layer.hazardData.type.toLowerCase() === type) {
            count++;
        }
    });
    return count;
}

// Populate filter dropdown based on current hazard types
function updateFilterDropdown() {
    const filterList = document.getElementById("filter-list");
    if (!filterList) {
        return;
    }
    
    filterList.innerHTML = ""; // Clear previous

    // Get unique hazard types from fetchedHazards
    let hazardTypes = new Set();
    fetchedHazards.eachLayer(layer => {
        if (layer.hazardData && layer.hazardData.type) {
            hazardTypes.add(layer.hazardData.type.toLowerCase());
        }
    });

    hazardTypes.forEach(type => {
        const li = document.createElement("li");
        li.innerHTML = `
            <button class="filter-option" data-type="${type}">
                <div class="filter-option-content">
                    <div class="filter-icon" style="background:${hazardColors[type] || 'green'}">
                        <i class="fa-solid ${getHazardIcon(type)} text-white"></i>
                    </div>
                    <div class="filter-text">
                        <span class="filter-name">${type.charAt(0).toUpperCase() + type.slice(1)}</span>
                        <span class="filter-count">${getHazardCount(type)} hazards</span>
                    </div>
                    <div class="filter-check">
                        <i class="fa-solid fa-check text-green-500"></i>
                    </div>
                </div>
            </button>
        `;
        filterList.appendChild(li);
    });
}

// Show/hide hazards based on filter
function applyHazardFilter(type) {
    activeHazardFilter = type;
    fetchedHazards.eachLayer(layer => {
        if (!type || (layer.hazardData && layer.hazardData.type && layer.hazardData.type.toLowerCase() === type)) {
            map.addLayer(layer);
        } else {
            map.removeLayer(layer);
        }
    });
}

function updateLegend(hazardType, color) {
    var legendList = document.getElementById("legend-list");
    if (!legendItems[hazardType]) {
        var listItem = document.createElement("li");
        listItem.className = "flex items-center";
        listItem.innerHTML = `
            <span style="background:${color}; width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 5px;"></span>
            <span>${escapeHtml(hazardType.charAt(0).toUpperCase() + hazardType.slice(1))}</span>
        `;
        legendList.appendChild(listItem);

        // Mark hazard type as added to prevent duplicates
        legendItems[hazardType] = true;
    }
}

function updateAllLegends() {
    var legendList = document.getElementById("legend-list");
    let currentHazardTypes = new Set();

    fetchedHazards.eachLayer(function(layer) {
        if (layer.hazardData && layer.hazardData.type) {
            currentHazardTypes.add(layer.hazardData.type.toLowerCase());
        }
    });

    Object.keys(legendItems).forEach(type => {
        if (!currentHazardTypes.has(type.toLowerCase())) {
            let items = legendList.getElementsByTagName("li");
            Array.from(items).forEach(item => {
                if (item.textContent.toLowerCase().includes(type.toLowerCase())) {
                    legendList.removeChild(item);
                }
            });
            delete legendItems[type];
        }
    });
}

function fetchRecentReports() {
    fetch("php/reportings/citizens_reports/fetch_recent_reports.php")
        .then((res) => {
            if (!res.ok) throw new Error("Failed to fetch reports");
            return res.json();
        })
        .then((data) => {
            const list = document.querySelector(".recent-events-list");
            if (!list) return;

            list.innerHTML = "";

            if (!data.reports || data.reports.length === 0) {
                // Show "No reported incidents" if no reports
                const li = document.createElement("li");
                li.className = "text-sm text-gray-500 text-center py-2 flex flex-col items-center justify-center";
                li.innerHTML = `
                    <i class="fa-regular fa-face-laugh-beam text-5xl text-gray-200 mb-2 skeleton-text"></i>
                    <span class="skeleton-text">No reported incidents.</span>
                `;
                list.appendChild(li);
                removeSkeleton();
                return;
            }

            data.reports.forEach((report) => {
                const baranggay = report.baranggay || "Unknown Barangay";
                const dateTime = new Date(`${report.date}T${report.time}`);
                const timeAgo = timeSince(dateTime);

                const li = document.createElement("li");
                li.className = "text-sm flex items-start space-x-2";

                li.innerHTML = `
                    <span class="inline-block w-3 h-3 mt-1 rounded-full bg-blue-500 flex-shrink-0"></span>
                    <div>
                        <p class="font-medium skeleton-text">Incident Reported</p>
                        <p class="text-gray-600 skeleton-text">${escapeHtml(baranggay)}</p>
                        <span class="text-xs text-gray-400 skeleton-text">${escapeHtml(timeAgo)}</span>
                    </div>
                `;

                list.appendChild(li);
            });
            removeSkeleton();
        })
        .catch((err) => {
            console.error("Recent reports fetch error:", err);
            const list = document.querySelector(".recent-events-list");
            if (list) {
                list.innerHTML = "";
                const li = document.createElement("li");
                li.className = "text-sm text-gray-500 text-center py-2 skeleton-text";
                li.textContent = "No reported incidents.";
                list.appendChild(li);
                removeSkeleton();
            }
        });
}

function timeSince(date) {
    const seconds = Math.floor((new Date() - date) / 1000);
    const intervals = [
        { label: 'year', seconds: 31536000 },
        { label: 'month', seconds: 2592000 },
        { label: 'day', seconds: 86400 },
        { label: 'hour', seconds: 3600 },
        { label: 'minute', seconds: 60 },
        { label: 'second', seconds: 1 }
    ];

    for (const interval of intervals) {
        const count = Math.floor(seconds / interval.seconds);
        if (count >= 1) {
            return `${count} ${interval.label}${count > 1 ? 's' : ''} ago`;
        }
    }

    return 'just now';
}


document.addEventListener('DOMContentLoaded', function() {
    // Start fetching hazards after everything is loaded
    fetchHazards();

    // Start fetching recent reports
    fetchRecentReports();

    // Initialize filter functionality
    initializeFilterEvents();
});

// Initialize filter event listeners
function initializeFilterEvents() {
    const filterBtn = document.getElementById("filterBtn");
    const filterDropdown = document.getElementById("filterDropdown");
    const filterList = document.getElementById("filter-list");
    const clearFilterBtn = document.getElementById("clearFilterBtn");

    if (filterBtn) {
        filterBtn.addEventListener("click", function(e) {
            e.stopPropagation();
            // console.log("Filter button clicked");
            updateFilterDropdown();
            filterDropdown.classList.toggle("hidden");
        });
    }

    if (filterList) {
        filterList.addEventListener("click", function(e) {
            if (e.target.closest("button[data-type]")) {
                const type = e.target.closest("button[data-type]").getAttribute("data-type");
                applyHazardFilter(type);
                
                // Update filter button to show active filter
                if (filterBtn) {
                    const filterIcon = filterBtn.querySelector("i");
                    if (type) {
                        filterIcon.className = `fa-solid ${getHazardIcon(type)} text-white`;
                        filterBtn.style.background = hazardColors[type] || 'green';
                    } else {
                        filterIcon.className = "fa-solid fa-filter text-gray-700";
                        filterBtn.style.background = "white";
                    }
                }
                
                filterDropdown.classList.add("hidden");
            }
        });
    }

    if (clearFilterBtn) {
        clearFilterBtn.addEventListener("click", function() {
            applyHazardFilter(null); // Show all
            
            // Reset filter button
            if (filterBtn) {
                const filterIcon = filterBtn.querySelector("i");
                filterIcon.className = "fa-solid fa-filter text-gray-700";
                filterBtn.style.background = "white";
            }
            
            filterDropdown.classList.add("hidden");
        });
    }

    // Hide dropdown when clicking outside
    document.addEventListener("click", function(e) {
        if (filterDropdown && filterBtn) {
            if (!filterDropdown.contains(e.target) && !filterBtn.contains(e.target)) {
                filterDropdown.classList.add("hidden");
            }
        }
    });

    // Update filter dropdown periodically
    setInterval(updateFilterDropdown, 1500);
}

// loading....
document.addEventListener('DOMContentLoaded', function() {
    var loadingCheck = setInterval(function() {
        if (document.readyState === 'complete') {
            document.getElementById('loader-container2').classList.add('loader-hidden');
            clearInterval(loadingCheck);
        }
    }, 100);

    setTimeout(function() {
        document.getElementById('loader-container2').classList.add('loader-hidden');
        clearInterval(loadingCheck);
    }, 5000);
});