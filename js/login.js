document.addEventListener('DOMContentLoaded', function() {
    // Terms Modal Setup
    const termsModal = document.getElementById('termsModal');
    const termsOverlay = document.getElementById('termsOverlay');
    const closeTerms = document.getElementById('closeTerms');
    const acceptTerms = document.getElementById('acceptTerms');

    // Privacy Modal Setup
    const privacyModal = document.getElementById('privacyModal');
    const privacyOverlay = document.getElementById('privacyOverlay');
    const closePrivacy = privacyModal.querySelector('button[onclick*="closeModal"]');
    const acceptPrivacy = privacyModal.querySelector('button[onclick*="closeModal"]');
    
    // Show modal with animation
    function openModal(id) {
        const modal = document.getElementById(id);
        const modalContent = modal.querySelector('.relative');
        
        // Make modal visible
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        
        // Force a reflow to enable transitions
        void modal.offsetWidth;
        
        // Show the backdrop and content with animation
        modalContent.classList.remove('opacity-0', 'scale-95');
        modalContent.classList.add('opacity-100', 'scale-100');
        
        // Prevent background scrolling
        document.body.style.overflow = 'hidden';
    }
    
    // Close modal function with animation
    function closeModal(id) {
        const modal = document.getElementById(id);
        const modalContent = modal.querySelector('.relative');
        
        // Animate out the modal content
        modalContent.classList.remove('opacity-100', 'scale-100');
        modalContent.classList.add('opacity-0', 'scale-95');
        
        // After animation completes, hide the modal
        setTimeout(function() {
            modal.classList.add('hidden');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto'; // Restore scrolling
        }, 300);
    }

    // Add event listeners for Terms modal
    closeTerms.addEventListener('click', () => closeModal('termsModal'));
    acceptTerms.addEventListener('click', () => closeModal('termsModal'));
    termsOverlay.addEventListener('click', () => closeModal('termsModal'));

    // Add event listeners for Privacy modal
    closePrivacy.addEventListener('click', () => closeModal('privacyModal'));
    acceptPrivacy.addEventListener('click', () => closeModal('privacyModal'));
    privacyOverlay.addEventListener('click', () => closeModal('privacyModal'));
    
    // Close modals with ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (!termsModal.classList.contains('hidden')) {
                closeModal('termsModal');
            }
            if (!privacyModal.classList.contains('hidden')) {
                closeModal('privacyModal');
            }
        }
    });

    // Make the modal functions available globally
    window.openModal = openModal;
    window.closeModal = closeModal;
});