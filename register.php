<?php
require_once __DIR__ . '/php/load_env.php';
loadEnv(__DIR__ . '/.env');
session_start();

$regData = $_SESSION['register_data'] ?? [];
$siteKey = $_ENV['TURNSTILE_SITE_KEY'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register an account</title>
    <!-- Standard PNG favicon -->
    <link rel="icon" type="image/png" href="images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="images/logo.png">
    <link rel="stylesheet" href="css/tailwind/output.css?v=4">
    <link rel="stylesheet" href="css/tailwind/style.css?v=4">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- jQuery Validation -->
    <script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/jquery.validate.min.js" integrity="sha512-KFHXdr2oObHKI9w4Hv1XPKc898mE4kgYx58oqsc/JqqdLMDI4YjOLzom+EMlW8HFUd0QfjfAvxSL6sEq/a42fQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/additional-methods.min.js"></script>
    <!-- Cloudflare -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    <style>
        .modal-bg {
            position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; display: none; align-items: center; justify-content: center;
        }
        .modal-content {
            background: #fff; border-radius: 1rem; padding: 2rem; max-width: 400px; width: 100%; box-shadow: 0 2px 20px rgba(0,0,0,0.2);
        }
        .modal-bg.active { display: flex; }
        .modal-content input { text-align: center; font-size: 1.5rem; width: 2.5rem; margin: 0 0.2rem; }
        .modal-content button { margin-top: 1rem; }
        .swal2-container { z-index: 10000 !important; }
    </style>
</head>
<body>
    <section class="bg-zinc-50 min-h-screen flex items-center justify-center">
        <div class="w-full max-w-lg mx-auto bg-white border border-gray-200 rounded-xl p-8 shadow">
            <div class="flex items-center justify-between mb-6">
                <img class="h-14 w-auto" src="images/logo.png" alt="ResponSys">
                <img class="h-14 w-auto" src="images/pg_logo.png" alt="Padre Garcia">
            </div>
            <h2 class="text-center text-2xl font-bold text-gray-900 mb-6">Create your Citizen Account</h2>
            <form id="registerForm" class="space-y-5" enctype="multipart/form-data" method="POST">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="firstName" class="block text-sm font-medium text-gray-700">First Name</label>
                        <input type="text" name="firstName" id="firstName" required class="block w-full rounded-md bg-white px-3 py-1.5 text-sm text-gray-900 outline outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 
                                focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600" autocomplete="given-name" placeholder="Juan">
                    </div>
                    <div>
                        <label for="lastName" class="block text-sm font-medium text-gray-700">Last Name</label>
                        <input type="text" name="lastName" id="lastName" required class="block w-full rounded-md bg-white px-3 py-1.5 text-sm text-gray-900 outline outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 
                                focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600" autocomplete="family-name" placeholder="Dela Cruz">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="contactNumber" class="block text-sm font-medium text-gray-700">Contact Number</label>
                        <input type="text" name="contactNumber" id="contactNumber" maxlength="11" autocomplete="on" required class="block w-full rounded-md bg-white px-3 py-1.5 text-sm text-gray-900 outline outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 
                                focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600" placeholder="09XXXXXXXXX">
                    </div>
                    <div>
                        <label for="address" class="block text-sm font-medium text-gray-700">Barangay</label>
                        <select name="address" id="address" required class="block w-full rounded-md bg-white px-3 py-1.5 text-sm text-gray-900 outline outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 
                                focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600">
                            <option value="">Select Barangay</option>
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
                    </div>
                </div>
                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                    <input type="email" name="email" id="email" required autocomplete="email"
                        class="block w-full rounded-md bg-white px-3 py-1.5 text-sm text-gray-900 outline outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 
                        focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600" placeholder="juan.delacruz@example.com">
                </div>
                <!-- Legal Document -->
                <div>
                    <label for="legal_document" class="block text-sm font-medium text-gray-700">Proof of Residency (Any Legal Document)</label>
                    <input type="file" name="legal_document" id="legal_document" required accept="image/jpeg, image/jpg, image/png" class="mt-1 block w-full outline outline-1 -outline-offset-1 outline-gray-300 text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="text-xs text-gray-500 mt-1">Accepted: JPG, JPEG,PNG. Max 5MB.</p>
                </div>
                <!-- Password/Confirm Password Responsive Section -->
                <div class="grid grid-cols-2 gap-4">
                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <div class="relative">
                            <input type="password" name="password" id="password" autocomplete="current-password"
                                class="block w-full rounded-md bg-white px-3 py-1.5 pr-10 text-sm text-gray-900 outline outline-1 
                                -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600">
                            <button type="button" onclick="togglePassword('password')" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-600">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <!-- Confirm Password -->
                    <div>
                        <label for="confirmPassword" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                        <div class="relative">
                            <input type="password" name="confirmPassword" id="confirmPassword" required minlength="8"
                                class="block w-full rounded-md bg-white px-3 py-1.5 pr-10 text-sm text-gray-900 outline outline-1 
                                -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600">
                            <button type="button" onclick="togglePassword('confirmPassword')" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-600">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <!-- Terms and Privacy -->
                <div class="text-xs text-gray-500 text-center">
                    By registering, you agree to our
                    <a href="javascript:void(0);" onclick="openModal('termsModal')" class="font-semibold text-indigo-600 hover:text-indigo-500 underline">Terms and Conditions</a>
                    and
                    <a href="javascript:void(0);" onclick="openModal('privacyModal')" class="font-semibold text-indigo-600 hover:text-indigo-500 underline">Privacy Policy</a>.
                </div>
                <!-- Cloudflare Turnstile widget -->
                <div class="flex items-center justify-center w-full">
                    <div class="cf-turnstile"
                        data-sitekey="<?php echo htmlspecialchars($siteKey); ?>"
                        data-callback="enableSubmitButton"
                        data-theme="light">
                    </div>
                </div>
                <!-- Submit -->
                <button type="submit" id="submitBtn" class="w-full px-3 py-1.5 text-sm/6 bg-[#232A67] hover:bg-[#1a1f4d] text-white font-semibold rounded-lg shadow transition-all disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                    Create Account
                </button>

                <p class="mt-4 text-center text-xs text-gray-500">
                    Already have an account?
                    <a href="login" class="font-semibold text-indigo-600 hover:text-indigo-500">Login here</a>
                </p>
            </form>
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
                        <h3 class="text-blue-700 font-semibold text-base mb-1">1. Registration Requirements</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">You must provide your real first name, last name, contact number, barangay, and email address.</li>
                            <li class="term-list-item">A valid proof of residency (legal document) is required to verify that you are a citizen of Padre Garcia.</li>
                            <li class="term-list-item">You must create a secure password and confirm it during registration.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">2. Accuracy of Information</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">All information and documents you provide must be true, complete, and correct.</li>
                            <li class="term-list-item">Providing false or misleading information may result in account suspension or legal action.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">3. Account Use</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Your account is for personal use only and must not be shared with others.</li>
                            <li class="term-list-item">You are responsible for maintaining the confidentiality of your password.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">4. System Use</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Use the system only for legitimate incident reporting and communication with MDRRMO.</li>
                            <li class="term-list-item">Comply with all applicable laws and local regulations.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">5. Changes to Terms</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Terms may be updated at any time. Continued use means you accept the current terms.</li>
                        </ul>
                    </div>
                    <div class="text-xs text-gray-500 text-right mt-6">
                        Last updated: November 15, 2025
                    </div>
                </div>
            </div>
            <!-- Footer -->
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
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">1. Information Collected</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">First name, last name, contact number, barangay, and email address.</li>
                            <li class="privacy-list-item">Proof of residency (uploaded legal document) to verify you are a citizen of Padre Garcia.</li>
                            <li class="privacy-list-item">Password (securely stored and never shared).</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">2. Purpose of Collection</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">To verify your identity and residency in Padre Garcia, Batangas.</li>
                            <li class="privacy-list-item">To create and manage your citizen account.</li>
                            <li class="privacy-list-item">To communicate with you regarding incidents and account matters.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">3. Data Protection</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">Your personal information and documents are stored securely and protected against unauthorized access.</li>
                            <li class="privacy-list-item">Only authorized MDRRMO personnel can access your data for verification and management.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-indigo-700 font-semibold text-base mb-1">4. Data Sharing</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">Your data will not be sold or shared with third parties except as required by law.</li>
                            <li class="privacy-list-item">Legal authorities may access your data for compliance or investigation purposes.</li>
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
            <!-- Footer -->
            <div class="p-4 border-t border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-b-xl sticky bottom-0">
                <div class="flex justify-end">
                    <button onclick="closeModal('privacyModal')" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 transition font-medium">
                        I Understand
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- OTP Modal -->
    <div id="otpModal" class="modal-bg">
        <div class="modal-content">
            <h2 class="text-xl font-bold mb-2">Enter Verification Code</h2>
            <p class="mb-4 text-sm text-gray-600 text-center">We sent a code to <span id="otpEmail" class="font-bold"></span>.<br>Enter the 6-digit code below.</p>
            <form id="otpForm">
                <div class="flex justify-center space-x-2 mb-4">
                    <input type="text" maxlength="1" class="otp-input verification-code w-12 h-12 text-center text-xl border-2 border-gray-300 rounded-md" required>
                    <input type="text" maxlength="1" class="otp-input verification-code w-12 h-12 text-center text-xl border-2 border-gray-300 rounded-md" required>
                    <input type="text" maxlength="1" class="otp-input verification-code w-12 h-12 text-center text-xl border-2 border-gray-300 rounded-md" required>
                    <input type="text" maxlength="1" class="otp-input verification-code w-12 h-12 text-center text-xl border-2 border-gray-300 rounded-md" required>
                    <input type="text" maxlength="1" class="otp-input verification-code w-12 h-12 text-center text-xl border-2 border-gray-300 rounded-md" required>
                    <input type="text" maxlength="1" class="otp-input verification-code w-12 h-12 text-center text-xl border-2 border-gray-300 rounded-md" required>
                </div>
                <button type="submit" id="verifyOtpBtn" class="w-full bg-indigo-600 text-white rounded-lg py-2 mt-4 disabled:opacity-50 disabled:cursor-not-allowed" disabled>Verify</button>
                <button id="resendOtpBtn" class="w-full bg-indigo-100 text-indigo-700 rounded-lg py-2 mt-2 disabled:opacity-50 disabled:cursor-not-allowed" style="display:none;">Resend Code</button>
            </form>
            <p class="text-xs mt-2 text-gray-500">Code expires in <span id="otpTimer">02:00</span></p>
            <button id="cancelOtpBtn" class="w-full bg-gray-200 text-gray-700 rounded-lg py-2 mt-2">Cancel</button>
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
        const button = field.parentElement.querySelector('button');
        const icon = button.querySelector('i');
        const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
        field.setAttribute('type', type);
        icon.className = type === 'password'
            ? 'fa-solid fa-eye'
            : 'fa-solid fa-eye-slash';
    }

    function allFieldsFilled() {
        const requiredFields = [
            'firstName', 'lastName', 'contactNumber', 'address', 'email', 'legal_document', 'password', 'confirmPassword'
        ];
        for (const id of requiredFields) {
            const el = document.getElementById(id);
            if (!el || !el.value || (el.type === 'select-one' && el.value === '')) return false;
        }
        // Check password match
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        if (password !== confirmPassword) return false;
        // Check Turnstile
        const turnstileResponse = document.querySelector('input[name="cf-turnstile-response"]')?.value;
        if (!turnstileResponse) return false;
        return true;
    }

    function updateSubmitBtnState() {
        document.getElementById('submitBtn').disabled = !allFieldsFilled();
    }

    // Listen for input changes
    document.querySelectorAll('#registerForm input, #registerForm select').forEach(el => {
        el.addEventListener('input', updateSubmitBtnState);
        el.addEventListener('change', updateSubmitBtnState);
    });

    // Listen for Turnstile completion
    window.enableSubmitButton = function() {
        updateSubmitBtnState();
    };
</script>

<script>
    let otpExpires = 120;
    let otpTimerInterval;
    let lastFormData = null;
    let resendInProgress = false;

    // Show OTP modal
    function showOtpModal(email, expiresIn) {
        document.getElementById('otpEmail').textContent = email;
        document.getElementById('otpModal').classList.add('active');
        otpExpires = expiresIn || 120;
        updateOtpTimer();
        clearInterval(otpTimerInterval);
        otpTimerInterval = setInterval(updateOtpTimer, 1000);
    }

    // Hide OTP modal
    function hideOtpModal() {
        document.getElementById('otpModal').classList.remove('active');
        clearInterval(otpTimerInterval);
    }

    // Timer update
    function updateOtpTimer() {
        const resendBtn = document.getElementById('resendOtpBtn');
        if (otpExpires <= 0) {
            document.getElementById('otpTimer').textContent = '00:00';
            document.getElementById('verifyOtpBtn').disabled = true;
            if (!resendInProgress) {
                resendBtn.style.display = 'block';
                resendBtn.disabled = false;
                resendBtn.innerHTML = 'Resend Code';
            }
            return;
        }
        let min = Math.floor(otpExpires / 60);
        let sec = otpExpires % 60;
        document.getElementById('otpTimer').textContent = min.toString().padStart(2, '0') + ':' + sec.toString().padStart(2, '0');
        otpExpires--;
        // Do NOT hide the resend button here
    }

    // Intercept registration form submit
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        lastFormData = formData; // Save for later

        // Show loading state
        const originalBtnText = submitBtn.innerHTML;
        submitBtn.innerHTML = `
            <div class="flex items-center justify-center">
                <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                    <circle class="opacity-75" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-dasharray="30" stroke-dashoffset="20" fill="none"></circle>
                </svg>
                <span class="ml-2">Creating account...</span>
            </div>`;
        submitBtn.disabled = true;

        // Send email and contactNumber to send_register_otp.php
        const otpCheckData = new FormData();
        otpCheckData.append('email', formData.get('email'));
        otpCheckData.append('contactNumber', formData.get('contactNumber'));

        fetch('php/sign-in/send_register_otp.php', {
            method: 'POST',
            body: otpCheckData
        })
        .then(res => res.json())
        .then(data => {
            submitBtn.innerHTML = originalBtnText;
            submitBtn.disabled = false;
            if (data.status === 'success') {
                showOtpModal(formData.get('email'), data.remaining || 120);
            } else if (data.status === 'wait') {
                // Do NOT show OTP modal here!
                Swal.fire({icon: 'info', title: 'Wait', text: data.message, confirmButtonColor: "#52b855"});
            } else {
                Swal.fire({icon: 'error', title: 'Error', text: data.message, confirmButtonColor: "#d32f2f"});
            }
        });
    });

    // OTP modal input logic
    document.querySelectorAll('.otp-input').forEach((input, idx, arr) => {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9A-Z]/gi, '').toUpperCase();
            if (this.value && idx < arr.length - 1) arr[idx + 1].focus();
            checkOtpInputs();
        });
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && !this.value && idx > 0) arr[idx - 1].focus();
        });
    });

    function checkOtpInputs() {
        let filled = true;
        document.querySelectorAll('.otp-input').forEach(input => { if (!input.value) filled = false; });
        document.getElementById('verifyOtpBtn').disabled = !filled || otpExpires <= 0;
    }
    document.querySelectorAll('.otp-input').forEach((input, idx, arr) => {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9A-Z]/gi, '').toUpperCase();
            if (this.value && idx < arr.length - 1) arr[idx + 1].focus();
            checkOtpInputs();
        });
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && !this.value && idx > 0) arr[idx - 1].focus();
            checkOtpInputs();
        });
    });

    document.getElementById('resendOtpBtn').addEventListener('click', function() {
        const resendBtn = this;
        resendInProgress = true; // Set flag
        resendBtn.disabled = true;
        resendBtn.innerHTML = `
            <div class="flex items-center justify-center">
                <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                    <circle class="opacity-75" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-dasharray="30" stroke-dashoffset="20" fill="none"></circle>
                </svg>
                <span class="ml-2">Sending...</span>
            </div>`;
    
        const emailOnly = new FormData();
        emailOnly.append('email', lastFormData.get('email'));
    
        fetch('php/sign-in/send_register_otp.php', {
            method: 'POST',
            body: emailOnly
        })
        .then(res => res.json())
        .then(data => {
            resendInProgress = false; // Unset flag
            if (data.status === 'success') {
                // Hide button and reset timer ONLY after Swal
                Swal.fire({
                    icon: 'success',
                    title: 'OTP Sent',
                    text: 'A new OTP has been sent to your email.',
                    confirmButtonColor: "#52b855"
                }).then(() => {
                    otpExpires = data.remaining || 120;
                    clearInterval(otpTimerInterval);
                    otpTimerInterval = setInterval(updateOtpTimer, 1000);
                    resendBtn.style.display = 'none'; // Hide after success
                });
            } else if (data.status === 'wait') {
                Swal.fire({
                    icon: 'info', 
                    title: 'Wait', 
                    text: data.message, 
                    confirmButtonColor: "#52b855"
                });
                resendBtn.innerHTML = 'Resend Code';
                resendBtn.disabled = false;
            } else {
                resendBtn.innerHTML = 'Resend Code';
                resendBtn.disabled = false;
                Swal.fire({
                    icon: 'error', 
                    title: 'Error', 
                    text: data.message, 
                    confirmButtonColor: "#d32f2f"
                });
            }
        })
        .catch(() => {
            resendInProgress = false;
            resendBtn.innerHTML = 'Resend Code';
            resendBtn.disabled = false;
            Swal.fire({
                icon: 'error', 
                title: 'Error', 
                text: 'Network error. Please try again.', 
                confirmButtonColor: "#d32f2f"
            });
        });
    });

    // OTP form submit
    document.getElementById('otpForm').addEventListener('submit', function(e) {
        e.preventDefault();
        let code = '';
        document.querySelectorAll('.otp-input').forEach(input => { code += input.value; });
    
        // Show loading state on Verify button
        const verifyBtn = document.getElementById('verifyOtpBtn');
        const originalVerifyText = verifyBtn.innerHTML;
        verifyBtn.innerHTML = `Verifying...`;
        verifyBtn.disabled = true;
    
        // Prepare data for OTP verification
        const otpData = new FormData();
        otpData.append('verify_code', code);
        otpData.append('email', lastFormData.get('email'));
    
        fetch('php/sign-in/verify_register_code.php', {
            method: 'POST',
            body: otpData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Reset CAPTCHA widget before registration
                if (window.turnstile && typeof turnstile.reset === 'function') {
                    turnstile.reset();
                }
                Swal.fire({
                    icon: 'info',
                    title: 'Verifying CAPTCHA',
                    text: 'Please wait while we verify your CAPTCHA. This may take a few seconds. Don\'t close the form.',
                    confirmButtonColor: "#52b855"
                }).then(() => {
                    // Wait for user to complete CAPTCHA
                    let checkCaptchaInterval = setInterval(function() {
                        const turnstileToken = document.querySelector('input[name="cf-turnstile-response"]')?.value;
                        if (turnstileToken) {
                            clearInterval(checkCaptchaInterval);
                            lastFormData.append('verify_code', code);
                            lastFormData.append('cf-turnstile-response', turnstileToken);

                            fetch('php/sign-in/register_account.php', {
                                method: 'POST',
                                body: lastFormData
                            })
                            .then(res => res.json())
                            .then(data => {
                                hideOtpModal();
                                if (data.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Account Created!',
                                        text: 'You may now login.',
                                        confirmButtonColor: "#52b855"
                                    }).then(() => {
                                        verifyBtn.innerHTML = originalVerifyText;
                                        verifyBtn.disabled = false;
                                        window.location.href = 'login.php';
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: data.message,
                                        confirmButtonColor: "#d32f2f"
                                    }).then(() => {
                                        verifyBtn.innerHTML = originalVerifyText;
                                        verifyBtn.disabled = false;
                                    });
                                }
                            });
                        }
                    }, 500);
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message,
                    confirmButtonColor: "#d32f2f"
                }).then(() => {
                    verifyBtn.innerHTML = originalVerifyText;
                    verifyBtn.disabled = false;
                    document.querySelectorAll('.otp-input').forEach(input => { input.value = ''; });
                    document.querySelector('.otp-input').focus();
                    checkOtpInputs();
                });
            }
        });
    });

    // Cancel OTP
    document.getElementById('cancelOtpBtn').addEventListener('click', function() {
        hideOtpModal();
        document.querySelectorAll('.otp-input').forEach(input => { input.value = ''; });
        document.getElementById('verifyOtpBtn').disabled = true;
        checkOtpInputs();
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.innerHTML = `Create Account`;
        submitBtn.disabled = !allFieldsFilled();
    });
</script>

</body>
</html>