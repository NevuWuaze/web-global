// Unity Network WebSocket Client
class UnityWebSocketClient {
    constructor(url = 'ws://localhost:3000') {
        this.url = url;
        this.ws = null;
        this.connected = false;
        this.reconnectDelay = 5000;
        this.maxReconnectAttempts = 10;
        this.reconnectAttempts = 0;
        this.listeners = new Map();
        
        this.connect();
    }

    connect() {
        try {
            this.ws = new WebSocket(this.url);
            this.setupEventHandlers();
        } catch (error) {
            console.error('WebSocket connection failed:', error);
            this.scheduleReconnect();
        }
    }

    setupEventHandlers() {
        this.ws.onopen = () => {
            console.log('WebSocket connected to Unity Network');
            this.connected = true;
            this.reconnectAttempts = 0;
            
            // Send ping
            this.send({ type: 'ping', source: 'web_client' });
            
            this.emit('connected');
        };

        this.ws.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                this.handleMessage(data);
            } catch (error) {
                console.error('Invalid WebSocket message:', error);
            }
        };

        this.ws.onclose = (event) => {
            console.log('WebSocket disconnected:', event.reason);
            this.connected = false;
            this.emit('disconnected');
            
            if (event.code !== 1000) { // Not normal closure
                this.scheduleReconnect();
            }
        };

        this.ws.onerror = (error) => {
            console.error('WebSocket error:', error);
            this.emit('error', error);
        };
    }

    handleMessage(data) {
        switch (data.type) {
            case 'initial_data':
                this.handleInitialData(data.data);
                break;
            case 'player_event':
                this.handlePlayerEvent(data);
                break;
            case 'plugin_event':
                this.handlePluginEvent(data);
                break;
            case 'pong':
                console.log('WebSocket pong received');
                break;
            default:
                console.log('Unknown WebSocket message:', data.type);
        }
        
        this.emit('message', data);
    }

    handleInitialData(data) {
        // Update player count
        if (data.player_count !== undefined) {
            this.updatePlayerCount(data.player_count);
        }
        
        // Update online players list
        if (data.online_players) {
            this.updateOnlinePlayersList(data.online_players);
        }
        
        this.emit('initial_data', data);
    }

    handlePlayerEvent(data) {
        switch (data.event_type) {
            case 'join':
                this.handlePlayerJoin(data);
                break;
            case 'quit':
                this.handlePlayerQuit(data);
                break;
            case 'death':
                this.handlePlayerDeath(data);
                break;
            case 'link':
                this.handleAccountLink(data);
                break;
        }
        
        this.emit('player_event', data);
    }

    handlePlayerJoin(data) {
        console.log(`Player joined: ${data.player.name}`);
        
        // Update counter
        if (data.online_count !== undefined) {
            this.updatePlayerCount(data.online_count);
        }
        
        // Show notification
        this.showNotification(`${data.player.name} joined the server`, 'join');
        
        this.emit('player_join', data);
    }

    handlePlayerQuit(data) {
        console.log(`Player quit: ${data.player.name}`);
        
        // Update counter
        if (data.online_count !== undefined) {
            this.updatePlayerCount(data.online_count);
        }
        
        // Show notification
        this.showNotification(`${data.player.name} left the server`, 'quit');
        
        this.emit('player_quit', data);
    }

    handlePlayerDeath(data) {
        console.log(`Player death: ${data.player.name}`);
        
        let message = `${data.player.name} died`;
        if (data.data && data.data.killer) {
            message = `${data.player.name} was killed by ${data.data.killer}`;
        }
        
        this.showNotification(message, 'death');
        this.emit('player_death', data);
    }

    handleAccountLink(data) {
        console.log(`Account linked: ${data.player.name}`);
        this.showNotification(`${data.player.name} linked their account!`, 'link');
        this.emit('account_link', data);
    }

    handlePluginEvent(data) {
        console.log('Plugin event:', data);
        this.emit('plugin_event', data);
    }

    updatePlayerCount(count) {
        const elements = document.querySelectorAll('#players-online, .player-count');
        elements.forEach(el => {
            if (el) {
                el.textContent = count;
            }
        });
    }

    updateOnlinePlayersList(players) {
        // Update any online players list in the UI
        const listElement = document.querySelector('.online-players-list');
        if (listElement) {
            listElement.innerHTML = players.map(player => 
                `<div class="online-player">${player}</div>`
            ).join('');
        }
    }

    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `realtime-notification ${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-icon">${this.getNotificationIcon(type)}</span>
                <span class="notification-message">${message}</span>
            </div>
        `;
        
        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 100px;
            right: 20px;
            background: rgba(26, 26, 26, 0.95);
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            border-left: 4px solid ${this.getNotificationColor(type)};
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 300px;
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        // Remove after delay
        setTimeout(() => {
            notification.style.transform = 'translateX(400px)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 4000);
    }

    getNotificationIcon(type) {
        switch (type) {
            case 'join': return '🟢';
            case 'quit': return '🔴';
            case 'death': return '💀';
            case 'link': return '🔗';
            default: return 'ℹ️';
        }
    }

    getNotificationColor(type) {
        switch (type) {
            case 'join': return '#4CAF50';
            case 'quit': return '#f44336';
            case 'death': return '#ff9800';
            case 'link': return '#2196f3';
            default: return '#4CAF50';
        }
    }

    send(data) {
        if (this.connected && this.ws.readyState === WebSocket.OPEN) {
            this.ws.send(JSON.stringify(data));
        }
    }

    scheduleReconnect() {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            console.log(`Reconnecting in ${this.reconnectDelay}ms (attempt ${this.reconnectAttempts})`);
            
            setTimeout(() => {
                this.connect();
            }, this.reconnectDelay);
            
            // Increase delay for next attempt
            this.reconnectDelay = Math.min(this.reconnectDelay * 1.5, 30000);
        } else {
            console.error('Max reconnection attempts reached');
            this.emit('max_reconnect_attempts');
        }
    }

    // Event system
    on(event, callback) {
        if (!this.listeners.has(event)) {
            this.listeners.set(event, []);
        }
        this.listeners.get(event).push(callback);
    }

    off(event, callback) {
        if (this.listeners.has(event)) {
            const callbacks = this.listeners.get(event);
            const index = callbacks.indexOf(callback);
            if (index > -1) {
                callbacks.splice(index, 1);
            }
        }
    }

    emit(event, data) {
        if (this.listeners.has(event)) {
            this.listeners.get(event).forEach(callback => {
                try {
                    callback(data);
                } catch (error) {
                    console.error('Event listener error:', error);
                }
            });
        }
    }

    disconnect() {
        if (this.ws) {
            this.ws.close(1000, 'Client disconnect');
        }
    }

    isConnected() {
        return this.connected;
    }
}

// Initialize WebSocket client when DOM is loaded
let unityWS = null;

document.addEventListener('DOMContentLoaded', function() {
    // Initialize WebSocket with fallback
    try {
        unityWS = new UnityWebSocketClient();
        
        // Setup event listeners
        unityWS.on('connected', () => {
            console.log('Unity Network real-time connection established');
            updateConnectionStatus(true);
        });
        
        unityWS.on('disconnected', () => {
            console.log('Unity Network real-time connection lost');
            updateConnectionStatus(false);
        });
        
        unityWS.on('player_join', (data) => {
            // Custom handling for player joins
            console.log('Player joined:', data.player.name);
        });
        
        unityWS.on('player_quit', (data) => {
            // Custom handling for player quits
            console.log('Player quit:', data.player.name);
        });
        
    } catch (error) {
        console.warn('WebSocket not available, falling back to polling');
        setupPollingFallback();
    }
});

function updateConnectionStatus(connected) {
    const statusElements = document.querySelectorAll('.connection-status');
    statusElements.forEach(el => {
        el.textContent = connected ? 'Live' : 'Offline';
        el.className = `connection-status ${connected ? 'connected' : 'disconnected'}`;
    });
}

function setupPollingFallback() {
    // Fallback to regular AJAX polling if WebSocket fails
    setInterval(async () => {
        try {
            const response = await fetch('/backend/api/server-status.php');
            const data = await response.json();
            
            if (data.online) {
                updatePlayerCount(data.players.online);
            }
        } catch (error) {
            console.error('Polling fallback error:', error);
        }
    }, 10000); // Poll every 10 seconds
}

// Export for global access
window.UnityWebSocketClient = UnityWebSocketClient;
window.unityWS = unityWS;