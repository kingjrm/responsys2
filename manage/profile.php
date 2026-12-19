<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="../css/tailwind/output.css">
    <link rel="stylesheet" href="../css/tailwind/style.css">
    <!-- Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body class="h-full overflow-hidden">
    <main class="flex h-full w-full overflow-hidden">
        <?php include("../components/sidebar.php"); ?>
        <div class="flex-1 flex flex-col min-h-0 w-full">
            <!-- Header -->
            <header class="sticky top-0 z-40 w-full bg-[#fffdfd] border shadow backdrop-blur supports-[backdrop-filter]:bg-background/60">
                <div class="px-3 py-3 mx-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                    <!-- Title + Date/Notif (Grouped on mobile) -->
                    <div class="flex justify-between items-center w-full sm:w-auto">
                        <div class="flex items-center gap-2">
                            <?php include("../components/mobile-sidebar.php"); ?>
                            <p class="text-[21px] font-medium">Profile</p>
                        </div>

                        <!-- Date and Icon (Mobile Only) -->
                        <div class="flex items-center gap-4 sm:hidden">
                            <p class="text-gray-600"><?php echo date('F d, Y'); ?></p>
                            <button class="p-2 hover:bg-gray-100 rounded-full">
                                <i class="fa-solid fa-bell text-gray-600"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Search Bar -->
                    <div class="w-full sm:w-5/12">
                        <div class="relative w-full">
                            <input type="text" 
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400" 
                                placeholder="Search...">
                            <i class="fa-solid fa-magnifying-glass absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        </div>
                    </div>

                    <!-- Date and Icon (Desktop Only) -->
                    <div class="hidden sm:flex items-center gap-4">
                        <p class="text-gray-600"><?php echo date('F d, Y'); ?></p>
                        <button class="p-2 hover:bg-gray-100 rounded-full">
                            <i class="fa-solid fa-bell text-gray-600"></i>
                        </button>
                    </div>

                </div>
            </header>
    
            <!-- Main Content -->
            <section class="flex-1 bg-zinc-50 p-4 sm:p-6 overflow-y-auto min-h-0 w-full">
                <?php
                $profile_name = "Loyd Anthony C. Driz";
                $profile_email = "loyddriz@gmail.com";
                $profile_avatar = "../images/sir-loyd.png";
                $profile_bio = "";
                $profile_phone = "(213)-555-0597";
                $profile_role = "CEO";
                $profile_location = "Los Angeles, CA";
                $profile_website = "dashly.com";
                ?>

                <div class="max-w-3xl mx-auto bg-white rounded-2xl shadow p-6 sm:p-10">
                    <h2 class="text-2xl font-bold mb-6">Account</h2>
                    <div class="flex flex-col sm:flex-row items-center sm:items-start justify-between border-b pb-6 mb-6">
                        <div class="flex items-center gap-4">
                            <img src="<?= $profile_avatar ?>" alt="Profile" class="w-20 h-20 rounded-full object-cover border-2 border-gray-200">
                            <div>
                                <div class="font-semibold text-lg"><?= htmlspecialchars($profile_name) ?></div>
                                <div class="text-gray-400 text-xs"><?= htmlspecialchars($profile_email) ?></div>
                            </div>
                        </div>
                        <button class="mt-4 sm:mt-0 px-5 py-2 bg-gray-100 text-gray-700 rounded-full font-medium hover:bg-indigo-50 transition text-sm">
                            Upload new
                        </button>
                    </div>

                    <!-- Basic Information -->
                    <div>
                        <h3 class="font-semibold text-lg mb-1">Basic information</h3>
                        <p class="text-gray-400 text-sm mb-6">Lorem ipsum dolor sit amet, consectetur adipiscing elit tempor incididunt</p>
                        <form id="profileForm" class="space-y-6" autocomplete="off">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <!-- Full Name -->
                                <div class="relative">
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="name">Full name</label>
                                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($profile_name) ?>" class="w-full px-5 py-3 border border-gray-200 rounded-full focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 pr-10" readonly>
                                    <button type="button" onclick="editField('name')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <div id="name-actions" class="hidden mt-2 flex gap-2">
                                        <button type="button" onclick="saveField('name')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-indigo-700">Save</button>
                                        <button type="button" onclick="cancelEdit('name')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                    </div>
                                </div>
                                <!-- Email -->
                                <div class="relative">
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="email">Email address</label>
                                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($profile_email) ?>" class="w-full px-5 py-3 border border-gray-200 rounded-full focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 pr-10" readonly>
                                    <button type="button" onclick="editField('email')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <div id="email-actions" class="hidden mt-2 flex gap-2">
                                        <button type="button" onclick="saveField('email')" class="bg-blue-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                        <button type="button" onclick="cancelEdit('email')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                    </div>
                                </div>
                            </div>
                            <!-- Biography -->
                            <div class="mt-6">
                                <label class="block text-sm font-medium text-gray-700 mb-1" for="bio">About biography</label>
                                <textarea id="bio" name="bio" rows="3" class="w-full px-5 py-3 border border-gray-200 rounded-2xl focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 resize-none" placeholder="Say something about you..."><?= htmlspecialchars($profile_bio) ?></textarea>
                            </div>
                        </form>
                    </div>

                    <hr class="my-8">

                    <!-- More Information -->
                    <div>
                        <h3 class="font-semibold text-lg mb-1">More information</h3>
                        <p class="text-gray-400 text-sm mb-6">Lorem ipsum dolor sit amet, consectetur adipiscing elit tempor incididunt</p>
                        <form id="moreInfoForm" class="space-y-6" autocomplete="off">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <!-- Phone -->
                                <div class="relative">
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="phone">Phone number</label>
                                    <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($profile_phone) ?>" class="w-full px-5 py-3 border border-gray-200 rounded-full focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 pr-10" readonly>
                                    <button type="button" onclick="editField('phone')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <div id="phone-actions" class="hidden mt-2 flex gap-2">
                                        <button type="button" onclick="saveField('phone')" class="bg-blue-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                        <button type="button" onclick="cancelEdit('phone')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                    </div>
                                </div>
                                <!-- Role -->
                                <div class="relative">
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="role">Role</label>
                                    <input type="text" id="role" name="role" value="<?= htmlspecialchars($profile_role) ?>" class="w-full px-5 py-3 border border-gray-200 rounded-full focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 pr-10" readonly>
                                    <button type="button" onclick="editField('role')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <div id="role-actions" class="hidden mt-2 flex gap-2">
                                        <button type="button" onclick="saveField('role')" class="bg-blue-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                        <button type="button" onclick="cancelEdit('role')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                    </div>
                                </div>
                                <!-- Location -->
                                <div class="relative">
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="location">Location</label>
                                    <input type="text" id="location" name="location" value="<?= htmlspecialchars($profile_location) ?>" class="w-full px-5 py-3 border border-gray-200 rounded-full focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 pr-10" readonly>
                                    <button type="button" onclick="editField('location')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <div id="location-actions" class="hidden mt-2 flex gap-2">
                                        <button type="button" onclick="saveField('location')" class="bg-blue-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                        <button type="button" onclick="cancelEdit('location')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                    </div>
                                </div>
                                <!-- Website -->
                                <div class="relative">
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="website">Website</label>
                                    <input type="text" id="website" name="website" value="<?= htmlspecialchars($profile_website) ?>" class="w-full px-5 py-3 border border-gray-200 rounded-full focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 pr-10" readonly>
                                    <button type="button" onclick="editField('website')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <div id="website-actions" class="hidden mt-2 flex gap-2">
                                        <button type="button" onclick="saveField('website')" class="bg-blue-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                        <button type="button" onclick="cancelEdit('website')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                    </div>
                                </div>
                            </div>
                            <!-- <div class="mt-8">
                                <button type="submit" class="bg-blue-600 text-white px-8 py-3 rounded-full font-semibold shadow hover:bg-blue-700 transition">Save changes</button>
                            </div> -->
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script>
    let editing = null;
    function editField(field) {
        if (editing) cancelEdit(editing);
        const input = document.getElementById(field);
        input.readOnly = false;
        input.classList.remove('bg-gray-50');
        document.getElementById(field + '-actions').classList.remove('hidden');
        editing = field;
    }
    function saveField(field) {
        const input = document.getElementById(field);
        input.readOnly = true;
        input.classList.add('bg-gray-50');
        document.getElementById(field + '-actions').classList.add('hidden');
        editing = null;
        // Optionally, add AJAX or form submit logic here
    }
    function cancelEdit(field) {
        const input = document.getElementById(field);
        input.readOnly = true;
        input.classList.add('bg-gray-50');
        document.getElementById(field + '-actions').classList.add('hidden');
        editing = null;
        // Optionally, reset the value if needed
    }
    </script>
</body>
</html>