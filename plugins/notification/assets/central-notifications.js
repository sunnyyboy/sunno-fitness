(function($) {
    'use strict';

    class CentralNotifications {
        constructor() {
            this.coachId = centralNotifications.coach_id;
            this.ajaxUrl = centralNotifications.ajax_url;
            this.nonce = centralNotifications.nonce;
            this.notificationsPageUrl = centralNotifications.notifications_page_url;
            this.currentPage = 0;
            this.loading = false;
            this.hasMore = true;
            this.currentFilters = {};
            
            this.init();
        }

        init() {
            this.bindEvents();
            this.loadNotifications();
            this.loadStats();
            
            // Auto-refresh every 30 seconds
            setInterval(() => {
                this.loadStats();
            }, 30000);
        }

        bindEvents() {
            // Mark as read
            $(document).on('click', '.mark-notification-read', (e) => {
                e.stopPropagation();
                this.markAsRead($(e.target).closest('.mark-notification-read').data('id'));
            });

            // Mark all as read
            $(document).on('click', '.mark-all-read', (e) => {
                this.markAllAsRead();
            });

            // Delete notification
            $(document).on('click', '.delete-notification', (e) => {
                e.stopPropagation();
                this.deleteNotification($(e.target).closest('.delete-notification').data('id'));
            });

            // Clear all notifications
            $(document).on('click', '.clear-all', (e) => {
                this.clearAllNotifications();
            });

            // Apply filters
            $(document).on('click', '#apply-filters', (e) => {
                this.currentPage = 0;
                this.hasMore = true;
                this.loadNotifications();
            });

            // Load more
            $(document).on('click', '#load-more', (e) => {
                this.loadMoreNotifications();
            });

            // Notification click - mark as read when clicking notification body
            $(document).on('click', '.notification-item.unread', (e) => {
                if (!$(e.target).is('button') && !$(e.target).hasClass('notification-actions')) {
                    const notificationId = $(e.currentTarget).data('id');
                    this.markAsRead(notificationId);
                }
            });

            // Enter key in filters
            $(document).on('keypress', '.notification-filters select', (e) => {
                if (e.which === 13) {
                    this.currentPage = 0;
                    this.hasMore = true;
                    this.loadNotifications();
                }
            });
        }

        loadNotifications() {
            if (this.loading) return;

            this.loading = true;
            $('#notifications-list').html('<div class="loading-notifications">Loading notifications...</div>');

            const filters = this.getFilters();
            this.currentFilters = filters;

            $.ajax({
                url: this.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_coach_notifications',
                    nonce: this.nonce,
                    limit: 20,
                    offset: this.currentPage * 20,
                    ...filters
                },
                success: (response) => {
                    if (response.success) {
                        this.renderNotifications(response.data.notifications);
                        this.updateUnreadCount(response.data.unread_count);
                        this.hasMore = response.data.notifications.length === 20;
                        this.updateLoadMoreButton();
                    } else {
                        this.showError('Failed to load notifications');
                    }
                },
                error: () => {
                    this.showError('Error loading notifications');
                },
                complete: () => {
                    this.loading = false;
                }
            });
        }

        loadMoreNotifications() {
            if (this.loading || !this.hasMore) return;

            this.currentPage++;
            this.loading = true;
            $('#load-more').prop('disabled', true).text('Loading...');

            $.ajax({
                url: this.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_coach_notifications',
                    nonce: this.nonce,
                    limit: 20,
                    offset: this.currentPage * 20,
                    ...this.currentFilters
                },
                success: (response) => {
                    if (response.success) {
                        this.appendNotifications(response.data.notifications);
                        this.hasMore = response.data.notifications.length === 20;
                        this.updateLoadMoreButton();
                    }
                },
                error: () => {
                    this.showError('Error loading more notifications');
                    this.currentPage--; // Revert page on error
                },
                complete: () => {
                    this.loading = false;
                    $('#load-more').prop('disabled', false).text('Load More');
                }
            });
        }

        loadStats() {
            $.ajax({
                url: this.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_notification_stats',
                    nonce: this.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.updateStats(response.data);
                    }
                }
            });
        }

        getFilters() {
            const statusFilter = $('#filter-status').val();
            
            return {
                client_id: $('#filter-client').val() || null,
                plugin_name: $('#filter-plugin').val() || null,
                priority: $('#filter-priority').val() || null,
                unread_only: statusFilter === 'unread',
                include_read: statusFilter !== 'unread' // Include read notifications for "all" and "read only"
            };
        }

        renderNotifications(notifications) {
            const $container = $('#notifications-list');
            
            if (notifications.length === 0) {
                $container.html('<div class="no-notifications">No new notifications</div>');
                return;
            }

            let html = '';
            notifications.forEach(notification => {
                html += this.renderNotification(notification);
            });
            
            $container.html(html);
        }

        appendNotifications(notifications) {
            const $container = $('#notifications-list');
            let html = '';
            
            notifications.forEach(notification => {
                html += this.renderNotification(notification);
            });
            
            $container.append(html);
        }

        renderNotification(notification) {
            const readClass = notification.is_read ? 'read' : 'unread';
            const priorityClass = `priority-${notification.priority}`;
            
            return `
                <div class="notification-item ${readClass} ${priorityClass}" data-id="${notification.id}">
                    <div class="notification-icon">${notification.icon}</div>
                    <div class="notification-content">
                        <div class="notification-header">
                            <h4 class="notification-title">${this.escapeHtml(notification.title)}</h4>
                            <span class="notification-time">${notification.created_at}</span>
                        </div>
                        <p class="notification-message">${this.escapeHtml(notification.message)}</p>
                        <div class="notification-meta">
                            <span class="notification-client">${this.escapeHtml(notification.client_name)}</span>
                            <span class="notification-plugin">${this.escapeHtml(notification.plugin_name)}</span>
                            <span class="notification-priority badge priority-${notification.priority}">${notification.priority}</span>
                        </div>
                        ${this.renderNotificationData(notification.data)}
                    </div>
                    <div class="notification-actions">
                        ${!notification.is_read ? `
                            <button class="button button-small mark-notification-read" data-id="${notification.id}" title="Mark as read">
                                <span class="dashicons dashicons-yes"></span>
                            </button>
                        ` : ''}
                        <button class="button button-small delete-notification" data-id="${notification.id}" title="Delete">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </div>
                </div>
            `;
        }

        renderNotificationData(data) {
            if (!data || typeof data !== 'object' || Object.keys(data).length === 0) {
                return '';
            }

            let html = '<div class="notification-data">';
            for (const [key, value] of Object.entries(data)) {
                if (value && key !== 'client_id' && key !== 'coach_id') {
                    html += `<div class="data-item"><strong>${this.formatKey(key)}:</strong> ${this.escapeHtml(String(value))}</div>`;
                }
            }
            html += '</div>';
            return html;
        }

        formatKey(key) {
            return key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        }

        markAsRead(notificationId) {
            $.ajax({
                url: this.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'mark_notification_read',
                    nonce: this.nonce,
                    notification_id: notificationId
                },
                success: (response) => {
                    if (response.success) {
                        const $notification = $(`.notification-item[data-id="${notificationId}"]`);
                        $notification.removeClass('unread').addClass('read');
                        $notification.find('.mark-notification-read').remove();
                        this.updateUnreadCount(response.data.unread_count);
                        this.updateStatsOnRead();
                        
                        // If we're filtering by unread only, remove the notification from view
                        if ($('#filter-status').val() === 'unread') {
                            $notification.remove();
                            // Check if we have any notifications left
                            if ($('#notifications-list .notification-item').length === 0) {
                                this.showNoNotifications();
                            }
                        }
                    }
                },
                error: () => {
                    this.showError('Error marking notification as read');
                }
            });
        }

        markAllAsRead() {
            if (!confirm('Are you sure you want to mark all notifications as read?')) {
                return;
            }

            $.ajax({
                url: this.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'mark_all_notifications_read',
                    nonce: this.nonce
                },
                success: (response) => {
                    if (response.success) {
                        // Update all notifications in the current view
                        $('.notification-item').removeClass('unread').addClass('read');
                        $('.mark-notification-read').remove();
                        this.updateUnreadCount(response.data.unread_count);
                        this.loadStats();
                        
                        // If we're filtering by unread only, clear the list
                        if ($('#filter-status').val() === 'unread') {
                            this.showNoNotifications();
                        }
                    }
                },
                error: () => {
                    this.showError('Error marking all notifications as read');
                }
            });
        }

        deleteNotification(notificationId) {
            if (!confirm('Are you sure you want to delete this notification?')) {
                return;
            }

            $.ajax({
                url: this.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'delete_notification',
                    nonce: this.nonce,
                    notification_id: notificationId
                },
                success: (response) => {
                    if (response.success) {
                        $(`.notification-item[data-id="${notificationId}"]`).remove();
                        this.updateUnreadCount(response.data.unread_count);
                        this.updateStatsOnDelete();
                        
                        // Check if we have any notifications left
                        if ($('#notifications-list .notification-item').length === 0) {
                            this.showNoNotifications();
                        }
                    }
                },
                error: () => {
                    this.showError('Error deleting notification');
                }
            });
        }

        clearAllNotifications() {
            if (!confirm('Are you sure you want to clear all notifications? This action cannot be undone.')) {
                return;
            }

            $.ajax({
                url: this.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'clear_all_notifications',
                    nonce: this.nonce
                },
                success: (response) => {
                    if (response.success) {
                        $('#notifications-list').html('<div class="no-notifications">All notifications have been cleared.</div>');
                        this.updateUnreadCount(0);
                        this.loadStats();
                    }
                },
                error: () => {
                    this.showError('Error clearing notifications');
                }
            });
        }

        updateUnreadCount(count) {
            $('#unread-notifications').text(count);
            
            // Update admin bar badge if exists
            const $adminBarBadge = $('#wp-admin-bar-coach-notifications .notification-count');
            if (count > 0) {
                if ($adminBarBadge.length) {
                    $adminBarBadge.text(count);
                } else {
                    $('#wp-admin-bar-coach-notifications .ab-item').append(`<span class="notification-count">${count}</span>`);
                }
                $('#wp-admin-bar-coach-notifications').addClass('has-notifications');
            } else {
                $adminBarBadge.remove();
                $('#wp-admin-bar-coach-notifications').removeClass('has-notifications');
            }
        }

        updateStats(stats) {
            $('#total-notifications').text(stats.total);
            $('#unread-notifications').text(stats.unread);
            $('#urgent-notifications').text(stats.by_priority.urgent?.unread || 0);
        }

        updateStatsOnRead() {
            // Reload stats to get accurate numbers
            this.loadStats();
        }

        updateStatsOnDelete() {
            const currentTotal = parseInt($('#total-notifications').text());
            $('#total-notifications').text(Math.max(0, currentTotal - 1));
            this.loadStats();
        }

        updateLoadMoreButton() {
            const $loadMore = $('#load-more');
            if (this.hasMore) {
                $loadMore.show();
            } else {
                $loadMore.hide();
            }
        }

        showNoNotifications() {
            $('#notifications-list').html('<div class="no-notifications">No new notifications</div>');
        }

        showError(message) {
            $('#notifications-list').html(`<div class="error-notice">${message}</div>`);
        }

        escapeHtml(unsafe) {
            return unsafe
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    }

    // Initialize when DOM is ready
    $(document).ready(() => {
        if ($('#coach-notification-center').length) {
            new CentralNotifications();
        }
        
        // Update admin bar bell link
        if (typeof centralNotifications !== 'undefined' && centralNotifications.notifications_page_url) {
            $('#wp-admin-bar-coach-notifications a').attr('href', centralNotifications.notifications_page_url);
        }
    });

})(jQuery);