<div id="content-report" class="tab-content hidden">
    <h2 class="text-xl font-semibold mb-4">Report Archives</h2>
    <!-- Report Archives Table -->
    <div class="overflow-x-auto bg-white rounded-lg">
        <table id="archivedReports" class="min-w-full divide-y divide-gray-300">
            <caption style="caption-side: top; text-align: left;">
                <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                    <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                    <input type="text" id="report-date-range" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                    <button id="clear-date-range-report" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                    <select id="barangay-filter-report" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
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
                    <select id="incident-type-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text" style="margin-left:8px;">
                        <option value="">All Incident Types</option>
                    </select>
                    <select id="status-filter-report" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="False">False</option>
                        <option value="Resolved">Resolved</option>
                    </select>
                    <button id="clear-all-filters-report" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                </div>
            </caption> 
            
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-xs text-gray-500 tracking-wider" style="max-width: 30px !important;">Report ID</th>
                    <th class="text-xs text-gray-500 tracking-wider">Reporter Details</th>
                    <th class="text-xs text-gray-500 tracking-wider">Incident Type</th>
                    <th class="text-xs text-gray-500 tracking-wider">Description</th>
                    <th class="text-xs text-gray-500 tracking-wider">Date & Time</th>
                    <th class="text-xs text-gray-500 tracking-wider">Barangay</th>
                    <th class="text-xs text-gray-500 tracking-wider">Status</th>
                    <th class="text-xs text-gray-500 tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="text-sm bg-white divide-y divide-gray-300">
            </tbody>
        </table>
    </div>
</div>

<script>
    let reportArchiveTable;
    
    $(document).ready(function () {
        reportArchiveTable = new DataTable('#archivedReports', {
            dom: '<"top"lBf>rt<"bottom"ip><"clear">', // Keeps your current structure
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
                                columns: [0, 1, 2, 3, 4, 5, 6], // Exclude Actions column (index 6)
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
                                columns: [0, 1, 2, 3, 4, 5, 6], // Exclude Actions column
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
                                columns: [0, 1, 2, 3, 4, 5, 6], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 6) {
                                            const select = $(node).find('select');
                                            return select.length ? select.val() : data;
                                        }
                                        return data;
                                    },
                                    header: function(data, columnIdx) {
                                        return columnIdx === 6 ? 'Status' : data;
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
                                            .scrollable-cell {
                                                max-height: none !important;
                                                overflow: visible !important;
                                                white-space: pre-wrap !important;
                                            }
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
                    "first": "<<",   // Use << for first page
                    "previous": "<", // Use < for previous page
                    "next": ">",     // Use > for next page
                    "last": ">>"     // Use >> for last page
                },
            },
            pagingType: "full_numbers",
            "columnDefs": [
                {
                    "defaultContent": "-",
                    "targets": "_all"
                },
                { "orderable": false, "targets": [1, 3, 4, 6] },
                {
                    targets: -1, // Target the actions column (last column)
                    className: 'text-center',
                }
            ],
            data: [],
            order: [[0, 'desc']],
            columns: [
                { title: "<span class='skeleton-text'>Report ID</span>" },
                { title: "<span class='skeleton-text'>Reporter Details</span>" },
                { title: "<span class='skeleton-text'>Incident Type</span>" },
                { title: "<span class='skeleton-text'>Description</span>" },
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
                { title: "<span class='skeleton-text'>Barangay</span>" },
                { 
                    title: "<span class='skeleton-text'>Status</span>",
                    render: function (data, type, row) {
                        if (type === 'filter' || type === 'sort') {
                            // Use text content only
                            const div = document.createElement('div');
                            div.innerHTML = data;
                            return div.textContent.trim().toLowerCase(); // Return lowercase text for consistency
                        }
                        return data;
                    }

                },
                { title: "<span class='skeleton-text'>Actions</span>", orderable: false },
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
            $('div.dataTables_info').addClass('skeleton-text');
        }, 10);

        // --- Date Range Filtering for DataTables ---
        let reportDateRange = null;

        // Initialize daterangepicker
        $('#report-date-range').daterangepicker({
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
        $('#report-date-range').on('apply.daterangepicker', function(ev, picker) {
            reportDateRange = {
                start: picker.startDate.startOf('day'),
                end: picker.endDate.endOf('day')
            };
            $(this).val(reportDateRange.start.format('YYYY-MM-DD') + ' to ' + reportDateRange.end.format('YYYY-MM-DD'));
            $('#clear-date-range-report').removeClass('hidden');
            if (typeof reportArchiveTable !== 'undefined') reportArchiveTable.draw();
        });

        // Custom filter for DataTables
        $.fn.dataTable.ext.search.push(function incidentDateRangeFilter(settings, data, dataIndex) {
            if (!settings.nTable || settings.nTable.id !== 'archivedReports') return true; // <-- FIXED
            if (!reportDateRange) return true;
        
            var dateTimeStr = data[4];
            var datePart = dateTimeStr.split(' ')[0] + ' ' + dateTimeStr.split(' ')[1] + ' ' + dateTimeStr.split(' ')[2];
            var d = moment(datePart, 'MMM DD, YYYY', true);
            if (!d.isValid()) return false;
        
            return d.isBetween(reportDateRange.start, reportDateRange.end, null, '[]');
        });

        // Clear filter
        $('#report-date-range, #clear-date-range-report').on('cancel.daterangepicker click', function(ev) {
            $('#report-date-range').val('');
            $('#clear-date-range-report').addClass('hidden');
            reportDateRange = null;
            if (typeof reportArchiveTable !== 'undefined') reportArchiveTable.draw();
        });

        $('#incident-type-filter').on('change', function () {
            var val = $(this).val();
            if (typeof reportArchiveTable !== 'undefined') {
                reportArchiveTable.column(2).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
            }
        });

        // Barangay filter logic
        $('#barangay-filter-report').on('change', function () {
            var val = $(this).val();
            if (typeof reportArchiveTable !== 'undefined') {
                reportArchiveTable.column(5).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
            }
        });

        // Status filter logic
        $('#status-filter-report').on('change', function () {
            var val = $(this).val();
            if (typeof reportArchiveTable !== 'undefined') {
                reportArchiveTable.column(6).search(val ? val : '', true, false).draw();
            }
        });

        // Clear all filters
        $('#clear-all-filters-report').on('click', function() {
            $('#report-date-range').val('');
            $('#clear-date-range-report').addClass('hidden');
            reportDateRange = null;

            $('#incident-type-filter').val('');
            $('#barangay-filter-report').val('');
            $('#status-filter-report').val('');

            if (typeof reportArchiveTable !== 'undefined') {
                reportArchiveTable.column(2).search('', true, false);
                reportArchiveTable.column(5).search('', true, false);
                reportArchiveTable.column(6).search('', true, false);
                reportArchiveTable.draw();
            }
        });

        const $reportLabel = $('#archivedReports_filter label');
        const $reportInput = $reportLabel.find('input');
        $reportLabel.parent().append($reportInput);
        $reportLabel.remove();
        $reportInput.attr('placeholder', 'Search here...');
    });

    function restoreReport(reportId) {
        Swal.fire({
            title: 'Restore report?',
            text: "This report will be moved back to active reports.",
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
                formData.append('report_id', reportId);
    
                fetch('../php/reportings/archive/restore_report.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Restored!',
                            text: 'The report has been restored.',
                            confirmButtonColor: '#52b855',
                            timer: 1000
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to restore report',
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
                        text: 'An error occurred while restoring the report',
                        confirmButtonColor: '#d32f2f',
                        timer: 1000
                    });
                });
            }
        });
    }
</script>