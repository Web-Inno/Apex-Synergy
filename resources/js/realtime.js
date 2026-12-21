/**
 * Apex Synergy real-time subscription helpers (Laravel Echo + Reverb)
 * with automatic polling fallback when WebSockets are unavailable.
 */

function bindListeners(channel, listenerMap) {
    Object.entries(listenerMap).forEach(([eventName, handler]) => {
        if (typeof handler === 'function') {
            channel.listen(eventName, handler);
        }
    });
}

function createPoller(url, onData, intervalSeconds = 5) {
    let timerId = null;
    let active = false;

    const tick = async () => {
        if (!active) {
            return;
        }

        try {
            const response = await window.axios.get(url);
            if (active && typeof onData === 'function') {
                onData(response.data);
            }
        } catch (error) {
            // Leave polling resilient across transient network issues.
            if (error?.response?.status === 403 || error?.response?.status === 404) {
                stop();
            }
        }
    };

    const start = () => {
        if (active) {
            return;
        }

        active = true;
        tick();
        timerId = window.setInterval(tick, Math.max(1, intervalSeconds) * 1000);
    };

    const stop = () => {
        active = false;
        if (timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    };

    return { start, stop };
}

function monitorConnection(poller) {
    const connection = window.Echo?.connector?.pusher?.connection;

    if (!connection || typeof connection.bind !== 'function') {
        poller.start();
        return () => poller.stop();
    }

    const onConnected = () => poller.stop();
    const onDisconnected = () => poller.start();

    connection.bind('connected', onConnected);
    connection.bind('unavailable', onDisconnected);
    connection.bind('disconnected', onDisconnected);
    connection.bind('failed', onDisconnected);

    if (connection.state !== 'connected') {
        poller.start();
    }

    return () => {
        poller.stop();
        connection.unbind('connected', onConnected);
        connection.unbind('unavailable', onDisconnected);
        connection.unbind('disconnected', onDisconnected);
        connection.unbind('failed', onDisconnected);
    };
}

export function subscribeOrder(orderId, handlers = {}, options = {}) {
    const channelName = `orders.${orderId}`;
    const pollUrl = options.pollUrl ?? `/orders/${orderId}/tracking`;
    const pollIntervalSeconds = options.pollIntervalSeconds ?? 5;
    const poller = createPoller(pollUrl, handlers.onPoll ?? handlers.onTrackingPoll, pollIntervalSeconds);

    let stopMonitoring = () => {};

    if (window.Echo) {
        const channel = window.Echo.private(channelName);

        bindListeners(channel, {
            '.order.placed': handlers.onOrderPlaced,
            '.order.status.updated': handlers.onOrderStatusUpdated,
            '.payment.status.updated': handlers.onPaymentStatusUpdated,
            '.delivery.offer.updated': handlers.onDeliveryOfferUpdated,
            '.delivery.partner.assigned': handlers.onDeliveryPartnerAssigned,
            '.delivery.location.updated': handlers.onDeliveryLocationUpdated,
        });

        stopMonitoring = monitorConnection(poller);
    } else if (typeof (handlers.onPoll ?? handlers.onTrackingPoll) === 'function') {
        poller.start();
        stopMonitoring = () => poller.stop();
    }

    return () => {
        stopMonitoring();
        window.Echo?.leave(channelName);
    };
}

export function subscribeRestaurant(restaurantProfileId, handlers = {}) {
    if (!window.Echo) {
        return () => {};
    }

    const channelName = `restaurants.${restaurantProfileId}`;
    const channel = window.Echo.private(channelName);

    bindListeners(channel, {
        '.order.placed': handlers.onOrderPlaced,
        '.order.status.updated': handlers.onOrderStatusUpdated,
        '.delivery.partner.assigned': handlers.onDeliveryPartnerAssigned,
    });

    return () => window.Echo?.leave(channelName);
}

export function subscribeDeliveryPartner(deliveryPartnerProfileId, handlers = {}) {
    if (!window.Echo) {
        return () => {};
    }

    const channelName = `delivery-partners.${deliveryPartnerProfileId}`;
    const channel = window.Echo.private(channelName);

    bindListeners(channel, {
        '.delivery.offer.created': handlers.onDeliveryOfferCreated,
        '.delivery.offer.updated': handlers.onDeliveryOfferUpdated,
        '.delivery.partner.assigned': handlers.onDeliveryPartnerAssigned,
    });

    return () => window.Echo?.leave(channelName);
}

export function subscribeDispatchAdmin(handlers = {}) {
    if (!window.Echo) {
        return () => {};
    }

    const channelName = 'dispatch.admin';
    const channel = window.Echo.private(channelName);

    bindListeners(channel, {
        '.delivery.offer.updated': handlers.onDeliveryOfferUpdated,
    });

    return () => window.Echo?.leave(channelName);
}

export const apexRealtime = {
    subscribeOrder,
    subscribeRestaurant,
    subscribeDeliveryPartner,
    subscribeDispatchAdmin,
    createPoller,
};
