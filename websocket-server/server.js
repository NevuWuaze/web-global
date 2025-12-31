const WebSocket = require('ws');
const mysql = require('mysql2/promise');

class UnityWebSocketServer {
    constructor() {
        this.wss = null;
        this.db = null;
        this.clients = new Set();
        this.config = {
            port: 3000,
            database: {
                host: 'localhost',
                user: 'root',
                password: '',
                database: 'unity_network'
            }
        };
    }

    async start() {
        try {
            // Initialize database connection
            await this.initDatabase();
            
            // Create WebSocket server
            this.wss = new WebSocket.Server({ 
                port: this.config.port,
                perMessageDeflate: false
            });

            this.setupWebSocketHandlers();
            this.startEventPolling();

            console.log(`Unity WebSocket Server started on port ${this.config.port}`);
        } catch (error) {
            console.error('Failed to start WebSocket server:', error);
            process.exit(1);
        }
    }

    async initDatabase() {
        this.db = await mysql.createConnection(this.config.database);
        console.log('Database connected');
    }

    setupWebSocketHandlers() {
        this.wss.on('connection', (ws, req) => {
            console.log('New client connected from:', req.socket.remoteAddress);
            
            this.clients.add(ws);

            // Send initial data
            this.sendInitialData(ws);

            ws.on('message', (message) => {
                try {
                    const data = JSON.parse(message);
                    this.handleClientMessage(ws, data);
                } catch (error) {
                    console.error('Invalid message from client:', error);
                }
            });

            ws.on('close', () => {
                console.log('Client disconnected');
                this.clients.delete(ws);
            });

            ws.on('error', (error) => {
                console.error('WebSocket error:', error);
                this.clients.delete(ws);
            });

            // Send ping every 30 seconds
            const pingInterval = setInterval(() => {
                if (ws.readyState === WebSocket.OPEN) {
                    ws.ping();
                } else {
                    clearInterval(pingInterval);
                }
            }, 30000);
        });
    }

    async sendInitialData(ws) {
        try {
            // Send current online players
            const [players] = await this.db.execute(
                'SELECT username FROM player_stats WHERE online = TRUE ORDER BY username'
            );

            // Send server stats
            const [stats] = await this.db.execute(`
                SELECT 
                    COUNT(*) as total_players,
                    SUM(CASE WHEN online = TRUE THEN 1 ELSE 0 END) as online_count
                FROM player_stats
            `);

            const initialData = {
                type: 'initial_data',
                data: {
                    online_players: players.map(p => p.username),
                    player_count: stats[0].online_count,
                    total_players: stats[0].total_players
                }
            };

            if (ws.readyState === WebSocket.OPEN) {
                ws.send(JSON.stringify(initialData));
            }
        } catch (error) {
            console.error('Error sending initial data:', error);
        }
    }

    handleClientMessage(ws, data) {
        switch (data.type) {
            case 'ping':
                if (ws.readyState === WebSocket.OPEN) {
                    ws.send(JSON.stringify({ type: 'pong' }));
                }
                break;
            
            case 'subscribe':
                // Handle subscription to specific events
                console.log('Client subscribed to:', data.events);
                break;
            
            default:
                console.log('Unknown message type:', data.type);
        }
    }

    async startEventPolling() {
        // Poll for new events every 2 seconds
        setInterval(async () => {
            try {
                await this.processRealtimeEvents();
            } catch (error) {
                console.error('Error processing events:', error);
            }
        }, 2000);
    }

    async processRealtimeEvents() {
        try {
            // Get unprocessed events
            const [events] = await this.db.execute(`
                SELECT id, event_type, player_uuid, player_name, data, created_at
                FROM realtime_events 
                WHERE processed = FALSE 
                ORDER BY created_at ASC 
                LIMIT 50
            `);

            if (events.length === 0) return;

            // Process each event
            for (const event of events) {
                await this.processEvent(event);
                
                // Mark as processed
                await this.db.execute(
                    'UPDATE realtime_events SET processed = TRUE WHERE id = ?',
                    [event.id]
                );
            }
        } catch (error) {
            console.error('Error processing realtime events:', error);
        }
    }

    async processEvent(event) {
        let eventData = {};
        
        try {
            eventData = event.data ? JSON.parse(event.data) : {};
        } catch (e) {
            console.error('Invalid event data JSON:', e);
        }

        const message = {
            type: 'player_event',
            event_type: event.event_type,
            player: {
                uuid: event.player_uuid,
                name: event.player_name
            },
            data: eventData,
            timestamp: event.created_at
        };

        // Handle specific event types
        switch (event.event_type) {
            case 'join':
                await this.handlePlayerJoin(event, message);
                break;
            case 'quit':
                await this.handlePlayerQuit(event, message);
                break;
            case 'death':
                await this.handlePlayerDeath(event, message);
                break;
            case 'link':
                await this.handleAccountLink(event, message);
                break;
        }

        // Broadcast to all clients
        this.broadcast(message);
    }

    async handlePlayerJoin(event, message) {
        // Update online count
        const [result] = await this.db.execute(
            'SELECT COUNT(*) as count FROM player_stats WHERE online = TRUE'
        );
        
        message.online_count = result[0].count;
        console.log(`Player joined: ${event.player_name} (${message.online_count} online)`);
    }

    async handlePlayerQuit(event, message) {
        // Update online count
        const [result] = await this.db.execute(
            'SELECT COUNT(*) as count FROM player_stats WHERE online = TRUE'
        );
        
        message.online_count = result[0].count;
        console.log(`Player quit: ${event.player_name} (${message.online_count} online)`);
    }

    async handlePlayerDeath(event, message) {
        console.log(`Player death: ${event.player_name}`);
    }

    async handleAccountLink(event, message) {
        console.log(`Account linked: ${event.player_name}`);
    }

    broadcast(message) {
        const messageStr = JSON.stringify(message);
        
        this.clients.forEach(client => {
            if (client.readyState === WebSocket.OPEN) {
                client.send(messageStr);
            }
        });
    }

    // Method for plugin to send events directly
    sendPluginEvent(eventData) {
        const message = {
            type: 'plugin_event',
            ...eventData,
            timestamp: new Date().toISOString()
        };
        
        this.broadcast(message);
    }
}

// Start server
const server = new UnityWebSocketServer();
server.start();

// Graceful shutdown
process.on('SIGINT', () => {
    console.log('Shutting down WebSocket server...');
    if (server.wss) {
        server.wss.close();
    }
    if (server.db) {
        server.db.end();
    }
    process.exit(0);
});

module.exports = UnityWebSocketServer;