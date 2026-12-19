/**
 * FAQ Functionality Script
 * Makes the FAQ section interactive without modifying the HTML structure
 */

// Office Information Data
const officeInfo = {
    'pnp': {
        title: 'Philippine National Police',
        description: 'Responsible for maintaining peace and order, preventing and investigating crimes, and ensuring public safety in Padre Garcia.',
        services: ['Crime Prevention', 'Traffic Management', 'Emergency Response', 'Community Policing']
    },
    'bfp': {
        title: 'Bureau of Fire Protection',
        description: 'Provides fire prevention, fire suppression, and emergency medical services to protect lives and property in Padre Garcia.',
        services: ['Fire Prevention', 'Fire Suppression', 'Emergency Medical Services', 'Fire Safety Inspections']
    },
    'mdrrmo': {
        title: 'Municipal Disaster Risk Reduction & Management Office',
        description: 'Coordinates disaster preparedness, response, and recovery efforts to ensure community resilience during emergencies.',
        services: ['Disaster Preparedness', 'Emergency Response', 'Risk Assessment', 'Recovery Coordination']
    },
    'comelec': {
        title: 'Commission on Elections',
        description: 'Ensures free, orderly, honest, peaceful, and credible elections in Padre Garcia.',
        services: ['Voter Registration', 'Election Management', 'Voter Education', 'Election Monitoring']
    },
    'mho': {
        title: 'Municipal Health Office',
        description: 'Provides primary healthcare services and promotes public health programs for the community.',
        services: ['Primary Healthcare', 'Maternal & Child Health', 'Immunization', 'Health Education']
    },
    'mswdo': {
        title: 'Municipal Social Welfare & Development Office',
        description: 'Provides social services and assistance to vulnerable sectors of the community.',
        services: ['Social Assistance', 'Child Protection', 'Senior Citizen Services', 'Disability Support']
    },
    'menro': {
        title: 'Municipal Environment & Natural Resources Office',
        description: 'Manages environmental protection and natural resources conservation in Padre Garcia.',
        services: ['Environmental Protection', 'Waste Management', 'Forest Conservation', 'Environmental Compliance']
    },
    'mao': {
        title: 'Municipal Agriculture Office',
        description: 'Supports agricultural development and provides technical assistance to farmers.',
        services: ['Agricultural Extension', 'Crop Production Support', 'Livestock Development', 'Agricultural Training']
    },
    'mpdo': {
        title: 'Municipal Planning & Development Office',
        description: 'Coordinates planning and development initiatives for sustainable community growth.',
        services: ['Development Planning', 'Project Coordination', 'Data Management', 'Policy Formulation']
    },
    'mayor': {
        title: "Mayor's Office",
        description: 'Provides executive leadership and administrative oversight for municipal governance.',
        services: ['Executive Leadership', 'Policy Implementation', 'Public Service', 'Community Development']
    },
    'vice-mayor': {
        title: "Vice Mayor's Office",
        description: 'Assists in municipal governance and serves as presiding officer of the municipal council.',
        services: ['Legislative Support', 'Council Leadership', 'Community Relations', 'Administrative Assistance']
    },
    'admin': {
        title: "Administrator's Office",
        description: 'Manages administrative operations and coordinates municipal services.',
        services: ['Administrative Management', 'Service Coordination', 'Records Management', 'Staff Supervision']
    },
    'tourism': {
        title: 'Municipal Tourism, Culture & Arts Office',
        description: 'Promotes local tourism, preserves cultural heritage, and develops arts programs.',
        services: ['Tourism Promotion', 'Cultural Preservation', 'Arts Development', 'Event Coordination']
    },
    'engineering': {
        title: 'Municipal Engineering Office',
        description: 'Manages infrastructure projects and provides engineering services for the municipality.',
        services: ['Infrastructure Development', 'Construction Supervision', 'Road Maintenance', 'Technical Services']
    },
    'assessor': {
        title: 'Municipal Assessor Office',
        description: 'Assesses and values real properties for taxation purposes.',
        services: ['Property Assessment', 'Tax Mapping', 'Valuation Services', 'Assessment Records']
    },
    'water': {
        title: 'Water Works',
        description: 'Manages water supply and distribution systems for the municipality.',
        services: ['Water Supply Management', 'Distribution Systems', 'Water Quality Monitoring', 'Maintenance Services']
    },
    'livestock': {
        title: 'Livestock Auction Market',
        description: 'Facilitates livestock trading and provides market services for farmers.',
        services: ['Livestock Trading', 'Market Services', 'Price Monitoring', 'Quality Assurance']
    },
    'bplo': {
        title: 'Business Permit & Licensing Office',
        description: 'Issues business permits and licenses for commercial establishments.',
        services: ['Business Registration', 'Permit Issuance', 'License Renewal', 'Compliance Monitoring']
    }
};

function showOfficeInfo(officeCode) {
    const office = officeInfo[officeCode];
    if (!office) return;

    const servicesList = office.services.map(service => `<li>• ${service}</li>`).join('');

    Swal.fire({
        title: office.title,
        html: `
            <div class="text-left">
                <p class="mb-4 text-gray-700">${office.description}</p>
                <h4 class="font-semibold text-gray-800 mb-2">Services:</h4>
                <ul class="text-sm text-gray-600 space-y-1">
                    ${servicesList}
                </ul>
            </div>
        `,
        icon: 'info',
        confirmButtonText: 'Close',
        confirmButtonColor: '#3085d6',
        width: '500px',
        customClass: {
            popup: 'rounded-xl',
            title: 'text-xl font-bold text-gray-800',
            htmlContainer: 'text-left'
        }
    });
}

// Terms and Conditions Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    const termsLink = document.getElementById('termsLink');
    const termsModal = document.getElementById('termsModal');
    const termsOverlay = document.getElementById('termsOverlay');
    const closeTerms = document.getElementById('closeTerms');
    const acceptTerms = document.getElementById('acceptTerms');
    const modalContent = termsModal.querySelector('.relative');
    
    // Show modal with animation - improved implementation
    termsLink.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Make modal visible
        termsModal.classList.remove('hidden');
        termsModal.style.display = 'flex';
        
        // Force a reflow to enable transitions
        void termsModal.offsetWidth;
        
        // Show the backdrop
        termsOverlay.style.opacity = '1';
        
        // Animate in the modal content
        modalContent.style.opacity = '1';
        modalContent.style.transform = 'scale(1)';
        
        // Prevent background scrolling
        document.body.style.overflow = 'hidden';
    });
    
    // Close modal function with animation - improved implementation
    const closeModal = function() {
        
        // Fade out backdrop
        termsOverlay.style.opacity = '0';
        
        // Animate out the modal content
        modalContent.style.opacity = '0';
        modalContent.style.transform = 'scale(0.95)';
        
        // After animation completes, hide the modal
        setTimeout(function() {
            termsModal.classList.add('hidden');
            termsModal.style.display = 'none';
            document.body.style.overflow = 'auto'; // Restore scrolling
        }, 300);
    };
    
    closeTerms.addEventListener('click', closeModal);
    acceptTerms.addEventListener('click', closeModal);
    termsOverlay.addEventListener('click', closeModal);
    
    // Close modal with ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !termsModal.classList.contains('hidden')) {
            closeModal();
        }
    });
});

// Privacy Policy Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Privacy Policy Modal Setup
    const privacyLink = document.getElementById('privacyLink');
    const privacyModal = document.getElementById('privacyModal');
    const privacyOverlay = document.getElementById('privacyOverlay');
    const closePrivacy = document.getElementById('closePrivacy');
    const acceptPrivacy = document.getElementById('acceptPrivacy');
    const privacyContent = privacyModal.querySelector('.relative');
    
    if (privacyLink) {
        privacyLink.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Make modal visible
            privacyModal.classList.remove('hidden');
            privacyModal.style.display = 'flex';
            
            // Force a reflow to enable transitions
            void privacyModal.offsetWidth;
            
            // Show the backdrop
            privacyOverlay.style.opacity = '1';
            
            // Animate in the modal content
            privacyContent.style.opacity = '1';
            privacyContent.style.transform = 'scale(1)';
            
            // Prevent background scrolling
            document.body.style.overflow = 'hidden';
        });
    }
    
    // Close modal function with animation
    const closePrivacyModal = function() {
        // Fade out backdrop
        privacyOverlay.style.opacity = '0';
        
        // Animate out the modal content
        privacyContent.style.opacity = '0';
        privacyContent.style.transform = 'scale(0.95)';
        
        // After animation completes, hide the modal
        setTimeout(function() {
            privacyModal.classList.add('hidden');
            privacyModal.style.display = 'none';
            document.body.style.overflow = 'auto'; // Restore scrolling
        }, 300);
    };
    
    closePrivacy.addEventListener('click', closePrivacyModal);
    acceptPrivacy.addEventListener('click', closePrivacyModal);
    privacyOverlay.addEventListener('click', closePrivacyModal);
    
    // Close modal with ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !privacyModal.classList.contains('hidden')) {
            closePrivacyModal();
        }
    });
});

// Cookies Policy Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Cookies Policy Modal Setup
    const cookiesLink = document.getElementById('cookiesLink');
    const cookiesModal = document.getElementById('cookiesModal');
    const cookiesOverlay = document.getElementById('cookiesOverlay');
    const closeCookies = document.getElementById('closeCookies');
    const acceptCookies = document.getElementById('acceptCookies');
    const cookiesContent = cookiesModal.querySelector('.relative');
    
    if (cookiesLink) {
        cookiesLink.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Make modal visible
            cookiesModal.classList.remove('hidden');
            cookiesModal.style.display = 'flex';
            
            // Force a reflow to enable transitions
            void cookiesModal.offsetWidth;
            
            // Show the backdrop
            cookiesOverlay.style.opacity = '1';
            
            // Animate in the modal content
            cookiesContent.style.opacity = '1';
            cookiesContent.style.transform = 'scale(1)';
            
            // Prevent background scrolling
            document.body.style.overflow = 'hidden';
        });
    }
    
    // Close modal function with animation
    const closeCookiesModal = function() {
        // Fade out backdrop
        cookiesOverlay.style.opacity = '0';
        
        // Animate out the modal content
        cookiesContent.style.opacity = '0';
        cookiesContent.style.transform = 'scale(0.95)';
        
        // After animation completes, hide the modal
        setTimeout(function() {
            cookiesModal.classList.add('hidden');
            cookiesModal.style.display = 'none';
            document.body.style.overflow = 'auto'; // Restore scrolling
        }, 300);
    };
    
    closeCookies.addEventListener('click', closeCookiesModal);
    acceptCookies.addEventListener('click', closeCookiesModal);
    cookiesOverlay.addEventListener('click', closeCookiesModal);
    
    // Close modal with ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !cookiesModal.classList.contains('hidden')) {
            closeCookiesModal();
        }
    });
    
    // Update privacy modal selector to use the ID instead of attribute selector
    const privacyLink = document.getElementById('privacyLink');
});

// Proper Footer Display
window.addEventListener('load', function() {
    // Function to adjust main element height to ensure footer visibility
    function adjustMainHeight() {
        const navbar = document.querySelector('nav');
        const main = document.querySelector('main');
        const footer = document.querySelector('footer');
        
        if (navbar && main && footer) {
            // Make sure the main element takes up at least the full viewport height minus navbar
            // but still allows scrolling for all content
            main.style.minHeight = `calc(100vh - ${navbar.offsetHeight}px)`;
            document.body.style.overflow = 'auto'; // Ensure body can scroll
        }
    }
    
    // Run initially and on window resize
    adjustMainHeight();
    window.addEventListener('resize', adjustMainHeight);
});

// Smooth scroll for navbar links
document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href.startsWith('#')) {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            // Set active class
            document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active-nav'));
            this.classList.add('active-nav');
        }
    });
});

// Set active nav on scroll
window.addEventListener('scroll', () => {
    const sections = [
        { id: 'hero-section', link: 'home-link' },
        { id: 'hazard-map-section' },
        { id: 'hotlines-section' },
        { id: 'faq-section' },
    ];
    let found = false;
    for (const sec of sections) {
        const el = document.getElementById(sec.id);
        if (el) {
            const rect = el.getBoundingClientRect();
            if (rect.top <= 80 && rect.bottom > 80) {
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active-nav'));
                if (sec.link) {
                    document.getElementById(sec.link)?.classList.add('active-nav');
                } else {
                    document.querySelector(`.nav-link[href="#${sec.id}"]`)?.classList.add('active-nav');
                }
                found = true;
                break;
            }
        }
    }
    // If no section is found, remove all active
    if (!found) {
        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active-nav'));
    }
});

// Footer Link Smooth Scroll
document.querySelectorAll('.footer-link').forEach(link => {
    link.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        // Only handle in-page anchors
        if (href && href.startsWith('#')) {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            // Set active class on navbar
            document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active-nav'));
            // Find the corresponding nav-link by href
            const navLink = document.querySelector(`.nav-link[href="${href}"]`);
            if (navLink) navLink.classList.add('active-nav');
            // Special case for Home (index.html or #hero-section)
            if (href === 'index.html' || href === '#hero-section') {
                document.getElementById('home-link')?.classList.add('active-nav');
            }
        }
    });
});

// FAQ Section
document.addEventListener('DOMContentLoaded', function() {
    // Make all FAQ questions clickable
    const faqQuestions = document.querySelectorAll('.faq-question');
    
    faqQuestions.forEach(question => {
        // Add pointer cursor to all questions to indicate they're clickable
        question.style.cursor = 'pointer';
        
        // Add click event listener to each question
        question.addEventListener('click', function() {
            // Find the corresponding answer (next sibling after the question)
            const answer = this.nextElementSibling;
            
            // Find the arrow icon inside the question
            const arrow = this.querySelector('.faq-arrow');
            
            // Toggle the hidden class on the answer
            if (answer.classList.contains('hidden')) {
                // Show the answer
                answer.classList.remove('hidden');
                
                // Rotate the arrow up
                if (arrow) {
                    arrow.style.transform = 'rotate(180deg)';
                }
                
                // Add shadow to indicate active state
                this.parentElement.classList.add('shadow-md');
                this.parentElement.classList.remove('shadow-sm');
            } else {
                // Hide the answer
                answer.classList.add('hidden');
                
                // Rotate the arrow down
                if (arrow) {
                    arrow.style.transform = 'rotate(0deg)';
                }
                
                // Remove shadow when inactive
                this.parentElement.classList.remove('shadow-md');
                this.parentElement.classList.add('shadow-sm');
            }
        });
    });
    
    // Make tab navigation work
    const faqTabs = document.querySelectorAll('.faq-tab');
    const faqSections = document.querySelectorAll('.faq-items');
    
    faqTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            faqTabs.forEach(t => {
                t.classList.remove('active');
                t.classList.remove('bg-blue-100');
                t.classList.remove('text-blue-700');
                t.classList.add('bg-gray-100');
                t.classList.add('text-gray-700');
            });
            
            // Add active class to clicked tab
            this.classList.add('active');
            this.classList.add('bg-blue-100');
            this.classList.add('text-blue-700');
            this.classList.remove('bg-gray-100');
            this.classList.remove('text-gray-700');
            
            // Hide all FAQ sections
            faqSections.forEach(section => {
                section.classList.add('hidden');
            });
            
            // Show the section corresponding to the clicked tab
            const categoryId = this.getAttribute('data-category');
            const targetSection = document.getElementById(categoryId);
            if (targetSection) {
                targetSection.classList.remove('hidden');
            }
        });
    });
    
    // Show first question's answer by default for better UX
    setTimeout(function() {
        // Get the first question in the currently visible category and click it
        const visibleSection = document.querySelector('.faq-items:not(.hidden)');
        if (visibleSection) {
            const firstQuestion = visibleSection.querySelector('.faq-question');
            if (firstQuestion) {
                firstQuestion.click();
            }
        }
    }, 500);
});

// FAQ Tab Functionality (improved for consistent hover/active state)
document.addEventListener('DOMContentLoaded', function() {
    const faqTabs = document.querySelectorAll('.faq-tab');
    const faqSections = document.querySelectorAll('.faq-items');

    faqTabs.forEach(tab => {
        tab.addEventListener('mouseenter', function() {
            if (!this.classList.contains('active')) {
                this.classList.add('faq-tab-hover');
            }
        });
        tab.addEventListener('mouseleave', function() {
            this.classList.remove('faq-tab-hover');
        });

        tab.addEventListener('click', function() {
            // Remove active/hover classes from all tabs
            faqTabs.forEach(t => {
                t.classList.remove('active', 'faq-tab-active', 'faq-tab-hover');
            });

            // Add active classes to clicked tab
            this.classList.add('active', 'faq-tab-active');

            // Hide all FAQ sections
            faqSections.forEach(section => {
                section.classList.add('hidden');
            });

            // Show the section corresponding to the clicked tab
            const categoryId = this.getAttribute('data-category');
            const targetSection = document.getElementById(categoryId);
            if (targetSection) {
                targetSection.classList.remove('hidden');
            }
        });
    });

    // Set the first tab as active on load
    if (faqTabs.length) {
        faqTabs[0].classList.add('active', 'faq-tab-active');
    }

    // Show first question's answer by default for better UX
    setTimeout(function() {
        const visibleSection = document.querySelector('.faq-items:not(.hidden)');
        if (visibleSection) {
            const firstQuestion = visibleSection.querySelector('.faq-question');
            if (firstQuestion) {
                firstQuestion.click();
            }
        }
    }, 500);
});