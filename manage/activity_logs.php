<div id="content-activity" class="tab-content hidden">
    <h2 class="text-xl font-semibold mb-4">Activity Logs</h2>
    <!-- Activity Logs Table -->
    <div class="overflow-x-auto bg-white rounded-lg">
        <table id="activityLogs" class="min-w-full divide-y divide-gray-300">
            <!-- Filter Toolbar -->
            <caption style="caption-side: top; text-align: left;" id="activity-logs-toolbar">
                <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                    <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                    <input type="text" id="activity-date-range" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                    <button id="clear-activity-date-range" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                    <select id="activity-profile-name-filter" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All User</option>
                        <!-- Populated dynamically -->
                    </select>
                    <select id="activity-action-filter" class="w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Actions</option>
                        <!-- Populated dynamically -->
                    </select>
                    <select id="activity-account-type-filter" class="w-[160px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Account Types</option>
                        <option value="MDRRMO Account">MDRRMO Account</option>
                        <option value="Barangay Account">Barangay Account</option>
                        <option value="Citizen Account">Citizen Account</option>
                    </select>
                    <button id="clear-all-filters-activity" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                </div>
            </caption>

            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider" style="max-width: 20px !important;">Log ID</th>
                    <th scope="col" class="profile-column text-xs text-left text-gray-500 tracking-wider" style="display: none;">User</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Action</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Details</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Date</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Time</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-300 text-sm">
            </tbody>
        </table>
    </div>
</div>

<!-- DataTable Initialization Script -->
<script>
    // Function to convert time into '1 minute ago', '1 hour ago', etc. 
    function timeAgo(dateString) {
        const now = new Date();
        const then = new Date(dateString);
        const diff = Math.floor((now - then) / 1000); // in seconds

        if (diff < 60) return `${diff}s ago`;
        if (diff < 3600) return `${Math.floor(diff / 60)} min${diff >= 120 ? 's' : ''} ago`;
        if (diff < 86400) return `${Math.floor(diff / 3600)} hour${diff >= 7200 ? 's' : ''} ago`;
        if (diff < 172800) return `Yesterday`;
        if (diff < 2592000) return `${Math.floor(diff / 86400)} day${diff >= 172800 ? 's' : ''} ago`;
        if (diff < 31536000) return `${Math.floor(diff / 2592000)} month${diff >= 5184000 ? 's' : ''} ago`;
        return `${Math.floor(diff / 31536000)} year${diff >= 63072000 ? 's' : ''} ago`;
    }

    let activityTable;
    let activityDateRange = null;
    let rawLogs = [];
    let userRole = '<?php echo $_SESSION['role']; ?>';
    const profileNameCol = userRole === 'admin' ? 1 : null;
    const actionCol = userRole === 'admin' ? 2 : 2;
    
    $(document).ready(function () {
        // Show/hide profile column based on role
        if (userRole === 'admin') {
            $('.profile-column').show();
        }

        // Initialize DataTable for Activity Logs
        activityTable = $('#activityLogs').DataTable({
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
                                columns: userRole === 'admin' ? [0, 1, 2, 3, 4, 5] : [0, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (userRole === 'admin' && column === 1) {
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
                                    .filter(line => !line.trim().startsWith('Settings'))
                                    .filter(line => !line.includes('Filter by'))
                                    .join('\n');
                            }
                        },
                        {
                            extend: 'excel',
                            exportOptions: {
                                columns: userRole === 'admin' ? [0, 1, 2, 3, 4, 5] : [0, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (userRole === 'admin' && column === 1) {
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
                                columns: userRole === 'admin' ? [0, 1, 2, 3, 4, 5] : [0, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // User column (admin only, index 1) - include image and name for print
                                        if (userRole === 'admin' && column === 1) {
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
                },
            },
            pagingType: "full_numbers",
            "columnDefs": [
                { "defaultContent": "-", "targets": "_all" },
                {
                    visible: userRole === 'admin',
                    targets: 1 // Profile & Name column
                },
                {
                    targets: [3, 4, 5], orderable: false // Disable sorting for role and status columns
                }
            ],
            order: [[0, 'desc']],
            columns: [
                { title: "<span class='skeleton-text'>Log ID</span>" },
                {
                    title: "<span class='skeleton-text'>User</span>",
                    render: function(data, type, row) {
                        if (type === 'filter' || type === 'sort') {
                            // Extract just the name for filtering/sorting
                            const match = data.match(/<span>(.*?)<\/span>/);
                            return match ? match[1] : '';
                        }
                        // Return full HTML for display
                        return data;
                    }
                },
                { title: "<span class='skeleton-text'>Action</span>" },
                { title: "<span class='skeleton-text'>Details</span>" },
                { 
                    title: "<span class='skeleton-text'>Date</span>",
                    // render: function(data, type, row) {
                    //     if (type === 'display') {
                    //         // For display, keep original format
                    //         return data;
                    //     }
                    //     // For filtering, convert to Month Year format
                    //     let date = new Date(data);
                    //     return date.toLocaleString('default', { month: 'long', year: 'numeric' });
                    // }
                },
                { title: "<span class='skeleton-text'>Time</span>" },
                { title: "Account Type", visible: false }
            ],
            initComplete: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
        });
    
        // Custom filter for date range
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'activityLogs') return true;
            if (!activityDateRange) return true;
            var dateStr = data[4]; // Date column
            var d = moment(dateStr, 'YYYY-MM-DD', true);
            if (!d.isValid()) d = moment(dateStr);
            if (!d.isValid()) return false;
            return d.isBetween(activityDateRange.start, activityDateRange.end, null, '[]');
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
    
        // Fetch and update activity logs table
        function fetchActivityLogs() {
            fetch('../php/account/fetch_activity_logs.php')
                .then(response => response.json())
                .then(data => {
                    console.log('Activity Logs:', data.cache_status);
                    rawLogs = data.logs || [];
                    updateActivityTable();
                    // setTimeout(fetchActivityLogs, 1000);
                })
                .catch(error => {
                    console.error('Error:', error);
                    setTimeout(fetchActivityLogs, 3000);
                });
        }
        
        fetchActivityLogs();
    
        // Update table based on filters
        function updateActivityTable() {
            activityTable.clear();
            rawLogs.forEach(log => {
                // Format time to 12-hour with AM/PM
                let formattedTime = '-';
                if (escapeHtml(log.date) && log.time) {
                    // Combine date and time for timeAgo
                    formattedTime = timeAgo(`${log.date} ${log.time}`);
                }
                activityTable.row.add([
                    log.log_id,
                    userRole === 'admin'
                        ? `<div class="flex items-center gap-2">
                                <img src="../${escapeHtml(log.profile_pic ? log.profile_pic : '../images/profile_pics/default.webp')}"
                                    alt="Profile" class="w-7 h-7 rounded-full object-cover border border-gray-300">
                                <span>${escapeHtml(log.full_name || '-')}</span>
                        </div>`
                        : '-',                    
                    escapeHtml(log.action),
                    escapeHtml(log.details),
                    escapeHtml(log.date),
                    formattedTime,
                    escapeHtml(log.account_type || '')
                ]);
            });
            activityTable.draw(false);
            populateFilters();
        }
    
        // Populate Profile & Name and Action filters from table data
        function populateFilters() {
            // Profile & Name filter (admin only)
            const $profileNameFilter = $('#activity-profile-name-filter');
            if (userRole === 'admin') {
                const prevProfileName = $profileNameFilter.val();
                $profileNameFilter.empty().append('<option value="">All User</option>');
                let names = new Set();
                rawLogs.forEach(log => {
                    if (log.full_name) names.add(log.full_name);
                });
                Array.from(names).sort().forEach(val => {
                    $profileNameFilter.append(`<option value="${escapeHtml(val)}">${escapeHtml(val)}</option>`);
                });
                $profileNameFilter.val(prevProfileName);
                $profileNameFilter.prop('disabled', false).show();
            } else {
                $profileNameFilter.empty().append('<option value="">N/A</option>');
                $profileNameFilter.prop('disabled', true).hide();
            }
    
            // Action filter
            const $actionFilter = $('#activity-action-filter');
            const prevAction = $actionFilter.val();
            $actionFilter.empty().append('<option value="">All Actions</option>');
            let actions = new Set();
            rawLogs.forEach(log => {
                if (log.action) actions.add(log.action.trim());
            });
            Array.from(actions).sort().forEach(val => {
                $actionFilter.append(`<option value="${escapeHtml(val)}">${escapeHtml(val)}</option>`);
            });
            $actionFilter.val(prevAction);
        }
    
        // Date range filtering
        $('#activity-date-range').daterangepicker({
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
    
        $('#activity-date-range').on('apply.daterangepicker', function(ev, picker) {
            activityDateRange = {
                start: picker.startDate.startOf('day'),
                end: picker.endDate.endOf('day')
            };
            $(this).val(activityDateRange.start.format('YYYY-MM-DD') + ' to ' + activityDateRange.end.format('YYYY-MM-DD'));
            $('#clear-activity-date-range').removeClass('hidden');
            activityTable.draw();
        });
    
        $('#activity-date-range, #clear-activity-date-range').on('cancel.daterangepicker click', function(ev) {
            $('#activity-date-range').val('');
            $('#clear-activity-date-range').addClass('hidden');
            activityDateRange = null;
            activityTable.draw();
        });
    
        // Profile & Name filter (admin only)
        $('#activity-profile-name-filter').on('change', function () {
            if (userRole === 'admin') {
                activityTable.column(profileNameCol).search(this.value ? '^' + $.fn.dataTable.util.escapeRegex(this.value) + '$' : '', true, false).draw();
            }
        });
    
        // Action filter
        $('#activity-action-filter').on('change', function () {
            activityTable.column(actionCol).search(this.value ? '^' + $.fn.dataTable.util.escapeRegex(this.value) + '$' : '', true, false).draw();
        });

        // Account Type filter
        $('#activity-account-type-filter').on('change', function () {
            var val = $(this).val();
            if (typeof activityTable !== 'undefined') {
                // Account Type is the last column (index 6)
                activityTable.column(6).search(val ? '^' + val + '$' : '', true, false).draw();
            }
        });
    
        // Clear all filters
        $('#clear-all-filters-activity').on('click', function() {
            $('#activity-date-range').val('');
            $('#clear-activity-date-range').addClass('hidden');
            activityDateRange = null;
            $('#activity-profile-name-filter').val('');
            $('#activity-account-type-filter').val('');
            $('#activity-action-filter').val('');
            if (userRole === 'admin') {
                activityTable.column(profileNameCol).search('', true, false);
            }
            activityTable.column(actionCol).search('', true, false);
            activityTable.column(6).search('', true, false);
            activityTable.draw();
        });
    
        // Style the search box and remove "Search:" text
        setTimeout(function() {
            $('#content-activity .dataTables_filter').each(function() {
                var $input = $(this).find('input[type="search"]');
                var placeholder = 'Search here...';
                var classes = 'px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400';
                var width = '220px';
                $(this).empty().append($input);
                $input.attr('placeholder', placeholder);
                $input.addClass(classes);
                $input.css('width', width);
                $input.off('keyup search input').on('keyup search input', function() {
                    activityTable.search(this.value).draw();
                });
            });
        }, 400);
    });

    // Add skeletons
    setTimeout(function() {
        $('.dataTables_length label').addClass('skeleton-text');
        $('.dataTables_length select').addClass('skeleton-text');
        $('.dt-buttons span').addClass('skeleton-text');
        $('div.dataTables_filter input[type="search"]').addClass('skeleton-text');
        $('div.dataTables_info').addClass('skeleton-text');
    }, 10);

    $(document).ready(function () {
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