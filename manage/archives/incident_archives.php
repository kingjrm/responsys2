<div id="content-incident" class="tab-content hidden">
    <h2 class="text-xl font-semibold mb-4">Incident Archives</h2>
    <!-- Incident Archives Table -->
    <div class="overflow-x-auto bg-white rounded-lg">
        <table id="archivedIncidents" class="min-w-full divide-y divide-gray-300">
            <caption style="caption-side: top; text-align: left;">
                <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                    <span class="text-[13.6px] text-[#4b5563] ml-1" skeleton-text>Filter by</span>
                    <input type="text" id="incident-date-range" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                    <button id="clear-date-range" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                    <select id="barangay-filter" class="w-[145px] sm:w-[150px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Barangay</option>
                        <option value="Padre Garcia (Entire Municipality)">Padre Garcia (Entire Municipality)</option>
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
                    <select id="incident-type-filter2" class="w-[145px] sm:w-[150px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Incident Types</option>
                        <!-- Options will be added dynamically -->
                    </select>
                    <select id="link-status-filter" class="w-[120px] sm:w-[130px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Reports</option>
                        <option value="linked">Linked Reports</option>
                        <option value="unlinked">Unlinked Reports</option>
                    </select>
                    <button id="clear-all-filters" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                </div>
            </caption>

            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Incident</th>
                    <!-- <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Incident Type</th> -->
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date & Time</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Location</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Casualties</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Damage Assessment</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Action Taken</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Remarks</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="text-sm bg-white divide-y divide-gray-300">
            </tbody>
        </table>
    </div>
</div>

<!-- DataTable Initialization Script -->
<script>
    let incidentArchiveTable;
    let dateRange = null;

    $(document).ready(function () {
        incidentArchiveTable = new DataTable('#archivedIncidents', {
            dom: '<"top"lBf>rt<"bottom"ip><"clear">',
            responsive: true,
            autoWidth: false,
            scrrollX: true,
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
                                columns: [0, 1, 2, 3, 4, 5], // Exclude Actions column (index 6)
                                stripHtml: true,
                                header: true,
                                footer: false,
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
                                columns: [0, 1, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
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
                                columns: [0, 1, 2, 3, 4, 5, 6],
                                stripHtml: true,
                                header: true,
                                footer: false,
                            },
                            customize: function (win) {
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
                        
                                // Insert "Prepared by"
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
                    targets: [1, 4, 5, 6, 7], 
                    orderable: false
                },
                {
                    targets: 0,
                    type: 'num',  // Set column type to numeric
                    render: function(data, type, row) {
                        if (type === 'sort') {
                            // Extract only the number for sorting
                            const number = data.split('-')[0].replace('#', '').trim();
                            return parseInt(number);
                        }
                        return data;
                    }
                },
                {
                targets: -1, // Target the last column (actions)
                className: 'text-center', // Center align the content
            }
            ],
            // data: [],
            columns: [
                { title: "<span class='skeleton-text'>Incident</span>" },
                { 
                    title: "<span class='skeleton-text'>Date & Time</span>",
                    render: function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            let d = moment(data, 'MMM DD, YYYY hh:mm A', true);
                            if (!d.isValid()) {
                                // Try without AM/PM
                                d = moment(data, 'MMM DD, YYYY HH:mm', true);
                            }
                            if (d.isValid()) return d.format('YYYY-MM-DD HH:mm');
                            return data;
                        }
                        if (data) {
                            // Display as "Aug 14, 2025 01:45 PM"
                            let d = moment(data, ['MMM DD, YYYY hh:mm A', 'MMM DD, YYYY HH:mm'], true);
                            if (d.isValid()) return d.format('MMM DD, YYYY hh:mm A');
                            return data;
                        }
                        return '';
                    }
                },
                { title: "<span class='skeleton-text'>Location</span>" },
                { title: "<span class='skeleton-text'>Casualties</span>" },
                { title: "<span class='skeleton-text'>Damage Assessment</span>" },
                { title: "<span class='skeleton-text'>Response Action Taken</span>" },
                { title: "<span class='skeleton-text'>Remarks</span>" },
                { title: "<span class='skeleton-text'>Actions</span>" }
            ],
            order: [[0, 'desc']],
            initComplete: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
        });

        // Custom filter for DataTables (Incident Archives)
        if (!$.fn.dataTable.ext.search.some(f => f.name === 'incidentArchiveDateRangeFilter')) {
            $.fn.dataTable.ext.search.push(function incidentArchiveDateRangeFilter(settings, data, dataIndex) {
                // Only apply to the incident archives table
                if (settings.nTable && settings.nTable.id !== 'archivedIncidents') return true;
                if (!dateRange) return true;

                var dateTimeStr = data[1]; // Date & Time column index
                if (!dateTimeStr) return false;

                // Extract only the date part from the "Date & Time" column
                // Format: "Aug 14, 2025 01:45 PM" -> "Aug 14, 2025"
                var datePart = dateTimeStr.split(' ').slice(0, 3).join(' ');
                var d = moment(datePart, 'MMM DD, YYYY', true);
                if (!d.isValid()) return false;

                // Compare only the date (ignore time)
                return d.isSameOrAfter(dateRange.start, 'day') && d.isSameOrBefore(dateRange.end, 'day');
            });
        }

        // Initialize date range picker
        function initDateRangePicker() {
            $('#incident-date-range').daterangepicker({
                autoUpdateInput: false,
                locale: { cancelLabel: 'Clear' },
                opens: 'center',
                drops: 'up',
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
                parentEl: "body"
            });

            $('#incident-date-range').on('apply.daterangepicker', function(ev, picker) {
                dateRange = {
                    start: picker.startDate.startOf('day'),
                    end: picker.endDate.endOf('day')
                };
                $(this).val(dateRange.start.format('YYYY-MM-DD') + ' to ' + dateRange.end.format('YYYY-MM-DD'));
                $('#clear-date-range').removeClass('hidden');
                incidentArchiveTable.draw();
            });

            $('#incident-date-range, #clear-date-range').on('cancel.daterangepicker click', function(ev) {
                $('#incident-date-range').val('');
                $('#clear-date-range').addClass('hidden');
                dateRange = null;
                incidentArchiveTable.draw();
            });

            // Barangay filter
            $('#barangay-filter').on('change', function () {
                var val = $(this).val();
                incidentArchiveTable.column(2).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
            });

            // Clear all filters
            $('#clear-all-filters').on('click', function() {
                $('#incident-date-range').val('');
                $('#clear-date-range').addClass('hidden');
                dateRange = null;
                $('#barangay-filter').val('');
                $('#incident-type-filter2').val('');
                $('#link-status-filter').val('');
                incidentArchiveTable.column(0).search('', true, false);
                incidentArchiveTable.column(2).search('', true, false);
                incidentArchiveTable.column(3).search('', true, false);
                incidentArchiveTable.draw();
            });
        }

        // Link status filter
        $('#link-status-filter').on('change', function () {
            var val = $(this).val();
            incidentArchiveTable.draw(); // Just trigger redraw, actual filtering is done in the search function
        });

        // Custom filter for link status
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'archivedIncidents') return true;
            
            var linkStatus = $('#link-status-filter').val();
            if (!linkStatus) return true;
            
            var reportDetails = data[0]; // First column contains report details
            var isUnlinked = reportDetails.includes('Not associated with a report');
            
            if (linkStatus === 'linked') {
                return !isUnlinked;  // Show only linked reports
            } else if (linkStatus === 'unlinked') {
                return isUnlinked;   // Show only unlinked reports
            }
            
            return true;
        });

        $('#incident-type-filter2').on('change', function () {
            var val = $(this).val();
            // Incident type is part of the "Report Details" column (index 0)
            if (val) {
                incidentArchiveTable.column(0).search(val, true, false).draw();
            } else {
                incidentArchiveTable.column(0).search('', true, false).draw();
            }
        });

        // Move search and style it immediately after initialization
        setTimeout(function() {
            // Remove the custom filter container we added and use the caption instead
            $('.custom-filter-container').remove();
            
            // Style the search box and remove "Search:" text
            $('#content-incident .dataTables_filter').each(function() {
                var $input = $(this).find('input[type="search"]');
                
                // Save the original event handlers before modifying
                var inputEvents = $._data($input[0], "events");
                
                // Style the input
                $input.attr('placeholder', 'Search here...');
                $input.addClass('px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400');
                $input.css('width', '220px');
                
                // Remove "Search:" label text
                var $label = $(this).find('label');
                $label.empty().append($input);
                
                // Ensure search functionality works by manually binding to the input event
                $input.off('keyup search input').on('keyup search input', function() {
                    incidentArchiveTable.search(this.value).draw();
                });
            });

            // Initialize date range picker and barangay filter
            initDateRangePicker();
        }, 400);

        // fetchArchivedIncidents();

        const $incidentLabel = $('#archivedIncidents_filter label');
        const $incidentInput = $incidentLabel.find('input');
        $incidentLabel.parent().append($incidentInput);
        $incidentLabel.remove();
        $incidentInput.attr('placeholder', 'Search here...');
    });

    // let lastIncidentArchiveToken = '';
    
    // Function to fetch realtime archived incidents data
    // function fetchArchivedIncidents() {
    //     fetch(`../php/reportings/incidents/archive/fetch_archive_incident.php?token=${encodeURIComponent(lastIncidentArchiveToken)}`)
    //         .then(response => response.json())
    //         .then(data => {
    //             console.log('Archived incidents:', data.cache_status);
    //             // Only update if token changed (actual archive change)
    //             if (data.token && data.token !== lastIncidentArchiveToken) {
    //                 lastIncidentArchiveToken = data.token;
    //                 const currentPage = incidentArchiveTable.page();
    //                 incidentArchiveTable.clear();
    
    //                 if (data.incidents && Array.isArray(data.incidents) && data.incidents.length > 0) {
    //                     data.incidents.forEach(incident => {
    //                         const reportDetails = `#${incident.incident_id} - <b>${incident.linked_report}</b> - ${incident.incident_type}`;
    //                         incidentArchiveTable.row.add([
    //                             reportDetails,
    //                             incident.date,
    //                             incident.time,
    //                             incident.location,
    //                             incident.casualties,
    //                             incident.remarks,
    //                             `<div class="flex justify-center">
    //                                 <button class="text-blue-600 hover:text-blue-800" 
    //                                         onclick="restoreIncident(${incident.incident_id})">
    //                                     <i class="fas fa-undo"></i>
    //                                 </button>
    //                             </div>`
    //                         ]);
    //                     });
    //                 } 
    
    //                 // Update filters (incident type, etc.)
    //                 let incidentTypes = new Set();
    //                 if (data.incidents) {
    //                     data.incidents.forEach(incident => {
    //                         if (incident.incident_type) {
    //                             incidentTypes.add(incident.incident_type);
    //                         }
    //                     });
    //                 }
    //                 const $typeFilter = $('#incident-type-filter2');
    //                 const currentVal = $typeFilter.val();
    //                 $typeFilter.empty().append('<option value="">All Incident Types</option>');
    //                 Array.from(incidentTypes).sort((a, b) => 
    //                     a.toLowerCase().localeCompare(b.toLowerCase())
    //                 ).forEach(type => {
    //                     $typeFilter.append(`<option value="${type}">${type}</option>`);
    //                 });
    //                 $typeFilter.val(currentVal);
    
    //                 incidentArchiveTable.draw(false);
    //                 incidentArchiveTable.page(currentPage).draw('page');
    //             }
    
    //             // Continue long polling
    //             setTimeout(fetchArchivedIncidents, 2000);
    //         })
    //         .catch(error => {
    //             console.error('Error:', error);
    //             setTimeout(fetchArchivedIncidents, 3000);
    //         });
    // }

    // Function to restore an incident
    function restoreIncident(incidentId) {
        Swal.fire({
            title: 'Restore incident?',
            text: "This incident will be moved back to incidents.",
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
                formData.append('incident_id', incidentId);

                fetch('../php/reportings/incidents/archive/restore_incident.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Restored!',
                            text: 'The incident has been restored.',
                            confirmButtonColor: '#52b855',
                            timer: 1000
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to restore incident',
                            confirmButtonColor: '#d32f2f',
                            // timer: 1000
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while restoring the incident',
                        confirmButtonColor: '#d32f2f',
                        timer: 1000
                    });
                });
            }
        });
    }
</script>