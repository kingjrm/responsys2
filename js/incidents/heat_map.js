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
var map = L.map('map2', {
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
const mapContainer = document.getElementById('map2');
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
// L.control.locate({locateOptions: {maxZoom: 19}}).addTo(map);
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
                if (activeBarangayLayer !== layer) {
                    layer.setStyle(HIGHLIGHT_STYLE);
                }
            },
            mouseout: function (e) {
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

// Create layers for different status dots
const activeDots = L.layerGroup();
const resolvedDots = L.layerGroup();
const falseDots = L.layerGroup();

// Create legend
const legend = L.control({ position: 'bottomright' });
legend.onAdd = function(map) {
    const div = L.DomUtil.create('div', 'info legend');
    div.style.backgroundColor = 'white';
    div.style.padding = '10px';
    div.style.borderRadius = '5px';
    div.style.border = '1px solid #ccc';

    div.innerHTML = `
        <h4 class="mb-2 font-semibold">Reports Status</h4>
        <div class="flex items-center mb-1">
            <span style="background-color: #EF4444; width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 5px;"></span>
            <span>Active</span>
        </div>
        <div class="flex items-center mb-1">
            <span style="background-color: #10B981; width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 5px;"></span>
            <span>Resolved</span>
        </div>
        <div class="flex items-center">
            <span style="background-color: #F59E0B; width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 5px;"></span>
            <span>False</span>
        </div>
    `;
    return div;
};
legend.addTo(map);

const dateFilterControl = L.control({ position: 'topleft' });

dateFilterControl.onAdd = function(map) {
    const container = L.DomUtil.create('div', '');
    // Create toggle button
    const toggleBtn = L.DomUtil.create('button', 'filter-toggle-btn bg-white p-2 rounded-lg shadow-lg hover:bg-gray-50', container);
    toggleBtn.innerHTML = '<i class="fas fa-filter text-gray-800"></i>';
    toggleBtn.title = "Toggle Filter";
    
    // Create filter panel (hidden by default)
    const filterPanel = L.DomUtil.create('div', 'filter-panel hidden bg-white p-4 rounded-xl shadow-lg mt-2', container);
    
    filterPanel.innerHTML = `
        <div class="flex flex-col gap-2" style="min-width: 240px;">
            <div class="flex items-center justify-end border-gray-200">
                <button id="close-filter" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="flex flex-col gap-3" style="min-width: 240px;">
                <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-filter text-gray-800"></i>
                        <h3 class="text-sm font-semibold text-gray-800">Filter Reports</h3>
                    </div>
                    <button id="clear-date" class="text-xs px-2 py-1 text-gray-500 hover:text-gray-700 border border-gray-300 rounded-md hover:bg-gray-50">
                        Clear Filter
                    </button>
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-medium text-gray-700">From:</label>
                        <input type="date" id="date-from" 
                            class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-medium text-gray-700">To:</label>
                        <input type="date" id="date-to" 
                            class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-2 pt-3 mt-1 border-t border-gray-200">
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between px-2 py-1 rounded-md bg-gray-50">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-red-500"></span>
                                <span class="text-sm text-gray-700">Active</span>
                            </div>
                            <span id="active-count" class="text-sm font-medium text-gray-900">0</span>
                        </div>
                        <div class="flex items-center justify-between px-2 py-1 rounded-md bg-gray-50">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-green-500"></span>
                                <span class="text-sm text-gray-700">Resolved</span>
                            </div>
                            <span id="resolved-count" class="text-sm font-medium text-gray-900">0</span>
                        </div>
                        <div class="flex items-center justify-between px-2 py-1 rounded-md bg-gray-50">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-yellow-500"></span>
                                <span class="text-sm text-gray-700">False</span>
                            </div>
                            <span id="false-count" class="text-sm font-medium text-gray-900">0</span>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between pt-3 border-t border-gray-200">
                        <span class="text-xs font-medium text-gray-600">Total Reported Incidents:</span>
                        <span id="total-count" class="text-sm font-semibold text-blue-600">0</span>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Toggle filter panel
    toggleBtn.addEventListener('click', function(e) {
        L.DomEvent.stopPropagation(e);
        filterPanel.classList.toggle('hidden');
    });

    // Close button functionality
    setTimeout(() => {
        const closeBtn = document.getElementById('close-filter');
        if(closeBtn) {
            closeBtn.addEventListener('click', function(e) {
                L.DomEvent.stopPropagation(e);
                filterPanel.classList.add('hidden');
            });
        }
    }, 0);

    return container;
};

dateFilterControl.addTo(map);

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function loadReports() {
    const dateFrom = document.getElementById('date-from').value;
    const dateTo = document.getElementById('date-to').value;

    fetch("../php/reportings/fetch_all_reports.php")
        .then(response => response.json())
        .then(data => {
            const reports = data.reports || [];

            // Clear existing layers
            activeDots.clearLayers();
            resolvedDots.clearLayers();
            falseDots.clearLayers();

            // Filter reports
            const filteredReports = reports.filter(report => {
                if (!dateFrom && !dateTo) return true;
                const reportDate = new Date(report.date);
                if (dateFrom && !dateTo) {
                    return reportDate >= new Date(dateFrom);
                }
                if (!dateFrom && dateTo) {
                    return reportDate <= new Date(dateTo);
                }
                return reportDate >= new Date(dateFrom) && reportDate <= new Date(dateTo);
            });

            // Initialize counters
            let activeCount = 0;
            let resolvedCount = 0;
            let falseCount = 0;

            // Process filtered reports
            filteredReports.forEach(report => {
                if (report.latitude && report.longitude) {
                    // Create dot marker for each report
                    const dot = L.circleMarker([report.latitude, report.longitude], {
                        radius: 6,
                        fillOpacity: 0.8,
                        stroke: false,
                        fillColor: getStatusColor(report.status)
                    }).bindPopup(`
                        <div class="p-2">
                            <p class="font-medium">Report #${report.report_id}</p>
                            <p class="text-sm">Location: ${escapeHtml(report.baranggay)}</p>
                            <p class="text-sm">${escapeHtml(report.description)}</p>
                            <p class="text-xs text-gray-600">Status: ${escapeHtml(report.status)}</p>
                            <p class="text-xs text-gray-600">Date: ${report.date} ${report.time}</p>
                        </div>
                    `);

                    // Add to appropriate layer based on status
                    switch(report.status.toLowerCase()) {
                        case 'active':
                            activeCount++;
                            activeDots.addLayer(dot);
                            break;
                        case 'resolved':
                            resolvedCount++;
                            resolvedDots.addLayer(dot);
                            break;
                        case 'false':
                            falseCount++;
                            falseDots.addLayer(dot);
                            break;
                    }
                }
            });

            // Update count displays
            document.getElementById('active-count').textContent = activeCount;
            document.getElementById('resolved-count').textContent = resolvedCount;
            document.getElementById('false-count').textContent = falseCount;
            document.getElementById('total-count').textContent = 
                activeCount + resolvedCount + falseCount;

            // Add layers to map
            map.addLayer(activeDots);
            map.addLayer(resolvedDots);
            map.addLayer(falseDots);
        })
        .catch(error => console.error("Error loading reports:", error));
}

// Update event listeners
document.getElementById('date-from').addEventListener('change', loadReports);
document.getElementById('date-to').addEventListener('change', loadReports);
document.getElementById('clear-date').addEventListener('click', function() {
    document.getElementById('date-from').value = '';
    document.getElementById('date-to').value = '';
    loadReports();
});

// Make sure the layer groups are initialized before using them
activeDots.addTo(map);
resolvedDots.addTo(map);
falseDots.addTo(map);

// Helper function to get color based on status
function getStatusColor(status) {
    switch(status.toLowerCase()) {
        case 'active':
            return '#EF4444'; // Red
        case 'resolved':
            return '#10B981'; // Green
        case 'false':
            return '#F59E0B'; // Yellow
        default:
            return '#6B7280'; // Gray
    }
}

// Initial load
loadReports();

// Update every 30 seconds
// setInterval(loadReports, 30000);