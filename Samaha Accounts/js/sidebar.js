// sidebar.js - إدارة الشريط الجانبي المتقدم

class SidebarManager {
    constructor() {
        this.sidebar = document.getElementById('sidebar');
        this.sidebarToggle = document.getElementById('sidebarToggle');
        this.sidebarOverlay = document.getElementById('sidebarOverlay');
        this.toggleIcon = document.querySelector('.sidebar-toggle-icon');
        this.sidebarItems = document.querySelectorAll('.sidebar-item:not(.logout-btn)');
        this.isAnimating = false;
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.setupPageTransitions();
        this.setupHoverEffects();
        this.setupFloatingParticles();
        this.setupActivePageHighlight();
        this.setupKeyboardNavigation();
        this.setupScrollEffects();
        this.setupCustomScrolling();
        this.setupScrollIndicator();
    }
    
    setupEventListeners() {
        // Toggle sidebar on mobile
        if (this.sidebarToggle) {
            this.sidebarToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleSidebar();
            });
        }
        
        // Close sidebar when clicking overlay
        if (this.sidebarOverlay) {
            this.sidebarOverlay.addEventListener('click', () => {
                this.closeSidebar();
            });
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 768 && this.sidebar) {
                if (!this.sidebar.contains(e.target) && 
                    !this.sidebarToggle?.contains(e.target)) {
                    this.closeSidebar();
                }
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                this.closeSidebar();
            }
        });
        
        // Handle escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && window.innerWidth < 768) {
                this.closeSidebar();
            }
        });
    }
    
    toggleSidebar() {
        if (this.isAnimating) return;
        
        this.isAnimating = true;
        
        if (this.sidebar?.classList.contains('show')) {
            this.closeSidebar();
        } else {
            this.openSidebar();
        }
        
        setTimeout(() => {
            this.isAnimating = false;
        }, 300);
    }
    
    openSidebar() {
        if (this.sidebar) {
            this.sidebar.classList.add('show');
            this.addRippleEffect(this.sidebarToggle);
        }
        if (this.sidebarOverlay) {
            this.sidebarOverlay.classList.remove('hidden');
        }
        if (this.toggleIcon) {
            this.toggleIcon.classList.add('active');
        }
        
        // Animate sidebar items
        this.animateSidebarItems('in');
    }
    
    closeSidebar() {
        if (this.sidebar) {
            this.sidebar.classList.remove('show');
        }
        if (this.sidebarOverlay) {
            this.sidebarOverlay.classList.add('hidden');
        }
        if (this.toggleIcon) {
            this.toggleIcon.classList.remove('active');
        }
        
        // Animate sidebar items
        this.animateSidebarItems('out');
    }
    
    animateSidebarItems(direction) {
        const items = document.querySelectorAll('.sidebar-item');
        items.forEach((item, index) => {
            setTimeout(() => {
                if (direction === 'in') {
                    item.style.animation = `slideInRight 0.3s ease-out ${index * 0.05}s both`;
                } else {
                    item.style.animation = `slideOutRight 0.3s ease-in ${index * 0.02}s both`;
                }
            }, index * 20);
        });
    }
    
    setupPageTransitions() {
        this.sidebarItems.forEach(item => {
            item.addEventListener('click', (e) => {
                const href = item.getAttribute('href');
                if (href && href !== '#' && !href.startsWith('javascript:')) {
                    e.preventDefault();
                    this.navigateWithTransition(href, item);
                }
            });
        });
    }
    
    navigateWithTransition(href, clickedItem) {
        // Add loading state
        clickedItem.style.opacity = '0.7';
        clickedItem.style.transform = 'scale(0.95)';
        
        // Create loading indicator
        const loadingIndicator = document.createElement('div');
        loadingIndicator.className = 'loading-indicator';
        loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        clickedItem.appendChild(loadingIndicator);
        
        // Add page transition effect
        this.createPageTransitionEffect();
        
        // Navigate after animation
        setTimeout(() => {
            window.location.href = href;
        }, 300);
    }
    
    createPageTransitionEffect() {
        const overlay = document.createElement('div');
        overlay.className = 'page-transition-overlay';
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            right: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #9333ea, #3b82f6);
            z-index: 9999;
            transition: right 0.5s ease;
        `;
        
        document.body.appendChild(overlay);
        
        setTimeout(() => {
            overlay.style.right = '0';
        }, 10);
    }
    
    setupHoverEffects() {
        this.sidebarItems.forEach(item => {
            item.addEventListener('mouseenter', () => {
                this.addHoverEffect(item);
            });
            
            item.addEventListener('mouseleave', () => {
                this.removeHoverEffect(item);
            });
        });
    }
    
    addHoverEffect(item) {
        const icon = item.querySelector('i');
        if (icon) {
            icon.style.transform = 'scale(1.2) rotate(5deg)';
            icon.style.textShadow = '0 0 15px currentColor';
        }
        
        // Add glow effect
        item.style.boxShadow = '0 0 20px rgba(147, 51, 234, 0.3)';
        
        // Create hover particles
        this.createHoverParticles(item);
    }
    
    removeHoverEffect(item) {
        const icon = item.querySelector('i');
        if (icon) {
            icon.style.transform = '';
            icon.style.textShadow = '';
        }
        
        item.style.boxShadow = '';
    }
    
    createHoverParticles(element) {
        for (let i = 0; i < 3; i++) {
            setTimeout(() => {
                const particle = document.createElement('div');
                particle.style.cssText = `
                    position: absolute;
                    width: 4px;
                    height: 4px;
                    background: rgba(147, 51, 234, 0.8);
                    border-radius: 50%;
                    pointer-events: none;
                    left: ${Math.random() * 100}%;
                    top: ${Math.random() * 100}%;
                    animation: particleFloat 1s ease-out forwards;
                `;
                
                element.style.position = 'relative';
                element.appendChild(particle);
                
                setTimeout(() => {
                    particle.remove();
                }, 1000);
            }, i * 100);
        }
    }
    
    setupFloatingParticles() {
        if (!this.sidebar) return;
        
        setInterval(() => {
            this.createFloatingParticle();
        }, 2000);
    }
    
    createFloatingParticle() {
        const particle = document.createElement('div');
        particle.style.cssText = `
            position: absolute;
            width: ${Math.random() * 4 + 2}px;
            height: ${Math.random() * 4 + 2}px;
            background: rgba(147, 51, 234, ${Math.random() * 0.5 + 0.3});
            border-radius: 50%;
            pointer-events: none;
            left: ${Math.random() * 100}%;
            top: 100%;
            animation: floatUp ${Math.random() * 2 + 3}s linear infinite;
        `;
        
        this.sidebar.appendChild(particle);
        
        setTimeout(() => {
            particle.remove();
        }, 5000);
    }
    
    setupActivePageHighlight() {
        const currentPage = window.location.pathname.split('/').pop();
        const activeItem = document.querySelector(`[href="${currentPage}"]`);
        
        if (activeItem) {
            activeItem.classList.add('active-item');
            this.addActiveItemEffect(activeItem);
        }
    }
    
    addActiveItemEffect(item) {
        // Add pulsing effect
        const pulseEffect = document.createElement('div');
        pulseEffect.className = 'pulse-effect';
        pulseEffect.style.cssText = `
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(147, 51, 234, 0.2);
            border-radius: 8px;
            animation: pulse 2s infinite;
            pointer-events: none;
        `;
        
        item.style.position = 'relative';
        item.appendChild(pulseEffect);
    }
    
    setupKeyboardNavigation() {
        let currentIndex = 0;
        const items = Array.from(this.sidebarItems);
        
        document.addEventListener('keydown', (e) => {
            if (!this.sidebar?.classList.contains('show') && window.innerWidth < 768) {
                return;
            }
            
            switch (e.key) {
                case 'ArrowUp':
                    e.preventDefault();
                    currentIndex = Math.max(0, currentIndex - 1);
                    this.highlightItem(items[currentIndex]);
                    break;
                    
                case 'ArrowDown':
                    e.preventDefault();
                    currentIndex = Math.min(items.length - 1, currentIndex + 1);
                    this.highlightItem(items[currentIndex]);
                    break;
                    
                case 'Enter':
                    e.preventDefault();
                    if (items[currentIndex]) {
                        items[currentIndex].click();
                    }
                    break;
            }
        });
    }
    
    highlightItem(item) {
        // Remove previous highlights
        document.querySelectorAll('.keyboard-highlight').forEach(el => {
            el.classList.remove('keyboard-highlight');
        });
        
        // Add highlight to current item
        if (item) {
            item.classList.add('keyboard-highlight');
            item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
    
    setupScrollEffects() {
        if (!this.sidebar) return;
        
        let lastScrollTop = 0;
        
        this.sidebar.addEventListener('scroll', () => {
            const scrollTop = this.sidebar.scrollTop;
            const scrollDirection = scrollTop > lastScrollTop ? 'down' : 'up';
            
            // Add scroll-based animations
            this.sidebarItems.forEach((item, index) => {
                const rect = item.getBoundingClientRect();
                const sidebarRect = this.sidebar.getBoundingClientRect();
                
                if (rect.top >= sidebarRect.top && rect.bottom <= sidebarRect.bottom) {
                    item.style.opacity = '1';
                    item.style.transform = 'translateX(0)';
                } else {
                    item.style.opacity = '0.5';
                    item.style.transform = scrollDirection === 'down' ? 'translateX(10px)' : 'translateX(-10px)';
                }
            });
            
            lastScrollTop = scrollTop;
        });
    }
    
    setupCustomScrolling() {
        if (!this.sidebar) return;
        
        // Enhanced mouse wheel scrolling
        this.sidebar.addEventListener('wheel', (e) => {
            e.preventDefault();
            
            const delta = e.deltaY;
            const scrollSpeed = 30; // Adjust scroll speed
            
            // Smooth scroll with easing
            this.smoothScroll(this.sidebar.scrollTop + (delta > 0 ? scrollSpeed : -scrollSpeed));
        }, { passive: false });
        
        // Touch scrolling for mobile
        let startY = 0;
        let currentY = 0;
        let isScrolling = false;
        
        this.sidebar.addEventListener('touchstart', (e) => {
            startY = e.touches[0].clientY;
            isScrolling = true;
        });
        
        this.sidebar.addEventListener('touchmove', (e) => {
            if (!isScrolling) return;
            
            currentY = e.touches[0].clientY;
            const deltaY = startY - currentY;
            
            this.smoothScroll(this.sidebar.scrollTop + deltaY * 0.5);
            startY = currentY;
        });
        
        this.sidebar.addEventListener('touchend', () => {
            isScrolling = false;
        });
    }
    
    smoothScroll(targetScrollTop) {
        const startScrollTop = this.sidebar.scrollTop;
        const distance = targetScrollTop - startScrollTop;
        const duration = 200;
        let startTime = null;
        
        const animateScroll = (currentTime) => {
            if (startTime === null) startTime = currentTime;
            const timeElapsed = currentTime - startTime;
            const progress = Math.min(timeElapsed / duration, 1);
            
            // Easing function (ease-out)
            const easeOut = 1 - Math.pow(1 - progress, 3);
            
            this.sidebar.scrollTop = startScrollTop + (distance * easeOut);
            
            if (progress < 1) {
                requestAnimationFrame(animateScroll);
            }
        };
        
        requestAnimationFrame(animateScroll);
    }
    
    setupScrollIndicator() {
        if (!this.sidebar) return;
        
        // Create scroll progress indicator
        const scrollIndicator = document.createElement('div');
        scrollIndicator.className = 'scroll-progress-indicator';
        scrollIndicator.style.cssText = `
            position: fixed;
            top: 0;
            right: 0;
            width: 3px;
            height: 0%;
            background: linear-gradient(to bottom, #9333ea, #3b82f6);
            z-index: 61;
            transition: all 0.3s ease;
            border-radius: 0 0 0 2px;
            box-shadow: 0 0 10px rgba(147, 51, 234, 0.5);
        `;
        
        document.body.appendChild(scrollIndicator);
        
        // Update scroll indicator on scroll
        this.sidebar.addEventListener('scroll', () => {
            const scrollTop = this.sidebar.scrollTop;
            const scrollHeight = this.sidebar.scrollHeight - this.sidebar.clientHeight;
            const scrollProgress = (scrollTop / scrollHeight) * 100;
            
            scrollIndicator.style.height = `${Math.min(scrollProgress, 100)}%`;
            
            // Add glow effect when scrolling
            scrollIndicator.style.boxShadow = `0 0 ${10 + scrollProgress * 0.2}px rgba(147, 51, 234, ${0.5 + scrollProgress * 0.005})`;
        });
        
        // Hide indicator when not hovering sidebar
        this.sidebar.addEventListener('mouseenter', () => {
            scrollIndicator.style.opacity = '1';
        });
        
        this.sidebar.addEventListener('mouseleave', () => {
            scrollIndicator.style.opacity = '0.3';
        });
    }
    
    addRippleEffect(element) {
        const ripple = document.createElement('div');
        const rect = element.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        
        ripple.style.cssText = `
            position: absolute;
            width: ${size}px;
            height: ${size}px;
            background: rgba(147, 51, 234, 0.3);
            border-radius: 50%;
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
            left: 50%;
            top: 50%;
            margin-left: -${size / 2}px;
            margin-top: -${size / 2}px;
        `;
        
        element.style.position = 'relative';
        element.appendChild(ripple);
        
        setTimeout(() => {
            ripple.remove();
        }, 600);
    }
}

// Initialize sidebar when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new SidebarManager();
    
    // Add required CSS animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes slideOutRight {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(30px);
            }
        }
        
        @keyframes floatUp {
            0% {
                transform: translateY(0) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(-100vh) rotate(360deg);
                opacity: 0;
            }
        }
        
        @keyframes particleFloat {
            0% {
                transform: translateY(0) scale(1);
                opacity: 1;
            }
            100% {
                transform: translateY(-20px) scale(0);
                opacity: 0;
            }
        }
        
        @keyframes pulse {
            0%, 100% {
                opacity: 0.3;
                transform: scale(1);
            }
            50% {
                opacity: 0.1;
                transform: scale(1.05);
            }
        }
        
        @keyframes ripple {
            to {
                transform: scale(2);
                opacity: 0;
            }
        }
        
        .keyboard-highlight {
            background: rgba(147, 51, 234, 0.4) !important;
            border: 2px solid rgba(147, 51, 234, 0.8) !important;
            transform: scale(1.02);
            transition: all 0.2s ease;
        }
        
        .loading-indicator {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(147, 51, 234, 0.8);
            font-size: 12px;
        }
        
        .sidebar-item {
            transition: all 0.3s ease;
        }
        
        .sidebar-item:hover {
            transform: translateX(-5px);
        }
        
        /* Mobile optimizations */
        @media (max-width: 768px) {
            .sidebar-container {
                width: 280px;
            }
            
            .sidebar-item {
                padding: 12px;
                margin: 4px 0;
            }
            
            .sidebar-text {
                font-size: 14px;
            }
        }
    `;
    
    document.head.appendChild(style);
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = SidebarManager;
}