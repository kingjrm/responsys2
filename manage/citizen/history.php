<div id="content-history" class="tab-content hidden">
    <h2 class="text-xl font-semibold mb-4">History</h2>
    <!-- History Table -->
    <div class="overflow-x-auto bg-white rounded-lg">
        <table id="historyLogs" class="min-w-full divide-y divide-gray-300">
            <!-- Filter Toolbar -->
            <caption style="caption-side: top; text-align: left;" id="history-logs-toolbar">
                <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                    <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                    <input type="text" id="incident-date-range" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                    <button id="clear-date-range" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                    <select id="barangay-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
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
                    <select id="incident-type-filter" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Incident Types</option>
                        <!-- Populated dynamically -->
                    </select>
                    <select id="status-filter" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="False">False</option>
                        <option value="Resolved">Resolved</option>
                    </select>
                    <button id="clear-all-filters" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                </div>
            </caption>

            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider" style="max-width: 20px !important;">Report ID</th>
                    <th scope="col" class="profile-column text-xs text-left text-gray-500 tracking-wider">Date & Time</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Incident Type</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Description</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Barangay</th>
                    <th scope="col" class="text-xs text-left text-gray-500 tracking-wider">Status</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-300 text-sm">
            </tbody>
        </table>
    </div>
</div>
<style>
    /* Responsive DataTables controls and filters */
    #historyLogs {
        min-width: 930px !important; /* or higher, e.g. 1100px */
        width: 100%;
    }
    @media (max-width: 640px) {
        #historyLogs th, #historyLogs td {
            padding-left: 6px !important;
            padding-right: 6px !important;
            font-size: 13px !important;
            white-space: nowrap;
        }
    }
</style>

<script>
    let historyTable;
    let rawLogs = [];
    let dateRange = null;

    $(document).ready(function () {
        historyTable = $('#historyLogs').DataTable({
            dom: '<"dt-controls-wrapper"lBf>rt<"bottom"ip><"clear">',
            responsive: true,
            autoWidth: false,
            buttons: false,
            language: {
                paginate: {
                    first: "<<",
                    previous: "<",
                    next: ">",
                    last: ">>"
                }
            },
            pagingType: "full_numbers",
            "columnDefs": [
                { "defaultContent": "-", "targets": "_all" },
                {
                    targets: [2, 3, 5], orderable: false
                }
            ],
            order: [[0, 'desc']],
            columns: [
                { data: 'report_id', title: 'Report ID' },
                { data: 'datetime', title: 'Date & Time' },
                { data: 'incident_type', title: 'Incident Type' },
                {
                    data: 'description',
                    title: 'Description',
                    render: function(data, type, row) {
                        if (type === 'display') {
                            return `<div class="scrollable-cell" style="min-height: 50px !important; max-height: 100px !important;">${data || ''}</div>`;
                        }
                        return data;
                    }
                },
                { data: 'baranggay', title: 'Barangay' },
                {
                    data: 'status',
                    title: 'Status',
                    render: function(data, type, row) {
                        if (type === 'display') {
                            let cls = '';
                            let txt = '';
                            switch ((data || '').toLowerCase()) {
                                case 'active':
                                    cls = 'bg-red-100 text-red-800';
                                    txt = 'Active';
                                    break;
                                case 'false':
                                    cls = 'bg-amber-100 text-amber-800';
                                    txt = 'False';
                                    break;
                                case 'resolved':
                                    cls = 'bg-green-100 text-green-800';
                                    txt = 'Resolved';
                                    break;
                                default:
                                    cls = 'bg-gray-100 text-gray-800';
                                    txt = data || '';
                            }
                            return `<span class="rounded-full px-2 py-0.5 text-sm ${cls}">${txt}</span>`;
                        }
                        return data;
                    }
                }
            ],
            data: [],
            initComplete: function() {
                // Make DataTable controls responsive
                $('.dt-controls-wrapper').css({
                    'display': 'flex',
                    'flex-wrap': 'wrap',
                    'gap': '8px',
                    'align-items': 'center'
                });
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            }
        });

        function fetchHistoryLogs() {
            fetch('../../php/reportings/citizens_reports/fetch_history_logs.php')
                .then(response => response.json())
                .then(data => {
                    // Ensure rawLogs is always an array
                    rawLogs = Array.isArray(data.data) ? data.data : [];
                    updateHistoryTable();
                    populateIncidentTypeFilter();
                })
                .catch(error => {
                    rawLogs = [];
                    updateHistoryTable();
                    setTimeout(fetchHistoryLogs, 3000);
                });
        }
        
        function updateHistoryTable() {
            historyTable.clear();
            console.log('Raw Logs', rawLogs);
            if (rawLogs.length > 0) {
                historyTable.rows.add(rawLogs);
            }
            historyTable.draw(false);
        }

        function populateIncidentTypeFilter() {
            const types = [...new Set(rawLogs.map(log => log.incident_type).filter(Boolean))];
            const $filter = $('#incident-type-filter');
            $filter.find('option:not(:first)').remove();
            types.forEach(type => {
                $filter.append(`<option value="${type}">${type}</option>`);
            });
        }

        // Filters
        $('#incident-type-filter').on('change', function () {
            historyTable.column(2).search(this.value, true, false).draw();
        });

        $('#barangay-filter').on('change', function () {
            historyTable.column(4).search(this.value, true, false).draw();
        });

        $('#status-filter').on('change', function () {
            historyTable.column(5).search(this.value, true, false).draw();
        });

        // Date Range Filter
        $('#incident-date-range').daterangepicker({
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
    
        $('#incident-date-range').on('apply.daterangepicker', function(ev, picker) {
            dateRange = {
                start: picker.startDate.startOf('day'),
                end: picker.endDate.endOf('day')
            };
            $(this).val(dateRange.start.format('YYYY-MM-DD') + ' to ' + dateRange.end.format('YYYY-MM-DD'));
            $('#clear-incident-date-range').removeClass('hidden');
            historyTable.draw();
        });
    
        $('#incident-date-range, #clear-incident-date-range').on('cancel.daterangepicker click', function(ev) {
            $('#incident-date-range').val('');
            $('#clear-incident-date-range').addClass('hidden');
            activityDateRange = null;
            activityTable.draw();
        });

        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable && settings.nTable.id !== 'historyLogs') return true;
            if (!dateRange) return true;
            var dateTimeStr = data[1]; // Date & Time column index
            if (!dateTimeStr) return false;
            var d = moment(dateTimeStr, ['YYYY-MM-DD HH:mm:ss', 'YYYY-MM-DD HH:mm', 'MMM DD, YYYY hh:mm A'], true);
            if (!d.isValid()) return false;
            return d.isSameOrAfter(dateRange.start, 'day') && d.isSameOrBefore(dateRange.end, 'day');
        });

        $('#clear-all-filters').on('click', function() {
            $('#incident-date-range').val('');
            $('#clear-date-range').addClass('hidden');
            dateRange = null;
            $('#barangay-filter').val('');
            $('#incident-type-filter').val('');
            $('#status-filter').val('');
            historyTable.search('').columns().search('').draw();
        });

        // Extract the input from the label
        const $label = $('div.dataTables_filter label');
        const $input = $label.find('input');

        // Append input outside of label and remove label
        $label.parent().append($input);
        $label.remove();

        // Set placeholder text
        $input.attr('placeholder', 'Search here...');

        fetchHistoryLogs();
    });
</script>