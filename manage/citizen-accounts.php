<div id="content-citizen-users" class="tab-content hidden">
    <table id="citizen-accounts" class="!min-w-full !divide-y !divide-gray-300">
        <caption style="caption-side: top; text-align: left;">
            <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                <select id="barangay-filter-citizen" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                    <option value="">All Barangay</option>
                    <option value="Banaba">Banaba</option>
                    <option value="Banay-Banay">Banay-Banay</option>
                    <option value="Bawi">Bawi</option>
                    <option value="Bukal">Bukal</option>
                    <option value="Castillo">Castillo</option>
                    <option value="Cawongan">Cawongan</option>
                    <option value="Manggas">Manggas</option>
                    <option value="Maugat East">Maugat East</option>
                    <option value="Maugat West">Maugat West</option>
                    <option value="Pansol">Pansol</option>
                    <option value="Payapa">Payapa</option>
                    <option value="Poblacion">Poblacion</option>
                    <option value="Quilo-quilo North">Quilo-quilo North</option>
                    <option value="Quilo-quilo South">Quilo-quilo South</option>
                    <option value="San Felipe">San Felipe</option>
                    <option value="San Miguel">San Miguel</option>
                    <option value="Tamak">Tamak</option>
                    <option value="Tangob">Tangob</option>
                </select>
                <select id="citizen-status-filter" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="banned">Banned</option>
                </select>
                <button id="clear-all-filters-citizen" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
            </div>
        </caption>
        <thead class="bg-gray-50">
            <tr>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider hidden">User ID</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">User</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Email</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Contact Number</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Address</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Role</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Position</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Account Status</th>
                <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="text-sm"></tbody>
    </table>
</div>

<script>
    let citizenTable;
    
    $(document).ready(function () {
        function capitalizeFirst(str) {
            return str.charAt(0).toUpperCase() + str.slice(1);
        }

        citizenTable = new DataTable('#citizen-accounts', {
            dom: '<"top"lBf>rt<"bottom"ip><"clear">',
            responsive: false,
            autoWidth: false,
            buttons: [
                {
                    extend: 'collection',
                    text: 'Generate',
                    autoClose: true,
                    fade: 0,
                    buttons: [
                        {
                            extend: 'csv',
                            exportOptions: {
                                columns: [1, 2, 3, 4, 5, 6],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Role column (5)
                                        if (column === 5) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // Status column (6)
                                        if (column === 6) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // User column (1) - just name for CSV
                                        if (column === 1) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            const span = tempDiv.querySelector('span');
                                            return span ? span.textContent : data;
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(csv) {
                                return csv.split('\n')
                                    .filter(line => !line.trim().startsWith('Accounts'))
                                    .filter(line => !line.includes('Filter by'))
                                    .join('\n');
                            }
                        },
                        {
                            extend: 'excel',
                            exportOptions: {
                                columns: [1, 2, 3, 4, 5, 6],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 5) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        if (column === 6) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        if (column === 1) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            const span = tempDiv.querySelector('span');
                                            return span ? span.textContent : data;
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(xlsx) {
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                $('row', sheet).each(function () {
                                    if ($(this).text().includes('Accounts') || $(this).text().includes('Filter by')) {
                                        $(this).remove();
                                    }
                                });
                            }
                        },
                        {
                            extend: 'print',
                            text: 'PDF',
                            exportOptions: {
                                columns: [1, 2, 3, 4, 5, 6], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Role column (5)
                                        if (column === 5) {
                                            const span = $(node).find('span');
                                            const val = span.length ? span.text() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // Status column (6)
                                        if (column === 6) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // User column (1) - include image and name for print
                                        if (column === 1) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            const img = tempDiv.querySelector('img');
                                            const span = tempDiv.querySelector('span');
                                            if (img && span) {
                                                return `<div style="display:flex;align-items:center;gap:8px;">
                                                    <img src="${img.src}" style="width:30px;height:30px;border-radius:50%;object-fit:cover;">
                                                    <span>${span.textContent}</span>
                                                </div>`;
                                            }
                                            return span ? span.textContent : data;
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(win) {
                                // Remove filter UI and caption
                                $(win.document.body).find('caption').remove();
                                $(win.document.body).find('*').filter(function () {
                                    return $(this).text().trim() === 'Accounts';
                                }).remove();
                                $(win.document.body).find('div').filter(function () {
                                    return $(this).text().includes('Filter by');
                                }).remove();
                        
                                // Add background image
                                $(win.document.body).prepend(`<div class="print-bg-image"></div>`);
                        
                                // Add header
                                $(win.document.body).prepend(`
                                    <div id="print-header" style="padding:20px;">
                                        <div style="display:flex;align-items:center;justify-content:space-between;width:100%;">
                                            <img src="../images/bagong-pilipinas.png" style="height:130px;width:130px;">
                                            <img src="../images/batangas-logo.png" style="height:130px;width:130px;margin-left:30px;">
                                            <div style="text-align:center;flex:1; margin: 0 20px;">
                                                <div style="font-size:18px;">Republic of the Philippines</div>
                                                <div style="font-size:16px;">Province of Batangas</div>
                                                <div style="font-size:18px;font-weight:600;margin-top:4px;">MUNICIPALITY OF PADRE GARCIA</div>
                                                <div style="font-size:20px;font-weight:800;margin-top:4px;">OFFICE OF THE MUNICIPAL MAYOR</div>
                                            </div>
                                            <img src="../images/pg_logo.png" style="height:130px;width:130px;">
                                        </div>
                                        <hr style="margin:18px 0 0 0;border:2.5px solid #222;">
                                    </div>
                                `);
                        
                                // Wrap table in content area
                                $(win.document.body).find('table').wrap('<div class="print-content-area"></div>');
                        
                                let preparedBy = <?php
                                    $fullName = '';
                                    if (isset($_SESSION['first_name'])) {
                                        $fullName = $_SESSION['first_name'];
                                        if (isset($_SESSION['middle_name']) && !empty($_SESSION['middle_name'])) {
                                            $fullName .= ' ' . substr($_SESSION['middle_name'], 0, 1) . '. ';
                                        }
                                        if (isset($_SESSION['last_name'])) {
                                            if (!isset($_SESSION['middle_name']) || empty(trim($_SESSION['middle_name']))) {
                                                $fullName .= ' ';
                                            }
                                            $fullName .= $_SESSION['last_name'];
                                        }
                                        if (isset($_SESSION['suffix']) && !empty($_SESSION['suffix'])) {
                                            $fullName .= ' ' . $_SESSION['suffix'];
                                        }
                                    }
                                    echo json_encode($fullName);
                                ?>;
                        
                                let position = <?php
                                    $position = '';
                                    if (isset($_SESSION['position'])) {
                                        $position = $_SESSION['position'];
                                    }
                                    echo json_encode($position);
                                ?>;
                        
                                // Insert "Prepared by"
                                $(win.document.body).find('.print-content-area').after(`
                                    <div id="prepared-by-section" style="max-width:900px;margin:48px 0 0 0;padding:0 40px 24px 40px;">
                                        <div style="font-size:17px;font-weight:600;text-align:left;">Prepared by:</div>
                                        <div style="margin-top:50px;width:260px;position:relative;">
                                            <div style="font-size:16px;font-weight:500;text-align:left;margin-top:12px;">
                                               <span>${preparedBy}</span> <br>
                                               <span style="font-size: 14px !important; color: #444 !important; font-weight: normal !important;">${position}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="print-footer" style="margin-top:53px;">
                                        <img src="../images/footer.jpg"
                                            style="display:block;width:100%;height:auto;margin:0;padding:0;border:none;max-height:190px;">
                                    </div>
                                `);
                        
                                // Print CSS
                                $(win.document.head).append(`
                                    <style>
                                        @media print {
                                            #print-header, #print-footer {
                                                position: static !important;
                                                width: 100vw;
                                                background: #fff;
                                                z-index: 1;
                                            }
                                            .print-content-area table.dataTable thead th {
                                                font-size: 13px !important;
                                                padding: 6px 8px !important;
                                            }
                                            #print-footer {
                                                margin-top: 53px;
                                                padding-bottom: 0;
                                                height: 190px;
                                            }
                                            #prepared-by-section {
                                                margin-top: 80px;
                                                padding: 0 60px 24px 60px;
                                            }
                                            .print-content-area {
                                                padding: 0 30px;
                                                background: transparent;
                                            }
                                            tr, td, th {
                                                page-break-inside: avoid !important;
                                            }
                                            .print-bg-image {
                                                position: fixed !important;
                                                top: 50% !important;
                                                left: 50% !important;
                                                transform: translate(-50%, -50%) !important;
                                                width: 70vw;
                                                height: 70vh;
                                                z-index: 0;
                                                opacity: 0.09;
                                                pointer-events: none;
                                                background: url('../images/body-bg.jpg') center center no-repeat;
                                                background-size: contain;
                                            }
                                        }
                                        /* For screen preview */
                                        .print-bg-image {
                                            position: fixed !important;
                                            top: 50% !important;
                                            left: 50% !important;
                                            transform: translate(-50%, -50%) !important;
                                            width: 70vw;
                                            height: 70vh;
                                            z-index: 0;
                                            opacity: 0.09;
                                            pointer-events: none;
                                            background: url('../images/body-bg.jpg') center center no-repeat;
                                            background-size: contain;
                                        }
                                    </style>
                                `);
                        
                                // If table body has only header row, add "No data available"
                                var $table = $(win.document.body).find('table');
                                var $tbody = $table.find('tbody');
                                if ($tbody.find('tr').length === 0) {
                                    $tbody.append(`<tr>
                                        <td colspan="6" style="text-align:center;color:#888;font-size:13px;">No data available in table</td>
                                    </tr>`);
                                }
                            }
                        }
                    ]
                }
            ],
            language: {
                paginate: {
                    first: "<<",
                    previous: "<",
                    next: ">",
                    last: ">>"
                },
            },
            pagingType: "full_numbers",
            data: [],
            order: [[0, 'desc']],
            columns: [
                { title: "User ID", visible: false },
                { title: "User" },
                { title: "Email" },
                { title: "Contact Number" },
                { title: "Address" },
                { title: "Role" },
                { title: "Position" },
                { 
                    title: "<span class='skeleton-text'>Account Status</span>",
                    render: function (data, type, row) {
                        if (type === 'filter' || type === 'sort') {
                            // Extract the actual selected value
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data;
                            const selectElement = tempDiv.querySelector('select');
                            return selectElement ? selectElement.value : '';
                        }
                        return data; // For display
                    }
                },
                { title: "Actions" }
            ],
            columnDefs: [
                { targets: [5, 7], orderable: false }
            ]
        });
    
        // Filters for citizen table
        $('#barangay-filter-citizen').on('change', function () {
            var val = $(this).val();
            if (typeof citizenTable !== 'undefined') {
                // Address is column 4 (zero-based)
                citizenTable.column(4).search(val ? '^' + val + ',' : '', true, false).draw();
            }
        });
        $('#citizen-status-filter').on('change', function () {
            var val = $(this).val();
            if (typeof citizenTable !== 'undefined') {
                citizenTable.column(7).search(val ? val : '', true, false).draw();
            }
        });
        $('#clear-all-filters-citizen').on('click', function() {
            $('#barangay-filter-citizen').val('');
            $('#citizen-status-filter').val('');
            if (typeof citizenTable !== 'undefined') {
                citizenTable.column(4).search('', true, false);
                citizenTable.column(7).search('', true, false);
                citizenTable.draw();
            }
        });
    });

    // Image Modal Script
    let lightbox = null;
    let currentRotation = 0; // Track rotation in degrees

    function initPhotoSwipe() {
        lightbox = new PhotoSwipeLightbox({
            gallery: '#content-citizen-users',
            children: 'a.image-link',
            showHideAnimationType: 'fade',
            pswpModule: PhotoSwipe,
            padding: { top: 20, bottom: 20, left: 20, right: 20 },
            bgOpacity: 0.85,
            allowPanToNext: false,
            allowMouseDrag: true,
            wheelToZoom: true,
            zoom: {
                mouseWheel: true,
                pinch: true,
                maxZoomLevel: 4,
                minZoomLevel: 0.5,
                step: 0.5
            }
        });

        // Add download and rotate buttons
        lightbox.on('uiRegister', function() {
            // Download button (existing)
            lightbox.pswp.ui.registerElement({
                name: 'download',
                order: 8,
                isButton: true,
                html: '<i class="fas fa-download"></i>',
                className: 'pswp__button--download',
                title: 'Download Image',
                onClick: (event, el) => {
                    let image = lightbox.pswp.currSlide.data.src;
                    // Add &download=1 to force download via PHP
                    if (image.indexOf('?') === -1) {
                        image += '?download=1';
                    } else {
                        image += '&download=1';
                    }
                    const filename = image.split('/').pop().split('?')[0].split('#')[0];
                    const link = document.createElement('a');
                    link.href = image;
                    link.download = filename || 'citizen-document.jpg';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }
            });
            // Rotate Left
            lightbox.pswp.ui.registerElement({
                name: 'rotateLeft',
                order: 7,
                isButton: true,
                html: '<i class="fas fa-undo"></i>',
                className: 'pswp__button--rotate-left',
                title: 'Rotate Left',
                onClick: () => rotateImage(-90)
            });
            // Rotate Right
            lightbox.pswp.ui.registerElement({
                name: 'rotateRight',
                order: 7,
                isButton: true,
                html: '<i class="fas fa-redo"></i>',
                className: 'pswp__button--rotate-right',
                title: 'Rotate Right',
                onClick: () => rotateImage(90)
            });
        });

        lightbox.init();
    }

    // Rotate the image by a given degree
    function rotateImage(deg) {
        currentRotation = (currentRotation + deg) % 360;
        const img = document.querySelector('.pswp__img');
        if (img) {
            img.style.transition = 'transform 0.2s';
            img.style.transform = `rotate(${currentRotation}deg)`;
            // Adjust max-width/max-height for portrait/landscape
            if (currentRotation % 180 !== 0) {
                img.style.maxWidth = '80vh';
                img.style.maxHeight = '80vw';
            } else {
                img.style.maxWidth = '';
                img.style.maxHeight = '';
            }
        }
    }

    function setZoomLevel(level) {
        if (lightbox && lightbox.pswp) {
            // Always zoom to the center of the viewport
            const center = {
                x: lightbox.pswp.viewportSize.x / 2,
                y: lightbox.pswp.viewportSize.y / 2
            };
            lightbox.pswp.zoomTo(level, center, 300);
            // Optionally update your zoom slider UI here
            if (typeof updateZoomSliderUI === 'function') {
                updateZoomSliderUI(level);
            }
        }
    }

    function viewImage(imagePath) {
        try {
            if (!lightbox) {
                initPhotoSwipe();
            }

            // Create a temporary image to get actual dimensions
            const img = new Image();
            img.src = "../php/account/serve_document_image.php?path=" + encodeURIComponent(imagePath);
                
            img.onload = function() {
                // Create a temporary link with actual image dimensions
                const tempLink = document.createElement('a');
                tempLink.href = this.src;
                tempLink.className = 'image-link';
                tempLink.setAttribute('data-pswp-width', this.naturalWidth);
                tempLink.setAttribute('data-pswp-height', this.naturalHeight);
                document.body.appendChild(tempLink);
                
                lightbox.loadAndOpen(0, { gallery: document.body });
                
                // Clean up temporary link after a short delay
                setTimeout(() => {
                    document.body.removeChild(tempLink);
                }, 100);
            };

            img.onerror = function() {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Image not found or cannot be loaded.',
                    showConfirmButton: false,
                    timer: 2000
                });
            };

        } catch (error) {
            console.error('Error viewing image:', error);
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Error loading image.',
                showConfirmButton: false,
                timer: 2000
            });
        }
    }

    // Initialize PhotoSwipe when document is ready
    document.addEventListener('DOMContentLoaded', function() {
        initPhotoSwipe();
    });
</script>