package net.unitynetwork.bridge.listeners;

import com.google.gson.JsonObject;
import net.unitynetwork.bridge.UnityBridge;
import org.bukkit.entity.Player;
import org.bukkit.event.EventHandler;
import org.bukkit.event.EventPriority;
import org.bukkit.event.Listener;
import org.bukkit.event.block.BlockBreakEvent;
import org.bukkit.event.block.BlockPlaceEvent;
import org.bukkit.event.entity.PlayerDeathEvent;
import org.bukkit.event.player.AsyncPlayerChatEvent;
import org.bukkit.event.player.PlayerJoinEvent;
import org.bukkit.event.player.PlayerQuitEvent;

public class PlayerEventListener implements Listener {
    
    private final UnityBridge plugin;
    
    public PlayerEventListener(UnityBridge plugin) {
        this.plugin = plugin;
    }
    
    @EventHandler(priority = EventPriority.MONITOR)
    public void onPlayerJoin(PlayerJoinEvent event) {
        Player player = event.getPlayer();
        
        // Update player stats
        plugin.getStatsManager().updatePlayerJoin(player);
        
        // Send API event
        JsonObject eventData = new JsonObject();
        eventData.addProperty("ip", player.getAddress().getAddress().getHostAddress());
        eventData.addProperty("first_join", !player.hasPlayedBefore());
        
        plugin.getApiManager().sendPlayerEvent("join", 
                player.getUniqueId().toString(), 
                player.getName(), 
                eventData);
        
        // Send WebSocket event
        if (plugin.getWebSocketClient() != null) {
            JsonObject wsEvent = new JsonObject();
            wsEvent.addProperty("type", "player_join");
            wsEvent.addProperty("player", player.getName());
            wsEvent.addProperty("uuid", player.getUniqueId().toString());
            wsEvent.addProperty("first_join", !player.hasPlayedBefore());
            plugin.getWebSocketClient().sendEvent(wsEvent);
        }
        
        plugin.debug("Player joined: " + player.getName());
    }
    
    @EventHandler(priority = EventPriority.MONITOR)
    public void onPlayerQuit(PlayerQuitEvent event) {
        Player player = event.getPlayer();
        
        // Update player stats
        plugin.getStatsManager().updatePlayerQuit(player);
        
        // Send API event
        JsonObject eventData = new JsonObject();
        long sessionTime = System.currentTimeMillis() - player.getFirstPlayed();
        eventData.addProperty("session_time", sessionTime / 1000); // seconds
        
        plugin.getApiManager().sendPlayerEvent("quit", 
                player.getUniqueId().toString(), 
                player.getName(), 
                eventData);
        
        // Send WebSocket event
        if (plugin.getWebSocketClient() != null) {
            JsonObject wsEvent = new JsonObject();
            wsEvent.addProperty("type", "player_quit");
            wsEvent.addProperty("player", player.getName());
            wsEvent.addProperty("uuid", player.getUniqueId().toString());
            plugin.getWebSocketClient().sendEvent(wsEvent);
        }
        
        plugin.debug("Player quit: " + player.getName());
    }
    
    @EventHandler(priority = EventPriority.MONITOR)
    public void onPlayerDeath(PlayerDeathEvent event) {
        Player player = event.getEntity();
        Player killer = player.getKiller();
        
        // Update death stats
        plugin.getStatsManager().incrementStat(player.getUniqueId(), "deaths", 1);
        
        // Update killer stats if applicable
        if (killer != null) {
            plugin.getStatsManager().incrementStat(killer.getUniqueId(), "kills", 1);
        }
        
        // Send API event
        JsonObject eventData = new JsonObject();
        eventData.addProperty("death_message", event.getDeathMessage());
        if (killer != null) {
            eventData.addProperty("killer_uuid", killer.getUniqueId().toString());
            eventData.addProperty("killer_name", killer.getName());
        }
        
        plugin.getApiManager().sendPlayerEvent("death", 
                player.getUniqueId().toString(), 
                player.getName(), 
                eventData);
        
        // Send WebSocket event
        if (plugin.getWebSocketClient() != null) {
            JsonObject wsEvent = new JsonObject();
            wsEvent.addProperty("type", "player_death");
            wsEvent.addProperty("player", player.getName());
            wsEvent.addProperty("uuid", player.getUniqueId().toString());
            wsEvent.addProperty("message", event.getDeathMessage());
            if (killer != null) {
                wsEvent.addProperty("killer", killer.getName());
            }
            plugin.getWebSocketClient().sendEvent(wsEvent);
        }
        
        plugin.debug("Player death: " + player.getName() + (killer != null ? " killed by " + killer.getName() : ""));
    }
    
    @EventHandler(priority = EventPriority.MONITOR, ignoreCancelled = true)
    public void onBlockBreak(BlockBreakEvent event) {
        if (plugin.getConfig().getBoolean("stats.track_blocks_broken", true)) {
            plugin.getStatsManager().incrementStat(event.getPlayer().getUniqueId(), "blocks_broken", 1);
        }
    }
    
    @EventHandler(priority = EventPriority.MONITOR, ignoreCancelled = true)
    public void onBlockPlace(BlockPlaceEvent event) {
        if (plugin.getConfig().getBoolean("stats.track_blocks_placed", true)) {
            plugin.getStatsManager().incrementStat(event.getPlayer().getUniqueId(), "blocks_placed", 1);
        }
    }
    
    @EventHandler(priority = EventPriority.MONITOR, ignoreCancelled = true)
    public void onPlayerChat(AsyncPlayerChatEvent event) {
        if (plugin.getConfig().getBoolean("stats.track_messages", true)) {
            plugin.getStatsManager().incrementStat(event.getPlayer().getUniqueId(), "messages_sent", 1);
        }
        
        // Send chat event to WebSocket for real-time chat if needed
        if (plugin.getWebSocketClient() != null) {
            JsonObject wsEvent = new JsonObject();
            wsEvent.addProperty("type", "player_chat");
            wsEvent.addProperty("player", event.getPlayer().getName());
            wsEvent.addProperty("uuid", event.getPlayer().getUniqueId().toString());
            wsEvent.addProperty("message", event.getMessage());
            plugin.getWebSocketClient().sendEvent(wsEvent);
        }
    }
}