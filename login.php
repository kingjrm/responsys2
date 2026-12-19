<?php
require_once __DIR__ . '/php/load_env.php';
loadEnv(__DIR__ . '/.env');
session_start();

// Clear reset sessions if coming from reset flow
if (isset($_POST['clear_reset'])) {
    unset($_SESSION['reset_email']);
    unset($_SESSION['code_verified']);
    unset($_SESSION['code_verified_at']);
    unset($_SESSION['code_requested_at']);
}

// If user is already logged in, redirect to dashboard/citizen home based on account type
if (isset($_SESSION['user']) && $_SESSION['user'] === true) {
    // Strict citizen check
    if (
        isset($_SESSION['account_type'], $_SESSION['role'], $_SESSION['position']) &&
        $_SESSION['account_type'] === 'Citizen Account' &&
        strtolower($_SESSION['role']) === 'user' &&
        strtolower($_SESSION['position']) === 'citizen'
    ) {
        header('Location: manage/citizen/citizen_home');
    }
    // Strict MDRRMO/Barangay check
    elseif (
        isset($_SESSION['account_type'], $_SESSION['role'], $_SESSION['position']) &&
        in_array($_SESSION['account_type'], ['MDRRMO Account', 'Barangay Account']) &&
        strtolower($_SESSION['role']) !== 'user' &&
        strtolower($_SESSION['position']) !== 'citizen'
    ) {
        header('Location: manage/dashboard');
    }
    exit();
}

$siteKey = $_ENV['TURNSTILE_SITE_KEY'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login to your account</title>
    <!-- Standard PNG favicon -->
    <link rel="icon" type="image/png" href="images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="images/logo.png">
    <link rel="stylesheet" href="css/tailwind/output.css">
    <link rel="stylesheet" href="css/tailwind/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- jQuery Validation -->
    <script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/jquery.validate.min.js" integrity="sha512-KFHXdr2oObHKI9w4Hv1XPKc898mE4kgYx58oqsc/JqqdLMDI4YjOLzom+EMlW8HFUd0QfjfAvxSL6sEq/a42fQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <!-- Google Captcha -->
    <!-- <script src="https://www.google.com/recaptcha/api.js" async defer></script> -->
    <!-- Cloudflare -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
</head>
<body>
    <section class="bg-zinc-50 h-full flex items-center justify-center">
        <div class="flex min-h-full flex-col justify-center items-center lg:px-8">
            <div class="w-full sm:max-w-sm mx-auto bg-[#fdfdfd] border border-gray-200 rounded-lg p-8">
                <div class="sm:mx-auto sm:w-full sm:max-w-sm">
                    <div class="flex items-center justify-between">
                        <img class="h-16 w-auto" src="images/logo.png" alt="ResponSys">
                        <img class="h-16 w-auto" src="images/pg_logo.png" alt="Padre Garcia">
                    </div>
                    <h2 class="mt-10 text-center text-2xl/9 font-bold tracking-tight text-gray-900 mb-6">Sign in to your account</h2>
                </div>

                <div class="sm:mx-auto sm:w-full sm:max-w-sm">
                    <form id="loginForm" class="space-y-6" action="php/sign-in/validate_login.php" method="POST">
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-900">Email address</label>
                            <div class="mt-2">
                                <input type="email" name="email" id="email" autocomplete="email" class="block w-full rounded-md bg-white px-3 py-1.5 text-sm text-gray-900 outline outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 
                                focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password" class="block text-sm font-medium text-gray-900">Password</label>
                                <div class="text-sm">
                                    <a href="forgot_password" class="font-semibold text-indigo-600 hover:text-indigo-500">Forgot password?</a>
                                </div>
                            </div>                            
                            <div class="mt-2 relative">
                                <input type="password" name="password" id="password" autocomplete="current-password" class="block w-full rounded-md bg-white px-3 py-1.5 text-sm text-gray-900 outline outline-1 
                                -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 pr-10">
                                <button type="button" onclick="togglePassword('password')" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-600">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                                <div class="text-red-500 text-xs mt-1"></div>
                            </div>
                        </div>

                        <div class="text-xs text-gray-500 text-center">
                            <p class="text-xs text-gray-500">
                                By logging in, you agree to our
                                <a href="javascript:void(0);" onclick="openModal('termsModal')" class="font-semibold text-indigo-600 hover:text-indigo-500">Terms and Conditions</a>
                                and
                                <a href="javascript:void(0);" onclick="openModal('privacyModal')" class="font-semibold text-indigo-600 hover:text-indigo-500">Privacy Policy</a>.
                            </p>
                        </div>

                        <div>
                            <div class="flex items-center justify-center w-full">
                                <div class="cf-turnstile"
                                    data-sitekey="<?php echo htmlspecialchars($siteKey); ?>"
                                    data-callback="enableSubmitButton"
                                    data-theme="light">
                                </div>
                            </div>
                            <button type="submit" id="submitBtn" 
                                class="mt-2 flex w-full justify-center rounded-md bg-indigo-600 px-3 py-1.5 text-sm/6 font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-50 disabled:cursor-not-allowed">
                                Sign in
                            </button>
                        </div>
                    </form>

                    <p class="mt-4 text-center text-xs text-gray-500">
                        Don't have an account?
                        <a href="register" class="font-semibold text-indigo-600 hover:text-indigo-500">Register here</a>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Terms and Conditions Modal -->
    <div id="termsModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 sm:p-0">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300" id="termsOverlay"></div>
        <div class="relative bg-white w-full max-w-2xl rounded-xl shadow-2xl transform transition-all duration-300 max-h-[80vh] flex flex-col opacity-0 scale-95">
            <!-- Header-->
            <div class="flex justify-between items-center p-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-t-xl sticky top-0 z-10">
                <h2 class="text-xl font-bold text-gray-800">Terms and Conditions</h2>
                <button id="closeTerms" class="text-gray-500 hover:text-gray-700 transition-colors p-2 rounded-full hover:bg-gray-100">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <!-- Content -->
            <div class="overflow-y-auto p-4 custom-scrollbar flex-grow">
                <div class="prose prose-sm max-w-none text-gray-600">
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">1. Account Eligibility</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">This system is for authorized users only: MDRRMO, Barangay, and Citizen accounts.</li>
                            <li class="term-list-item">You must provide accurate information during registration and login.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">2. User Responsibilities</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Keep your login credentials confidential and secure.</li>
                            <li class="term-list-item">You are responsible for all activities performed under your account.</li>
                            <li class="term-list-item">Report any unauthorized access or suspicious activity immediately.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">3. Acceptable Use</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Use the system only for legitimate incident management and reporting within Padre Garcia.</li>
                            <li class="term-list-item">Do not submit false, misleading, or malicious information.</li>
                            <li class="term-list-item">Comply with all applicable laws and regulations.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">4. Data Collection</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Personal information (name, contact number, email, and other identifiers) may be collected for authentication, communication, and accountability.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">5. Changes to Terms</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Terms may be updated at any time. Continued use means you accept the current terms.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">6. Contact</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">For questions, contact MDRRMO at <a href="mailto:mdrrmopadregarcia@gmail.com" class="text-indigo-600 underline">mdrrmopadregarcia@gmail.com</a>.</li>
                        </ul>
                    </div>
                    <div class="text-xs text-gray-500 text-right mt-6">
                        Last updated: November 15, 2025
                    </div>
                </div>
            </div>
            <!-- Footer with action button -->
            <div class="p-4 border-t border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-b-xl sticky bottom-0">
                <div class="flex justify-end">
                    <button id="acceptTerms" class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition shadow-md hover:shadow-lg transform hover:-translate-y-0.5 active:translate-y-0 font-medium">
                        I Understand
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Privacy Policy Modal -->
    <div id="privacyModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 sm:p-0">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300" id="privacyOverlay"></div>
        <div class="relative bg-white w-full max-w-2xl rounded-xl shadow-2xl transform transition-all duration-300 max-h-[80vh] flex flex-col opacity-0 scale-95">
            <!-- Header -->
            <div class="flex justify-between items-center p-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-t-xl sticky top-0 z-10">
                <h2 class="text-xl font-bold text-gray-800">Privacy Policy</h2>
                <button onclick="closeModal('privacyModal')" class="text-gray-500 hover:text-gray-700 transition-colors p-2 rounded-full hover:bg-gray-100">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <!-- Content -->
            <div class="overflow-y-auto p-4 custom-scrollbar flex-grow">
                <div class="prose prose-sm max-w-none text-gray-600">
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">1. Information We Collect</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">Personal identification information (name, contact number, email, and other identifiers).</li>
                            <li class="privacy-list-item">Login activity, usage data, and incident reports.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">2. How We Use Your Information</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">To authenticate users and manage accounts.</li>
                            <li class="privacy-list-item">To verify, track, and respond to incidents.</li>
                            <li class="privacy-list-item">For disaster management, accountability, and legal compliance.</li>
                            <li class="privacy-list-item">To communicate with you regarding your account or reports.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">3. Data Storage & Security</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">Your personal information and reports are stored securely in the municipal database.</li>
                            <li class="privacy-list-item">Access is restricted to authorized personnel only.</li>
                            <li class="privacy-list-item">Security measures are applied to protect your information.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">4. Data Sharing</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">Your data is not sold or shared with third parties.</li>
                            <li class="privacy-list-item">It may be shared with emergency responders or authorities as required by law.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">5. Your Rights</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">You may request access, correction, or deletion of your personal data by contacting MDRRMO.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">6. Policy Updates</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">This policy may be updated. Continued use means you accept the current policy.</li>
                        </ul>
                    </div>
                    <div class="text-xs text-gray-500 text-right mt-6">
                        Last updated: November 15, 2025
                    </div>
                </div>
            </div>
            <!-- Footer with action button -->
            <div class="p-4 border-t border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-b-xl sticky bottom-0">
                <div class="flex justify-end">
                    <button onclick="closeModal('privacyModal')" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 transition shadow-md hover:shadow-lg transform hover:-translate-y-0.5 active:translate-y-0 font-medium">
                        I Understand
                    </button>
                </div>
            </div>
        </div>
    </div>

<script src="js/formValidation.js"></script>
<script src="js/login.js"></script>

<script>
    // Function to enable submit button after CAPTCHA completion
    function enableSubmitButton() {
        document.getElementById('submitBtn').disabled = false;
    }

    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const button = field.nextElementSibling;
        const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
        field.setAttribute('type', type);
        button.innerHTML = type === 'password' ? 
            '<i class="fa-solid fa-eye"></i>' : 
            '<i class="fa-solid fa-eye-slash"></i>';
    }

    // Form handling
    document.querySelector('form').addEventListener('submit', function(e) {
        e.preventDefault();

        // Get form values
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value.trim();

        // Validate email and password
        if (!email || !password) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Please fill in both email and password fields',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
            return;
        }

        const turnstileResponse = document.querySelector('input[name="cf-turnstile-response"]')?.value;
        if (!turnstileResponse) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Please complete the CAPTCHA verification',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
            return;
        }

        const submitButton = this.querySelector('button[type="submit"]');
        const originalButtonText = submitButton.innerHTML;
        submitButton.innerHTML = `
            <div class="flex items-center justify-center">
                <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                    <circle class="opacity-75" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-dasharray="30" stroke-dashoffset="20" fill="none"></circle>
                </svg>
                <span class="ml-2">Signing in...</span>
            </div>`;
        submitButton.disabled = true;

        // Send raw password
        const formData = new FormData();
        formData.append('email', email);
        formData.append('password', password);
        formData.append('cf-turnstile-response', turnstileResponse);

        fetch('php/sign-in/validate_login.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                // Strict citizen check
                if (
                    data.account_type === 'Citizen Account' &&
                    data.role &&
                    data.position &&
                    data.role.toLowerCase() === 'user' &&
                    data.position.toLowerCase() === 'citizen'
                ) {
                    window.location.href = 'manage/citizen/citizen_home';
                }
                // Strict MDRRMO/Barangay check
                else if (
                    ['MDRRMO Account', 'Barangay Account'].includes(data.account_type) &&
                    data.role &&
                    data.position &&
                    data.role.toLowerCase() !== 'user' &&
                    data.position.toLowerCase() !== 'citizen'
                ) {
                    window.location.href = 'manage/dashboard';
                }
                // Invalid combination, reload to login
                else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: "Login failed: Account type, role, or position is invalid.",
                        confirmButtonColor: "#d32f2f",
                    }).then(() => {
                        window.location.reload();
                    });
                }
            } else {
                submitButton.innerHTML = originalButtonText;
                submitButton.disabled = false;
                if (window.turnstile) turnstile.reset();
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: "Login failed: " + data.message,
                    confirmButtonColor: "#d32f2f",
                });
            }
        })
        .catch(error => {
            submitButton.innerHTML = originalButtonText;
            submitButton.disabled = false;
            if (window.turnstile) turnstile.reset();
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: "An error occurred",
                confirmButtonColor: "#d32f2f",
            });
        });
    });
</script>

</body>
</html>