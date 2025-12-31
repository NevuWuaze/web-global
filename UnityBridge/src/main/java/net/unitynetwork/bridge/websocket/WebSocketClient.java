package net.unitynetwork.bridge.websocket;

import com.google.gson.Gson;
import com.google.gson.JsonObject;
import net.unitynetwork.bridge.UnityBridge;
import org.bukkit.scheduler.BukkitRunnable;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.WebSocket;
import java.time.Duration;
import java.util.concurrent.CompletionStage;

public class WebSocketClient {
    
    private final UnityBridge plugin;
    private final String url;
    private final Gson gson;
    private WebSocket webSocket;
    private boolean connected = false;
    private int reconnectDelay;
    
    public WebSocketClient(UnityBridge plugin) {
        this.plugin = plugin;
        this.url = plugin.getConfig().getString("websocket.url", "ws://localhost:3000");
        this.gson = new Gson();
        this.reconnectDelay = plugin.getConfig().getInt("websocket.reconnect_delay", 5000);
    }
    
    public void connect() {
        try {
            HttpClient client = HttpClient.newBuilder()
                    .connectTimeout(Duration.ofSeconds(10))
                    .build();
            
            WebSocket.Builder builder = client.newWebSocketBuilder();
            
            this.webSocket = builder.buildAsync(URI.create(url), new WebSocketListener())
                    .join();
            
            plugin.getLogger().info("WebSocket connected to: " + url);
            
        } catch (Exception e) {
            plugin.getLogger().warning("Failed to connect to WebSocket: " + e.getMessage());
            scheduleReconnect();
        }
    }
    
    public void disconnect() {
        if (webSocket != null) {
            webSocket.sendClose(WebSocket.NORMAL_CLOSURE, "Plugin shutdown");
            connected = false;
        }
    }
    
    public void sendEvent(JsonObject eventData) {
        if (webSocket != null && connected) {
            String message = gson.toJson(eventData);
            webSocket.sendText(message, true);
            plugin.debug("WebSocket event sent: " + eventData.get("type").getAsString());
        }
    }
    
    private void scheduleReconnect() {
        new BukkitRunnable() {
            @Override
            public void run() {
                if (!connected) {
                    plugin.getLogger().info("Attempting to reconnect WebSocket...");
                    connect();
                }
            }
        }.runTaskLaterAsynchronously(plugin, reconnectDelay / 50); // Convert ms to ticks
    }
    
    private class WebSocketListener implements WebSocket.Listener {
        
        @Override
        public void onOpen(WebSocket webSocket) {
            connected = true;
            plugin.getLogger().info("WebSocket connection established");
            
            // Send initial ping
            JsonObject ping = new JsonObject();
            ping.addProperty("type", "ping");
            ping.addProperty("source", "unity_plugin");
            sendEvent(ping);
        }
        
        @Override
        public CompletionStage<?> onText(WebSocket webSocket, CharSequence data, boolean last) {
            try {
                JsonObject message = gson.fromJson(data.toString(), JsonObject.class);
                handleMessage(message);
            } catch (Exception e) {
                plugin.getLogger().warning("Error parsing WebSocket message: " + e.getMessage());
            }
            
            return WebSocket.Listener.super.onText(webSocket, data, last);
        }
        
        @Override
        public CompletionStage<?> onClose(WebSocket webSocket, int statusCode, String reason) {
            connected = false;
            plugin.getLogger().warning("WebSocket connection closed: " + reason + " (Code: " + statusCode + ")");
            
            // Schedule reconnect if not intentional shutdown
            if (statusCode != WebSocket.NORMAL_CLOSURE) {
                scheduleReconnect();
            }
            
            return WebSocket.Listener.super.onClose(webSocket, statusCode, reason);
        }
        
        @Override
        public void onError(WebSocket webSocket, Throwable error) {
            connected = false;
            plugin.getLogger().warning("WebSocket error: " + error.getMessage());
            scheduleReconnect();
        }
    }
    
    private void handleMessage(JsonObject message) {
        if (!message.has("type")) return;
        
        String type = message.get("type").getAsString();
        
        switch (type) {
            case "pong":
                plugin.debug("WebSocket pong received");
                break;
                
            case "server_command":
                // Handle server commands from web interface
                handleServerCommand(message);
                break;
                
            case "broadcast":
                // Handle broadcast messages
                handleBroadcast(message);
                break;
                
            default:
                plugin.debug("Unknown WebSocket message type: " + type);
        }
    }
    
    private void handleServerCommand(JsonObject message) {
        if (!message.has("command")) return;
        
        String command = message.get("command").getAsString();
        
        // Run command on main thread
        new BukkitRunnable() {
            @Override
            public void run() {
                plugin.getServer().dispatchCommand(plugin.getServer().getConsoleSender(), command);
                plugin.getLogger().info("Executed WebSocket command: " + command);
            }
        }.runTask(plugin);
    }
    
    private void handleBroadcast(JsonObject message) {
        if (!message.has("message")) return;
        
        String broadcastMessage = message.get("message").getAsString();
        
        // Broadcast to all players on main thread
        new BukkitRunnable() {
            @Override
            public void run() {
                plugin.getServer().broadcastMessage("§a[Unity] §r" + broadcastMessage);
            }
        }.runTask(plugin);
    }
    
    public boolean isConnected() {
        return connected;
    }
}