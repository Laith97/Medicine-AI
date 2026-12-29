/**
 * Lightweight Laravel Echo/Pusher bridge for appointment real-time widgets.
 * Uses the shared window.Echo connection when available (single WebSocket,
 * server-signed private channel auth) and falls back to no-op behavior when
 * broadcasting is not configured.
 */
(function (global) {
    if (global.RealtimeAppointmentClient) {
        return;
    }

    const EVENT_NAMES = [
        'appointment.status-changed',
        'appointment.created',
        'appointment.updated',
        'appointment.deleted',
        'appointment.queue.position-updated',
    ];

    class RealtimeAppointmentClient {
        constructor(options = {}) {
            this.options = options;
            this.listeners = new Map();
            this.echoChannel = null;
            this.pusherChannel = null;
            this.channelName = null;
        }

        addEventListener(type, callback) {
            if (typeof callback !== 'function') return;
            if (!this.listeners.has(type)) {
                this.listeners.set(type, []);
            }
            this.listeners.get(type).push(callback);
        }

        removeEventListener(type, callback) {
            const list = this.listeners.get(type);
            if (!list) return;
            this.listeners.set(type, list.filter((cb) => cb !== callback));
        }

        emit(type, payload = {}) {
            const event = {
                type,
                detail: payload,
                data: payload,
                timestamp: new Date().toISOString(),
            };
            (this.listeners.get(type) || []).forEach((cb) => {
                try {
                    cb(event);
                } catch (err) {
                    console.error('RealtimeAppointmentClient listener error:', err);
                }
            });
        }

        async initialize(userId, userRole) {
            this.userId = userId;
            this.userRole = userRole;

            if (userId && global.Echo && typeof global.Echo.private === 'function') {
                try {
                    this.channelName = `App.User.${userId}`;
                    this.echoChannel = global.Echo.private(this.channelName);
                    EVENT_NAMES.forEach((eventName) => {
                        this.echoChannel.listen(`.${eventName}`, (payload) => {
                            this.emit(eventName, payload);
                            // Normalize legacy broadcastAs aliases used by appointment events
                            if (eventName === 'appointment.status-changed') {
                                this.emit('appointment-status-changed', payload);
                            }
                        });
                    });
                    this.emit('connection.state-changed', { state: 'connected' });
                    if (typeof window !== 'undefined') {
                        window.dispatchEvent(new CustomEvent('realtimeConnectionStateChanged', {
                            detail: { state: 'connected' },
                        }));
                    }
                    return;
                } catch (err) {
                    console.warn('RealtimeAppointmentClient: Echo subscription failed', err);
                }
            }

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('realtimeConnectionStateChanged', {
                    detail: { state: 'disconnected' },
                }));
            }
        }

        displayNotification(notification = {}) {
            if (window.unifiedNotificationSystem && typeof window.unifiedNotificationSystem.showToast === 'function') {
                window.unifiedNotificationSystem.showToast({
                    title: notification.title || 'Appointment Update',
                    message: notification.message || notification.text || '',
                    type: notification.type || 'info',
                });
                return;
            }
            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('appointmentNotification', { detail: notification }));
            }
        }

        showStatusChangeNotification(data = {}) {
            const status = data.new_status || data.status || 'updated';
            this.displayNotification({
                title: 'Appointment Status Updated',
                message: `Appointment status changed to ${String(status).replace(/_/g, ' ')}`,
                type: 'info',
            });
        }

        playStatusChangeSound() {
            if (window.notificationSound && typeof window.notificationSound.play === 'function') {
                try {
                    window.notificationSound.play();
                } catch (err) {
                    // Ignore audio playback errors caused by browser autoplay policies
                }
            }
        }

        unsubscribeFromAll() {
            // Do not disconnect the shared Echo/Pusher connection; only detach listeners/channels.
            if (this.echoChannel && typeof this.echoChannel.stopListening === 'function') {
                EVENT_NAMES.forEach((eventName) => {
                    try {
                        this.echoChannel.stopListening(`.${eventName}`);
                    } catch (err) {
                        // Ignore stopListening errors
                    }
                });
            }
            if (this.channelName && global.Echo && typeof global.Echo.leave === 'function') {
                try {
                    global.Echo.leave(this.channelName);
                } catch (err) {
                    // Ignore leave errors
                }
            }
            this.echoChannel = null;
            this.pusherChannel = null;
            this.channelName = null;
        }
    }

    global.RealtimeAppointmentClient = RealtimeAppointmentClient;
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = RealtimeAppointmentClient;
    }
})(typeof window !== 'undefined' ? window : globalThis);
