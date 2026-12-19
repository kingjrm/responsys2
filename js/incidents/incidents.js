var highlightLayer;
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

const PADRE_GARCIA_BOUNDS = [
    [13.88005510304514,121.2057414823282], // Southwest corner
    [13.885586665519138,121.21539261014819]  // Northeast corner
];

// Optimize map initialization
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
map.getPane('pane_PG_Brgy_Boundary_Cadastral_edited_1').style.willChange = 'transform';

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

// Add this variable at the top with other variables
var selectedBarangay = null;

let activeMarkers = new Map();

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function escapeJs(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '\\"');
}

// For pulse marker animation
function pulseMarker(marker) {
    let isScalingUp = true;
    // Set fixed base size for all markers
    const baseSize = [25, 41]; // Default Leaflet marker size
    const maxSize = [baseSize[0] * 1.1, baseSize[1] * 1.1]; // Smaller pulse (10% increase)

    function animate() {
        const markerIcon = marker.getIcon();
        
        if (isScalingUp) {
            markerIcon.options.iconSize = maxSize;
            markerIcon.options.iconAnchor = [maxSize[0] / 2, maxSize[1]];
            isScalingUp = false;
        } else {
            markerIcon.options.iconSize = baseSize;
            markerIcon.options.iconAnchor = [baseSize[0] / 2, baseSize[1]];
            isScalingUp = true;
        }

        marker.setIcon(markerIcon);
    }

    // Set initial size
    const initialIcon = marker.getIcon();
    initialIcon.options.iconSize = baseSize;
    initialIcon.options.iconAnchor = [baseSize[0] / 2, baseSize[1]];
    marker.setIcon(initialIcon);

    // Loop the pulse forever
    return setInterval(animate, 300);
}

function highlightFirstCluster() {
    // Find the first visible cluster on the map
    markerCluster.eachLayer(function(layer) {
        if (layer instanceof L.MarkerCluster) {
            // Zoom to the cluster
            map.setView(layer.getLatLng(), Math.max(map.getZoom(), 16));
            // Highlight the cluster icon
            if (layer._icon) {
                layer._icon.classList.add('leaflet-marker-cluster-highlight');
                setTimeout(() => layer._icon.classList.remove('leaflet-marker-cluster-highlight'), 2000);
            }
            return false; // Stop after first cluster
        }
    });
}

var markerCluster = L.markerClusterGroup({
    maxClusterRadius: 40,
    showCoverageOnHover: false,
    spiderfyOnMaxZoom: true,
    disableClusteringAtZoom: 16
});
map.addLayer(markerCluster);

let lastReportsToken = '';

function loadReports() {
        fetch('../php/reportings/fetch_reports.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token: lastReportsToken })
        })
        .then((response) => {
            if (!response.ok) throw new Error("Network response was not ok");
            return response.json();
        })
        .then((data) => {
            // Only update if token changed
            if (data.token && data.token !== lastReportsToken) {
                lastReportsToken = data.token;
                if (data.reports && Array.isArray(data.reports)) {
                    // Sort and process reports
                    const sortedReports = [...data.reports].sort((a, b) => parseInt(b.report_id) - parseInt(a.report_id));
                    const latestReport = sortedReports[0];
                    const currentReportIds = new Set(data.reports.map((report) => report.report_id.toString()));

                    // Remove deleted markers
                    for (let [reportId, marker] of activeMarkers) {
                        if (!currentReportIds.has(reportId)) {
                            map.removeLayer(marker);
                            markerCluster.removeLayer(marker);
                            activeMarkers.delete(reportId);
                        }
                    }

                    // Add or update markers
                    let openedPopup = false;
                    data.reports.forEach((report) => {
                        const reportId = report.report_id.toString();
                        let marker = activeMarkers.get(reportId);
                        const streetViewUrl = `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${report.latitude},${report.longitude}`;
                        
                        // Determine report type
                        const isGuestReport = report.reporter_name && report.reporter_contact;
                        const isRegisteredUserReport = !report.reporter_name && !report.reporter_contact && report.reporter_user_id;
                        const isArchivedUserReport =
                            report.archived_user_id &&
                            (!report.reporter_name || report.reporter_name.trim() === '') &&
                            (!report.reporter_contact || report.reporter_contact.trim() === '') &&
                            (!report.reporter_user_id || report.reporter_user_id === '');
                        
                        const isDeletedUserReport =
                            (!report.reporter_name || report.reporter_name.trim() === '') &&
                            (!report.reporter_contact || report.reporter_contact.trim() === '') &&
                            (!report.reporter_user_id || report.reporter_user_id === '') &&
                            (!report.archived_user_id || report.archived_user_id === '');

                        // Popup header
                        const popupHeaderType = isGuestReport
                            ? `<span class="badge badge-warning">Guest Report</span>`
                            : (isRegisteredUserReport
                                ? `<span class="badge badge-success">Registered User Report</span>`
                                : (isArchivedUserReport
                                    ? `<span class="badge badge-secondary">Archived User Report</span>`
                                    : (isDeletedUserReport
                                        ? `<span class="badge badge-dark">Deleted User Report</span>`
                                        : `<span class="badge badge-secondary">Unknown Reporter</span>`)));

                        // Reporter info
                        const reporterInfo = isGuestReport
                            ? `<span class="text-gray-700">${escapeHtml(report.reporter_name)} / ${escapeHtml(report.reporter_contact)}</span>`
                            : (isRegisteredUserReport
                                ? `<span class="text-gray-700">${escapeHtml(report.first_name)} ${escapeHtml(report.last_name)} / ${escapeHtml(report.user_contact_number || report.contact_no)}</span>`
                                : (isArchivedUserReport
                                    ? `<span class="text-gray-700">[Archived User]</span>`
                                    : (isDeletedUserReport
                                        ? `<span class="text-gray-700">[Deleted User]</span>`
                                        : `<span class="text-gray-700">No reporter info</span>`)));
                        
                        const popupContent = `
                            <div class="popup-content w-full">
                                <div class="popup-header">
                                    <div class="popup-icon">
                                        <i class="fa-solid fa-exclamation-triangle text-white"></i>
                                    </div>
                                    <div class="popup-title">
                                        <h3 class="text-lg font-semibold text-gray-800">Report #${report.report_id}</h3>
                                        ${popupHeaderType}
                                        <span class="text-xs text-white-500">${report.date} ${report.time}</span>
                                    </div>
                                </div>
                                <div class="popup-body">
                                    <div class="popup-info">
                                        <div class="info-item">
                                            <i class="fa-solid fa-user text-yellow-500 mr-2 w-[9px]"></i>
                                            ${reporterInfo}
                                        </div>
                                        <div class="info-item mt-2">
                                            <i class="fa-solid fa-clipboard-list text-gray-500 mr-2"></i>
                                            <span class="text-gray-700">${report.incident_type && report.incident_type.trim() !== '' ? escapeHtml(report.incident_type) : 'Not Specified'}</span>                                        </div>
                                        <div class="info-item mt-2">
                                            <i class="fa-solid fa-info-circle text-blue-500 mr-2" style="width: 8px;"></i>
                                            <span class="text-gray-700" style="display:block;max-height:50px;overflow-y:auto;word-break:break-word;">
                                                ${escapeHtml(report.description)}
                                            </span>
                                        </div>
                                        <div class="info-item mt-2">
                                            <i class="fa-solid fa-map-marker-alt text-green-500 mr-2"></i>
                                            <span class="text-gray-700">${escapeHtml(report.baranggay)}</span>
                                        </div>
                                        <div class="info-item mt-2">
                                            <i class="fa-solid fa-location-dot text-orange-500 mr-2"></i>
                                            <span class="text-gray-700">Lat: ${report.latitude.toFixed(6)}, Lng: ${report.longitude.toFixed(6)}</span>
                                        </div>
                                    </div>
                                    <div class="popup-actions mt-3">
                                        ${report.photo ? `
                                            <button class="popup-button" onclick="viewImage('${escapeJs(report.photo)}')" data-photo="${escapeHtml(report.photo)}">
                                                <i class="fa-solid fa-image mr-2"></i>
                                                View Image
                                            </button>
                                        ` : ''}
                                        <div class="popup-buttons-row">
                                            <a href="${streetViewUrl}" target="_blank" class="popup-button">
                                                <i class="fa-solid fa-street-view mr-2"></i>
                                                Street View
                                            </a>
                                            <a href="https://www.google.com/maps/dir/?api=1&destination=${report.latitude}%2C${report.longitude}" 
                                                target="_blank" 
                                                class="popup-button">
                                                <i class="fa-solid fa-directions mr-2"></i>
                                                Get Directions
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>`;

                        if (!marker) {
                            marker = L.marker([report.latitude, report.longitude])
                                .bindPopup(popupContent, {
                                    className: 'custom-popup',
                                    maxWidth: 400,
                                    minWidth: 350,
                                    closeButton: true,
                                    autoClose: false
                                });
                            marker.pulseInterval = pulseMarker(marker);
                            marker.reportId = reportId;
                            activeMarkers.set(reportId, marker);
                            markerCluster.addLayer(marker);

                            if (report.report_id === latestReport.report_id && !openedPopup) {
                                map.setView([report.latitude, report.longitude], 16);
                                marker.openPopup();
                                openedPopup = true;
                            }
                        } else {
                            marker.setLatLng([report.latitude, report.longitude]);
                            marker.unbindPopup();
                            marker.bindPopup(popupContent, {
                                className: 'custom-popup',
                                maxWidth: 400,
                                minWidth: 350,
                                closeButton: true,
                                autoClose: false
                            });
                        }
                    });
                }
            }
            // Immediately call again for long polling
            setTimeout(loadReports, 2000);
        })
        .catch((error) => {
            console.error("Error fetching reports:", error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error fetching reports.',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
            setTimeout(loadReports, 5000);
        });
}

// loading....
document.addEventListener('DOMContentLoaded', function() {
    // Clear any persisting popup flags
    window.popupShown = false;

    // Start the long polling cycle
    loadReports();

    var loadingCheck = setInterval(function() {
        if (document.readyState === 'complete') {
            document.getElementById('loader-container').classList.add('loader-hidden');
            clearInterval(loadingCheck);
        }
    }, 100);

    setTimeout(function() {
        document.getElementById('loader-container').classList.add('loader-hidden');
        clearInterval(loadingCheck);
    }, 5000);

    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight'); // keep as string

    if (highlightId) {
        setTimeout(() => {
            let marker = activeMarkers.get(highlightId);

            if (marker) {
                highlightExistingMarker(marker);
            } else {
                // Fetch the report details if marker not found (likely inactive)
                fetch(`../php/reportings/get_report.php?id=${highlightId}`)
                    .then(res => {
                        if (!res.ok) throw new Error("Failed to fetch report");
                        return res.json();
                    })
                    .then(report => {
                        if (!report) return;

                        if (report.status !== "Active") {
                            // Determine report type
                            const isGuestReport = report.reporter_name && report.reporter_contact;
                            const isRegisteredUserReport = !report.reporter_name && !report.reporter_contact && report.reporter_user_id;
                            const isArchivedUserReport =
                                report.archived_user_id &&
                                (!report.reporter_name || report.reporter_name.trim() === '') &&
                                (!report.reporter_contact || report.reporter_contact.trim() === '') &&
                                (!report.reporter_user_id || report.reporter_user_id === '');
                            
                            const isDeletedUserReport =
                                (!report.reporter_name || report.reporter_name.trim() === '') &&
                                (!report.reporter_contact || report.reporter_contact.trim() === '') &&
                                (!report.reporter_user_id || report.reporter_user_id === '') &&
                                (!report.archived_user_id || report.archived_user_id === '');

                            // Popup header
                            const popupHeaderType = isGuestReport
                                ? `<span class="badge badge-warning">Guest Report</span>`
                                : (isRegisteredUserReport
                                    ? `<span class="badge badge-success">Registered User Report</span>`
                                    : (isArchivedUserReport
                                        ? `<span class="badge badge-secondary">Archived User Report</span>`
                                        : (isDeletedUserReport
                                            ? `<span class="badge badge-dark">Deleted User Report</span>`
                                            : `<span class="badge badge-secondary">Unknown Reporter</span>`)));

                            // Reporter info
                            const reporterInfo = isGuestReport
                                ? `<span class="text-gray-700">${escapeHtml(report.reporter_name)} / ${escapeHtml(report.reporter_contact)}</span>`
                                : (isRegisteredUserReport
                                    ? `<span class="text-gray-700">${escapeHtml(report.first_name)} ${escapeHtml(report.last_name)} / ${escapeHtml(report.user_contact_number || report.contact_no)}</span>`
                                    : (isArchivedUserReport
                                        ? `<span class="text-gray-700">[Archived User Report]</span>`
                                        : (isDeletedUserReport
                                            ? `<span class="text-gray-700">[Deleted User Report]</span>`
                                            : `<span class="text-gray-700">No reporter info</span>`)));
                            
                            const popupContent = `
                                <div class="popup-content w-full">
                                    <div class="popup-header">
                                        <div class="popup-icon">
                                            <i class="fa-solid fa-exclamation-triangle text-white"></i>
                                        </div>
                                        <div class="popup-title">
                                            <h3 class="text-lg font-semibold text-gray-800">Report #${report.report_id}</h3>
                                            ${popupHeaderType}
                                            <span class="text-xs text-white-500">${report.date} ${report.time}</span>
                                        </div>
                                    </div>
                                    <div class="popup-body">
                                        <div class="popup-info">
                                            <div class="info-item">
                                                <i class="fa-solid fa-user text-yellow-500 mr-2 w-[9px]"></i>
                                                ${reporterInfo}
                                            </div>
                                            <div class="info-item mt-2">
                                                <i class="fa-solid fa-clipboard-list text-gray-500 mr-2"></i>
                                                <span class="text-gray-700">${report.incident_type && report.incident_type.trim() !== '' ? escapeHtml(report.incident_type) : 'Not Specified'}</span>                                            </div>
                                            <div class="info-item mt-2">
                                                <i class="fa-solid fa-info-circle text-blue-500 mr-2" style="width: 8px;"></i>
                                                <span class="text-gray-700" style="display:block;max-height:50px;overflow-y:auto;word-break:break-word;">
                                                    ${escapeHtml(report.description)}
                                                </span>
                                            </div>
                                            <div class="info-item mt-2">
                                                <i class="fa-solid fa-location-dot text-orange-500 mr-2"></i>
                                                <span class="text-gray-700">Lat: ${parseFloat(report.latitude).toFixed(6)}, Lng: ${parseFloat(report.longitude).toFixed(6)}</span>
                                            </div>
                                        </div>
                                        <div class="popup-actions mt-3">
                                            ${report.photo ? `
                                                <button class="popup-button" onclick="viewImage('${escapeJs(report.photo)}')" data-photo="${escapeHtml(report.photo)}">
                                                    <i class="fa-solid fa-image mr-2"></i>
                                                    View Image
                                                </button>
                                            ` : ''}
                                            <div class="popup-buttons-row">
                                                <a href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${report.latitude},${report.longitude}" 
                                                target="_blank" 
                                                class="popup-button">
                                                    <i class="fa-solid fa-street-view mr-2"></i>
                                                    Street View
                                                </a>
                                                <a href="https://www.google.com/maps/dir/?api=1&destination=${report.latitude}%2C${report.longitude}" 
                                                    target="_blank" 
                                                    class="popup-button">
                                                    <i class="fa-solid fa-directions mr-2"></i>
                                                    Get Directions
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>`;
    
                            const tempMarker = L.marker([report.latitude, report.longitude])
                                .addTo(map)
                                .bindPopup(popupContent, {
                                    className: 'custom-popup',
                                    maxWidth: 400,
                                    minWidth: 350,
                                    closeButton: true,
                                    autoClose: false
                                });
    
                            highlightExistingMarker(tempMarker);
                        }
                        // Create a temporary marker

                        // Optional: remove tempMarker after some delay if you want
                    })
                    .catch(console.error);
            }
        }, 100);

        // Clean URL param once done
        const newUrl = window.location.pathname + window.location.search.replace(/[\?&]highlight=[^&]+/, '');
        window.history.replaceState(null, '', newUrl);
    }

    function highlightExistingMarker(marker) {
        map.setView(marker.getLatLng(), 18);

        function pulse() {
            const markerIcon = marker.getIcon();
            const originalSize = markerIcon.options.iconSize;

            const largeSize = [originalSize[0] * 1.5, originalSize[1] * 1.5];
            markerIcon.options.iconSize = largeSize;
            markerIcon.options.iconAnchor = [largeSize[0] / 2, largeSize[1]];
            marker.setIcon(markerIcon);

            setTimeout(() => {
                markerIcon.options.iconSize = originalSize;
                markerIcon.options.iconAnchor = [originalSize[0] / 2, originalSize[1]];
                marker.setIcon(markerIcon);
            }, 300);
        }

        pulse();

        let count = 0;
        const interval = setInterval(() => {
            count++;
            if (count < 3) {
                pulse();
            } else {
                clearInterval(interval);
            }
        }, 600);

        marker.openPopup();
    }
});

// Location selection mode
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const isLocationSelect = urlParams.get('mode') === 'location_select';
    const isViewingLocation = urlParams.get('view') === 'location';

    // Clean URL on page load
    if (window.history && window.history.replaceState) {
        const cleanUrl = window.location.pathname;
        window.history.replaceState({}, document.title, cleanUrl);
    }
    
    if (isLocationSelect && sessionStorage.getItem('startingLocationSelect')) {
        // Remove the flag since we're now in selection mode
        sessionStorage.removeItem('startingLocationSelect');
        
        let tempMarker = null;

        // Helper to get barangay name from latlng
        function getBarangayName(latlng) {
            let foundName = "Unknown Barangay";
            layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(layer) {
                if (layer.feature && layer.feature.geometry) {
                    // Use Leaflet's built-in contains method with actual polygon geometry
                    const point = turf.point([latlng.lng, latlng.lat]);
                    const poly = layer.feature;
                    if (turf.booleanPointInPolygon(point, poly)) {
                        foundName = layer.feature.properties.Barangay || foundName;
                    }
                }
            });
            return foundName;
        }
        
        // Add click handler to map
        map.on('click', function(e) {
            // Remove existing temporary marker if any
            if (tempMarker) {
                map.removeLayer(tempMarker);
            }
            
            // Add new marker
            tempMarker = L.marker(e.latlng).addTo(map);
            
            // Get barangay name for clicked location
            const barangay_name = getBarangayName(e.latlng);

            // Show confirmation dialog
            Swal.fire({
                title: `Confirm Location on ${barangay_name}?`,
                html: `
                    <p>Latitude: ${e.latlng.lat.toFixed(6)}</p>
                    <p>Longitude: ${e.latlng.lng.toFixed(6)}</p>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#52b855',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Confirm',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Store coordinates and return to form
                    const coords = {
                        lat: e.latlng.lat,
                        lng: e.latlng.lng,
                    };
                    sessionStorage.setItem('selectedLocation', JSON.stringify(coords));
                    window.location.href = 'incidents.php?return=location_select';
                } else {
                    // Remove the temporary marker
                    if (tempMarker) {
                        map.removeLayer(tempMarker);
                        tempMarker = null;
                    }
                }
            });
        });

        // Show instruction toast
        Swal.fire({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            icon: 'info',
            title: 'Click on the map to select location'
        });
    }

    if (isViewingLocation && sessionStorage.getItem('startingLocationView')) {
        sessionStorage.removeItem('startingLocationView');
        const locationData = JSON.parse(sessionStorage.getItem('viewLocation'));

        if (locationData) {
            // Check if the location is inside any barangay boundary
            let isInside = false;
            const point = turf.point([locationData.lng, locationData.lat]); // [lng, lat] for turf

            layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(layer) {
                if (layer.feature && layer.feature.geometry) {
                    if (turf.booleanPointInPolygon(point, layer.feature)) {
                        isInside = true;
                    }
                }
            });

            if (!isInside) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Location',
                    text: 'The coordinates are not within Padre Garcia!',
                    confirmButtonColor: '#d32f2f'
                });
                return; // Do NOT add marker or zoom
            }

            let tempMarker = L.marker([locationData.lat, locationData.lng]).addTo(map);
        
            // Force zoom with flyTo and animation
            map.flyTo([locationData.lat, locationData.lng], 18, {
                animate: true,
                duration: 1,
                noMoveStart: true // Prevents move events that might trigger resets
            });
            
            // Force zoom again after a small delay to ensure it sticks
            setTimeout(() => {
                map.setZoom(18, {
                    animate: false
                });
                map.panTo([locationData.lat, locationData.lng], {
                    animate: false
                });
            }, 500);
            
            function pulse() {
                const markerIcon = tempMarker.getIcon();
                const originalSize = markerIcon.options.iconSize;
                const largeSize = [originalSize[0] * 1.5, originalSize[1] * 1.5];
                
                markerIcon.options.iconSize = largeSize;
                markerIcon.options.iconAnchor = [largeSize[0] / 2, largeSize[1]];
                tempMarker.setIcon(markerIcon);

                setTimeout(() => {
                    markerIcon.options.iconSize = originalSize;
                    markerIcon.options.iconAnchor = [originalSize[0] / 2, originalSize[1]];
                    tempMarker.setIcon(markerIcon);
                }, 300);
            }

            pulse();
            let count = 0;
            const interval = setInterval(() => {
                count++;
                if (count < 3) {
                    pulse();
                } else {
                    clearInterval(interval);
                }
            }, 600);

            const popupContent = `
                <div class="popup-content w-full">
                    <div class="popup-header">
                        <div class="popup-icon">
                            <i class="fa-solid fa-map-marker-alt text-white"></i>
                        </div>
                        <div class="popup-title">
                            <h3 class="text-lg font-semibold text-gray-800">Post-Incident #${locationData.id}</h3>
                        </div>
                    </div>
                    <div class="popup-body">
                        <div class="popup-info">
                            <div class="info-item mt-2">
                                <i class="fa-solid fa-location-dot text-orange-500 mr-2"></i>
                                <span class="text-gray-700">Lat: ${locationData.lat.toFixed(6)}, Lng: ${locationData.lng.toFixed(6)}</span>
                            </div>
                        </div>
                        <div class="popup-actions">
                            <div class="popup-buttons-row">
                                <a href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${locationData.lat},${locationData.lng}" 
                                    target="_blank" 
                                    class="popup-button">
                                    <i class="fa-solid fa-street-view mr-2"></i>
                                    Street View
                                </a>
                                <a href="https://www.google.com/maps/dir/?api=1&destination=${locationData.lat}%2C${locationData.lng}" 
                                    target="_blank" 
                                    class="popup-button">
                                    <i class="fa-solid fa-directions mr-2"></i>
                                    Get Directions
                                </a>
                            </div>
                        </div>
                    </div>
                </div>`;

            tempMarker.bindPopup(popupContent, {
                className: 'custom-popup',
                maxWidth: 400,
                minWidth: 350,
                closeButton: true,
                autoClose: false
            }).openPopup();

            window.addEventListener('beforeunload', function() {
                if (tempMarker) {
                    map.removeLayer(tempMarker);
                    sessionStorage.removeItem('viewLocation');
                }
            });
        }
    }
});

/* BACKUP CODE - Uncomment if needed */
// function loadReports() {
//     fetch("../php/reportings/fetch_reports.php")
//         .then((response) => {
//         if (!response.ok) throw new Error("Network response was not ok");
//             return response.json();
//         })
//         .then((data) => {
//             if (data.reports && Array.isArray(data.reports)) {
//             // Normalize all report IDs to string for consistency
//             const currentReportIds = new Set(
//                 data.reports.map((report) => report.report_id.toString())
//             );

//             // Remove deleted markers
//             for (let [reportId, marker] of activeMarkers) {
//                 if (!currentReportIds.has(reportId)) {
//                     map.removeLayer(marker);
//                     activeMarkers.delete(reportId);
//                 }
//             }

//             // Add or update existing markers
//             data.reports.forEach((report) => {
//             const reportId = report.report_id.toString(); // Ensure string key

//             let marker = activeMarkers.get(reportId);

//             const popupContent = `
//                 <div class="p-1">
//                     <p class="text-sm font-medium text-gray-800">Report #${report.report_id}</p>
//                     <p class="text-sm font-medium text-gray-800">Description: ${report.description}</p>
//                     <p class="text-sm text-gray-600">Lat: ${report.latitude.toFixed(6)}</p>
//                     <p class="text-sm text-gray-600">Lng: ${report.longitude.toFixed(6)}</p>
//                     ${report.photo ? `
//                         <button class="mt-2 text-blue-600 hover:text-blue-800" 
//                                 onclick="viewImage('${report.photo}')"
//                                 data-photo="${report.photo}">
//                             <i class="fas fa-image"></i> View Image
//                         </button>
//                     ` : ''}
//                 </div>`;

//             if (!marker) {
//                 // New marker
//                 marker = L.marker([report.latitude, report.longitude])
//                     .addTo(map)
//                     .bindPopup(popupContent);

//                 // Store the interval ID to clear it later if needed
//                 marker.pulseInterval = pulseMarker(marker);

//                 // Auto-open popup for new markers
//                 marker.openPopup();

//                 activeMarkers.set(reportId, marker);
//             } else {
//                 // Update marker
//                 marker.setLatLng([report.latitude, report.longitude]);
//                 marker.getPopup().setContent(popupContent);
//             }
//             });
//         }

//         // Continue polling
//         setTimeout(loadReports, 1000);

//         })
//         .catch((error) => {
//             console.error("Error fetching reports:", error);
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Error',
//                 text: 'Error fetching reports.',
//                 confirmButtonColor: "#d32f2f",
//                 timer: 1000
//             });
//             setTimeout(loadReports, 3000);
//         });
// }