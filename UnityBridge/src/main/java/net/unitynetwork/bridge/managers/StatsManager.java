package net.unitynetwork.bridge.managers;

import com.google.gson.JsonObject;
import net.unitynetwork.bridge.UnityBridge;
import org.bukkit.entity.Player;
import org.bukkit.scheduler.BukkitRunnable;

import java.util.HashMap;
import java.util.Map;
import java.util.UUID;
import java.util.concurrent.ConcurrentHashMap;

public class StatsManager {
    
    private final UnityBridge plugin;
    private final Map<UUID, PlayerStats> playerStats;
    private final Map<UUID, Long> joinTimes;
    
    public StatsManager(UnityBridge plugin) {
        this.plugin = plugin;
        this.playerStats = new ConcurrentHashMap<>();
        this.joinTimes = new ConcurrentHashMap<>();
    }
    
    public void updatePlayerJoin(Player player) {
        UUID uuid = player.getUniqueId();
        joinTimes.put(uuid, System.currentTimeMillis());
        
        // Initialize stats if not exists
        if (!playerStats.containsKey(uuid)) {
            playerStats.put(uuid, new PlayerStats());
        }
        
        // Update last seen
        playerStats.get(uuid).lastSeen = System.currentTimeMillis();
    }
    
    public void updatePlayerQuit(Player player) {
        UUID uuid = player.getUniqueId();
        
        if (joinTimes.containsKey(uuid)) {
            long sessionTime = System.currentTimeMillis() - joinTimes.get(uuid);
            int sessionMinutes = (int) (sessionTime / (1000 * 60));
            
            // Add session time to total playtime
            incrementStat(uuid, "playtime_minutes", sessionMinutes);
            
            joinTimes.remove(uuid);
        }
        
        // Save stats to API
        savePlayerStats(uuid, player.getName());
    }
    
    public void incrementStat(UUID uuid, String statName, int amount) {
        PlayerStats stats = playerStats.computeIfAbsent(uuid, k -> new PlayerStats());
        
        switch (statName) {
            case "kills":
                stats.kills += amount;
                break;
            case "deaths":
                stats.deaths += amount;
                break;
            case "blocks_broken":
                stats.blocksBroken += amount;
                break;
            case "blocks_placed":
                stats.blocksPlaced += amount;
                break;
            case "messages_sent":
                stats.messagesSent += amount;
                break;
            case "playtime_minutes":
                stats.playtimeMinutes += amount;
                break;
        }
        
        stats.lastSeen = System.currentTimeMillis();
    }
    
    public JsonObject getPlayerStats(UUID uuid) {
        PlayerStats stats = playerStats.get(uuid);
        if (stats == null) {
            stats = new PlayerStats();
        }
        
        JsonObject json = new JsonObject();
        json.addProperty("kills", stats.kills);
        json.addProperty("deaths", stats.deaths);
        json.addProperty("kd_ratio", stats.deaths > 0 ? (double) stats.kills / stats.deaths : stats.kills);
        json.addProperty("blocks_broken", stats.blocksBroken);
        json.addProperty("blocks_placed", stats.blocksPlaced);
        json.addProperty("messages_sent", stats.messagesSent);
        json.addProperty("playtime_minutes", stats.playtimeMinutes);
        json.addProperty("last_seen", stats.lastSeen);
        
        return json;
    }
    
    public void updateAllOnlinePlayerStats() {
        plugin.getServer().getOnlinePlayers().forEach(player -> {
            UUID uuid = player.getUniqueId();
            
            // Update current session playtime
            if (joinTimes.containsKey(uuid)) {
                long currentSession = System.currentTimeMillis() - joinTimes.get(uuid);
                int sessionMinutes = (int) (currentSession / (1000 * 60));
                
                // Update temporary playtime (will be saved on quit)
                PlayerStats stats = playerStats.computeIfAbsent(uuid, k -> new PlayerStats());
                stats.tempSessionTime = sessionMinutes;
            }
            
            // Batch save stats every update interval
            savePlayerStats(uuid, player.getName());
        });
    }
    
    public void saveAllPendingStats() {
        // Save all pending stats before shutdown
        plugin.getServer().getOnlinePlayers().forEach(player -> {
            updatePlayerQuit(player); // This will save the stats
        });
    }
    
    private void savePlayerStats(UUID uuid, String playerName) {
        PlayerStats stats = playerStats.get(uuid);
        if (stats == null) return;
        
        JsonObject statsJson = new JsonObject();
        statsJson.addProperty("kills", stats.kills);
        statsJson.addProperty("deaths", stats.deaths);
        statsJson.addProperty("blocks_broken", stats.blocksBroken);
        statsJson.addProperty("blocks_placed", stats.blocksPlaced);
        statsJson.addProperty("messages_sent", stats.messagesSent);
        statsJson.addProperty("playtime_minutes", stats.playtimeMinutes + stats.tempSessionTime);
        
        // Send to API asynchronously
        new BukkitRunnable() {
            @Override
            public void run() {
                plugin.getApiManager().updatePlayerStats(uuid.toString(), playerName, statsJson)
                        .thenAccept(response -> {
                            if (response.isSuccess()) {
                                plugin.debug("Stats saved for " + playerName);
                            } else {
                                plugin.getLogger().warning("Failed to save stats for " + playerName + 
                                        ": HTTP " + response.getStatusCode());
                            }
                        })
                        .exceptionally(throwable -> {
                            plugin.getLogger().warning("Error saving stats for " + playerName + 
                                    ": " + throwable.getMessage());
                            return null;
                        });
            }
        }.runTaskAsynchronously(plugin);
    }
    
    private static class PlayerStats {
        int kills = 0;
        int deaths = 0;
        int blocksBroken = 0;
        int blocksPlaced = 0;
        int messagesSent = 0;
        int playtimeMinutes = 0;
        int tempSessionTime = 0; // Current session time (not saved until quit)
        long lastSeen = System.currentTimeMillis();
    }
}