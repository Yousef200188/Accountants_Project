// Notifications System for Samaha Accounting
// نظام الإشعارات لسماحة المحاسبي

class NotificationSystem {
    constructor() {
        this.notifications = [];
        this.unreadCount = 0;
        this.isDropdownOpen = false;
        this.updateInterval = null;
        this.init();
    }

    init() {
        this.createNotificationBell();
        this.loadNotifications();
        this.startPeriodicUpdate();
        this.setupEventListeners();
    }

    createNotificationBell() {
        // Find the header or navigation area to add the notification bell
        const header = document.querySelector('.glass-dark') || document.querySelector('header') || document.querySelector('nav');
        if (!header) return;

        // Create notification container
        const notificationContainer = document.createElement('div');
        notificationContainer.className = 'notification-container relative';
        notificationContainer.innerHTML = `
            <button id="notification-bell" class="notification-bell relative p-3 rounded-full glass-effect hover:bg-white/20 transition-all duration-300 group">
                <i class="fas fa-bell text-white text-xl group-hover:text-purple-300 transition-colors duration-300"></i>
                <span id="notification-badge" class="notification-badge absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-bold opacity-0 scale-0 transition-all duration-300">0</span>
                <div class="absolute inset-0 rounded-full bg-purple-500/20 scale-0 group-hover:scale-110 transition-transform duration-300"></div>
            </button>
            
            <!-- Notification Dropdown -->
            <div id="notification-dropdown" class="notification-dropdown absolute left-0 top-full mt-2 w-80 glass-dark rounded-2xl border border-white/20 shadow-2xl opacity-0 scale-95 pointer-events-none transition-all duration-300 z-50">
                <div class="p-4 border-b border-white/10">
                    <div class="flex items-center justify-between">
                        <h3 class="text-white font-bold text-lg">
                            <i class="fas fa-bell ml-2 text-purple-400"></i>
                            الإشعارات
                        </h3>
                        <button id="mark-all-read" class="text-purple-300 hover:text-purple-200 text-sm transition-colors duration-300">
                            تحديد الكل كمقروء
                        </button>
                    </div>
                    <p class="text-purple-200 text-sm mt-1">
                        <span id="unread-count-text">لا توجد إشعارات جديدة</span>
                    </p>
                </div>
                
                <div id="notifications-list" class="max-h-96 overflow-y-auto custom-scrollbar">
                    <div class="p-4 text-center text-purple-200">
                        <i class="fas fa-bell-slash text-4xl mb-3 opacity-50"></i>
                        <p>لا توجد إشعارات حالياً</p>
                    </div>
                </div>
                
                <div class="p-3 border-t border-white/10">
                    <button id="clear-all-notifications" class="w-full text-center text-purple-300 hover:text-purple-200 text-sm py-2 transition-colors duration-300">
                        <i class="fas fa-trash ml-2"></i>
                        مسح جميع الإشعارات
                    </button>
                </div>
            </div>
        `;

        // Add to header (try to find a suitable location)
        const headerContent = header.querySelector('.flex') || header;
        if (headerContent) {
            headerContent.appendChild(notificationContainer);
        }

        // Add custom styles
        this.addNotificationStyles();
    }

    addNotificationStyles() {
        const style = document.createElement('style');
        style.textContent = `
            .notification-container {
                position: relative;
                z-index: 1000;
            }
            
            .notification-bell {
                position: relative;
                overflow: hidden;
            }
            
            .notification-badge.show {
                opacity: 1;
                scale: 1;
                animation: pulse 2s infinite;
            }
            
            @keyframes pulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.1); }
            }
            
            .notification-dropdown.show {
                opacity: 1;
                scale: 1;
                pointer-events: auto;
            }
            
            .notification-item {
                transition: all 0.3s ease;
                border-left: 4px solid transparent;
            }
            
            .notification-item:hover {
                background: rgba(255, 255, 255, 0.1);
                border-left-color: #9333EA;
            }
            
            .notification-item.unread {
                background: rgba(147, 51, 234, 0.1);
                border-left-color: #9333EA;
            }
            
            .notification-item.unread .notification-dot {
                background: #EF4444;
                animation: glow 2s infinite;
            }
            
            @keyframes glow {
                0%, 100% { box-shadow: 0 0 5px #EF4444; }
                50% { box-shadow: 0 0 15px #EF4444, 0 0 25px #EF4444; }
            }
            
            .custom-scrollbar::-webkit-scrollbar {
                width: 6px;
            }
            
            .custom-scrollbar::-webkit-scrollbar-track {
                background: rgba(255, 255, 255, 0.1);
                border-radius: 3px;
            }
            
            .custom-scrollbar::-webkit-scrollbar-thumb {
                background: rgba(147, 51, 234, 0.6);
                border-radius: 3px;
            }
            
            .custom-scrollbar::-webkit-scrollbar-thumb:hover {
                background: rgba(147, 51, 234, 0.8);
            }
            
            .notification-icon {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                color: white;
                margin-left: 12px;
                flex-shrink: 0;
            }
            
            .icon-income { background: linear-gradient(135deg, #10B981, #059669); }
            .icon-client { background: linear-gradient(135deg, #3B82F6, #1D4ED8); }
            .icon-crm { background: linear-gradient(135deg, #8B5CF6, #7C3AED); }
            .icon-reference { background: linear-gradient(135deg, #F59E0B, #D97706); }
            .icon-expense { background: linear-gradient(135deg, #EF4444, #DC2626); }
            .icon-employee { background: linear-gradient(135deg, #6366F1, #4F46E5); }
            .icon-default { background: linear-gradient(135deg, #6B7280, #4B5563); }
        `;
        document.head.appendChild(style);
    }

    setupEventListeners() {
        // Bell click event
        document.addEventListener('click', (e) => {
            const bell = document.getElementById('notification-bell');
            const dropdown = document.getElementById('notification-dropdown');
            
            if (bell && bell.contains(e.target)) {
                e.preventDefault();
                this.toggleDropdown();
            } else if (dropdown && !dropdown.contains(e.target)) {
                this.closeDropdown();
            }
        });

        // Mark all as read
        document.addEventListener('click', (e) => {
            if (e.target.id === 'mark-all-read') {
                this.markAllAsRead();
            }
        });

        // Clear all notifications
        document.addEventListener('click', (e) => {
            if (e.target.id === 'clear-all-notifications') {
                this.clearAllNotifications();
            }
        });

        // Keyboard events
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isDropdownOpen) {
                this.closeDropdown();
            }
        });
    }

    async loadNotifications() {
        try {
            const formData = new FormData();
            formData.append('action', 'get_notifications');

            const response = await fetch('notifications-handler.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.notifications = data.notifications || [];
                this.updateNotificationDisplay();
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }

    updateNotificationDisplay() {
        this.unreadCount = this.notifications.filter(n => !n.is_read).length;
        this.updateBadge();
        this.renderNotifications();
    }

    updateBadge() {
        const badge = document.getElementById('notification-badge');
        const unreadCountText = document.getElementById('unread-count-text');
        
        if (badge) {
            badge.textContent = this.unreadCount;
            if (this.unreadCount > 0) {
                badge.classList.add('show');
            } else {
                badge.classList.remove('show');
            }
        }

        if (unreadCountText) {
            if (this.unreadCount > 0) {
                unreadCountText.textContent = `${this.unreadCount} إشعار جديد`;
            } else {
                unreadCountText.textContent = 'لا توجد إشعارات جديدة';
            }
        }
    }

    renderNotifications() {
        const notificationsList = document.getElementById('notifications-list');
        if (!notificationsList) return;

        if (this.notifications.length === 0) {
            notificationsList.innerHTML = `
                <div class="p-4 text-center text-purple-200">
                    <i class="fas fa-bell-slash text-4xl mb-3 opacity-50"></i>
                    <p>لا توجد إشعارات حالياً</p>
                </div>
            `;
            return;
        }

        const notificationsHTML = this.notifications.map(notification => {
            const icon = this.getNotificationIcon(notification.type);
            const timeAgo = this.getTimeAgo(notification.created_at);
            const unreadClass = notification.is_read ? '' : 'unread';
            
            return `
                <div class="notification-item ${unreadClass} p-4 border-b border-white/5 cursor-pointer" data-id="${notification.id}">
                    <div class="flex items-start">
                        <div class="notification-icon ${icon.class}">
                            <i class="${icon.icon}"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-1">
                                <p class="text-white font-semibold text-sm truncate">
                                    ${notification.title}
                                </p>
                                ${!notification.is_read ? '<div class="notification-dot w-2 h-2 bg-red-500 rounded-full flex-shrink-0"></div>' : ''}
                            </div>
                            <p class="text-purple-200 text-sm mb-2 line-clamp-2">
                                ${notification.message}
                            </p>
                            <div class="flex items-center justify-between">
                                <span class="text-purple-300 text-xs">
                                    <i class="fas fa-clock ml-1"></i>
                                    ${timeAgo}
                                </span>
                                ${notification.action_url ? `
                                    <button class="text-purple-400 hover:text-purple-300 text-xs transition-colors duration-300" onclick="window.location.href='${notification.action_url}'">
                                        <i class="fas fa-external-link-alt ml-1"></i>
                                        عرض
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        notificationsList.innerHTML = notificationsHTML;

        // Add click events to mark as read
        notificationsList.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', () => {
                const notificationId = item.dataset.id;
                this.markAsRead(notificationId);
            });
        });
    }

    getNotificationIcon(type) {
        const icons = {
            'income': { icon: 'fas fa-coins', class: 'icon-income' },
            'client': { icon: 'fas fa-user-plus', class: 'icon-client' },
            'crm': { icon: 'fas fa-tasks', class: 'icon-crm' },
            'reference': { icon: 'fas fa-link', class: 'icon-reference' },
            'expense': { icon: 'fas fa-receipt', class: 'icon-expense' },
            'employee': { icon: 'fas fa-user-tie', class: 'icon-employee' }
        };
        
        return icons[type] || { icon: 'fas fa-bell', class: 'icon-default' };
    }

    getTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffTime = Math.abs(now - date);
        const diffMinutes = Math.floor(diffTime / (1000 * 60));
        const diffHours = Math.floor(diffTime / (1000 * 60 * 60));
        const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffMinutes < 1) {
            return 'الآن';
        } else if (diffMinutes < 60) {
            return `منذ ${diffMinutes} دقيقة`;
        } else if (diffHours < 24) {
            return `منذ ${diffHours} ساعة`;
        } else if (diffDays === 1) {
            return 'أمس';
        } else if (diffDays < 7) {
            return `منذ ${diffDays} أيام`;
        } else {
            return date.toLocaleDateString('ar-SA');
        }
    }

    toggleDropdown() {
        const dropdown = document.getElementById('notification-dropdown');
        if (!dropdown) return;

        this.isDropdownOpen = !this.isDropdownOpen;
        
        if (this.isDropdownOpen) {
            dropdown.classList.add('show');
            // Mark notifications as seen (but not read)
            this.markNotificationsAsSeen();
        } else {
            dropdown.classList.remove('show');
        }
    }

    closeDropdown() {
        const dropdown = document.getElementById('notification-dropdown');
        if (dropdown) {
            dropdown.classList.remove('show');
            this.isDropdownOpen = false;
        }
    }

    async markAsRead(notificationId) {
        try {
            const formData = new FormData();
            formData.append('action', 'mark_as_read');
            formData.append('notification_id', notificationId);

            const response = await fetch('notifications-handler.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // Update local notification
                const notification = this.notifications.find(n => n.id == notificationId);
                if (notification) {
                    notification.is_read = true;
                    this.updateNotificationDisplay();
                }
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    async markAllAsRead() {
        try {
            const formData = new FormData();
            formData.append('action', 'mark_all_as_read');

            const response = await fetch('notifications-handler.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // Update all notifications as read
                this.notifications.forEach(notification => {
                    notification.is_read = true;
                });
                this.updateNotificationDisplay();
            }
        } catch (error) {
            console.error('Error marking all notifications as read:', error);
        }
    }

    async clearAllNotifications() {
        if (!confirm('هل أنت متأكد من حذف جميع الإشعارات؟')) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'clear_all_notifications');

            const response = await fetch('notifications-handler.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.notifications = [];
                this.updateNotificationDisplay();
            }
        } catch (error) {
            console.error('Error clearing notifications:', error);
        }
    }

    async markNotificationsAsSeen() {
        try {
            const formData = new FormData();
            formData.append('action', 'mark_as_seen');

            await fetch('notifications-handler.php', {
                method: 'POST',
                body: formData
            });
        } catch (error) {
            console.error('Error marking notifications as seen:', error);
        }
    }

    startPeriodicUpdate() {
        // Update notifications every 30 seconds
        this.updateInterval = setInterval(() => {
            this.loadNotifications();
        }, 30000);
    }

    stopPeriodicUpdate() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
            this.updateInterval = null;
        }
    }

    // Static method to add a new notification
    static async addNotification(type, title, message, actionUrl = null) {
        try {
            const formData = new FormData();
            formData.append('action', 'add_notification');
            formData.append('type', type);
            formData.append('title', title);
            formData.append('message', message);
            if (actionUrl) {
                formData.append('action_url', actionUrl);
            }

            const response = await fetch('notifications-handler.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            return data.success;
        } catch (error) {
            console.error('Error adding notification:', error);
            return false;
        }
    }
}

// Initialize notification system when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.notificationSystem = new NotificationSystem();
});

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (window.notificationSystem) {
        window.notificationSystem.stopPeriodicUpdate();
    }
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = NotificationSystem;
}