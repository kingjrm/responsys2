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
var map = L.map('resident-map', {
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
const mapContainer = document.getElementById('resident-map');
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


// Global variables for selected location and barangay
var selectedBarangay = null;
const formContainer = document.getElementById("form-container");

let stream = null;
const cameraOverlay = document.getElementById("camera-overlay");
const camera = document.getElementById("camera");
const captureBtn = document.getElementById("capturePhoto");
const closeCamera = document.getElementById("closeCamera");
const openCameraBtn = document.getElementById("openCamera");
const capturedPhoto = document.getElementById("capturedPhoto");

var originalBarangayName = null;

const modalContent = formContainer.querySelector(".bg-white");
const closeModalBtn = document.getElementById("close-modal");
let isEditingLocation = false;
let editingReportData = null;

// Terms, Privacy, and Guest links
document.addEventListener('DOMContentLoaded', function() {
    // Terms Modal Setup
    const termsModal = document.getElementById('termsModal');
    const termsOverlay = document.getElementById('termsOverlay');
    const closeTerms = termsModal.querySelector('button[onclick*="closeModal"]');

    // Guest Modal Setup
    const guestModal = document.getElementById('guestModal');
    const guestOverlay = document.getElementById('guestOverlay');
    const closeGuest = guestModal?.querySelector('button[onclick*="closeModal"]');
    
    // Privacy Modal Setup
    const privacyModal = document.getElementById('privacyModal');
    const privacyOverlay = document.getElementById('privacyOverlay');
    const closePrivacy = privacyModal.querySelector('button[onclick*="closeModal"]');
    
    // Show modal with animation
    function openModal(id) {
        const modal = document.getElementById(id);
        const modalContent = modal.querySelector('.relative');
        
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        
        void modal.offsetWidth;
        
        modalContent.classList.remove('opacity-0', 'scale-95');
        modalContent.classList.add('opacity-100', 'scale-100');
        
        document.body.style.overflow = 'hidden';
    }
    
    // Close modal function with animation
    function closeModal(id) {
        const modal = document.getElementById(id);
        const modalContent = modal.querySelector('.relative');
        
        modalContent.classList.remove('opacity-100', 'scale-100');
        modalContent.classList.add('opacity-0', 'scale-95');
        
        setTimeout(function() {
            modal.classList.add('hidden');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }, 300);
    }
    
    // Add click handlers for overlays
    termsOverlay.addEventListener('click', () => closeModal('termsModal'));
    privacyOverlay.addEventListener('click', () => closeModal('privacyModal'));

    // Hide guest modal initially
    if (guestModal) {
        guestModal.classList.add('hidden');
        guestModal.style.display = 'none';
    }
    setTimeout(function() {
        if (guestModal) openModal('guestModal');
    }, 300);

    // Allow clicking the overlay to close the modal
    if (guestOverlay) {
        guestOverlay.addEventListener('click', function() {
            closeModal('guestModal');
        });
    }

    // Close modals with ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (!termsModal.classList.contains('hidden')) {
                closeModal('termsModal');
            }
            if (!privacyModal.classList.contains('hidden')) {
                closeModal('privacyModal');
            }
        }
    });

    // Make functions available globally
    window.openModal = openModal;
    window.closeModal = closeModal;
});

// Add this function to handle window resize events and adjust the bottom sheet positioning
function handleWindowResize() {
    const formContainer = document.getElementById('form-container');
    if (!formContainer) return;
    
    const modalContent = formContainer.querySelector('.bg-white');
    if (!modalContent) return;
    
    const isMobile = window.innerWidth < 640;
    const isVisible = formContainer.style.display === 'flex';
    
    if (isVisible) {
        // Immediately adjust transform based on screen size
        if (isMobile) {
            modalContent.style.transform = 'translateY(0)';
        } else {
            modalContent.style.transform = 'translateX(-50%) translateY(0)';
        }
    }
}

// Update showBottomSheet to properly handle device size
function showBottomSheet() {
    const formContainer = document.getElementById("form-container");
    const modalContent = formContainer.querySelector(".bg-white");
    const isMobile = window.innerWidth < 640;
    
    // First make container visible
    formContainer.style.display = "flex";
    formContainer.classList.remove("hidden");
    
    // Reset any previous transform styles that might be lingering
    if (isMobile) {
        modalContent.style.transform = 'translateY(100%)';
    } else {
        modalContent.style.transform = 'translateX(-50%) translateY(100%)';
    }
    
    modalContent.style.transition = "transform 0.4s cubic-bezier(0.33, 1, 0.68, 1)";
    
    // Force browser reflow
    void modalContent.offsetWidth;
    
    // Animate in with appropriate transform
    if (isMobile) {
        modalContent.style.transform = 'translateY(0)';
    } else {
        modalContent.style.transform = 'translateX(-50%) translateY(0)';
    }
    
    // Default to standard (non-expanded) size
    modalContent.classList.remove("expanded");
}

// Update hideBottomSheet to properly handle device size
function hideBottomSheet() {
    const formContainer = document.getElementById("form-container");
    const modalContent = formContainer.querySelector(".bg-white");
    const isMobile = window.innerWidth < 640;
    
    // Animate out based on screen size
    if (isMobile) {
        modalContent.style.transform = 'translateY(100%)';
    } else {
        modalContent.style.transform = 'translateX(-50%) translateY(100%)';
    }
    
    // Wait for animation to complete before hiding container
    setTimeout(() => {
        formContainer.style.display = "none";
        formContainer.classList.add("hidden");
        
        // Reset expanded state
        modalContent.classList.remove("expanded");
    }, 400);
}

// Update the drag gesture handler with improved functionality
function setupBottomSheetDragGestures() {
    const modalContent = document.querySelector('#form-container .bg-white');
    const dragHandle = document.querySelector('.drag-handle');
    
    if (!modalContent || !dragHandle) return;
    
    let startY = 0;
    let startTranslateY = 0;
    let currentTranslateY = 0;
    let startHeight = 0;
    let sheetHeight = 0;
    let contentHeight = 0;
    let isExpanded = false;
    let initialTouchY = 0;
    let dragDirection = null;
    
    function handleGestureStart(e) {
        e.preventDefault();
        
        const touch = e.touches ? e.touches[0] : e;
        startY = touch.clientY;
        initialTouchY = startY;
        
        // Get initial dimensions
        sheetHeight = modalContent.offsetHeight;
        contentHeight = modalContent.scrollHeight;
        startHeight = sheetHeight;
        isExpanded = modalContent.classList.contains('expanded');
        
        // Get current transform
        const style = window.getComputedStyle(modalContent);
        const matrix = new WebKitCSSMatrix(style.transform);
        startTranslateY = matrix.m42;
        
        // Setup move and end handlers
        document.addEventListener('mousemove', handleGestureMove);
        document.addEventListener('touchmove', handleGestureMove, { passive: false });
        document.addEventListener('mouseup', handleGestureEnd);
        document.addEventListener('touchend', handleGestureEnd);
    }
    
    function handleGestureMove(e) {
        e.preventDefault();
        
        const touch = e.touches ? e.touches[0] : e;
        const deltaY = touch.clientY - startY;
        
        // Determine drag direction if not set yet
        if (dragDirection === null) {
            dragDirection = deltaY > 0 ? 'down' : 'up';
        }
        
        if (dragDirection === 'down') {
            // Only allow dragging downward - sliding down to dismiss
            if (deltaY < 0) return;
            
            currentTranslateY = startTranslateY + deltaY;
            
            // Apply transform for dismissal gesture
            modalContent.style.transform = `${window.innerWidth >= 640 ? 'translateX(-50%)' : ''} translateY(${currentTranslateY}px)`;
        } else if (dragDirection === 'up') {
            // Handle expansion gesture - expanding the height
            if (!isExpanded && deltaY < 0) {
                // User is dragging upward from compact state
                modalContent.classList.add('expanded');
            }
        }
    }
    
    function handleGestureEnd(e) {
        document.removeEventListener('mousemove', handleGestureMove);
        document.removeEventListener('touchmove', handleGestureMove);
        document.removeEventListener('mouseup', handleGestureEnd);
        document.removeEventListener('touchend', handleGestureEnd);
        
        if (dragDirection === 'down') {
            // If dragged more than 100px down, dismiss the sheet
            if (currentTranslateY > 100) {
                hideForm();
            } else {
                // Snap back
                modalContent.style.transition = "transform 0.3s cubic-bezier(0.33, 1, 0.68, 1)";
                modalContent.style.transform = `${window.innerWidth >= 640 ? 'translateX(-50%)' : ''} translateY(0)`;
                
                // Reset transition after animation completes
                setTimeout(() => {
                    modalContent.style.transition = "";
                }, 300);
            }
        } else if (dragDirection === 'up') {
            // Expand logic already handled in move event
        }
        
        // Reset drag direction
        dragDirection = null;
    }
    
    // Double tap to toggle expanded state
    let lastTapTime = 0;
    dragHandle.addEventListener('click', function(e) {
        const currentTime = new Date().getTime();
        const tapLength = currentTime - lastTapTime;
        
        if (tapLength < 300 && tapLength > 0) {
            // Double tap detected
            modalContent.classList.toggle('expanded');
            e.preventDefault();
        }
        
        lastTapTime = currentTime;
    });
    
    // Add event listeners for drag handle
    dragHandle.addEventListener('mousedown', handleGestureStart);
    dragHandle.addEventListener('touchstart', handleGestureStart, { passive: false });
}

// Map click handler
map.on('click', function(e) {
    // Check if click is within any Padre Garcia polygon
    var isInside = false;
    var clickedBarangay = null;
    const modalContent = formContainer.querySelector(".bg-white");
    const isEditing = document.getElementById("locationForm").dataset.editingReportId;
    const editBanner = document.getElementById("edit-location-banner");

    if (isEditing && !editBanner) {
      cleanupAfterSubmission();
    }

    layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(layer) {
        if (layer.feature && layer.feature.geometry) {
            var point = turf.point([e.latlng.lng, e.latlng.lat]);
            var polygon = layer.feature;
            if (turf.booleanPointInPolygon(point, polygon)) {
                isInside = true;
                clickedBarangay = layer.feature.properties.Barangay || "Unknown Barangay";
            }
        }
    });

    if (isInside) {
        // Update these values IMMEDIATELY for a valid click
        selectedLatLng = e.latlng;
        selectedBarangay = clickedBarangay;

        // RESET PHOTO STATE when clicking on a new location
        if (!isEditingLocation) {
            forceResetPhotoState();
        }
        
        // Update the form fields with the new coordinates - no matter what
        document.getElementById('location').value = 
            `Lat: ${e.latlng.lat.toFixed(6)}, Lng: ${e.latlng.lng.toFixed(6)}`;
        document.getElementById('barangay').value = clickedBarangay;

        // formContainer.style.display = "flex";
        // formContainer.classList.remove("hidden");
        showBottomSheet();
        const cameraBtnText = document.getElementById("camera-button-text");
        if (cameraBtnText) {
            cameraBtnText.textContent = "Take Photo";
        }
        
        // Handle location edit mode
        if (isEditingLocation) {
            // Always restore originalBarangayName and editingReportData
            if (!originalBarangayName && editingReportData) {
                originalBarangayName = editingReportData.barangay;
            }
            if (!editingReportData && isEditingLocation) {
                // Try to get the report from localStorage if needed
                const reports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
                const reportId = document.getElementById("locationForm").dataset.editingReportId;
                editingReportData = reports.find(r => r.id == parseInt(reportId));
            }
            const report = editingReportData;
            
            if (!report) {
                // Error case - only remove banner if we have no report data
                document.getElementById('edit-location-banner')?.remove();
                isEditingLocation = false;
                
                Swal.fire({
                    title: "Error",
                    text: "Could not retrieve report data for editing.",
                    icon: "error",
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 1500,
                    customClass: {
                        popup: 'swal-toast-tailwind'
                    },
                    didClose: () => {
                        window.location.reload(); // Reload to reset state
                    }
                });
                return;
            }
            
            const reportId = report.id;
            
            // Check if barangay has changed
            const barangayChanged = clickedBarangay !== originalBarangayName;
                
            document.getElementById("locationForm").dataset.editingReportId = reportId;

            // Show form and populate with existing data
            formContainer.classList.remove('hidden');
            modalContent.classList.add("opacity-0", "scale-95");
            
            // Update location fields with new location
            document.getElementById("location").value = 
                `Lat: ${e.latlng.lat.toFixed(6)}, Lng: ${e.latlng.lng.toFixed(6)}`;
            document.getElementById("barangay").value = clickedBarangay;
            document.getElementById("description").value = report.description;
            document.getElementById("reporter_name").value = report.reporter_name || "";
            document.getElementById("reporter_contact").value = report.reporter_contact || "";

            const incidentTypeInput = document.getElementById("incident_type");
            const incidentTypeOtherInput = document.getElementById("incident_type_other");
            const incidentTypeOtherContainer = document.getElementById("incident_type_other_container");

            if (incidentTypeInput && incidentTypeOtherInput && incidentTypeOtherContainer) {
                // If the incident type is not one of the common types, treat as "Other"
                const commonTypes = [
                    "Fire", "Flood", "Accident", "Landslide", "Medical Emergency", "Crime"
                ];
                if (commonTypes.includes(report.incident_type)) {
                    incidentTypeInput.value = report.incident_type;
                    incidentTypeOtherInput.value = "";
                    incidentTypeOtherContainer.classList.add("hidden");
                } else {
                    incidentTypeInput.value = "Other";
                    incidentTypeOtherInput.value = report.incident_type || "";
                    incidentTypeOtherContainer.classList.remove("hidden");
                }
            }
            // Set form title for editing
            document.getElementById("form-title").textContent = "Edit Incident Report";
            document.getElementById("submit-button").textContent = "Update Report";

            // Update selectedLatLng and selectedBarangay
            selectedLatLng = e.latlng;
            selectedBarangay = clickedBarangay;

            // Handle photo requirements based on barangay change
            if (barangayChanged) {
                capturedPhoto.classList.add('hidden');
                capturedPhoto.src = ''; 
                document.getElementById('photoData').photoFile = null;
                document.getElementById("camera-button-text").textContent = 'Take Photo';
                document.getElementById("camera-placeholder").classList.remove("hidden");
                
                // Notify user that new photo is required
                Swal.fire({
                    text: "You've changed to a different barangay. Please take a new photo.",
                    icon: "warning",
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 1500,
                    customClass: {
                        popup: 'swal-toast-tailwind'
                    }
                });
            } else {
                // Show existing photo
                capturedPhoto.src = "php/reportings/citizens_reports/serve_report_image.php?path=" + encodeURIComponent(report.photo);
                capturedPhoto.classList.remove("hidden");
                document.getElementById("camera-placeholder").classList.add("hidden");
                document.getElementById("camera-button-text").textContent = "Retake Photo";
            }

            // Set editing flag
            document.getElementById("locationForm").dataset.editingReportId = reportId;

            // After a brief delay, animate in the modal
            setTimeout(() => {
                modalContent.classList.remove("opacity-0", "scale-95");
                validateForm(); // Call this to update button status
            }, 10);
        } else {
            // Show modal with animation
            forceResetPhotoState();
            formContainer.classList.remove('hidden');
            modalContent.classList.add("opacity-0", "scale-95");
            
            // Reset form fields
            document.getElementById('description').value = '';
            document.getElementById('location').value = `Lat: ${e.latlng.lat.toFixed(6)}, Lng: ${e.latlng.lng.toFixed(6)}`;
            document.getElementById('barangay').value = clickedBarangay;
            document.getElementById('reporter_name').value = '';
            document.getElementById('reporter_contact').value = '';
            document.getElementById('incident_type').value = '';
            document.getElementById('incident_type_other').value = '';
            document.getElementById('incident_type_other_container').classList.add('hidden');
            
            // After a brief delay, animate in the modal
            setTimeout(() => {
                modalContent.classList.remove("opacity-0", "scale-95");
                document.getElementById('form-title').textContent = 'Report an Incident';
                document.getElementById('submit-button').textContent = 'Submit Report';
                validateForm();
            }, 10);
        }
    } else {
        // Outside boundary handling (existing code)
        const isEditing = document.getElementById('locationForm').dataset.editingReportId;
        
        // If in edit location mode, show specific error
        if (isEditingLocation) {
            Swal.fire({
                text: "Please select a location inside the Padre Garcia boundary.",
                icon: "error",
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 1500,
                customClass: {
                    popup: 'swal-toast-tailwind'
                }
            });
            return;
        }
        
        formContainer.classList.add('hidden');
        // Only show the error Swal if not editing.
        if (!isEditing) {
            Swal.fire({
                text: "Please click inside the Padre Garcia boundary.",
                icon: "error",
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 1500,
                customClass: {
                    popup: 'swal-toast-tailwind'
                }
            });
        }
        // Reset selected values
        selectedLatLng = null;
        selectedBarangay = null;
        document.getElementById('location').value = '';
        document.getElementById('barangay').value = '';
    }
});

// Locate control for user location
const locateControl = L.control.locate({
    position: 'topleft',
    locateOptions: {
        enableHighAccuracy: true,
        maxZoom: 18,
        watch: false
    }
}).addTo(map);

// Handle location found event
map.on("locationfound", function (e) {
  // Check if location is within any Padre Garcia polygon
  var isInside = false;
  var foundBarangay = null;
  const modalContent = formContainer.querySelector(".bg-white");
  const isEditing = document.getElementById("locationForm").dataset.editingReportId;

  layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function (layer) {
    if (layer.feature && layer.feature.geometry) {
      var point = turf.point([e.latlng.lng, e.latlng.lat]);
      var polygon = layer.feature;
      if (turf.booleanPointInPolygon(point, polygon)) {
        isInside = true;
        foundBarangay = layer.feature.properties.Barangay || "Unknown Barangay";
      }
    }
  });

  if (isInside) {
    // Check if we're in edit location mode - this is the key fix
    if (isEditingLocation) {
        // Always restore originalBarangayName and editingReportData
        if (!originalBarangayName && editingReportData) {
            originalBarangayName = editingReportData.barangay;
        }
        if (!editingReportData && isEditingLocation) {
            // Try to get the report from localStorage if needed
            const reports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
            const reportId = document.getElementById("locationForm").dataset.editingReportId;
            editingReportData = reports.find(r => r.id == parseInt(reportId));
        }

      // We're updating a location for an existing report
      const report = editingReportData;

      // Draw the default blue marker and accuracy circle
      if (locateControl && typeof locateControl._drawMarker === "function" && typeof locateControl._drawCircle === "function") {
          locateControl._drawMarker(e);
          locateControl._drawCircle(e);
      }
      // Stop the spinner
      if (locateControl && typeof locateControl._stop === "function") {
          locateControl._stop();
      }
      // Zoom to location
      map.setView(e.latlng, locateControl.options.locateOptions.maxZoom || 18);

      if (!report) {
        Swal.fire({
            title: "Error",
            text: "Could not retrieve report data for editing.",
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            },
            didClose: () => {
                window.location.reload(); // Reload to reset state
            }
        });
        return;
      }
      
      const reportId = report.id;
      
      // Check if barangay has changed
      const barangayChanged = foundBarangay !== originalBarangayName;
          
      document.getElementById("locationForm").dataset.editingReportId = reportId;

      // Show form and populate with existing data
        // formContainer.style.display = "flex";
        // formContainer.classList.remove("hidden");
    showBottomSheet();
      
      // Update location fields with new location
      document.getElementById("location").value = 
          `Lat: ${e.latlng.lat.toFixed(6)}, Lng: ${e.latlng.lng.toFixed(6)}`;
      document.getElementById("barangay").value = foundBarangay;
      document.getElementById("description").value = report.description;

      document.getElementById("reporter_name").value = report.reporter_name || "";
      document.getElementById("reporter_contact").value = report.reporter_contact || "";

      const incidentTypeInput = document.getElementById("incident_type");
      const incidentTypeOtherInput = document.getElementById("incident_type_other");
      const incidentTypeOtherContainer = document.getElementById("incident_type_other_container");

      if (incidentTypeInput && incidentTypeOtherInput && incidentTypeOtherContainer) {
          // If the incident type is not one of the common types, treat as "Other"
          const commonTypes = [
              "Fire", "Flood", "Accident", "Landslide", "Medical Emergency", "Crime"
          ];
          if (commonTypes.includes(report.incident_type)) {
              incidentTypeInput.value = report.incident_type;
              incidentTypeOtherInput.value = "";
              incidentTypeOtherContainer.classList.add("hidden");
          } else {
              incidentTypeInput.value = "Other";
              incidentTypeOtherInput.value = report.incident_type || "";
              incidentTypeOtherContainer.classList.remove("hidden");
          }
      }

      // Set form title for editing
      document.getElementById("form-title").textContent = "Edit Incident Report";
      document.getElementById("submit-button").textContent = "Update Report";

      // Update selectedLatLng and selectedBarangay
      selectedLatLng = e.latlng;
      selectedBarangay = foundBarangay;

      // Handle photo requirements based on barangay change
      if (barangayChanged) {
        capturedPhoto.classList.add('hidden');
        capturedPhoto.src = ''; 
        document.getElementById('photoData').photoFile = null;
        document.getElementById("camera-button-text").textContent = 'Take Photo';
        document.getElementById("camera-placeholder").classList.remove("hidden");
        
        // Notify user that new photo is required
        Swal.fire({
            text: "You've changed to a different barangay. Please take a new photo.",
            icon: "warning",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
        });
      } else {
        // Show existing photo
        // capturedPhoto.src = report.photo;
        capturedPhoto.src = "php/reportings/citizens_reports/serve_report_image.php?path=" + encodeURIComponent(report.photo);
        capturedPhoto.classList.remove("hidden");
        document.getElementById("camera-placeholder").classList.add("hidden");
        document.getElementById("camera-button-text").textContent = "Retake Photo";
      }

      // Animate in the modal
      setTimeout(() => {
        modalContent?.classList.remove("opacity-0", "scale-95");
        validateForm(); // Call this to update button status
      }, 10);
    } 
    else if (!isEditing) {
      // Only handle new reports if not editing
    //   formContainer.style.display = "flex";
    //   formContainer.classList.remove("hidden");
        showBottomSheet();

      selectedLatLng = e.latlng;
      selectedBarangay = foundBarangay;

      document.getElementById("location").value = `Lat: ${e.latlng.lat.toFixed(6)}, Lng: ${e.latlng.lng.toFixed(6)}`;
      document.getElementById("barangay").value = foundBarangay;
          document.getElementById("incident_type").value = "";
    document.getElementById("incident_type_other").value = "";
    document.getElementById("incident_type_other_container").classList.add("hidden");

      setTimeout(() => {
        modalContent.classList.remove("opacity-0", "scale-95");
        validateForm();
      }, 10);
    }
  } else {
    // Outside boundary handling
    Swal.fire({
        text: isEditingLocation
            ? "Your GPS location is outside the Padre Garcia boundary. Please select a location inside the boundary."
            : "Your location is outside the Padre Garcia boundary!",
        icon: "error",
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        timer: 1500,
        customClass: {
            popup: 'swal-toast-tailwind'
        },
        didClose: () => {
            window.location.reload(); // Reload to reset state
        }
    });
  }
});

// ADD ERROR HANDLER TOO
map.on('locationerror', function(err) {
    Swal.fire({
        text: "Could not get your location. Please check your GPS settings.",
        icon: "error",
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        timer: 1500,
        customClass: {
            popup: 'swal-toast-tailwind'
        },
        didClose: () => {
            window.location.reload(); // Reload to reset state
        }
    });
});

// Function to try getting the back (rear) camera
async function tryGetBackCamera() {
    try {
        // First try to get back camera explicitly
        return await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { exact: "environment" }, // Force back camera
                width: { ideal: 1920 },
                height: { ideal: 1080 }
            }
        });
    } catch (err) {
        // console.log("Back camera not available, falling back to default camera");
        // Fall back to your existing camera request
        return await requestCameraPermission();
    }
}

// Request camera permission with custom prompt
async function requestCameraPermission() {
    try {
        // Check if permissions API is supported
        if (!navigator.permissions || !navigator.permissions.query) {
            // Fallback to direct getUserMedia request
            return await navigator.mediaDevices.getUserMedia({ video: true });
        }

        // Check camera permission status
        const result = await navigator.permissions.query({ name: 'camera' });
        
        if (result.state === 'denied') {
            throw new Error('Camera permission was denied. Please enable it in your browser settings.');
        }

        if (result.state === 'prompt') {
            // Show custom prompt using SweetAlert2
            // await Swal.fire({
            //     title: 'Camera Access Required',
            //     text: 'This app needs access to your camera to take incident photos. Please allow camera access when prompted.',
            //     icon: 'info',
            //     confirmButtonText: 'Continue',
            //     confirmButtonColor: '#52b855',
            //     showCancelButton: true,
            //     cancelButtonText: 'Cancel',
            //     cancelButtonColor: '#d1d5db'
            // });
            await Swal.fire({
                title: 'Camera Access Required',
                text: 'This app needs access to your camera to take incident photos. Please allow camera access when prompted.',
                icon: 'info',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal-toast-tailwind'
                },
                didClose: () => {
                    window.location.reload(); // Reload to reset state
                }
            });
        }

        // Request camera access
        return await navigator.mediaDevices.getUserMedia({ 
            video: {
                facingMode: 'environment',
                width: { ideal: 1920 },
                height: { ideal: 1080 }
            }
        });
    } catch (error) {
        throw new Error(`Camera access failed: ${error.message}`);
    }
}

// Function to check if location services are enabled
async function checkLocationServicesEnabled() {
    return new Promise((resolve) => {
        if (!navigator.geolocation) {
            Swal.fire({
                title: "GPS Required",
                text: "Location services are not supported in your browser.",
                icon: "error",
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal-toast-tailwind'
                },
                didClose: () => {
                    window.location.reload(); // Reload to reset state
                }
            });
            resolve(false);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            () => {
                resolve(true);
            },
            (error) => {
                if (error.code === error.PERMISSION_DENIED) {
                    Swal.fire({
                        title: "Location Access Denied",
                        text: "You have denied location access. Please enable it to use this feature.",
                        icon: "error",
                        toast: true,
                        position: "top-end",
                        showConfirmButton: false,
                        timer: 1500,
                        timerProgressBar: true,
                        customClass: {
                            popup: 'swal-toast-tailwind'
                        },
                        didClose: () => {
                            window.location.reload(); // Reload to reset state
                        }
                    });
                } else {
                    Swal.fire({
                        title: "Location Error",
                        text: "Could not get your location. Please check your GPS settings and try again.",
                        icon: "error",
                        toast: true,
                        position: "top-end",
                        showConfirmButton: false,
                        timer: 1500,
                        timerProgressBar: true,
                        customClass: {
                            popup: 'swal-toast-tailwind'
                        },
                        didClose: () => {
                            window.location.reload(); // Reload to reset state
                        }
                    });
                }
                resolve(false);
            },
            { enableHighAccuracy: true, timeout: 30000, maximumAge: 0 }
        );
    });
}

// Update camera opening to check location services first
openCameraBtn.addEventListener('click', async () => {
    try {
        // First show loading for location check
        const locationCheck = Swal.fire({
            html: `
                <div class="flex flex-col items-center gap-3">
                    <svg class="animate-spin h-8 w-8" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                        <circle class="opacity-75" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-dasharray="30" stroke-dashoffset="20" fill="none"></circle>
                    </svg>
                    <div class="text-lg font-semibold text-gray-900">Verifying your location...</div>
                    <div class="text-sm text-gray-600">Please wait</div>
                </div>
            `,
            allowOutsideClick: true,
            showConfirmButton: false,
            padding: '2em',
            background: '#ffffff',
        });

        // Check location first
        const locationEnabled = await checkLocationServicesEnabled();
        if (!locationEnabled) {
            locationCheck.close();
            return;
        }

        // Get current location and verify boundary
        // try {
            const locationData = await getCurrentLocation();
            locationCheck.close();

            if (!locationData.isInside) {
                Swal.fire({
                    title: "Location Error",
                    text: "You must be inside Padre Garcia boundary to submit a report.",
                    icon: "error",
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 1500,
                    customClass: {
                        popup: 'swal-toast-tailwind'
                    }
                });
                return;
            }

            // Now show camera loading
            const cameraLoading = Swal.fire({
                html: `
                    <div class="flex flex-col items-center gap-3">
                        <svg class="animate-spin h-8 w-8" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <circle class="opacity-75" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-dasharray="30" stroke-dashoffset="20" fill="none"></circle>
                        </svg>
                        <div class="text-lg font-semibold text-gray-900">Opening camera...</div>
                        <div class="text-sm text-gray-600">Please wait</div>
                    </div>
                `,
                allowOutsideClick: false,
                showConfirmButton: false,
                padding: '2em',
                background: '#ffffff'
            });

            // Request camera access
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                cameraLoading.close();
                throw new Error('Camera access is not supported in your browser');
            }

            // Get camera stream
            try {
                stream = await tryGetBackCamera();
                camera.srcObject = stream;
                cameraOverlay.classList.remove('hidden');
                cameraLoading.close();
            } catch (err) {
                cameraLoading.close();
                cameraOverlay.classList.add('hidden');
                let errorMessage = "Camera access failed. Please check your browser settings and allow camera permission.";
                if (err.message && err.message.toLowerCase().includes('camera')) {
                    errorMessage = err.message;
                }
                Swal.fire({
                    title: "Camera Error",
                    text: errorMessage,
                    icon: "error",
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 2000,
                    customClass: {
                        popup: 'swal-toast-tailwind'
                    },
                    didClose: () => {
                        window.location.reload();
                    }
                });
                return;
            }

        // } catch (locationErr) {
            // locationCheck.close();
            // console.error('Location error:', locationErr);
            // Swal.fire({
            //     title: "Location Error",
            //     text: "Could not verify your location. Please check your GPS settings.",
            //     icon: "error",
            //     toast: true,
            //     position: "top-end",
            //     showConfirmButton: false,
            //     timer: 1500
            // });
        // }

    } catch (err) {
        if (loadingToast) loadingToast.close();
        if (locationCheck) locationCheck.close();
        if (cameraLoading) cameraLoading.close();
        console.error('Camera error:', err);

        let errorMessage = 'Try refreshing the page or check your browser settings';
        if (err.message && err.message.toLowerCase().includes('camera')) {
            errorMessage = err.message;
        }

        Swal.fire({
            title: err.message && err.message.toLowerCase().includes('camera') ? 'Camera Error' : 'Location Error',
            text: errorMessage,
            icon: 'error',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 1500,
            timerProgressBar: true,
            customClass: {
                popup: 'swal-toast-tailwind'
            },
            didClose: () => {
                window.location.reload(); // Reload to reset state
            }
        });
    }
});

function stopCamera() {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
        camera.srcObject = null;
    }
}

closeCamera.addEventListener('click', () => {
    stopCamera();
    cameraOverlay.classList.add('hidden');
});

// Function to check if location is within any Padre Garcia polygon
function isLocationInsidePadreGarcia(lat, lng) {
    let isInside = false;
    let foundBarangay = null;

    layer_PG_Brgy_Boundary_Cadastral_edited_1.eachLayer(function(layer) {
        if (layer.feature && layer.feature.geometry) {
            var point = turf.point([lng, lat]);
            var polygon = layer.feature;
            if (turf.booleanPointInPolygon(point, polygon)) {
                isInside = true;
                foundBarangay = layer.feature.properties.Barangay || "Unknown Barangay";
            }
        }
    });

    return {
        isInside,
        barangay: foundBarangay
    };
}

// Function to get current GPS location for watermark
async function getCurrentLocation() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error("Geolocation is not supported by this browser."));
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const accuracy = position.coords.accuracy;
                
                // Check if location is within Padre Garcia boundary
                const locationInfo = isLocationInsidePadreGarcia(lat, lng);
                
                // IMPORTANT: ALWAYS RESOLVE with location data and isInside status
                // Do NOT reject for outside boundary!
                resolve({
                    latitude: lat,
                    longitude: lng,
                    accuracy: accuracy,
                    isInside: locationInfo.isInside,
                    barangay: locationInfo.barangay
                });
            },
            (error) => {
                // Only reject for ACTUAL location errors (permissions, unavailable)
                reject(error);
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    });
}

// Improved capture button handler
captureBtn.addEventListener("click", async () => {
  try {
    // Show loading indicator
    const loadingToast = Swal.fire({
        html: `
            <div class="flex flex-col items-center gap-3">
                <svg class="animate-spin h-8 w-8" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                    <circle class="opacity-75" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-dasharray="30" stroke-dashoffset="20" fill="none"></circle>
                </svg>                
                <div class="text-lg font-semibold text-gray-900">Checking location...</div>
                <div class="text-sm text-gray-600">Please wait</div>
            </div>
        `,
        allowOutsideClick: false,
        showConfirmButton: false,
        padding: '2em',
        background: '#ffffff'
    });
    
    // Get current GPS location for watermark and validation
    const locationData = await getCurrentLocation();
    
    // Close loading indicator
    loadingToast.close();

    // Check if device is outside Padre Garcia boundary
    if (!locationData.isInside) {
        Swal.fire({
            title: "Location Error",
            text: "Your location is outside the Padre Garcia boundary. Please move to a location within the boundary to submit a report.",
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
        });
        stopCamera(); // Stop the camera if location is invalid
        cameraOverlay.classList.add("hidden");
        return; // Stop the photo capture process
    }

    // Check if barangay changed during editing
    if (document.getElementById('locationForm').dataset.editingReportId && 
        originalBarangayName && 
        locationData.barangay !== originalBarangayName) {
        
        // Inform user about barangay change
        Swal.fire({
            text: `Your current location is in ${locationData.barangay}, which is different from the original report location (${originalBarangayName}).`,
            icon: "info",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 2000,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
        });
    }

    // If we get here, location is valid, proceed with photo capture
    const canvas = document.createElement("canvas");
    canvas.width = camera.videoWidth;
    canvas.height = camera.videoHeight;
    const ctx = canvas.getContext("2d");

    // Draw the current video frame
    ctx.drawImage(camera, 0, 0);

    // Add watermark with the ACTUAL GPS location data (not the clicked map point)
    ctx.fillStyle = "rgba(255, 255, 255, 0.9)";
    ctx.fillRect(0, canvas.height - 80, canvas.width, 80);

    ctx.fillStyle = "#000000";
    ctx.font = "bold 20px Arial";
    const timestamp = new Date().toLocaleString();

    // Use the ACTUAL GPS location data for the watermark
    ctx.fillText(`Date/Time: ${timestamp}`, 20, canvas.height - 45);
    ctx.fillText(`Location: ${locationData.barangay}`, 20, canvas.height - 15);

    // Convert canvas to blob directly
    canvas.toBlob(
      (blob) => {
        // Update the preview image
        capturedPhoto.src = URL.createObjectURL(blob);
        capturedPhoto.classList.remove("hidden");

        // Store blob in form data
        const photoFile = new File([blob], `incident_${Date.now()}.jpg`, {
          type: "image/jpeg",
        });
        document.getElementById("photoData").photoFile = photoFile;
      },
      "image/jpeg",
      0.8
    );

    // Clean up
    stopCamera();
    cameraOverlay.classList.add("hidden");
    openCameraBtn.textContent = "Retake Photo";
  } catch (error) {
    if (loadingToast) loadingToast.close();
    console.error("Location error:", error);
    stopCamera(); // Stop the camera if location is invalid
    cameraOverlay.classList.add("hidden");
    openCameraBtn.textContent = "Take Photo"; // Reset button text

    let errorMessage = "Could not get your current location. ";

    switch (error.code) {
      case error.PERMISSION_DENIED:
        errorMessage +=
          "Location access was denied. Please enable location services and try again.";
        break;
      case error.POSITION_UNAVAILABLE:
        errorMessage +=
          "Location information is unavailable. Please try again.";
        break;
      case error.TIMEOUT:
        errorMessage += "Location request timed out. Please try again.";
        break;
      default:
        errorMessage += error.message || "Unknown error occurred.";
        break;
    }

    Swal.fire({
        title: "Location Error",
        text: errorMessage,
        icon: "error",
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        timer: 1500,
        customClass: {
            popup: 'swal-toast-tailwind'
        }
    });
  }
});

function forceResetPhotoState() {
    // Hide and clear preview
    if (capturedPhoto) {
        capturedPhoto.classList.add("hidden");
        if (capturedPhoto.src && capturedPhoto.src.startsWith("blob:")) {
            URL.revokeObjectURL(capturedPhoto.src);
        }
        capturedPhoto.src = "";
    }
    // Reset camera button text
    const cameraBtnText = document.getElementById("camera-button-text");
    if (cameraBtnText) cameraBtnText.textContent = "Take Photo";
    // Reset openCameraBtn text (THIS IS THE MISSING PART)
    if (openCameraBtn) openCameraBtn.textContent = "Take Photo";
    // Show placeholder
    const placeholder = document.getElementById("camera-placeholder");
    if (placeholder) placeholder.classList.remove("hidden");
    // Clear photoData
    const photoData = document.getElementById("photoData");
    if (photoData) {
        photoData.value = "";
        if (photoData.photoFile && photoData.photoFile.preview) {
            URL.revokeObjectURL(photoData.photoFile.preview);
        }
        photoData.photoFile = null;
        delete photoData.photoFile;
    }
    // Also clear hasExistingPhoto flag
    const form = document.getElementById("locationForm");
    if (form) form.dataset.hasExistingPhoto = "false";
}

// Function to edit an existing report
async function editReport(reportId) {
    const reports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
    const report = reports.find((r) => r.id === Number(reportId));

    if (!report) {
        // alert("Could not find report with ID: " + reportId);
        Swal.fire({
            title: "Report Not Found",
            text: "Could not find report with ID: " + reportId,
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            timerProgressBar: true,
            customClass: {
                popup: 'swal-toast-tailwind'
            },
            didClose: () => {
                window.location.reload(); // Reload to reset state
            }
        });
        return;
    }
    try {
        // IMMEDIATELY stop camera
        stopCamera();
        
        // FORCE reset ALL photo state before doing anything else
        forceResetPhotoState();
        
        // Force clean ANY edit state
        const bannerElement = document.getElementById("edit-location-banner");
        if (bannerElement) bannerElement.remove();
        
        // Reset all edit flags
        isEditingLocation = false;
        editingReportData = null;
        originalBarangayName = null;
        
        // Reset form completely
        const form = document.getElementById("locationForm");
        if (form) {
            form.reset();
            form.dataset.editingReportId = "";
            form.dataset.hasExistingPhoto = "false";
        }

        // NOW get report data with clean state
        // const reports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
        // const report = reports.find((r) => r.id === Number(reportId));;

        if (!report) {
            console.error("Could not find report with ID:", reportId);
            return;
        }

        // Ask user if they want to change the location
        const { value: changeLocation } = await Swal.fire({
            title: "Update Location?",
            text: "Do you want to update the location for this report?",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#52b855",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes",
            cancelButtonText: "No",
        });

        // Store original data for reference AFTER user makes choice
        originalBarangayName = report.barangay;
        editingReportData = report;
        document.getElementById("locationForm").dataset.editingReportId = report.id;

        if (changeLocation) {
            // Enter location edit mode
            isEditingLocation = true;

            // Reset camera button text for new location
            const cameraBtnText = document.getElementById("camera-button-text");
            if (cameraBtnText) cameraBtnText.textContent = "Take Photo";

            // ALWAYS remove any existing banner to prevent duplicates
            const existingBanner = document.getElementById("edit-location-banner");
            if (existingBanner) existingBanner.remove();
            
            // ALWAYS show notification banner when in edit mode
            const bannerHtml = `
            <div id="edit-location-banner" 
                class="fixed top-0 left-0 right-0 bg-amber-600 text-white py-3 px-4 flex justify-between !z-[2000]">
                <div class="font-semibold">You're currently editing the report location. Tap the map or use the GPS control to select the new location.</div>
                <button id="cancel-edit-location" class="ml-2">
                <i class="fas fa-times"></i>
                </button>
            </div>`;
            
            document.body.insertAdjacentHTML("afterbegin", bannerHtml);

            // Add event listener for cancel button
            document.getElementById("cancel-edit-location").addEventListener("click", cancelEditLocation);
        } else {
            // Continue editing without changing location - no banner needed
            isEditingLocation = false;
            
            // Show form
            // formContainer.style.display = "flex";
            // if (formContainer) formContainer.classList.remove("hidden");
            // if (modalContent) modalContent.classList.add("opacity-0", "scale-95");
            showBottomSheet();
            
            // Populate form fields with existing report data
            const locationInput = document.getElementById("location");
            if (locationInput) locationInput.value = `Lat: ${parseFloat(report.latitude).toFixed(6)}, Lng: ${parseFloat(report.longitude).toFixed(6)}`;
            
            const barangayInput = document.getElementById("barangay");
            if (barangayInput) barangayInput.value = report.barangay;
            
            const descriptionInput = document.getElementById("description");
            if (descriptionInput) descriptionInput.value = report.description;

            // Restore new fields
            const nameInput = document.getElementById("reporter_name");
            if (nameInput) nameInput.value = report.reporter_name || "";

            const contactInput = document.getElementById("reporter_contact");
            if (contactInput) contactInput.value = report.reporter_contact || "";

            const incidentTypeInput = document.getElementById("incident_type");
            const incidentTypeOtherInput = document.getElementById("incident_type_other");
            const incidentTypeOtherContainer = document.getElementById("incident_type_other_container");

            if (incidentTypeInput && incidentTypeOtherInput && incidentTypeOtherContainer) {
                // If the incident type is not one of the common types, treat as "Other"
                const commonTypes = [
                    "Fire", "Flood", "Accident", "Landslide", "Medical Emergency", "Crime"
                ];
                if (commonTypes.includes(report.incident_type)) {
                    incidentTypeInput.value = report.incident_type;
                    incidentTypeOtherInput.value = "";
                    incidentTypeOtherContainer.classList.add("hidden");
                } else {
                    incidentTypeInput.value = "Other";
                    incidentTypeOtherInput.value = report.incident_type || "";
                    incidentTypeOtherContainer.classList.remove("hidden");
                }
            }
            
            // Set form title for editing
            const formTitle = document.getElementById("form-title");
            if (formTitle) formTitle.textContent = "Edit Incident Report";
            
            const submitButton = document.getElementById("submit-button");
            if (submitButton) submitButton.textContent = "Update Report";
            
            // Set selectedLatLng and selectedBarangay
            selectedLatLng = L.latLng(parseFloat(report.latitude), parseFloat(report.longitude));
            selectedBarangay = report.barangay;
            
            // Show existing photo without requiring new one
            if (report.photo) {
                if (capturedPhoto) {
                    capturedPhoto.src = "php/reportings/citizens_reports/serve_report_image.php?path=" + encodeURIComponent(report.photo);
                    capturedPhoto.classList.remove("hidden");
                }
                const cameraPlaceholder = document.getElementById("camera-placeholder");
                if (cameraPlaceholder) cameraPlaceholder.classList.add("hidden");
                const cameraBtnText = document.getElementById("camera-button-text");
                if (cameraBtnText) cameraBtnText.textContent = "Retake Photo";
                const locationForm = document.getElementById("locationForm");
                if (locationForm) locationForm.dataset.hasExistingPhoto = "true";
            } else {
                const locationForm = document.getElementById("locationForm");
                if (locationForm) locationForm.dataset.hasExistingPhoto = "false";
            }
            
            // Set editing flag
            const locationForm = document.getElementById("locationForm");
            if (locationForm) locationForm.dataset.editingReportId = reportId;

            setTimeout(() => {
                modalContent.classList.remove("opacity-0", "scale-95");
                validateForm();
            }, 10);
        }
    } catch (err) {
        console.error("Error in editReport:", err);
        Swal.fire({
            title: "Error",
            text: "An unexpected error occurred while editing the report.",
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            },
            timerProgressBar: true,
            didClose: () => {
                window.location.reload(); // Reload to reset state
            }
        });
    }
}

function hideForm() {
    try {
        // First stop any active camera
        stopCamera();
        if (cameraOverlay) {
            cameraOverlay.classList.add("hidden");
        }

        // Reset photo state
        forceResetPhotoState();

        // Hide form but preserve map functionality
        if (formContainer && !formContainer.classList.contains("hidden")) {
            // formContainer.style.display = "none";
            // formContainer.classList.add("hidden");
            hideBottomSheet();
        }

        // Reset the submit button state immediately
        const submitButton = document.getElementById("submit-button");
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.classList.add("opacity-50", "cursor-not-allowed");
        }

        // Check if we're in edit mode with active banner
        const editBanner = document.getElementById("edit-location-banner");

        // If we're closing form but keeping edit mode (with banner still visible)
        // Don't reset edit state - user is just temporarily closing form
        if (isEditingLocation && editBanner) {
            // Keep edit state, just hide form
            const form = document.getElementById("locationForm");
            if (form) {
                form.reset();
                document.getElementById("description").value = "";
            }
            return;
        }

        // Cancel edit mode completely if form is closed outside of banner-preserved state
        if (isEditingLocation || document.getElementById("locationForm").dataset.editingReportId) {
            // console.log("Was in edit mode but banner closed - canceling edit completely");
            cancelEditLocation();
            return;
        }

        // For non-edit mode form closes, reset all fields
        const form = document.getElementById("locationForm");
        if (form) {
            form.reset();
            document.getElementById("description").value = "";
            
            // Reset form title and button text
            document.getElementById('form-title').textContent = 'Report an Incident';
            document.getElementById('submit-button').textContent = 'Submit Report';
            
            // Reset editing flags
            form.dataset.editingReportId = "";
            form.dataset.hasExistingPhoto = "false";
            
            // Reset all state variables 
            selectedLatLng = null;
            selectedBarangay = null;
            originalBarangayName = null;
            isEditingLocation = false;
            editingReportData = null;

            validateForm();
        }
        map.invalidateSize({ animate: false });
    } catch (err) {
        console.error("Error in hideForm:", err);
        // Ensure button is disabled even if there's an error
        const submitButton = document.getElementById("submit-button");
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.classList.add("opacity-50", "cursor-not-allowed");
        }
    }
}

// Update the cancel edit location handler:
function cancelEditLocation() {
    // Always force reset photo state
    forceResetPhotoState();

    // Remove the edit banner
    const bannerElement = document.getElementById("edit-location-banner");
    if (bannerElement) bannerElement.remove();
    
    // Reset all edit state flags
    isEditingLocation = false;
    editingReportData = null;
    originalBarangayName = null;
    
    // Reset form state completely
    const form = document.getElementById("locationForm");
    if (form) {
        form.reset();
        // Reset edit flags
        form.dataset.editingReportId = "";
        form.dataset.hasExistingPhoto = "false";
        
        // Reset form title and button
        document.getElementById("form-title").textContent = "Report an Incident";
        document.getElementById("submit-button").textContent = "Submit Report";
        
        // Reset location fields
        document.getElementById("location").value = "";
        document.getElementById("barangay").value = "";
        
        // Reset description
        document.getElementById("description").value = "";
    }
    
    // Reset global state variables
    selectedLatLng = null;
    selectedBarangay = null;
    
    // Hide form container if visible
    if (formContainer && !formContainer.classList.contains("hidden")) {
        // formContainer.style.display = "none";
        // formContainer.classList.add("hidden");
        hideBottomSheet();
    }
}

// Cleanup function after form submission
function cleanupAfterSubmission() {
  try {
    // Reset all form state
    selectedLatLng = null;
    selectedBarangay = null;
    originalBarangayName = null;
    isEditingLocation = false;
    editingReportData = null;

    // Clear the editing flag
    const locationForm = document.getElementById("locationForm");
    if (locationForm) {
      locationForm.dataset.editingReportId = "";
      locationForm.dataset.hasExistingPhoto = "false";
      locationForm.reset();
    }

    // Reset form titles back to default
    const formTitle = document.getElementById("form-title");
    const submitButton = document.getElementById("submit-button");
    if (formTitle) formTitle.textContent = "Report an Incident";
    if (submitButton) submitButton.textContent = "Submit Report";

    // Reset photo elements
    if (capturedPhoto) {
      capturedPhoto.classList.add("hidden");
      capturedPhoto.src = "";
    }
    
    // Reset camera button text
    const cameraBtnText = document.getElementById("camera-button-text");
    if (cameraBtnText) cameraBtnText.textContent = "Take Photo";
    
    // Show placeholder
    const placeholder = document.getElementById("camera-placeholder");
    if (placeholder) placeholder.classList.remove("hidden");
    
    // Reset photo data
    const photoData = document.getElementById("photoData");
    if (photoData) {
      photoData.value = "";
      photoData.photoFile = null;
    }

    // Remove any edit location banner
    const bannerElement = document.getElementById("edit-location-banner");
    if (bannerElement) bannerElement.remove();

    // Hide form container
    if (formContainer && !formContainer.classList.contains("hidden")) {
    //   formContainer.style.display = "none";
    //   formContainer.classList.add("hidden");
        hideBottomSheet();
    }
  } catch (err) {
    console.error("Error in cleanupAfterSubmission:", err);
  }
}

// Reset form function to clear all fields and state
function resetForm() {
  try {
    // Reset the form element
    const form = document.getElementById("locationForm");
    if (form) form.reset();

    // Reset photo elements
    if (capturedPhoto) {
      capturedPhoto.classList.add("hidden");
      capturedPhoto.src = "";
    }

    // Reset all form fields one by one
    const elements = {
      photoData: "",
      reporter_name: "",
      reporter_contact: "",
      incident_type: "",
      description: "",
      location: "",
      barangay: "",
      "camera-button-text": "Take Photo",
      "camera-placeholder": "remove-hidden",
    };

    // Process each element safely
    Object.entries(elements).forEach(([id, value]) => {
      try {
        const element = document.getElementById(id);
        if (!element) return;

        if (id === "photoData") {
          element.value = "";
          element.photoFile = null;
        } else if (id === "camera-button-text") {
          element.textContent = value;
        } else if (id === "camera-placeholder") {
          element.classList.remove("hidden");
        } else {
          element.value = value;
        }
      } catch (err) {
        console.error(`Error resetting element ${id}:`, err);
      }
    });

    // Reset all state variables
    if (form) form.dataset.editingReportId = "";
    selectedLatLng = null;
    selectedBarangay = null;
    originalBarangayName = null;
    isEditingLocation = false;
    editingReportData = null;
  } catch (err) {
    console.error("Error in resetForm:", err);
  }
}

let localReports = JSON.parse(localStorage.getItem("citizenReports") || "[]");

// Check rate limit before allowing new report submission
function checkRateLimit() {
    const MAX_REPORTS_PER_DAY = 2;
    const today = new Date().toDateString();
    
    // Get reports from existing citizenReports in localStorage
    const reports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
    
    // Filter reports made today
    const todayReports = reports.filter(report => {
        const reportDate = new Date(report.date).toDateString();
        return reportDate === today;
    });

    // Check if limit reached
    if (todayReports.length >= MAX_REPORTS_PER_DAY) {
        return false;
    }

    return true;
}

let isSubmitting = false;

// Get the details from the form and insert it on the database
document.getElementById("locationForm").addEventListener("submit", async function(event) {
  event.preventDefault();

// Prevent double submit
  if (isSubmitting) return;
  isSubmitting = true;

  // Skip rate limit check for editing existing reports
  if (!this.dataset.editingReportId) {
      if (!checkRateLimit()) {
          Swal.fire({
                title: "Daily Limit Reached",
                text: "You can only submit 2 reports per day. Please try again tomorrow.",
                icon: "warning",
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 1500,
                customClass: {
                    popup: 'swal-toast-tailwind'
                }
          });
          isSubmitting = false; // Reset lock
          return;
      }
  }

  try {
    // Common setup
    const submitBtn = document.getElementById("submit-button");
    submitBtn.disabled = true;
    submitBtn.classList.add("opacity-50", "cursor-not-allowed");

    const isEditing = this.dataset.editingReportId;
    const formData = new FormData();

    // Get Turnstile token
    const turnstileInput = document.querySelector('input[name="cf-turnstile-response"]');
    const turnstileToken = turnstileInput ? turnstileInput.value : "";

    if (!turnstileToken) {
        Swal.fire({
            title: "CAPTCHA Required",
            text: "Please complete the CAPTCHA verification.",
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
        });
        submitBtn.disabled = false;
        submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
        return;
    }
    formData.append("cf-turnstile-response", turnstileToken);

    // Get form values
    const currentLatText = document.getElementById("location").value.split(",")[0].replace("Lat: ", "");
    const currentLngText = document.getElementById("location").value.split(",")[1].replace(" Lng: ", "");
    const currentLat = parseFloat(currentLatText);
    const currentLng = parseFloat(currentLngText);
    const currentBarangay = document.getElementById("barangay").value;
    const description = document.getElementById("description").value.trim();
    const photoElement = document.getElementById("photoData");
    const photoFile = photoElement?.photoFile;

    // Get new field values
    const reporterName = document.getElementById("reporter_name").value.trim();
    const reporterContact = document.getElementById("reporter_contact").value.trim();
    const incidentType = document.getElementById("incident_type").value;
    const incidentTypeOther = document.getElementById("incident_type_other").value.trim();
    const incidentTypeFinal = incidentType === "Other" ? incidentTypeOther : incidentType;

    // Input validation 
    if (isNaN(currentLat) || isNaN(currentLng) || currentBarangay === "") {
      Swal.fire({
            title: "Error",
            text: "Please click a valid location inside the boundary or use the locate button.",
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
      });
      submitBtn.disabled = false;
      submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
      return;
    }

    if (!description && !reporterName && !reporterContact && !incidentTypeFinal) {
      Swal.fire({
            title: "Error", 
            text: "Please enter all required fields.",
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
      });
      submitBtn.disabled = false;
      submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
      return;
    }

    // Show loading indicator
    const loadingToast = Swal.fire({
        html: `
            <div class="flex flex-col items-center gap-3">
                <svg class="animate-spin h-8 w-8" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                    <circle class="opacity-75" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-dasharray="30" stroke-dashoffset="20" fill="none"></circle>
                </svg>
                <div class="text-lg font-semibold text-gray-900">${isEditing ? "Updating..." : "Saving..."}</div>
                <div class="text-sm text-gray-600">Please wait</div>
            </div>
        `,
        allowOutsideClick: false,
        showConfirmButton: false,
        padding: '2em',
        background: '#ffffff'
    });

    // HANDLE UPDATE REPORT
    if (isEditing) {
      const reportId = isEditing;
      const reports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
      const reportBeingEdited = reports.find(r => r.id == parseInt(reportId));
      const existingPhotoUrl = reportBeingEdited?.photo || null;
      const hasExistingPhoto = document.getElementById("locationForm").dataset.hasExistingPhoto === "true" && existingPhotoUrl;

      // Improved photo validation for updates
      const needsNewPhoto = isEditingLocation || 
                            currentBarangay !== originalBarangayName || 
                          (!hasExistingPhoto && !photoFile);
                            
      if (needsNewPhoto && !photoFile) {
        loadingToast.close();
        Swal.fire({
            title: "Photo Required",
            text: "Please take a new photo when changing location or barangay",
            icon: "warning",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
        });
        submitBtn.disabled = false;
        submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
        return;
      }

      // Set up update form data
      formData.append("report_id", reportId);
      formData.append("description", description);
      formData.append("barangay", currentBarangay);
      formData.append("latitude", currentLat);
      formData.append("longitude", currentLng);

      formData.append("reporter_name", reporterName);
      formData.append("reporter_contact", reporterContact);
      formData.append("incident_type", incidentTypeFinal);

      if (photoFile) {
        formData.append("photoData", photoFile);
        formData.append("isNewPhoto", "true");
      } else if (existingPhotoUrl) {
        formData.append("existingPhoto", existingPhotoUrl);
        formData.append("isNewPhoto", "false");
      }

      try {
        const response = await fetch("php/reportings/citizens_reports/update_report.php", {
          method: "POST",
          body: formData
        });

        if (!response.ok) throw new Error(`Server returned ${response.status}`);
        const data = await response.json();
        
        loadingToast.close();
        
        if (data.success) {
          // Update local storage
          const reportIndex = reports.findIndex(r => r.id === Number(reportId));          
          if (reportIndex !== -1) {
            reports[reportIndex] = {
              ...reports[reportIndex],
              reporter_name: reporterName,
              reporter_contact: reporterContact,
              incident_type: incidentTypeFinal,
              description: data.description,
              barangay: data.barangay,
              latitude: parseFloat(data.latitude),
              longitude: parseFloat(data.longitude),
              photo: data.photo || reports[reportIndex].photo,
              status: data.status || reports[reportIndex].status,
            };
            localStorage.setItem("citizenReports", JSON.stringify(reports));
          }
        
          // Store success message to show after reload
          sessionStorage.setItem("reportMessage", JSON.stringify({
            title: "Success",
            text: "Report updated successfully!",
            icon: "success"
          }));
          
          // Clean up EVERYTHING first
          cleanupAfterSubmission();
          hideForm();
          
          // Remove any edit location banner (extra safety)
          const bannerElement = document.getElementById("edit-location-banner");
          if (bannerElement) bannerElement.remove();
          
          // Reset all edit-related state
          isEditingLocation = false;
          editingReportData = null;
          originalBarangayName = null;
          
          // Reset the form completely
          const form = document.getElementById("locationForm");
          if (form) {
            form.reset();
            form.dataset.editingReportId = "";
            form.dataset.hasExistingPhoto = "false";
          }
          
          // Small delay to ensure cleanup completes
          setTimeout(() => {
            window.location.reload();
          }, 50);
        }
      } catch (error) {
        handleSubmissionError(error, loadingToast, "update");
      }
    }
    // HANDLE NEW REPORT
    else {
      // Photo validation for new reports
      if (!photoFile) {
        loadingToast.close();
        Swal.fire({
            title: "Error",
            text: "Please take a photo before submitting the report",
            icon: "error",
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 1500,
            customClass: {
                popup: 'swal-toast-tailwind'
            }
        });
        submitBtn.disabled = false;
        submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
        return;
      }

      // Set up new report form data
      formData.append("latitude", currentLat);
      formData.append("longitude", currentLng);
      formData.append("description", description);
      formData.append("barangay", currentBarangay);
      formData.append("photoData", photoFile);

      formData.append("reporter_name", reporterName);
      formData.append("reporter_contact", reporterContact);
      formData.append("incident_type", incidentTypeFinal);

      try {
        const response = await fetch("php/reportings/citizens_reports/save_report.php", {
          method: "POST",
          body: formData
        });

        if (!response.ok) throw new Error(`Server returned ${response.status}`);
        const data = await response.json();

       
        loadingToast.close();

        if (data.success) {
            // Add to local storage
            const reports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
            const today = new Date().toDateString();
            // Only count today's reports
            const todayReports = reports.filter(report => {
                const reportDate = new Date(report.date).toDateString();
                return reportDate === today;
            });
            if (todayReports.length >= 5) {
                // Don't add if already 5 for today (shouldn't happen, but extra safety)
                isSubmitting = false;
                return;
            }
            const reportData = {
                id: Number(data.report_id),
                reporter_name: reporterName,
                reporter_contact: reporterContact,
                latitude: parseFloat(data.latitude),
                longitude: parseFloat(data.longitude),
                incident_type: incidentTypeFinal,
                description: data.description,
                barangay: data.barangay,
                photo: data.photo,
                status: data.status,
                date: new Date().toISOString(),
                time: new Date().toLocaleTimeString(),
            };
            reports.push(reportData);
            localStorage.setItem("citizenReports", JSON.stringify(reports));

            // Store success message to show after reload (match update flow)
            sessionStorage.setItem("reportMessage", JSON.stringify({
                title: "Success",
                text: "Report added successfully!",
                icon: "success"
            }));
            
            // Clean up EVERYTHING first
            cleanupAfterSubmission();
            hideForm();
            
            // Reset all edit-related state
            isEditingLocation = false;
            
            // Remove the edit banner if it exists
            const bannerElement = document.getElementById("edit-location-banner");
            if (bannerElement) bannerElement.remove();
            
            // Reset the form completely
            const form = document.getElementById("locationForm");
            if (form) {
                form.reset();
                form.dataset.editingReportId = "";
                form.dataset.hasExistingPhoto = "false";
            }
            
            // Reload immediately
            window.location.reload();
        }
        } catch (error) {
            handleSubmissionError(error, loadingToast, "submission");
        }
        }

    } catch (error) {
        console.error("Fatal form error:", error);
        handleFatalError();
    } finally {
        isSubmitting = false; // Always unlock after attempt
    }
});

// This will be called by Turnstile when CAPTCHA is solved
function enableSubmitButton() {
    validateForm();
}

// Helper function to handle submission errors
function handleSubmissionError(error, loadingToast, type) {
  console.error(`Error in ${type}:`, error);
  if (loadingToast) loadingToast.close();
  
  cleanupAfterSubmission();
  
  if (window.accuracyCircle) {
    try {
      map.removeLayer(window.accuracyCircle);
    } catch (e) {}
  }

  Swal.fire({
    title: type === "update" ? "Update Error" : "Submission Error",
    text: error.message || "An unexpected error occurred",
    icon: "error",
    confirmButtonColor: "#d32f2f",
    didClose: () => {
      setTimeout(() => {
        if (map) {
          map.invalidateSize({ animate: false });
          if (locateControl && typeof locateControl._reset === "function") {
            try {
              locateControl._reset();
            } catch (e) {}
          }
        }
      }, 200);
      window.location.reload(); // Reload to reset state
    },
  });
}

// Helper function to handle fatal errors
function handleFatalError() {
  if (formContainer && !formContainer.classList.contains("hidden")) {
    // formContainer.style.display = "none";
    // formContainer.classList.add("hidden");
    hideBottomSheet();
  }

  cleanupAfterSubmission();

  setTimeout(() => {
    if (map) map.invalidateSize({ animate: false });
  }, 200);

  Swal.fire({
    title: "Error",
    text: "A critical error occurred. Please refresh the page.",
    icon: "error",
    confirmButtonColor: "#d32f2f",
    didClose: () => {
      // Automatically reload after error
      window.location.reload();
    }
  });
}

// Function to validate the form and control button state
function validateForm() {
    try {
        const descriptionField = document.getElementById("description");
        const photoElement = document.getElementById("photoData");
        const submitButton = document.getElementById("submit-button");
        const isEditing = document.getElementById("locationForm").dataset.editingReportId;
        const barangayField = document.getElementById("barangay");
        const capturedPhotoElement = document.getElementById("capturedPhoto");
        const turnstileInput = document.querySelector('input[name="cf-turnstile-response"]');
        const turnstileToken = turnstileInput ? turnstileInput.value : "";

        // New fields
        const name = document.getElementById("reporter_name").value.trim();
        const contact = document.getElementById("reporter_contact").value.trim();
        const incidentType = document.getElementById("incident_type").value;
        const incidentTypeOther = document.getElementById("incident_type_other").value.trim();

        // Validate contact (simple PH mobile pattern)
        const contactValid = /^09\d{9}$/.test(contact);
        
        // Get current form values
        const description = descriptionField.value.trim();
        
        // Check for photos in multiple ways to be thorough
        const hasNewPhoto = photoElement.photoFile instanceof File;
        const hasVisibleExistingPhoto = 
            capturedPhotoElement && 
            capturedPhotoElement.src && 
            capturedPhotoElement.src !== "" &&
            !capturedPhotoElement.classList.contains("hidden");
            
        const hasPhoto = hasNewPhoto || hasVisibleExistingPhoto;
        const hasBarangay = barangayField.value.trim() !== "";

        // Incident type validation
        const incidentTypeValid = incidentType && (incidentType !== "Other" || incidentTypeOther);
        
        // Enable button IMMEDIATELY when all required fields are filled
        if (name && description && hasPhoto && hasBarangay && incidentTypeValid && contactValid && turnstileToken) {
            submitButton.disabled = false;
            submitButton.classList.remove("opacity-50", "cursor-not-allowed");
        } else {
            submitButton.disabled = true;
            submitButton.classList.add("opacity-50", "cursor-not-allowed");
        }
    } catch (error) {
        console.error("Error in validateForm:", error);
        // Emergency fallback - enable the button if validation fails
        const submitButton = document.getElementById("submit-button");
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.classList.remove("opacity-50", "cursor-not-allowed");
        }
    }
}

let activeMarkers = new Map();
let lastUpdate = 0;
let lastStatusToken = '';

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function loadReportsLongPolling() {
    let localReports = JSON.parse(localStorage.getItem("citizenReports") || "[]");
    if (localReports.length === 0) {
        setTimeout(loadReportsLongPolling, 5000);
        return;
    }
    const reportIds = localReports.map(report => report.id);

    fetch(`php/reportings/citizens_reports/check_reports_status.php?ids=${reportIds.join(',')}&token=${encodeURIComponent(lastStatusToken)}`)
        .then((response) => {
            if (!response.ok) throw new Error("Network response was not ok");
            return response.json();
        })
        .then((data) => {
            // Only update markers if token changed (actual status/data change)
            if (data.token && data.token !== lastStatusToken) {
                lastStatusToken = data.token;

                // Update localStorage with latest statuses
                if (data.reports && Array.isArray(data.reports)) {
                    const validReportIds = new Set(data.reports.map(report => report.report_id));
                    localReports = localReports.filter(report => validReportIds.has(report.id));
                    localReports = localReports.map(localReport => {
                        const dbReport = data.reports.find(r => r.report_id === localReport.id);
                        if (dbReport) {
                            return {
                                ...localReport,
                                status: dbReport.status
                            };
                        }
                        return localReport;
                    });
                    localStorage.setItem("citizenReports", JSON.stringify(localReports));
                }

                // Remove all existing markers first
                for (let [reportId, marker] of activeMarkers) {
                    map.removeLayer(marker);
                    activeMarkers.delete(reportId);
                }

                // Only add markers for active reports
                localReports.forEach((report) => {
                    const streetViewUrl = `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${report.latitude},${report.longitude}`;
                    if (report.status === 'Active') {
                        const reportId = report.id.toString();
                        const popupContent = `
                        <div class="popup-content w-full">
                            <div class="popup-header">
                                <div class="popup-icon">
                                    <i class="fa-solid fa-exclamation-triangle text-white"></i>
                                </div>
                                <div class="popup-title">
                                    <h3 class="text-lg font-semibold text-gray-800">Report #${report.id}</h3>
                                    <span class="status-badge status-active">${escapeHtml(report.status)}</span>
                                </div>
                            </div>
                            <div class="popup-body">
                                <div class="popup-info">
                                    <div class="info-item">
                                        <i class="fa-solid fa-user text-amber-500 mr-2"></i>
                                        <span class="text-gray-700">${escapeHtml(report.reporter_name)} / ${escapeHtml(report.reporter_contact)}</span>
                                    </div>
                                    <div class="info-item mt-2">
                                        <i class="fa-solid fa-clipboard-list text-gray-500 mr-2"></i>
                                        <span class="text-gray-700">${escapeHtml(report.incident_type)}</span>
                                    </div>
                                    <div class="info-item mt-2">
                                        <i class="fa-solid fa-info-circle text-blue-500 mr-2" style="width: 8px;"></i>
                                        <span class="text-gray-700" style="display:block;max-height:50px;overflow-y:auto;word-break:break-word;">
                                            ${escapeHtml(report.description)}
                                        </span>
                                    </div>
                                    <div class="info-item mt-2">
                                        <i class="fa-solid fa-map-marker-alt text-green-500 mr-2"></i>
                                        <span class="text-gray-700">${escapeHtml(report.barangay)}</span>
                                    </div>
                                    <div class="info-item mt-2">
                                        <i class="fa-solid fa-location-dot text-orange-500 mr-2"></i>
                                        <span class="text-gray-700">Lat: ${parseFloat(report.latitude).toFixed(6)}, Lng: ${parseFloat(report.longitude).toFixed(6)}</span>
                                    </div>
                                </div>
                                <div class="popup-actions mt-3">
                                    <button class="popup-button" onclick="editReport(${reportId})">
                                        <i class="fa-solid fa-edit mr-2"></i>
                                        Update Report
                                    </button>
                                    <div class="popup-buttons-row">
                                        <a href="${streetViewUrl}" target="_blank" class="popup-button">
                                            <i class="fa-solid fa-street-view mr-2"></i>
                                            Street View
                                        </a>
                                        <a href="https://www.google.com/maps/dir/?api=1&destination=${report.latitude}%2C${report.longitude}" 
                                            target="_blank" class="popup-button">
                                            <i class="fa-solid fa-directions mr-2"></i>
                                            Get Directions
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>`;

                        const marker = L.marker([report.latitude, report.longitude])
                            .addTo(map)
                            .bindPopup(popupContent, {
                                className: 'custom-popup',
                                maxWidth: 400,
                                minWidth: 350,
                                closeButton: true,
                                closeOnClick: false,
                                autoClose: false,
                            });
                        activeMarkers.set(reportId, marker);
                    }
                });
            }
            // Immediately call again for long polling
            setTimeout(loadReportsLongPolling, 2000);
        })
        .catch((error) => {
            console.error("Error fetching reports:", error);
            setTimeout(loadReportsLongPolling, 5000); // Retry after 5 seconds on error
        });
}

// loading....
document.addEventListener('DOMContentLoaded', function() {
    window.addEventListener('resize', handleWindowResize);

    const submitBtn = document.getElementById("submit-button");
    submitBtn.disabled = true;
    submitBtn.classList.add("opacity-50", "cursor-not-allowed");
    
    // Add event listeners to form fields
    document.getElementById("description").addEventListener("input", validateForm);
    document.getElementById("capturedPhoto").addEventListener("load", validateForm);
    document.getElementById("barangay").addEventListener("change", validateForm);

    document.getElementById("reporter_name").addEventListener("input", validateForm);
    document.getElementById("reporter_contact").addEventListener("input", validateForm);
    document.getElementById("incident_type").addEventListener("change", validateForm);
    document.getElementById("incident_type_other").addEventListener("input", validateForm);
    
    // Start the real-time updates
    loadReportsLongPolling();

    var loadingCheck = setInterval(function() {
        if (document.readyState === 'complete') {
            document.getElementById('loader_container').classList.add('loader_hidden');
            clearInterval(loadingCheck);
        }
    }, 100);

    setTimeout(function() {
        document.getElementById('loader_container').classList.add('loader_hidden');
        clearInterval(loadingCheck);
    }, 5000);

    closeModalBtn.addEventListener("click", function() {
        forceResetPhotoState();
        if (isEditingLocation && !document.getElementById("edit-location-banner")) {
            cancelEditLocation();
        }
        hideForm();
    });
    
    const backdrop = formContainer.querySelector('.bg-black\\/40');
    if (backdrop) {
        backdrop.addEventListener('click', function() {
            forceResetPhotoState();
            if (isEditingLocation && !document.getElementById("edit-location-banner")) {
                cancelEditLocation();
            }
            hideForm();
        });
    }

    // Check for success message after page loads
    const pendingMessage = sessionStorage.getItem("reportMessage");
    if (pendingMessage) {
      try {
        const messageData = JSON.parse(pendingMessage);
        // Small delay to ensure UI is fully loaded
        setTimeout(() => {
          Swal.fire({
                title: messageData.title,
                text: messageData.text,
                icon: messageData.icon,
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 1500,
                customClass: {
                    popup: 'swal-toast-tailwind'
                }
          });
        }, 300);
        // Clear the message so it doesn't show again
        sessionStorage.removeItem("reportMessage");
      } catch (e) {
        console.error("Error showing pending message", e);
        sessionStorage.removeItem("reportMessage");
      }
    }

    setupBottomSheetDragGestures();

    // DRIVER.JS
    // Check if user has seen the tour before
    const hasSeenTour = localStorage.getItem('hasSeenTour');

    // Initialize Driver.js with better configuration
    const driverObj = window.driver.js.driver({
        animate: true,
        opacity: 0.7,
        smoothScroll: true,
        showProgress: true,
        stagePadding: 4,
        overlayColor: '#232A67',
        allowClose: true,
        showButtons: ['next', 'previous', 'close'],
        steps: [
            {
                element: '#resident-map',
                popover: {
                    title: '<i class="fa-solid fa-map-pin"></i> Welcome to Incident Reporting!',
                    description: 'Click anywhere within the Padre Garcia boundary to report an incident. The highlighted areas show different barangays.',
                    position: 'bottom-center'
                }
            },
            {
                element: '.leaflet-control-zoom',
                popover: {
                    title: '<i class="fa-solid fa-plus-minus"></i> Map Navigation',
                    description: 'Use these controls to zoom in (+) or out (-). You can also use your mouse wheel to zoom.',
                    position: 'right-center'
                }
            },
            {
                element: '.leaflet-control-measure',
                popover: {
                    title: '<i class="fa-solid fa-ruler"></i> Measurement Tool',
                    description: 'Measure distances and areas on the map.',
                    position: 'right'
                }
            },
            {
                element: '.leaflet-control-locate',
                popover: {
                    title: '<i class="fa-solid fa-map-location-dot"></i> GPS Location',
                    description: 'Click here to find your current location on the map. Make sure your GPS is enabled.',
                    position: 'right-center'
                }
            },
            {
                popover: {
                    title: '<i class="fa-solid fa-circle-check"></i> Ready to Help!',
                    description: 'Click anywhere on the map to start reporting an incident. Your reports help keep our community safe.',
                    position: 'center'
                }
            }
        ],
        onReset: () => {
            // Mark tour as seen when completed or closed
            localStorage.setItem('hasSeenTour', 'true');
        },
        onDestroyed: () => {
            // Also mark as seen when destroyed
            localStorage.setItem('hasSeenTour', 'true');
        }
    });

    // Only show tour for first-time visitors
    if (!hasSeenTour) {
        setTimeout(() => {
            driverObj.drive();
        }, 1000);
    }

    // Update help button to use the same styled tour
    const helpButton = document.createElement('button');
    helpButton.innerHTML = '<i class="fas fa-question-circle"></i> Help Guide';
    helpButton.className = 'fixed bottom-16 right-4 bg-[#232A67] text-white px-4 py-2 rounded-full shadow-lg hover:bg-[#1a1f4d] transition-colors z-[1000] flex items-center gap-2';
    helpButton.onclick = () => {
        driverObj.drive();
    };
    document.body.appendChild(helpButton);
});