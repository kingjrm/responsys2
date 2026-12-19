
<div id="content-hazard" class="tab-content hidden">
    <h2 class="text-xl font-semibold mb-4">Hazard Archives</h2>
    <!-- Hazard Archives Table -->
    <div class="overflow-x-auto bg-white rounded-lg">
        <table id="archivedHazards" class="min-w-full divide-y divide-gray-300">
            <caption style="caption-side: top; text-align: left;">
                <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                    <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                    <input type="text" id="hazard-date-range" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                    <button id="clear-date-range2" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                    <select id="hazard-type-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Hazard Types</option>
                        <option value="Earthquake">Earthquake</option>
                        <option value="Fire">Fire</option>
                        <option value="Flood">Flood</option>
                        <option value="Landslide">Landslide</option>
                        <option value="Accident Prone">Accident Prone</option>
                    </select>
                    <select id="status-filter-hazard" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Resolved">Resolved</option>
                    </select>
                    <select id="barangay-filter2" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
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
                    <button id="clear-all-filters-hazard" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                </div>
            </caption>

            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left text-xs text-gray-500 uppercase tracking-wider" style="max-width: 30px !important;">Hazard ID</th>
                    <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Hazard Type</th>
                    <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Description</th>
                    <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Location/s</th>
                    <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Date Created</th>
                    <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="text-sm bg-white divide-y divide-gray-300">
            </tbody>
        </table>
    </div>
</div>

<!-- DataTable Initialization Script -->
<script>
    function ucFirst(string) {
        return string ? string.charAt(0).toUpperCase() + string.slice(1).toLowerCase() : '';
    }
    let hazardTable;
    let hazardDateRange = null;

    $(document).ready(function () {
        hazardTable = new DataTable('#archivedHazards', {
            dom: '<"top"lBf>rt<"bottom"ip><"clear">',
            responsive: true,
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
                                columns: [0, 1, 2, 3, 4], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Hazard Type column (index 1) and Status column (index 3), remove HTML
                                        if (column === 1) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        if (column === 3) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(csv) {
                                return csv.split('\n')
                                    .filter(line => !line.trim().startsWith('Settings'))
                                    .filter(line => !line.includes('Filter by'))
                                    .join('\n');
                            }
                        },
                        {
                            extend: 'excel',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 1) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        if (column === 3) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(xlsx) {
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                $('row', sheet).each(function () {
                                    if ($(this).text().includes('Settings') || $(this).text().includes('Filter by')) {
                                        $(this).remove();
                                    }
                                });
                            }
                        },
                        {
                            extend: 'print',
                            text: 'PDF',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 5, 4], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 1) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        if (column === 3) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(win) {
                                // Remove filter UI and caption
                                $(win.document.body).find('caption').remove();
                                $(win.document.body).find('*').filter(function () {
                                    return $(this).text().trim() === 'Settings';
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
            "language": {
                "paginate": {
                    "first": "<<",
                    "previous": "<",
                    "next": ">",
                    "last": ">>"
                }
            },
            pagingType: "full_numbers",
            "columnDefs": [
                {
                    "defaultContent": "-",
                    "targets": "_all"
                },
                {
                    targets: [4],
                    orderable: false
                },
                {
                    targets: -1, // Last column (actions)
                    className: 'text-center', // Center align content
                }
            ],
            data: [],
            order: [[0, 'desc']],
            columns: [
                { title: "<span class='skeleton-text'>Hazard ID</span>" },
                { title: "<span class='skeleton-text'>Hazard Type</span>" },
                { title: "<span class='skeleton-text'>Description</span>" },
                { 
                    title: "<span class='skeleton-text'>Status</span>",
                    render: function(data, type, row) {
                        if (type === 'filter' || type === 'sort') {
                            const div = document.createElement('div');
                            div.innerHTML = data;
                            return div.textContent.trim().toLowerCase();
                        }
                        return data;
                    }
                },
                { title: "<span class='skeleton-text'>Location/s</span>" },
                { 
                    title: "<span class='skeleton-text'>Date Created</span>",
                    render: function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            // Parse "Aug 14, 2025" to "2025-08-14" for sorting
                            let d = moment(data, 'MMM DD, YYYY', true);
                            if (d.isValid()) return d.format('YYYY-MM-DD');
                            return data;
                        }
                        // Display formatted date
                        if (data)
                            return new Date(data).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
                        return '';
                    }
                },
                { title: "<span class='skeleton-text'>Actions</span>" }
            ],
            initComplete: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
        });

        // Style the search box and remove "Search:" text
        setTimeout(function() {
            // Use a more direct approach to completely rebuild the search box without the "Search:" text
            $('#hazards_wrapper .dataTables_filter').each(function() {
                // Extract the input element
                var $input = $(this).find('input[type="search"]');
                
                // Save the original event handlers before modifying
                var inputEvents = $._data($input[0], "events");
                
                // Save input's attributes and styling
                var placeholder = 'Search here...';
                var classes = 'px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400';
                var width = '220px';
                
                // Clear the filter div and add back just the input (without the label containing "Search:")
                $(this).empty().append($input);
                
                // Apply styling to the input
                $input.attr('placeholder', placeholder);
                $input.addClass(classes);
                $input.css('width', width);
                
                // Ensure search functionality works by manually binding to the input event
                $input.off('keyup search input').on('keyup search input', function() {
                    hazardTable.search(this.value).draw();
                });
            });
        }, 400);

        // Initialize daterangepicker
        $('#hazard-date-range').daterangepicker({
            autoUpdateInput: false,
            locale: { cancelLabel: 'Clear' },
            opens: 'center',
            showDropdowns: true,
            minYear: 2000,
            maxYear: parseInt(moment().format('YYYY'),10),
            linkedCalendars: false,
            alwaysShowCalendars: true,
            showCustomRangeLabel: true,
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            },
            parentEl: "body",
            showWeekNumbers: true,
            showISOWeekNumbers: true,
            numberOfMonths: 4
        });

        // Apply filter on date range selection
        $('#hazard-date-range').on('apply.daterangepicker', function(ev, picker) {
            hazardDateRange = {
                start: picker.startDate.startOf('day'),
                end: picker.endDate.endOf('day')
            };
            $(this).val(hazardDateRange.start.format('YYYY-MM-DD') + ' to ' + hazardDateRange.end.format('YYYY-MM-DD'));
            $('#clear-date-range2').removeClass('hidden');
            if (typeof hazardTable !== 'undefined') hazardTable.draw();
        });

        // Custom filter for DataTables
        if (!$.fn.dataTable.ext.search.some(f => f.name === 'hazardDateRangeFilter')) {
            $.fn.dataTable.ext.search.push(function hazardDateRangeFilter(settings, data, dataIndex) {
                // Only apply to the hazards table
                if (!settings.nTable || settings.nTable.id !== 'archivedHazards') return true;
                if (!hazardDateRange) return true; // No filter, show all

                var dateStr = data[5]; // Date Created column index
                if (!dateStr) return false;

                // Parse the displayed date format: "Aug 14, 2025"
                var d = moment(dateStr, 'MMM DD, YYYY', true);
                if (!d.isValid()) return false;

                return d.isBetween(hazardDateRange.start, hazardDateRange.end, null, '[]');
            });
        }

        // Clear filter
        $('#hazard-date-range, #clear-date-range2').on('cancel.daterangepicker click', function(ev) {
            $('#hazard-date-range').val('');
            $('#clear-date-range2').addClass('hidden');
            hazardDateRange = null;
            if (typeof hazardTable !== 'undefined') hazardTable.draw();
        });
        
        // Hazard type filter
        $('#hazard-type-filter').on('change', function () {
            var val = $(this).val();
            if (typeof hazardTable !== 'undefined') {
                hazardTable.column(1).search(val ? val : '', true, false).draw();
            }
        });
        
        // Status filter
        $('#status-filter-hazard').on('change', function () {
            var val = $(this).val();
            if (typeof hazardTable !== 'undefined') {
                hazardTable.column(3).search(val ? val : '', true, false).draw();
            }
        });

        // Barangay filter logic
        $('#barangay-filter2').on('change', function () {
            var val = $(this).val();
            if (typeof hazardTable !== 'undefined') {
                // Match any occurrence of the barangay in the cell (works for multiple barangays)
                hazardTable.column(4).search(val ? $.fn.dataTable.util.escapeRegex(val) : '', true, false).draw();
            }
        });
        
        // Clear all filters
        $('#clear-all-filters-hazard').on('click', function() {
            $('#hazard-date-range').val('');
            $('#clear-date-range2').addClass('hidden');
            hazardDateRange = null;

            $('#hazard-type-filter').val('');
            $('#status-filter-hazard').val('');
            $('#barangay-filter2').val('');
            
            if (typeof hazardTable !== 'undefined') {
                hazardTable.column(1).search('', true, false);
                hazardTable.column(3).search('', true, false);
                hazardTable.column(4).search('', true, false);
                hazardTable.column(5).search('', true, false);
                hazardTable.draw();
            }
        });

        // fetchArchivedHazards();

        // Extract the input from the label
        const $label = $('div.dataTables_filter label');
        const $input = $label.find('input');
        $label.parent().append($input);
        $label.remove();
        $input.attr('placeholder', 'Search here...');
    });

    function getHazardTypeClass(type) {
        switch(type.toLowerCase()) {
            case 'fire': return 'bg-red-100 text-red-800';
            case 'flood': return 'bg-blue-100 text-blue-800';
            case 'earthquake': return 'bg-yellow-100 text-yellow-800';
            case 'landslide': return 'bg-[#E4DCCF] text-[#a52a2a]';
            case 'accident prone': return 'bg-[#ffc5a366] text-[#ff6106]';
            default: return 'bg-gray-100 text-gray-800';
        }
    }

    // let lastArchiveToken = '';
    
    // Function to fetch realtime arhived hazards data
    // function fetchArchivedHazards() {
    //     fetch(`../php/hazards/archive/fetch_archive_hazard.php?token=${encodeURIComponent(lastArchiveToken)}`)
    //         .then(response => response.json())
    //         .then(data => {
    //             console.log('Archived hazards:', data.cache_status);
    //             // Only redraw if token changed (actual archive change)
    //             if (data.token && data.token !== lastArchiveToken) {
    //                 lastArchiveToken = data.token;
    //                 const currentPage = hazardTable.page();
    //                 hazardTable.clear();
    
    //                 if (data.hazards && Array.isArray(data.hazards) && data.hazards.length > 0) {
    //                     data.hazards.forEach(hazard => {
    //                         const hazardTypeClass = getHazardTypeClass(hazard.hazard_type);
    //                         hazardTable.row.add([
    //                             hazard.hazard_id,
    //                             `<span class='px-3 py-0.5 rounded-full ${hazardTypeClass}'>${ucFirst(hazard.hazard_type)}</span>`,
    //                             hazard.description,
    //                             `<span class="rounded-full px-2 py-0.5 text-sm ${
    //                                 hazard.status.toLowerCase() === 'active' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'
    //                             }">${hazard.status}</span>`,
    //                             hazard.affected_barangays || 'No barangays affected',
    //                             hazard.date_created
    //                                 ? new Date(hazard.date_created).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })
    //                                 : '', 
    //                             `<div class="flex justify-center">
    //                                 <button class="text-blue-600 hover:text-blue-800" 
    //                                         onclick="restoreHazard(${hazard.hazard_id})">
    //                                     <i class="fas fa-undo"></i>
    //                                 </button>
    //                             </div>`
    //                         ]);
    //                     });
    //                 }
    
    //                 hazardTable.draw(false);
    //                 hazardTable.page(currentPage).draw('page');
    //             }
    
    //             // Continue long polling
    //             setTimeout(fetchArchivedHazards, 2000);
    //         })
    //         .catch(error => {
    //             console.error('Error:', error);
    //             setTimeout(fetchArchivedHazards, 3000);
    //         });
    // }

    // Function to restore a hazard
    function restoreHazard(hazardId) {
        Swal.fire({
            title: 'Restore hazard?',
            text: "This hazard will be moved back to hazards.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#52b855',
            cancelButtonColor: '#e5e7eb',
            confirmButtonText: 'Yes, restore it!',
            customClass: {
                cancelButton: 'text-gray-400'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('hazard_id', hazardId);

                fetch('../php/hazards/archive/restore_hazard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Restored!',
                            text: 'The hazard has been restored.',
                            confirmButtonColor: '#52b855',
                            timer: 1000
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to restore hazard',
                            confirmButtonColor: '#d32f2f',
                            timer: 1000
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while restoring the account',
                        confirmButtonColor: '#d32f2f',
                        timer: 1000
                    });
                });
            }
        });
    }
</script>