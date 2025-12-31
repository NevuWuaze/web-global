package net.unitynetwork.bridge.api;

import com.google.gson.Gson;
import com.google.gson.JsonObject;
import net.unitynetwork.bridge.UnityBridge;
import org.bukkit.scheduler.BukkitRunnable;

import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Duration;
import java.util.concurrent.CompletableFuture;

public class ApiManager {
    
    private final UnityBridge plugin;
    private final HttpClient httpClient;
    private final Gson gson;
    private final String baseUrl;
    private final String apiKey;
    
    public ApiManager(UnityBridge plugin) {
        this.plugin = plugin;
        this.gson = new Gson();
        this.baseUrl = plugin.getConfig().getString("api.url");
        this.apiKey = plugin.getConfig().getString("api.key");
        
        this.httpClient = HttpClient.newBuilder()
                .connectTimeout(Duration.ofSeconds(plugin.getConfig().getInt("api.timeout", 10)))
                .build();
    }
    
    public CompletableFuture<ApiResponse> verifyLinkCode(String linkCode, String playerUuid, String playerName) {
        JsonObject data = new JsonObject();
        data.addProperty("link_code", linkCode);
        data.addProperty("player_uuid", playerUuid);
        data.addProperty("player_name", playerName);
        data.addProperty("api_key", apiKey);
        
        return sendPostRequest("/verify-link-code.php", data);
    }
    
    public CompletableFuture<ApiResponse> updatePlayerStats(String playerUuid, String playerName, JsonObject stats) {
        JsonObject data = new JsonObject();
        data.addProperty("player_uuid", playerUuid);
        data.addProperty("player_name", playerName);
        data.add("stats", stats);
        data.addProperty("api_key", apiKey);
        
        return sendPostRequest("/update-player-stats.php", data);
    }
    
    public CompletableFuture<ApiResponse> sendPlayerEvent(String eventType, String playerUuid, String playerName, JsonObject eventData) {
        JsonObject data = new JsonObject();
        data.addProperty("event_type", eventType);
        data.addProperty("player_uuid", playerUuid);
        data.addProperty("player_name", playerName);
        data.add("event_data", eventData);
        data.addProperty("api_key", apiKey);
        
        return sendPostRequest("/player-event.php", data);
    }
    
    public CompletableFuture<ApiResponse> getPlayerStats(String playerUuid) {
        return sendGetRequest("/stats/player.php?uuid=" + playerUuid);
    }
    
    private CompletableFuture<ApiResponse> sendPostRequest(String endpoint, JsonObject data) {
        return CompletableFuture.supplyAsync(() -> {
            try {
                HttpRequest request = HttpRequest.newBuilder()
                        .uri(URI.create(baseUrl + endpoint))
                        .header("Content-Type", "application/json")
                        .header("X-API-Key", apiKey)
                        .POST(HttpRequest.BodyPublishers.ofString(gson.toJson(data)))
                        .build();
                
                HttpResponse<String> response = httpClient.send(request, HttpResponse.BodyHandlers.ofString());
                
                plugin.debug("POST " + endpoint + " - Status: " + response.statusCode());
                
                return new ApiResponse(response.statusCode(), response.body());
                
            } catch (IOException | InterruptedException e) {
                plugin.getLogger().warning("API request failed: " + e.getMessage());
                return new ApiResponse(500, "{\"error\":\"Request failed\"}");
            }
        });
    }
    
    private CompletableFuture<ApiResponse> sendGetRequest(String endpoint) {
        return CompletableFuture.supplyAsync(() -> {
            try {
                HttpRequest request = HttpRequest.newBuilder()
                        .uri(URI.create(baseUrl + endpoint))
                        .header("X-API-Key", apiKey)
                        .GET()
                        .build();
                
                HttpResponse<String> response = httpClient.send(request, HttpResponse.BodyHandlers.ofString());
                
                plugin.debug("GET " + endpoint + " - Status: " + response.statusCode());
                
                return new ApiResponse(response.statusCode(), response.body());
                
            } catch (IOException | InterruptedException e) {
                plugin.getLogger().warning("API request failed: " + e.getMessage());
                return new ApiResponse(500, "{\"error\":\"Request failed\"}");
            }
        });
    }
    
    public static class ApiResponse {
        private final int statusCode;
        private final String body;
        
        public ApiResponse(int statusCode, String body) {
            this.statusCode = statusCode;
            this.body = body;
        }
        
        public int getStatusCode() {
            return statusCode;
        }
        
        public String getBody() {
            return body;
        }
        
        public boolean isSuccess() {
            return statusCode >= 200 && statusCode < 300;
        }
        
        public JsonObject getJsonResponse() {
            try {
                return new Gson().fromJson(body, JsonObject.class);
            } catch (Exception e) {
                return new JsonObject();
            }
        }
    }
}