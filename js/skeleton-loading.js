document.addEventListener('DOMContentLoaded', function() {
    // Logo skeleton
    var logoImg = document.getElementById('logoImg');
    var logoSkeleton = document.getElementById('logoSkeleton');
    if (logoImg && logoSkeleton) {
        logoImg.onload = function() {
            logoSkeleton.style.display = 'none';
            logoImg.style.display = 'block';
        };
        if (logoImg.complete) {
            logoSkeleton.style.display = 'none';
            logoImg.style.display = 'block';
        }
    }

    var landingLogoImg = document.getElementById('landingLogoImg');
    var landingLogoSkeleton = document.getElementById('landingLogoSkeleton');
    if (landingLogoImg && landingLogoSkeleton) {
        landingLogoImg.onload = function() {
            landingLogoSkeleton.style.display = 'none';
            landingLogoImg.style.display = 'block';
        };
        if (landingLogoImg.complete) {
            landingLogoSkeleton.style.display = 'none';
            landingLogoImg.style.display = 'block';
        }
    }

    // Profile skeleton
    var profileImg = document.getElementById('profileImg');
    var profileSkeleton = document.getElementById('profileSkeleton');
    if (profileImg && profileSkeleton) {
        profileImg.onload = function() {
            profileSkeleton.style.display = 'none';
            profileImg.style.display = 'block';
        };
        if (profileImg.complete) {
            profileSkeleton.style.display = 'none';
            profileImg.style.display = 'block';
        }
    }

    // Settings profile skeleton
    var profileImgSettings = document.getElementById('profileImgSettings');
    var profileSkeletonSettings = document.getElementById('profileSkeletonSettings');
    if (profileImgSettings && profileSkeletonSettings) {
        profileImgSettings.onload = function() {
            profileSkeletonSettings.style.display = 'none';
            profileImgSettings.style.display = 'block';
        };
        if (profileImgSettings.complete) {
            profileSkeletonSettings.style.display = 'none';
            profileImgSettings.style.display = 'block';
        }
    }

    var residentsImg = document.getElementById('residentsImg');
    var residentsSkeleton = document.getElementById('residentsSkeleton');
    if (residentsImg && residentsSkeleton) {
        residentsImg.onload = function() {
            residentsSkeleton.style.display = 'none';
            residentsImg.style.display = 'block';
        };
        // If cached
        if (residentsImg.complete) {
            residentsSkeleton.style.display = 'none';
            residentsImg.style.display = 'block';
        }
    }

    var process1Img = document.getElementById('process1Img');
    var process1Skeleton = document.getElementById('process1Skeleton');
    if (process1Img && process1Skeleton) {
        process1Img.onload = function() {
            process1Skeleton.style.display = 'none';
            process1Img.style.display = 'block';
        };
        if (process1Img.complete && process1Img.naturalWidth !== 0) {
            process1Skeleton.style.display = 'none';
            process1Img.style.display = 'block';
        }
    }

    var process2Img = document.getElementById('process2Img');
    var process2Skeleton = document.getElementById('process2Skeleton');
    if (process2Img && process2Skeleton) {
        process2Img.onload = function() {
            process2Skeleton.style.display = 'none';
            process2Img.style.display = 'block';
        };
        if (process2Img.complete && process2Img.naturalWidth !== 0) {
            process2Skeleton.style.display = 'none';
            process2Img.style.display = 'block';
        }
    }

    var process3Img = document.getElementById('process3Img');
    var process3Skeleton = document.getElementById('process3Skeleton');
    if (process3Img && process3Skeleton) {
        process3Img.onload = function() {
            process3Skeleton.style.display = 'none';
            process3Img.style.display = 'block';
        };
        if (process3Img.complete && process3Img.naturalWidth !== 0) {
            process3Skeleton.style.display = 'none';
            process3Img.style.display = 'block';
        }
    }

    var mdrrmoLogoImg = document.getElementById('mdrrmoLogoImg');
    var mdrrmoLogoSkeleton = document.getElementById('mdrrmoLogoSkeleton');
    if (mdrrmoLogoImg && mdrrmoLogoSkeleton) {
        mdrrmoLogoImg.onload = function() {
            mdrrmoLogoSkeleton.style.display = 'none';
            mdrrmoLogoImg.style.display = 'block';
        };
        if (mdrrmoLogoImg.complete && mdrrmoLogoImg.naturalWidth !== 0) {
            mdrrmoLogoSkeleton.style.display = 'none';
            mdrrmoLogoImg.style.display = 'block';
        }
    }
    var mdrrmoLogoImg2 = document.getElementById('mdrrmoLogoImg2');
    var mdrrmoLogoSkeleton2 = document.getElementById('mdrrmoLogoSkeleton2');
    if (mdrrmoLogoImg2 && mdrrmoLogoSkeleton2) {
        mdrrmoLogoImg2.onload = function() {
            mdrrmoLogoSkeleton2.style.display = 'none';
            mdrrmoLogoImg2.style.display = 'block';
        };
        if (mdrrmoLogoImg2.complete && mdrrmoLogoImg2.naturalWidth !== 0) {
            mdrrmoLogoSkeleton2.style.display = 'none';
            mdrrmoLogoImg2.style.display = 'block';
        }
    }

    var mdrrmoLogoImg3 = document.getElementById('mdrrmoLogoImg3');
    var mdrrmoLogoSkeleton3 = document.getElementById('mdrrmoLogoSkeleton3');
    if (mdrrmoLogoImg3 && mdrrmoLogoSkeleton3) {
        mdrrmoLogoImg3.onload = function() {
            mdrrmoLogoSkeleton3.style.display = 'none';
            mdrrmoLogoImg3.style.display = 'block';
        };
        if (mdrrmoLogoImg3.complete && mdrrmoLogoImg3.naturalWidth !== 0) {
            mdrrmoLogoSkeleton3.style.display = 'none';
            mdrrmoLogoImg3.style.display = 'block';
        }
    }

    var cleanlinessImg = document.getElementById('cleanlinessImg');
    var cleanlinessSkeleton = document.getElementById('cleanlinessSkeleton');
    if (cleanlinessImg && cleanlinessSkeleton) {
        cleanlinessImg.onload = function() {
            cleanlinessSkeleton.style.display = 'none';
            cleanlinessImg.style.display = 'block';
        };
        if (cleanlinessImg.complete && cleanlinessImg.naturalWidth !== 0) {
            cleanlinessSkeleton.style.display = 'none';
            cleanlinessImg.style.display = 'block';
        }
    }

    var searchAndRescueImg = document.getElementById('searchAndRescueImg');
    var searchAndRescueSkeleton = document.getElementById('searchAndRescueSkeleton');
    if (searchAndRescueImg && searchAndRescueSkeleton) {
        searchAndRescueImg.onload = function() {
            searchAndRescueSkeleton.style.display = 'none';
            searchAndRescueImg.style.display = 'block';
        };
        if (searchAndRescueImg.complete && searchAndRescueImg.naturalWidth !== 0) {
            searchAndRescueSkeleton.style.display = 'none';
            searchAndRescueImg.style.display = 'block';
        }
    }

});

function removeSkeleton() {
    document.querySelectorAll('.skeleton-text, .skeleton-box, .skeleton-img').forEach(el => {
        el.classList.remove('skeleton-text', 'skeleton-box', 'skeleton-img');
        el.style.background = '';
        el.style.color = '';
        el.style.animation = '';
    });
}

window.addEventListener('load', function() {
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(removeSkeleton);
    } else {
        removeSkeleton();
    }
});