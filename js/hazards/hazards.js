var highlightLayer;

// Helper functions for popup styling
function getHazardIcon(type) {
    const icons = {
        'fire': 'fa-fire',
        'flood': 'fa-water',
        'earthquake': 'fa-house-crack',
        'landslide': 'fa-mountain',
        'accident prone': 'fa-car-burst'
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
var map = L.map('map', {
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
const mapContainer = document.getElementById('map');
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

                // Stop if the user clicked inside a drawn shape or hazard
                if (isClickInsideDrawnShape(e.latlng) || isClickInsideFetchedHazard(e.latlng)) {
                    // console.log("Click ignored: Inside drawn shape or hazard.");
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

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// Initialize Leaflet.draw
var drawnItems = new L.FeatureGroup();
map.addLayer(drawnItems);

// Initialize Leaflet.draw with proper edit configuration
var drawControl = new L.Control.Draw({
    draw: {
        polygon: true,
        rectangle: true,
        marker: false,
        polyline: false,
        circle: false,
        circlemarker: false
    },
    edit: {
        featureGroup: drawnItems,
        edit: true,
        remove: false,
        poly: {
            allowIntersection: false
        }
    }
});
map.addControl(drawControl);

// Fix Fetched Hazards Clicks
var fetchedHazards = new L.FeatureGroup(); // Store fetched hazards

// Ensure clicks inside drawn shapes do not trigger barangay click, but show hazard popup    
function isClickInsideDrawnShape(latlng) {
    let clickedPoint = turf.point([latlng.lng, latlng.lat]); // Convert click to GeoJSON point

    let inside = false; // Default to false

    drawnItems.eachLayer(function (layer) {
        if (layer.hazardData && layer.hazardData.geometry) {
            let hazardGeoJSON = layer.hazardData.geometry; // Use exact GeoJSON from DB
            
            // Convert GeoJSON to Turf polygon
            let polygon = turf.polygon(hazardGeoJSON.coordinates);

            if (turf.booleanPointInPolygon(clickedPoint, polygon)) {
                inside = true;

                // console.log("Clicked inside a stored hazard. Showing popup.");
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
                                    <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(layer.hazardData.type)}</h3>
                                    <span class="status-badge ${getStatusClass(layer.hazardData.status)}">${escapeHtml(layer.hazardData.status)}</span>
                                </div>
                            </div>
                            <div class="popup-body">
                                <div class="popup-info">
                                    <div class="info-item">
                                        <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                        <span class="text-gray-700">${escapeHtml(layer.hazardData.description)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `)
                    .openOn(map);
                // drawnItems.addLayer(layer);
            }
        }
    });

    return inside;
}

function isClickInsideFetchedHazard(latlng) {
    let clickedPoint = turf.point([latlng.lng, latlng.lat]); // Convert click to GeoJSON point

    let inside = false; // Default to false

    fetchedHazards.eachLayer(function (layer) {
        if (layer.hazardData && layer.hazardData.geometry) {
            let hazardGeoJSON = layer.hazardData.geometry; // Use exact GeoJSON from DB
            
            // Convert GeoJSON to Turf polygon
            let polygon = turf.polygon(hazardGeoJSON.coordinates);

            if (turf.booleanPointInPolygon(clickedPoint, polygon)) {
                inside = true;

                // console.log("Clicked inside a stored hazard. Showing popup.");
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
                                    <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(layer.hazardData.type)}</h3>
                                    <span class="status-badge ${getStatusClass(layer.hazardData.status)}">${escapeHtml(layer.hazardData.status)}</span>
                                </div>
                            </div>
                            <div class="popup-body">
                                <div class="popup-info">
                                    <div class="info-item">
                                        <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                        <span class="text-gray-700">${escapeHtml(layer.hazardData.description)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `)
                    .openOn(map);
                // drawnItems.addLayer(layer);
            }
        }
    });

    return inside;
}

// Ensure Drawn Shapes are Clickable
map.on(L.Draw.Event.CREATED, function (event) {
    var layer = event.layer;
    var drawnShape = layer.toGeoJSON();
    let allPointsValid = true; // Start true, will become false if any point is outside

    // Check if the drawn shape is completely within any Padre Garcia polygon
    if (drawnShape.geometry.type === 'Polygon') {
        drawnShape.geometry.coordinates[0].forEach(coord => {
            let point = turf.point(coord);
            let pointIsInside = false;
            
            // Check if point is inside ANY boundary
            layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(boundaryLayer) {
                if (boundaryLayer.feature && boundaryLayer.feature.geometry) {
                    if (turf.booleanPointInPolygon(point, boundaryLayer.feature)) {
                        pointIsInside = true;
                    }
                }
            });

            // If point isn't inside any boundary, shape is invalid
            if (!pointIsInside) {
                allPointsValid = false;
            }
        });
    }

    if (!allPointsValid) {
        Swal.fire({
            title: "Error",
            text: "Please draw the shape completely inside the Padre Garcia boundary.",
            icon: "error",
            confirmButtonColor: "#d32f2f",
            timer: 1000
        });
        return;
    }


    layer.on('click', function (e) {
        // console.log("Clicked on drawn shape", e.latlng);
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
                            <i class="fa-solid ${getHazardIcon(layer.hazardData.type)} text-white"></i>
                        </div>
                        <div class="popup-title">
                            <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(layer.hazardData.type)}</h3>
                            <span class="status-badge status-pending">Draft</span>
                        </div>
                    </div>
                    <div class="popup-body">
                        <div class="popup-info">
                            <div class="info-item">
                                <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                <span class="text-gray-700">${escapeHtml(layer.hazardData.description)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `)
            .openOn(map);
    });

    drawnItems.addLayer(layer);
    currentGeoJSON = JSON.stringify(layer.toGeoJSON().geometry);
    document.getElementById("form-container2").style.display = "block";
});

let activeHazards = new Map();

// Add this function to check and update all legends
function updateAllLegends() {
    var legendList = document.getElementById("legend-list");
    let currentHazardTypes = new Set();

    // Get all current hazard types on the map
    fetchedHazards.eachLayer(function(layer) {
        if (layer.hazardData && layer.hazardData.type) {
            currentHazardTypes.add(layer.hazardData.type.toLowerCase());
        }
    });

    // Remove legends for hazard types that no longer exist
    Object.keys(legendItems).forEach(type => {
        if (!currentHazardTypes.has(type.toLowerCase())) {
            // Remove from legend list
            let items = legendList.getElementsByTagName("li");
            Array.from(items).forEach(item => {
                if (item.textContent.toLowerCase().includes(type.toLowerCase())) {
                    legendList.removeChild(item);
                }
            });
            // Remove from tracking object
            delete legendItems[type];
        }
    });
}

// Function to fetch hazards stored from the database
let lastHazardsToken = '';

function fetchHazards() {
    fetch(`../php/hazards/fetch_hazards.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ token: lastHazardsToken })
    })
    .then((response) => {
        if (!response.ok) throw new Error("Network response was not ok");
        return response.json();
    })
    .then((data) => {
        // Always update token if provided
        if (data.token && data.token !== lastHazardsToken) {
            lastHazardsToken = data.token;
        // }

        // Process hazards if we have them
        // if (data.hazards && Array.isArray(data.hazards)) {
            // Remove all previous hazard layers
            fetchedHazards.eachLayer(function (layer) {
                fetchedHazards.removeLayer(layer);
                drawnItems.removeLayer(layer);
                map.removeLayer(layer);
            });

            // Add new hazards from response
            data.hazards.forEach((hazard) => {
                try {
                    let parsedLocation = JSON.parse(hazard.location);
                    let hazardType = hazard.hazard_type.toLowerCase();
                    let color = hazardColors[hazardType] || "green";

                    map.createPane("hazardPane");
                    map.getPane("hazardPane").style.zIndex = 403;
                    map.getPane("hazardPane").style["mix-blend-mode"] = "normal";

                    updateLegend(hazardType, color);

                    var hazardLayer = L.geoJSON(parsedLocation, {
                        style: {
                            color: color,
                            fillColor: color,
                            fillOpacity: 0.3,
                            weight: 2,
                        },
                        interactive: true,
                        pane: "hazardPane",
                    });

                    hazardLayer.eachLayer(function (layer) {
                        layer.hazardId = hazard.hazard_id;
                        layer.hazardData = {
                            id: hazard.hazard_id,
                            type: hazard.hazard_type,
                            status: hazard.status,
                            description: hazard.description,
                            geometry: parsedLocation,
                        };

                        layer.on("click", function (e) {
                            L.DomEvent.stopPropagation(e);
                            L.DomEvent.preventDefault(e);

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

                        fetchedHazards.addLayer(layer);
                        drawnItems.addLayer(layer);
                    });

                    map.addLayer(hazardLayer);
                } catch (err) {
                    console.error("Error parsing hazard location:", err);
                }
            });

            updateAllLegends();
        }

        // Immediately call again for long polling
        setTimeout(fetchHazards, 2000);
    })
    .catch((error) => {
        console.error("Fetch error in hazards:", error);
        // On error, wait 3 seconds before retrying
        setTimeout(fetchHazards, 3000);
    });
}

var hazardColors = {
    "fire": "red",
    "flood": "blue",
    "earthquake": "orange",
    "landslide": "brown",
    "accident prone": "#ff6106"
};

var legendItems = {}; // Store legend items to avoid duplicates

// Function to update the legend on the map
function updateLegend(hazardType, color) {
    var legendList = document.getElementById("legend-list");

    // Check if legend item already exists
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

// Function to update the hazard's coordinate
function updateHazardOnMap(hazardId, newGeoJSON, hazardType, hazardStatus, hazardDescription) {
    // let hazardType = null; // Store hazard type
    let color = "green"; // Default color

    // Find the existing layer to retrieve hazard type
    fetchedHazards.eachLayer(function (layer) {
        if (layer.hazardId == hazardId) {
            hazardType = layer.hazardData.type.toLowerCase(); // Get stored type
            color = hazardColors[hazardType] || "green"; // Use predefined color
            map.removeLayer(layer); // Remove old layer
        }
    });

    // Create updated layer with correct color
    let updatedLayer = L.geoJSON(newGeoJSON, {
        style: {
            color: color,
            fillColor: color,
            fillOpacity: 0.3,
            weight: 2
        },
        interactive: true
    });

    updatedLayer.eachLayer(function (newLayer) {
        newLayer.hazardId = hazardId;
        newLayer.hazardData = { 
            id: hazardId, 
            type: hazardType, 
            status: hazardStatus, 
            description: hazardDescription, 
            geometry: newGeoJSON 
        };

        // Reattach click event
        newLayer.on('click', function(e) {
            // console.log("Updated hazard clicked at:", e.latlng);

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
                                <i class="fa-solid ${getHazardIcon(newLayer.hazardData.type)} text-white"></i>
                            </div>
                            <div class="popup-title">
                                <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(newLayer.hazardData.type)}</h3>
                                <span class="status-badge ${getStatusClass(newLayer.hazardData.status)}">${escapeHtml(newLayer.hazardData.status)}</span>
                            </div>
                        </div>
                        <div class="popup-body">
                            <div class="popup-info">
                                <div class="info-item">
                                    <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                    <span class="text-gray-700">${escapeHtml(newLayer.hazardData.description)}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `)
                .openOn(map);
        });

        fetchedHazards.addLayer(newLayer);
        drawnItems.addLayer(newLayer);
    });

    map.addLayer(updatedLayer); // Add updated layer back to map
}

let activeHazardFilter = null; // Store currently filtered hazard type

// Populate filter dropdown based on current hazard types
function updateFilterDropdown() {
    const filterList = document.getElementById("filter-list");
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
                        <span class="filter-name">${escapeHtml(type.charAt(0).toUpperCase() + type.slice(1))}</span>
                        <span class="filter-count">${escapeHtml(getHazardCount(type))} hazards</span>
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

// Helper function to get hazard count by type
function getHazardCount(type) {
    let count = 0;
    fetchedHazards.eachLayer(layer => {
        if (layer.hazardData && layer.hazardData.type.toLowerCase() === type) {
            count++;
        }
    });
    return count;
}

// Show/hide hazards based on filter
function applyHazardFilter(type) {
    activeHazardFilter = type;
    fetchedHazards.eachLayer(layer => {
        if (!type || (layer.hazardData && layer.hazardData.type.toLowerCase() === type)) {
            map.addLayer(layer);
            drawnItems.addLayer(layer);
        } else {
            map.removeLayer(layer);
            drawnItems.removeLayer(layer);
        }
    });
}

// Event listeners for filter UI
document.getElementById("filterBtn").addEventListener("click", function(e) {
    e.stopPropagation();
    updateFilterDropdown();
    document.getElementById("filterDropdown").classList.toggle("hidden");
});

document.getElementById("filter-list").addEventListener("click", function(e) {
    if (e.target.closest("button[data-type]")) {
        const type = e.target.closest("button[data-type]").getAttribute("data-type");
        applyHazardFilter(type);
        
        // Update filter button to show active filter
        const filterBtn = document.getElementById("filterBtn");
        const filterIcon = filterBtn.querySelector("i");
        if (type) {
            filterIcon.className = `fa-solid ${getHazardIcon(type)} text-white`;
            filterBtn.style.background = hazardColors[type] || 'green';
        } else {
            filterIcon.className = "fa-solid fa-filter text-gray-700";
            filterBtn.style.background = "white";
        }
        
        document.getElementById("filterDropdown").classList.add("hidden");
    }
});

document.getElementById("clearFilterBtn").addEventListener("click", function() {
    applyHazardFilter(null); // Show all
    
    // Reset filter button
    const filterBtn = document.getElementById("filterBtn");
    const filterIcon = filterBtn.querySelector("i");
    filterIcon.className = "fa-solid fa-filter text-gray-700";
    filterBtn.style.background = "white";
    
    document.getElementById("filterDropdown").classList.add("hidden");
});

// Hide dropdown when clicking outside
document.addEventListener("click", function(e) {
    const dropdown = document.getElementById("filterDropdown");
    const btn = document.getElementById("filterBtn");
    if (!dropdown.contains(e.target) && !btn.contains(e.target)) {
        dropdown.classList.add("hidden");
    }
});

// Update filter dropdown whenever hazards change
function fetchHazardsWithFilter() {
    fetchHazards();
    updateFilterDropdown();
}
setInterval(updateFilterDropdown, 1500); // Keep filter updated

map.on('draw:edited', function (event) {
    event.layers.eachLayer(function (layer) {
        if (layer.hazardId) {
            let updatedGeoJSON = layer.toGeoJSON().geometry;
            let allPointsValid = true; // Start true, will become false if any point is outside

            // Check each point of the polygon
            if (updatedGeoJSON.type === 'Polygon') {
                // Check every point against all boundaries
                updatedGeoJSON.coordinates[0].forEach(coord => {
                    let point = turf.point(coord);
                    let pointIsInside = false;
                    
                    // Check if point is inside ANY boundary
                    layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(boundaryLayer) {
                        if (boundaryLayer.feature && boundaryLayer.feature.geometry) {
                            if (turf.booleanPointInPolygon(point, boundaryLayer.feature)) {
                                pointIsInside = true;
                            }
                        }
                    });

                    // If point isn't inside any boundary, shape is invalid
                    if (!pointIsInside) {
                        allPointsValid = false;
                    }
                });
            }
            if (!allPointsValid) {
                Swal.fire({
                  title: "Error",
                  text: "Please keep the shape completely inside the Padre Garcia boundary.",
                  icon: "error",
                  confirmButtonColor: "#d32f2f",
                  timer: 1000
                });

                // Revert this specific layer to its original state
                layer.setLatLngs(layer.getLatLngs());
                layer.editing.disable();
                layer.editing.enable();
                
                // Force refresh the layer
                if (layer.hazardData && layer.hazardData.geometry) {
                    updateHazardOnMap(
                        layer.hazardId,
                        layer.hazardData.geometry,
                        layer.hazardData.type,
                        layer.hazardData.status,
                        layer.hazardData.description
                    );
                }
                return;
            }

            // Determine affected barangays after edit
            const affectedBarangays = determineAffectedBarangays(updatedGeoJSON);

            // Continue with update if shape is valid
            let updatedData = {
                hazard_id: layer.hazardId,
                location: JSON.stringify(updatedGeoJSON),
                affected_barangays: affectedBarangays
            };

            // Rest of your existing update code...
            fetch("../php/hazards/update_hazard.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `hazard_id=${updatedData.hazard_id}&location=${encodeURIComponent(updatedData.location)}&affected_barangays=${encodeURIComponent(updatedData.affected_barangays)}`
            })
            .then(response => response.json())
            .then(data => {
                // console.log(`Server Response:`, data);
                Swal.fire({
                    title: "Success!",
                    text: "Hazard updated successfully!",
                    icon: "success",
                    confirmButtonColor: "#52b855",
                    timer: 1000
                });

                // updateHazardOnMap(
                //     layer.hazardId,
                //     updatedGeoJSON,
                //     layer.hazardData.type,
                //     layer.hazardData.status,
                //     layer.hazardData.description
                // );
            })
            .catch(error => {
                console.error("Error updating hazard:", error);
                Swal.fire({
                    title: "Error",
                    text: "Error updating hazard.",
                    icon: "error",
                    confirmButtonColor: "#d32f2f",
                    timer: 1000
                });
            });
        }
    });
});

// Function to cancel the form
function cancelForm() {
    document.getElementById("form-container2").style.display = "none";
    document.getElementById("locationForm").reset();

    // Get all layers in drawnItems
    const layers = drawnItems.getLayers();
    
    // If there are layers, remove only the last one
    if (layers.length > 0) {
        const lastLayer = layers[layers.length - 1];
        drawnItems.removeLayer(lastLayer);
    }
    
    // Reset the current GeoJSON
    currentGeoJSON = null;
}

// Function to determine affected barangays from a GeoJSON shape
function determineAffectedBarangays(geoJSON) {
    let affectedBarangays = new Set(); // Use Set to avoid duplicates
    
    // First, ensure we have valid GeoJSON
    if (!geoJSON || !geoJSON.coordinates || !geoJSON.coordinates[0]) {
        return "Unknown";
    }
    
    // Create a turf polygon from the hazard
    const hazardPolygon = turf.polygon(geoJSON.coordinates);
    
    // Check each barangay to see if the hazard polygon intersects with it
    layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(layer) {
        if (layer.feature && layer.feature.properties && layer.feature.properties.Barangay) {
            const barangayName = layer.feature.properties.Barangay;
            
            try {
                // Check using different methods to ensure we catch all intersections
                
                // 1. Check if the hazard polygon intersects with the barangay polygon
                if (turf.booleanIntersects(hazardPolygon, layer.feature)) {
                    affectedBarangays.add(barangayName);
                    return; // Continue to next barangay
                }
                
                // 2. Check if any vertex of the hazard polygon is inside the barangay
                for (const coord of geoJSON.coordinates[0]) {
                    const point = turf.point(coord);
                    if (turf.booleanPointInPolygon(point, layer.feature)) {
                        affectedBarangays.add(barangayName);
                        return; // Continue to next barangay
                    }
                }
                
                // 3. Check multiple sample points along the hazard polygon boundary
                const bbox = turf.bbox(hazardPolygon);
                const samplePoints = turf.randomPoint(10, {bbox: bbox});
                
                for (const feature of samplePoints.features) {
                    if (turf.booleanPointInPolygon(feature, layer.feature) && 
                        turf.booleanPointInPolygon(feature, hazardPolygon)) {
                        affectedBarangays.add(barangayName);
                        break; // Found an intersection, move to next barangay
                    }
                }
            } catch (err) {
                console.error("Error checking intersection with barangay:", barangayName, err);
            }
        }
    });
    
    return affectedBarangays.size > 0 ? Array.from(affectedBarangays).join(", ") : "Unknown";
}

// Form submission to save the shape
document.getElementById("locationForm").addEventListener("submit", function (e) {
    e.preventDefault();
    if (!currentGeoJSON) return;

    var hazardType = document.getElementById("hazard_type").value;
    var description = document.getElementById("description").value;
    
    // Parse the currentGeoJSON string to an object for the function
    const geoJSONObj = JSON.parse(currentGeoJSON);
    
    // Determine affected barangays
    const affectedBarangays = determineAffectedBarangays(geoJSONObj);
    // console.log("Affected Barangays:", affectedBarangays);
    
    fetch("../php/hazards/save_hazard.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `hazard_type=${encodeURIComponent(hazardType)}&description=${encodeURIComponent(description)}&location=${encodeURIComponent(currentGeoJSON)}&affected_barangays=${encodeURIComponent(affectedBarangays)}`
    })
    // .then(response => {
    //     if (!response.ok) {
    //         throw new Error("Network response was not ok");
    //     }
    //     return response.text();
    // })
    .then(response => response.json())
    .then(data => {
        // if (data.includes("Success")) {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: 'Hazard saved successfully!',
                icon: 'success',
                confirmButtonColor: '#52b855',
                timer: 1000
            });
            
            // Reset the entire form
            document.getElementById("locationForm").reset();
            
            // Only remove the temporary drawn shape, not all layers
            const layers = drawnItems.getLayers();
            const lastLayer = layers[layers.length - 1];
            if (lastLayer && !lastLayer.hazardId) {
                drawnItems.removeLayer(lastLayer);
            }
        } else {
            // throw new Error("Server error: " + data);
            throw new Error("Server error: " + (data.error || JSON.stringify(data)));
        }
    })
    .catch(error => {
        console.error("Error:", error);
        Swal.fire({
            title: "Error",
            text: error.message || "Failed to save hazard",
            icon: "error",
            confirmButtonColor: "#d32f2f",
            timer: 1000
        });
    });

    document.getElementById("form-container2").style.display = "none";
});

// Function to highlight a specific hazard
function highlightSpecificHazard(hazardId) {
    map.whenReady(() => {
        let foundLayer = null;

        // First check if hazard exists and is active
        fetchedHazards.eachLayer(layer => {
            if (layer.hazardId == hazardId && 
                layer.hazardData && 
                layer.hazardData.status.toLowerCase() === 'active') {
                foundLayer = layer;
            }
        });

        if (!foundLayer) {
            drawnItems.eachLayer(layer => {
                if (layer.hazardId == hazardId && 
                    layer.hazardData && 
                    layer.hazardData.status.toLowerCase() === 'active') {
                    foundLayer = layer;
                }
            });
        }

        if (foundLayer) {
            // For active and existing hazards, remove temp layer after animation
            zoomAndHighlight(foundLayer);
            const popup = L.popup({
                className: 'custom-popup hazard-popup',
                maxWidth: 350,
                closeButton: true,
                autoClose: false
            })
                .setLatLng(foundLayer.getBounds().getCenter())
                .setContent(`
                    <div class="popup-content">
                        <div class="popup-header">
                            <div class="popup-icon hazard-icon">
                                <i class="fa-solid ${getHazardIcon(foundLayer.hazardData.type)} text-white"></i>
                            </div>
                            <div class="popup-title">
                                <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(foundLayer.hazardData.type)}</h3>
                                <span class="status-badge ${getStatusClass(foundLayer.hazardData.status)}">${escapeHtml(foundLayer.hazardData.status)}</span>
                            </div>
                        </div>
                        <div class="popup-body">
                            <div class="popup-info">
                                <div class="info-item">
                                    <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                    <span class="text-gray-700">${escapeHtml(foundLayer.hazardData.description)}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `)
                .addTo(map);
        } else {
            // Fetch hazard from server since not active
            fetch(`../php/hazards/get_hazard.php?id=${hazardId}`)
                .then(res => {
                    if (!res.ok) throw new Error('Failed to fetch hazard');
                    return res.json();
                })
                .then(hazard => {
                    if (!hazard || !hazard.location) {
                        console.warn('No hazard data found for ID', hazardId);
                        return;
                    }

                    // Parse GeoJSON location
                    const geojson = JSON.parse(hazard.location);
                    const hazardType = hazard.hazard_type.toLowerCase();
                    const color = hazardColors[hazardType] || "green";

                    // Create a temporary GeoJSON layer with correct color
                    const tempLayer = L.geoJSON(geojson, {
                        style: {
                            color: color,
                            fillColor: color,
                            fillOpacity: 0.3,
                            weight: 2
                        }
                    }).addTo(map);

                    // Mark this as a temporary layer
                    tempLayer.temp = true;
                    tempLayer.hazardId = hazard.hazard_id;

                    // Attach correct hazard data to layer for popup content
                    tempLayer.hazardData = {
                        id: hazard.hazard_id,
                        type: hazard.hazard_type,
                        status: hazard.status,
                        description: hazard.description,
                        geometry: geojson
                    };

                    // Zoom and highlight temp layer
                    zoomAndHighlight(tempLayer);

                    // For active hazards, remove after animation
                    if (hazard.status.toLowerCase() === 'active') {
                        setTimeout(() => {
                            if (tempLayer && tempLayer.temp) {
                                map.removeLayer(tempLayer);
                            }
                        }, 2500); // Match animation duration
                    }

                    // Show popup
                    const popup = L.popup({
                        className: 'custom-popup hazard-popup',
                        maxWidth: 350,
                        closeButton: true,
                        autoClose: false
                    })
                        .setLatLng(tempLayer.getBounds().getCenter())
                        .setContent(`
                            <div class="popup-content">
                                <div class="popup-header">
                                    <div class="popup-icon hazard-icon">
                                        <i class="fa-solid ${getHazardIcon(tempLayer.hazardData.type)} text-white"></i>
                                    </div>
                                    <div class="popup-title">
                                        <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(tempLayer.hazardData.type)}</h3>
                                        <span class="status-badge ${getStatusClass(tempLayer.hazardData.status)}">${escapeHtml(tempLayer.hazardData.status)}</span>
                                    </div>
                                </div>
                                <div class="popup-body">
                                    <div class="popup-info">
                                        <div class="info-item">
                                            <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                            <span class="text-gray-700">${escapeHtml(tempLayer.hazardData.description)}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `)
                        .addTo(map);
                })
                .catch(console.error);
        }
    });

    // Helper function to zoom, open popup, pulse animation
    function zoomAndHighlight(layer) {
        let center;
        const originalStyle = {
            fillOpacity: layer.options.style?.fillOpacity || 0.3
        };
    
        // First ensure map is loaded
        if (!map.hasLayer(layer)) {
            layer.addTo(map);
        }
    
        // Wait a small amount of time for layer to be properly added
        setTimeout(() => {
            if (layer.getBounds) {
                const bounds = layer.getBounds();
                center = bounds.getCenter();
                
                // Force map to fly to bounds
                map.flyToBounds(bounds, {
                    padding: [50, 50],
                    maxZoom: 18,
                    duration: 1 // Increased duration slightly
                });
    
                // After zoom completes
                map.once('moveend', () => {
                    // Show popup
                    const popup = L.popup({
                        className: 'custom-popup hazard-popup',
                        maxWidth: 350,
                        closeButton: true,
                        autoClose: false,
                        closeOnClick: true
                    })
                    .setLatLng(center)
                    .setContent(`
                        <div class="popup-content">
                            <div class="popup-header">
                                <div class="popup-icon hazard-icon">
                                    <i class="fa-solid ${getHazardIcon(layer.hazardData.type)} text-white"></i>
                                </div>
                                <div class="popup-title">
                                    <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(layer.hazardData.type)}</h3>
                                    <span class="status-badge ${getStatusClass(layer.hazardData.status)}">${escapeHtml(layer.hazardData.status)}</span>
                                </div>
                            </div>
                            <div class="popup-body">
                                <div class="popup-info">
                                    <div class="info-item">
                                        <i class="fa-solid fa-info-circle text-blue-500 mr-2"></i>
                                        <span class="text-gray-700">${escapeHtml(layer.hazardData.description)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>`)
                    .openOn(map);
    
                    // Start pulse animation
                    const pulseAnimation = setInterval(() => {
                        layer.setStyle({ fillOpacity: 0.8 });
                        setTimeout(() => {
                            layer.setStyle({ fillOpacity: originalStyle.fillOpacity });
                        }, 250);
                    }, 500);
    
                    // Stop animation after 2 seconds
                    setTimeout(() => {
                        clearInterval(pulseAnimation);
                        layer.setStyle({ fillOpacity: originalStyle.fillOpacity });
                    }, 2000);
                });
            }
        }, 100); // Small delay to ensure layer is added
    }
}

function printMap() {
    const mapDiv = document.getElementById('map');
    const legend = document.getElementById('legend');
    const printArea = document.getElementById('print-area');
    const printMapWrapper = document.getElementById('print-map-wrapper');
    const printLegendWrapper = document.getElementById('print-legend-wrapper');
    const printDate = document.getElementById('print-date');
    const printPreparedBy = document.getElementById('print-prepared-by');
    const printPosition = document.getElementById('print-position');
    const originalMapParent = mapDiv.parentNode;
    const originalLegendParent = legend.parentNode;
    const originalMapNext = mapDiv.nextSibling;
    const originalLegendNext = legend.nextSibling;

    // Set date and prepared by
    if (printDate) {
        printDate.textContent = new Date().toLocaleString('en-US', {
            year: 'numeric', month: 'long', day: 'numeric',
            hour: '2-digit', minute: '2-digit', hour12: true
        });
    }
    if (printPreparedBy) {
        printPreparedBy.textContent = document.getElementById('sessionFullName')?.textContent?.trim() || '';
    }
    
    if (printPosition) {
        printPosition.textContent = document.getElementById('sessionPosition')?.textContent?.trim() || '';
    }

    // Move map and legend into their print wrappers
    printMapWrapper.appendChild(mapDiv);
    printLegendWrapper.appendChild(legend);

    // Show print area
    printArea.style.display = 'block';

    // Hide leaflet controls for print (in case CSS doesn't catch all)
    document.querySelectorAll('.leaflet-control-container').forEach(el => el.style.display = 'none');

    // Force Leaflet to redraw map in new container
    setTimeout(() => {
        map.invalidateSize();
        setTimeout(() => {
            window.print();

            // Restore map and legend to original place after printing
            if (originalMapNext) {
                originalMapParent.insertBefore(mapDiv, originalMapNext);
            } else {
                originalMapParent.appendChild(mapDiv);
            }
            if (originalLegendNext) {
                originalLegendParent.insertBefore(legend, originalLegendNext);
            } else {
                originalLegendParent.appendChild(legend);
            }
            printArea.style.display = 'none';

            // Restore leaflet controls
            document.querySelectorAll('.leaflet-control-container').forEach(el => el.style.display = '');

            setTimeout(() => map.invalidateSize(), 100);
        }, 400);
    }, 50);
}

document.getElementById('printMapBtn').addEventListener('click', printMap);

// loading....
document.addEventListener('DOMContentLoaded', function() {
    fetchHazards();
    
    var loadingCheck = setInterval(function() {
        // Check if the document is still loading
        if (document.readyState === 'complete') {
            document.getElementById('loader-container').classList.add('loader-hidden');
            clearInterval(loadingCheck);
        }
    }, 100);

    // Fallback - hide loader after 5 seconds maximum
    setTimeout(function() {
        document.getElementById('loader-container').classList.add('loader-hidden');
        clearInterval(loadingCheck);
    }, 5000);

    // Check if there's a highlight parameter in the URL
    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight');
    
    if (highlightId) {
        highlightSpecificHazard(highlightId);
        
        // Remove the 'highlight' parameter from the URL
        const newUrl = window.location.pathname + window.location.search.replace(/[\?&]highlight=[^&]+/, '');
        window.history.replaceState(null, '', newUrl);
    }
});