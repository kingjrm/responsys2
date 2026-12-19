<div id="content-incident" class="tab-content hidden">
    <div class="overflow-x-auto">
        <!-- Post-Incidents Tale -->
        <table id="p-incidents" class="min-w-full divide-y divide-gray-300">
            <caption style="caption-side: top; text-align: left;">
                <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                    <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                    <input type="text" id="incident2-date-range" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                    <button id="clear-date-range2" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                    <select id="barangay-filter2" class="w-[145px] sm:w-[150px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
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
                        <option value="">All Incident Category</option>
                        <!-- Options will be added dynamically -->
                    </select>
                    <select id="link-status-filter" class="w-[120px] sm:w-[130px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Reports</option>
                        <option value="linked">Linked Reports</option>
                        <option value="unlinked">Unlinked Reports</option>
                    </select>
                    <button id="clear-all-filters2" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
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
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Response Action Taken</th>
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
    let incidentTable;
    let dateRange2 = null;

    $(document).ready(function () {
        incidentTable = new DataTable('#p-incidents', {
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
                                columns: [0, 1, 2, 3, 4, 5, 6], // Exclude Actions column (index 6)
                                stripHtml: true,
                                header: true,
                                footer: false,
                            },
                            customize: function(csv) {
                                return csv.split('\n')
                                    .filter(line => !line.trim().startsWith('Incidents'))
                                    .filter(line => !line.includes('Filter by'))
                                    .join('\n');
                            }
                        },
                        {
                            extend: 'excel',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4, 5, 6],
                                stripHtml: true,
                                header: true,
                                footer: false,
                            },
                            customize: function(xlsx) {
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                $('row', sheet).each(function () {
                                    if ($(this).text().includes('Incidents') || $(this).text().includes('Filter by')) {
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
                                    return $(this).text().trim() === 'Incidents';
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
                                        <div style="margin-top:70px;width:260px;position:relative;">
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
                },
            },
            pagingType: "full_numbers",
            "columnDefs": [
                { 
                    targets: [1, 4, 5, 6, 7], 
                    orderable: false 
                },
                {
                    "defaultContent": "-",
                    "targets": "_all"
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
                    targets: -1, // Target the actions column
                    className: 'text-center',
                }
            ],
            // data: [],
            order: [[0, 'desc']],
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
            initComplete: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
        });

        // Add skeletons
        setTimeout(function() {
            $('.dataTables_length label').addClass('skeleton-text');
            $('.dataTables_length select').addClass('skeleton-text');
            $('.dt-buttons span').addClass('skeleton-text');
            $('div.dataTables_filter input[type="search"]').addClass('skeleton-text');
        }, 10);

        // Custom filter for DataTables (Post-Incidents)
        if (!$.fn.dataTable.ext.search.some(f => f.name === 'postIncidentDateRangeFilter')) {
            $.fn.dataTable.ext.search.push(function postIncidentDateRangeFilter(settings, data, dataIndex) {
                // Only apply to the post-incidents table
                if (settings.nTable && settings.nTable.id !== 'p-incidents') return true;
                if (!dateRange2) return true;

                var dateTimeStr = data[1]; // Date & Time column index
                if (!dateTimeStr) return false;

                // Extract only the date part from the "Date & Time" column
                // Format: "Aug 14, 2025 01:45 PM" -> "Aug 14, 2025"
                var datePart = dateTimeStr.split(' ').slice(0, 3).join(' ');
                var d = moment(datePart, 'MMM DD, YYYY', true);
                if (!d.isValid()) return false;

                // Compare only the date (ignore time)
                return d.isSameOrAfter(dateRange2.start, 'day') && d.isSameOrBefore(dateRange2.end, 'day');
            });
        }

        // Initialize date range picker
        function initDateRangePicker() {
            $('#incident2-date-range').daterangepicker({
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
                parentEl: "body"
            });

            $('#incident2-date-range').on('apply.daterangepicker', function(ev, picker) {
                dateRange2 = {
                    start: picker.startDate.startOf('day'),
                    end: picker.endDate.endOf('day')
                };
                $(this).val(dateRange2.start.format('YYYY-MM-DD') + ' to ' + dateRange2.end.format('YYYY-MM-DD'));
                $('#clear-date-range2').removeClass('hidden');
                incidentTable.draw();
            });

            $('#incident2-date-range, #clear-date-range2').on('cancel.daterangepicker click', function(ev) {
                $('#incident2-date-range').val('');
                $('#clear-date-range2').addClass('hidden');
                dateRange2 = null;
                incidentTable.draw();
            });

            // Barangay filter
            $('#barangay-filter2').on('change', function () {
                var val = $(this).val();
                incidentTable.column(2).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
            });

            // Clear all filters
            $('#clear-all-filters2').on('click', function() {
                $('#incident2-date-range').val('');
                $('#clear-date-range2').addClass('hidden');
                dateRange2 = null;
                $('#barangay-filter2').val('');
                $('#incident-type-filter2').val('');
                $('#link-status-filter').val('');
                incidentTable.column(0).search('', true, false);
                incidentTable.column(2).search('', true, false);
                incidentTable.column(3).search('', true, false);
                incidentTable.draw();
            });
        }

        // Link status filter
        $('#link-status-filter').on('change', function () {
            var val = $(this).val();
            incidentTable.draw(); // Just trigger redraw, actual filtering is done in the search function
        });

        // Custom filter for link status
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'p-incidents') return true;
            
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
                incidentTable.column(0).search(val, true, false).draw();
            } else {
                incidentTable.column(0).search('', true, false).draw();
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
                    incidentTable.search(this.value).draw();
                });
            });

            // Initialize date range picker and barangay filter
            initDateRangePicker();
        }, 400);

        fetchIncidentReports();
    });

    function toggleActionMenu(btn) {
        // Close other open menus
        document.querySelectorAll('.action-menu-dropdown').forEach(menu => {
            if (menu !== btn.nextElementSibling) menu.classList.add('hidden');
        });
        btn.nextElementSibling.classList.toggle('hidden');
    }
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.action-menu-container')) {
            document.querySelectorAll('.action-menu-dropdown').forEach(menu => menu.classList.add('hidden'));
        }
    });

    let lastIncidentToken = '';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Function to fetch realtime data
    function fetchIncidentReports() {
        fetch('../php/reportings/incidents/fetch_incidents.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token: lastIncidentToken })
        })
            .then((response) => {
                if (!response.ok) throw new Error("Network response was not ok");
                return response.json();
            })
            .then(data => {
                console.log('Fetched incident:', data.cache_status);
                if (data.token && data.token !== lastIncidentToken) {
                    lastIncidentToken = data.token;
                    const currentPage = incidentTable.page();
                    
                    // Check if data has changed
                    const currentData = incidentTable.data().toArray();
                    let hasChanges = currentData.length !== data.length;
        
                    if (!hasChanges) {
                        data.incidents.forEach((incident, index) => {
                            const current = currentData[index];
                            if (current && (
                                $(current[9]).data('incident-id') !== incident.incident_id ||
                                current[0] !== `#${incident.incident_id} - ${incident.linked_report} - ${incident.incident_type}` ||
                                // current[1] !== incident.incident_type ||
                                current[1] !== incident.date + " " + incident.time ||
                                // current[2] !== incident.time ||
                                current[2] !== incident.location ||
                                current[3] !== incident.casualties ||
                                current[4] !== incident.damage_assessment ||
                                current[5] !== incident.action_taken ||
                                current[6] !== incident.remarks
                            )) {
                                hasChanges = true;
                            }
                        });
                    }
        
                    if (hasChanges) {
                        incidentTable.clear();
                        data.incidents.forEach(incident => {
                            // Format the date properly for both display and filtering
                            let date = new Date(incident.date);
                            let monthYear = date.toLocaleString('default', { month: 'long', year: 'numeric' });

                            const reportDetails = `Incident <span>#${incident.incident_id}
                                                    </span>: <span style="font-weight:500;">${escapeHtml(incident.incident_type)}</span> 
                                                    (<span style="color:#666;font-style:italic;">${incident.linked_report}</span>)`;
                                                                                        
                            incidentTable.row.add([
                                reportDetails,
                                // incident.incident_type,
                                incident.date && incident.time
                                    ? `${moment(incident.date + ' ' + incident.time, ['YYYY-MM-DD HH:mm', 'YYYY-MM-DD hh:mm A']).format('MMM DD, YYYY hh:mm A')}`
                                    : '',
                                // `<td class='!py-3 !px-4'>${incident.date}</td>`,
                                escapeHtml(incident.location),
                                incident.casualties,
                                `<div class="scrollable-cell">${escapeHtml(incident.damage_assessment ? incident.damage_assessment : "No damage assessment")}</div>`,
                                `<div class="scrollable-cell">${escapeHtml(incident.action_taken ? incident.action_taken : "No action taken")}</div>`,
                                `<div class="scrollable-cell">${escapeHtml(incident.remarks ? incident.remarks : "")}</div>`,
                                `<div class="relative action-menu-container flex justify-center">
                                    <button type="button" class="action-menu-btn flex items-center justify-center w-8 h-8 rounded-full hover:bg-gray-100 focus:outline-none" onclick="toggleActionMenu(this)">
                                        <svg class="w-5 h-5 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                            <circle cx="10" cy="4" r="1.5"/>
                                            <circle cx="10" cy="10" r="1.5"/>
                                            <circle cx="10" cy="16" r="1.5"/>
                                        </svg>
                                    </button>
                                    <div class="action-menu-dropdown hidden absolute right-0 z-50 w-48 bg-white border border-gray-200 rounded-xl shadow-lg left-0 -translate-x-full">
                                        <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="editIncident(${incident.incident_id})">
                                            <i class="fas fa-pencil-alt w-3 mr-3"></i> Edit
                                        </button>
                                        ${incident.latitude && incident.longitude ?
                                        `<button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="viewIncidentLocation(${incident.incident_id}, ${incident.latitude}, ${incident.longitude})">
                                            <i class="fas fa-eye w-3 mr-3"></i> View in Map
                                        </button>` : ''}
                                        <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="printIncident(${incident.incident_id})">
                                            <i class="fas fa-print w-3 mr-3"></i> Print
                                        </button>
                                        <div class="border-t my-1"></div>
                                        <button class="w-full text-left px-4 py-2 text-red-600 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="archiveIncident(${incident.incident_id})">
                                            <i class="fas fa-archive w-3 mr-3"></i> Archive
                                        </button>
                                    </div>
                                </div>`
                                // `<div class="flex items-center justify-center space-x-2">
                                //     <button class="text-blue-600 hover:text-blue-800" 
                                //             onclick="editIncident(${incident.incident_id})" 
                                //             title="Edit">
                                //         <i class="fas fa-pencil"></i>
                                //     </button>
                                //     <span class="text-gray-300">|</span>
                                //     <button class="text-red-600 hover:text-red-800" 
                                //             onclick="archiveIncident(${incident.incident_id})" 
                                //             title="Archive">
                                //         <i class="fas fa-archive"></i>
                                //     </button>
                                //     ${incident.latitude && incident.longitude ? `
                                //         <span class="text-gray-300">|</span>
                                //         <button class="text-blue-600 hover:text-blue-800" 
                                //                 onclick="viewIncidentLocation(${incident.incident_id}, ${incident.latitude}, ${incident.longitude})" 
                                //                 title="View Location">
                                //             <i class="fas fa-eye"></i>
                                //         </button>` : ''}
                                //     <span class="text-gray-300">|</span>
                                //     <button class="text-indigo-600 hover:text-indigo-800"
                                //             onclick="printIncident(${incident.incident_id})"
                                //             title="Print Incident">
                                //         <i class="fas fa-print"></i>
                                //     </button>
                                // </div>`
                            ]);
                        });

                        let incidentTypes = new Set();
                        data.incidents.forEach(incident => {
                            if (incident.incident_type) {
                                incidentTypes.add(incident.incident_type);
                            }
                        });

                        // Populate the incident type filter dropdown
                        const $typeFilter = $('#incident-type-filter2');
                        const currentVal = $typeFilter.val();
                        
                        // Clear and add default option
                        $typeFilter.empty().append('<option value="">All Incident Category</option>');
                        
                        // Sort incident types alphabetically and add them
                        Array.from(incidentTypes).sort((a, b) => 
                            a.toLowerCase().localeCompare(b.toLowerCase())
                        ).forEach(type => {
                            $typeFilter.append(`<option value="${escapeHtml(type)}">${escapeHtml(type)}</option>`);
                        });
                        
                        // Restore previous selection if it exists
                        $typeFilter.val(currentVal);

                        incidentTable.draw(false);
                        incidentTable.page(currentPage).draw('page');

                        // Update the Date filter options here since it's dynamic
                        incidentTable.columns(1).every(function () {
                            const column = this;
                            const select = $(column.header()).find('select');
                            if (select.length === 0) return;

                            const dates = new Set();
                            column.nodes().each(function(cell) {
                                const raw = $(cell).text().trim();
                                const date = new Date(raw);
                                if (!isNaN(date)) {
                                    const monthYear = date.toLocaleString('default', { month: 'long', year: 'numeric' });
                                    dates.add(monthYear);
                                }
                            });

                            const currentVal = select.val();
                            select.empty().append('<option value="">All Dates</option>');
                            Array.from(dates).sort().forEach(function(d) {
                                select.append('<option value="' + d + '">' + d + '</option>');
                            });
                            select.val(currentVal);
                        });
                    }
        
                }
                
                // Continue polling
                setTimeout(fetchIncidentReports, 2000);
            })
            .catch(error => {
                console.error('Error:', error);
                setTimeout(fetchIncidentReports, 3000);
            });
    }

    // Funtion to archive an incident
    function archiveIncident(incidentId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This incident report will be moved to archives. You can restore it later.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#52b855',
            cancelButtonColor: '#e5e7eb',
            confirmButtonText: 'Yes, archive it!',
            customClass: {
                cancelButton: 'text-gray-400'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('incident_id', incidentId);
    
                fetch('../php/reportings/incidents/archive/archive_incident.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Archived!',
                            text: 'The incident report has been moved to archives.',
                            confirmButtonColor: '#52b855',
                            timer: 1000,
                        }).then(() => {
                            fetchResolvedReportIds().then(() => {
                                updateFollowUpButtons(resolvedReportIds);
                            });
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to archive incident report',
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
                        text: 'An error occurred while archiving the incident report',
                        confirmButtonColor: '#d32f2f',
                        timer: 1000
                    });
                });
            }
        });
    }

    // Function to open the modal for editing an incident report
    function editIncident(incidentId) {
        // Change modal title to indicate editing
        document.querySelector('#createReportModal h2').textContent = 'Edit Incident Report';
        document.getElementById('submitReportBtn').textContent = 'Update Report';
    
        // Fetch incident details
        fetch(`../php/reportings/incidents/get_incident.php?id=${incidentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    openCreateReportModal(true, data.incident);
                    
                    // When entering edit mode (e.g., in editIncident function)
                    sessionStorage.setItem('originalLinkedReportId', data.incident.report_id || "");

                    // Pre-fill the form with incident details
                    document.getElementById('incident_type').value = data.incident.incident_type;
                    
                    // Handle the report selection first
                    const reportSelect = document.getElementById('report_id');
                    
                    // Clear existing options and add the default "Select a resolved report" option
                    reportSelect.innerHTML = '<option value="">Select a resolved report</option>';
                    
                    // If there's a linked report, add it as an option and select it
                    if (data.incident.report_id) {
                        const option = document.createElement('option');
                        option.value = data.incident.report_id;
                        option.textContent = `Report #${data.incident.report_id}`;
                        reportSelect.appendChild(option);
                        reportSelect.value = data.incident.report_id;
                    }

                    // Incident Type logic
                    const predefinedTypes = [
                        "Earthquake", "Fire", "Flood", "Landslide", "Road Accident"
                    ];
                    if (predefinedTypes.includes(data.incident.incident_type)) {
                        $('#incident_type').val(data.incident.incident_type).trigger('change');
                        $('#incident_type_other').addClass('hidden').val('');
                    } else {
                        $('#incident_type').val('Other').trigger('change');
                        $('#incident_type_other').removeClass('hidden').val(data.incident.incident_type);
                    }
                    
                    // Then populate other resolved reports
                    // fetch('../php/reportings/incidents/fetch_resolved_reports.php')
                    //     .then(response => response.json())
                    //     .then(reportData => {
                    //         if (reportData.success) {
                    //             reportData.reports.forEach(report => {
                    //                 if (report.report_id !== data.incident.report_id) {
                    //                     const option = document.createElement('option');
                    //                     option.value = report.report_id;
                    //                     option.textContent = `Report #${report.report_id}`;
                    //                     reportSelect.appendChild(option);
                    //                 }
                    //             });
                    //         }
                    //     });
                    document.getElementById('date').value = data.incident.date;
                    document.getElementById('time').value = data.incident.time;
                    document.getElementById('latitude').value = data.incident.latitude;
                    document.getElementById('longitude').value = data.incident.longitude;
                    document.getElementById('location').value = data.incident.location;
                    document.getElementById('casualties').value = data.incident.casualties;
                    document.getElementById('damage_assessment').value = data.incident.damage_assessment ? data.incident.damage_assessment : "No damage assessment";
                    document.getElementById('action_taken').value = data.incident.action_taken ? data.incident.action_taken : "No action taken";
                    document.getElementById('remarks').value = data.incident.remarks ? data.incident.remarks : "No remarks";
                    // Add hidden input for incident_id
                    let hiddenIdInput = document.getElementById('incident_id');
                    if (!hiddenIdInput) {
                        hiddenIdInput = document.createElement('input');
                        hiddenIdInput.type = 'hidden';
                        hiddenIdInput.id = 'incident_id';
                        hiddenIdInput.name = 'incident_id';
                        document.getElementById('createReportForm').appendChild(hiddenIdInput);
                    }
                    hiddenIdInput.value = incidentId;
    
                    // Open modal without resetting
                    openCreateReportModal(true);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to fetch incident details',
                        timer: 1500
                    });
                }
            });
    }
    
    function viewIncidentLocation(incidentId, lat, lng) {
        // Store the incident details in sessionStorage
        const locationData = {
            id: incidentId,
            lat: lat,
            lng: lng,
            type: 'post-incident'  // To differentiate from regular incidents
        };
        sessionStorage.setItem('viewLocation', JSON.stringify(locationData));
        sessionStorage.setItem('startingLocationView', 'true');
        
        // Redirect to the map
        window.location.href = 'incident_map.php?view=location';
    }

    function printIncident(incidentId) {
        fetch(`../php/reportings/incidents/get_incident.php?id=${incidentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const incident = data.incident;
    
                    // Format date and time
                    const formattedDate = incident.date
                        ? moment(incident.date, 'YYYY-MM-DD').format('MMMM D, YYYY')
                        : '';
                    const formattedTime = incident.time
                        ? moment(incident.time, ['HH:mm:ss', 'HH:mm', 'h:mm A']).format('h:mm A')
                        : '';
    
                    let preparedBy = '';
                    <?php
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
                    ?>
                    preparedBy = <?php echo json_encode($fullName); ?>;
    
                    let position = <?php
                        $position = '';
                        if (isset($_SESSION['position'])) {
                            $position = $_SESSION['position'];
                        }
                        echo json_encode($position);
                    ?>;
    
                    const content = `
                        <!-- Background Image (weaker opacity) -->
                        <div style="position:fixed;top:53%;left:50%;transform:translate(-50%,-50%);width:75vw;height:75vh;z-index:0;opacity:0.09;pointer-events:none;background:url('../images/body-bg.jpg') center center no-repeat;background-size:contain;"></div>
                    
                        <!-- HEADER -->
                        <div style="width:100%;padding:20px;margin-bottom:18px;z-index:1;position:relative;">
                            <div style="display:flex;align-items:center;justify-content:space-between;width:100%;">
                                <div style="display:flex;flex-direction:column;align-items:center;">
                                    <img src="../images/bagong-pilipinas.png" style="height:130px;width:130px;">
                                </div>
                                <img src="../images/batangas-logo.png" style="height:130px;width:130px;margin-left:24px;">
                                <div style="text-align:center;flex:1;display:flex;flex-direction:column;justify-content:center;">
                                    <div style="font-size:18px;">Republic of the Philippines</div>
                                    <div style="font-size:16px;">Province of Batangas</div>
                                    <div style="font-size:18px;font-weight:700;margin-top:4px;">MUNICIPALITY OF PADRE GARCIA</div>
                                    <div style="font-size:20px;font-weight:800;margin-top:4px;">OFFICE OF THE MUNICIPAL MAYOR</div>
                                </div>
                                <img src="../images/pg_logo.png" style="height:130px;width:130px;margin-left:24px;">
                            </div>
                            <hr style="margin:18px 0 0 0;border:2.5px solid #222;">
                        </div>

                        <div style="max-width:900px;margin:0 60px;">
                            <table style="width:100%;font-size:16px; border-collapse:collapse;">
                                <tr>
                                    <td style="font-weight:bold;font-size:18px;padding-bottom:24px;letter-spacing:0.5px;text-align:center;" colspan="2">
                                        ${incident.incident_type || ''}${incident.location ? ' in ' + incident.location : ''}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px;"><span style="font-weight:600;">Date: </span>${formattedDate}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px;"><span style="font-weight:600;">Time: </span>${formattedTime}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px;"><span style="font-weight:600;">Location: </span>${incident.location || 'Not specified'}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px;"><span style="font-weight:600;">Casualties: </span>${(incident.casualties !== null && incident.casualties !== undefined) ? incident.casualties : ''}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px;"><span style="font-weight:600;">Damage Assessment: </span>${incident.damage_assessment || 'No damage assessment'}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px;"><span style="font-weight:600;">Response Action Taken: </span>${incident.action_taken || 'No action taken'}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px;"><span style="font-weight:600;">Remarks: </span>${incident.remarks || 'No remarks'}</td>
                                </tr>
                            </table>
                        </div>
                    
                        <div style="max-width:900px;margin:35px 70px 0 70px;">
                            <div style="font-size:17px;font-weight:600;text-align:left;">Prepared by:</div>
                            <div style="margin-top:50px;width:260px;position:relative;">
                                <div style="font-size:16px;font-weight:500;text-align:left;margin-top:12px;">
                                    <span>${preparedBy}</span> <br>
                                    <span style="font-size: 14px !important; color: #444 !important; font-weight: normal !important;">${position}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div style="position:fixed;bottom:0;left:0;width:100%;margin:0;padding:0;">
                            <img src="../images/footer.jpg"
                                style="display:block;width:100%;height:auto;margin:0;padding:0;border:none;max-height:160px;">
                        </div>

                    `;
    
                    const printWin = window.open('', '', 'width=1000,height=800');
                    printWin.document.write(`
                        <html>
                            <head>
                                <title>Print Incident Report</title>
                                <link rel="stylesheet" href="../css/tailwind/output.css">
                            </head>
                            <body style="font-family: Arial, sans-serif; background: #fff; margin: 0; padding: 0;">
                                ${content}
                                <script>
                                    window.onload = function() {
                                        window.print();
                                    };
                                    window.onafterprint = function() {
                                        window.close();
                                    };
                                <\/script>
                            </body>
                        </html>
                    `);
                    printWin.document.close();
                }
            });
    }

    $(document).ready(function () {
        // fetchIncidentReports();
        // Extract the input from the label
        const $label = $('div.dataTables_filter label');
        const $input = $label.find('input');

        // Append input outside of label and remove label
        $label.parent().append($input);
        $label.remove();

        // Set placeholder text
        $input.attr('placeholder', 'Search here...');
    });
</script>