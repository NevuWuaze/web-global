package net.unitynetwork.bridge;

import org.bukkit.plugin.java.JavaPlugin;
import org.bukkit.scheduler.BukkitRunnable;
import net.unitynetwork.bridge.api.ApiManager;
import net.unitynetwork.bridge.commands.LinkCommand;
import net.unitynetwork.bridge.commands.StatsCommand;
import net.unitynetwork.bridge.commands.PlaytimeCommand;
import net.unitynetwork.bridge.listeners.PlayerEventListener;
import net.unitynetwork.bridge.managers.StatsManager;
import net.unitynetwork.bridge.managers.CooldownManager;
import net.unitynetwork.bridge.websocket.WebSocketClient;

public class UnityBridge extends JavaPlugin {
    
    private static UnityBridge instance;
    private ApiManager apiManager;
    private StatsManager statsManager;
    private CooldownManager cooldownManager;
    private WebSocketClient webSocketClient;
    
    @Override
    public void onEnable() {
        instance = this;
        
        // Save default config
        saveDefaultConfig();
        
        // Initialize managers
        this.apiManager = new ApiManager(this);
        this.statsManager = new StatsManager(this);
        this.cooldownManager = new CooldownManager();
        
        // Register commands
        registerCommands();
        
        // Register listeners
        getServer().getPluginManager().registerEvents(new PlayerEventListener(this), this);
        
        // Initialize WebSocket if enabled
        if (getConfig().getBoolean("websocket.enabled", true)) {
            this.webSocketClient = new WebSocketClient(this);
            this.webSocketClient.connect();
        }
        
        // Start periodic tasks
        startPeriodicTasks();
        
        getLogger().info("Unity Bridge plugin enabled successfully!");
    }
    
    @Override
    public void onDisable() {
        // Save any pending stats
        if (statsManager != null) {
            statsManager.saveAllPendingStats();
        }
        
        // Close WebSocket connection
        if (webSocketClient != null) {
            webSocketClient.disconnect();
        }
        
        getLogger().info("Unity Bridge plugin disabled!");
    }
    
    private void registerCommands() {
        getCommand("link").setExecutor(new LinkCommand(this));
        getCommand("stats").setExecutor(new StatsCommand(this));
        getCommand("playtime").setExecutor(new PlaytimeCommand(this));
    }
    
    private void startPeriodicTasks() {
        // Stats update task
        int updateInterval = getConfig().getInt("stats.update_interval", 300) * 20; // Convert to ticks
        
        new BukkitRunnable() {
            @Override
            public void run() {
                if (statsManager != null) {
                    statsManager.updateAllOnlinePlayerStats();
                }
            }
        }.runTaskTimerAsynchronously(this, updateInterval, updateInterval);
        
        // Cleanup task (every 30 minutes)
        new BukkitRunnable() {
            @Override
            public void run() {
                cooldownManager.cleanup();
            }
        }.runTaskTimerAsynchronously(this, 36000L, 36000L); // 30 minutes in ticks
    }
    
    // Getters
    public static UnityBridge getInstance() {
        return instance;
    }
    
    public ApiManager getApiManager() {
        return apiManager;
    }
    
    public StatsManager getStatsManager() {
        return statsManager;
    }
    
    public CooldownManager getCooldownManager() {
        return cooldownManager;
    }
    
    public WebSocketClient getWebSocketClient() {
        return webSocketClient;
    }
    
    // Utility methods
    public String getMessage(String key) {
        return getConfig().getString("messages." + key, key);
    }
    
    public String getFormattedMessage(String key, String... replacements) {
        String message = getMessage(key);
        for (int i = 0; i < replacements.length; i += 2) {
            if (i + 1 < replacements.length) {
                message = message.replace(replacements[i], replacements[i + 1]);
            }
        }
        return message.replace("&", "§");
    }
    
    public boolean isDebugEnabled() {
        return getConfig().getBoolean("debug", false);
    }
    
    public void debug(String message) {
        if (isDebugEnabled()) {
            getLogger().info("[DEBUG] " + message);
        }
    }
}