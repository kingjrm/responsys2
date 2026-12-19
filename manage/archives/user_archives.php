<div id="content-account" class="tab-content hidden">
    <h2 class="text-xl font-semibold mb-4">User Archives</h2>
    <!-- Account Archives Table -->
    <div class="overflow-x-auto bg-white rounded-lg">
        <table id="archivedUsers" class="min-w-full divide-y divide-gray-300">
            <caption style="caption-side: top; text-align: left;">
                <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                    <span class="text-[13.6px] text-[#4b5563]  ml-1 skeleton-text">Filter by</span>
                    <select id="role-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Roles</option>
                        <option value="admin">Admin</option>
                        <option value="member">Member</option>
                    </select>
                    <select id="status-filter-account" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="banned">Banned</option>
                    </select>
                    <select id="account-type-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                        <option value="">All Account Types</option>
                        <option value="MDRRMO Account">MDRRMO Account</option>
                        <option value="Barangay Account">Barangay Account</option>
                        <option value="Citizen Account">Citizen Account</option>
                    </select>
                    <button id="clear-all-filters-account" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                </div>
            </caption>

            <thead class="bg-gray-50">
                <tr>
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
    let archiveTable;

    $(document).ready(function () {
        function capitalizeFirst(str) {
            return str.charAt(0).toUpperCase() + str.slice(1);
        }

        archiveTable = new DataTable('#archivedUsers', {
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
                                columns: [0, 1, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Role column (4)
                                        if (column === 4) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }

                                        // Status column (5)
                                        if (column === 5) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        // User column (0) - just name for CSV
                                        if (column === 0) {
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
                                columns: [0, 1, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Role column (4)
                                        if (column === 4) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }

                                        // Status column (5)
                                        if (column === 5) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        if (column === 0) {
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
                                columns: [0, 1, 2, 3, 4, 5], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Role column (4)
                                        if (column === 4) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }

                                        // Status column (5)
                                        if (column === 5) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        // User column (0) - include image and name for print
                                        if (column === 0) {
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
                }
            },
            pagingType: "full_numbers",
            "columnDefs": [
                {
                    "defaultContent": "-",
                    "targets": "_all"
                },
                {
                    targets: [4, 5, 6],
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
                { title: "<span class='skeleton-text'>User</span>" },
                { title: "<span class='skeleton-text'>Email</span>" },
                { title: "<span class='skeleton-text'>Contact Number</span>" },
                { title: "<span class='skeleton-text'>Address</span>" },
                { 
                    title: "<span class='skeleton-text'>Role</span>",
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
                { title: "<span class='skeleton-text'>Position</span>" },
                { 
                    title: "<span class='skeleton-text'>Account Status</span>",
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
                { title: "<span class='skeleton-text'>Actions</span>" },
                { title: "Account Type", visible: false }
            ],
            initComplete: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
        });

        // Role filter
        $('#role-filter').on('change', function () {
            var val = $(this).val();
            if (typeof archiveTable !== 'undefined') {
                // Using more direct approach to filter - specify exact column index
                archiveTable.column(4).search(val ? val : '', true, false).draw();
            }
        });

        // Status filter
        $('#status-filter-account').on('change', function () {
            var val = $(this).val();
            if (typeof archiveTable !== 'undefined') {
                // Using more direct approach to filter - specify exact column index
                archiveTable.column(6).search(val ? val : '', true, false).draw();
            }
        });

        // Account Type filter
        $('#account-type-filter').on('change', function () {
            var val = $(this).val();
            if (typeof archiveTable !== 'undefined') {
                archiveTable.column(8).search(val ? '^' + val + '$' : '', true, false).draw();
            }
        });

        // Clear all filters
        $('#clear-all-filters-account').on('click', function() {
            $('#role-filter').val('');
            $('#status-filter-account').val('');
            $('#account-type-filter').val('');

            if (typeof archiveTable !== 'undefined') {
                archiveTable.column(4).search('', true, false);
                archiveTable.column(5).search('', true, false);
                archiveTable.column(8).search('', true, false);
                archiveTable.draw();
            }
        });

        // Style search box with direct approach
        setTimeout(function() {
            $('#accounts_wrapper .dataTables_filter').each(function() {
                var $input = $(this).find('input[type="search"]');
                
                // Clear the filter div and rebuild
                $(this).empty();
                
                // Create a new input element to avoid event handling issues
                var newInput = $('<input type="search" class="px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400" style="width:220px;" placeholder="Search here...">');
                
                // Bind search functionality
                newInput.on('keyup search input', function() {
                    archiveTable.search(this.value).draw();
                });
                
                // Add to container
                $(this).append(newInput);
            });
        }, 400);

        // fetchArchivedUsers();

        // Extract the input from the label
        const $label = $('div.dataTables_filter label');
        const $input = $label.find('input');
        $label.parent().append($input);
        $label.remove();
        $input.attr('placeholder', 'Search here...');
    });

    // let lastUserArchiveToken = '';
    
    // Function to fetch realtime archived users data
    // function fetchArchivedUsers() {
    //     fetch(`../php/account/archive/fetch_archive_account.php?token=${encodeURIComponent(lastUserArchiveToken)}`)
    //         .then(response => response.json())
    //         .then(data => {
    //             console.log('Archived users:', data.cache_status);
    //             // Only redraw if token changed (actual archive change)
    //             if (data.token && data.token !== lastUserArchiveToken) {
    //                 lastUserArchiveToken = data.token;
    //                 const currentPage = archiveTable.page();
    //                 archiveTable.clear();
    
    //                 if (data.users && Array.isArray(data.users) && data.users.length > 0) {
    //                     data.users.forEach(user => {
    //                         archiveTable.row.add([
    //                             `<div class="flex items-center gap-3">
    //                                 <img src="../${user.profile_picture}" 
    //                                     alt="Profile" class="w-10 h-10 rounded-full object-cover">
    //                                 <span>${user.full_name}</span>
    //                             </div>`,
    //                             user.email,
    //                             user.contact_no,
    //                             user.address,
    //                             `<span class="rounded-full px-2 py-0.5 text-sm ${
    //                                 user.role === 'admin' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'
    //                             }">${ucFirst(user.role)}</span>`,
    //                             `<span class="rounded-full px-2 py-0.5 text-sm ${
    //                                 user.account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
    //                             }">${ucFirst(user.account_status)}</span>`,
    //                             `<div class="flex justify-center">
    //                                 <button class="text-blue-600 hover:text-blue-800" 
    //                                         onclick="restoreUser(${user.user_id})">
    //                                     <i class="fas fa-undo"></i>
    //                                 </button>
    //                             </div>`
    //                         ]);
    //                     });
    //                 }
                    
    //                 archiveTable.draw(false);
    //                 archiveTable.page(currentPage).draw('page');
    //             }
    
    //             // Continue polling
    //             setTimeout(fetchArchivedUsers, 2000);
    //         })
    //         .catch(error => {
    //             console.error('Error:', error);
    //             setTimeout(fetchArchivedUsers, 3000);
    //         });
    // }

    // Function to restore a user
    function restoreUser(userId) {
        Swal.fire({
            title: 'Restore Account?',
            text: "This account will be moved back to users.",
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
                formData.append('user_id', userId);

                fetch('../php/account/archive/restore_account.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Restored!',
                            text: 'The account has been restored.',
                            confirmButtonColor: '#52b855',
                            timer: 1000
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to restore account',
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