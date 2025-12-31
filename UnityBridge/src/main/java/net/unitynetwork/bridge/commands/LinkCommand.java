package net.unitynetwork.bridge.commands;

import com.google.gson.JsonObject;
import net.unitynetwork.bridge.UnityBridge;
import net.unitynetwork.bridge.api.ApiManager;
import org.bukkit.command.Command;
import org.bukkit.command.CommandExecutor;
import org.bukkit.command.CommandSender;
import org.bukkit.entity.Player;

public class LinkCommand implements CommandExecutor {
    
    private final UnityBridge plugin;
    
    public LinkCommand(UnityBridge plugin) {
        this.plugin = plugin;
    }
    
    @Override
    public boolean onCommand(CommandSender sender, Command command, String label, String[] args) {
        if (!(sender instanceof Player)) {
            sender.sendMessage("This command can only be used by players.");
            return true;
        }
        
        Player player = (Player) sender;
        
        // Check permission
        if (!player.hasPermission("unity.link")) {
            player.sendMessage(plugin.getFormattedMessage("no_permission"));
            return true;
        }
        
        // Check cooldown
        if (plugin.getCooldownManager().isOnCooldown(player.getUniqueId(), "link")) {
            long remaining = plugin.getCooldownManager().getRemainingCooldown(player.getUniqueId(), "link");
            player.sendMessage(plugin.getFormattedMessage("cooldown", "%seconds%", String.valueOf(remaining)));
            return true;
        }
        
        // Check arguments
        if (args.length != 1) {
            player.sendMessage(plugin.getFormattedMessage("link_usage"));
            return true;
        }
        
        String linkCode = args[0].toUpperCase();
        
        // Validate code format (6 alphanumeric characters)
        if (!linkCode.matches("^[A-Z0-9]{6}$")) {
            player.sendMessage(plugin.getFormattedMessage("link_invalid_code"));
            return true;
        }
        
        // Set cooldown
        plugin.getCooldownManager().setCooldown(player.getUniqueId(), "link", 
                plugin.getConfig().getInt("cooldowns.link", 30));
        
        // Send verification request
        plugin.getApiManager().verifyLinkCode(linkCode, player.getUniqueId().toString(), player.getName())
                .thenAccept(response -> {
                    // Run on main thread
                    plugin.getServer().getScheduler().runTask(plugin, () -> {
                        if (response.isSuccess()) {
                            JsonObject jsonResponse = response.getJsonResponse();
                            if (jsonResponse.has("success") && jsonResponse.get("success").getAsBoolean()) {
                                player.sendMessage(plugin.getFormattedMessage("link_success"));
                                
                                // Send WebSocket event if available
                                if (plugin.getWebSocketClient() != null) {
                                    JsonObject eventData = new JsonObject();
                                    eventData.addProperty("type", "account_linked");
                                    eventData.addProperty("player", player.getName());
                                    eventData.addProperty("uuid", player.getUniqueId().toString());
                                    plugin.getWebSocketClient().sendEvent(eventData);
                                }
                            } else {
                                String error = jsonResponse.has("error") ? 
                                        jsonResponse.get("error").getAsString() : "Unknown error";
                                
                                if (error.contains("already linked")) {
                                    player.sendMessage(plugin.getFormattedMessage("link_already_linked"));
                                } else if (error.contains("Invalid") || error.contains("expired")) {
                                    player.sendMessage(plugin.getFormattedMessage("link_invalid_code"));
                                } else {
                                    player.sendMessage(plugin.getFormattedMessage("link_failed"));
                                }
                            }
                        } else {
                            player.sendMessage(plugin.getFormattedMessage("link_failed"));
                            plugin.getLogger().warning("Link verification failed for " + player.getName() + 
                                    ": HTTP " + response.getStatusCode());
                        }
                    });
                })
                .exceptionally(throwable -> {
                    plugin.getServer().getScheduler().runTask(plugin, () -> {
                        player.sendMessage(plugin.getFormattedMessage("link_failed"));
                        plugin.getLogger().warning("Link verification error for " + player.getName() + 
                                ": " + throwable.getMessage());
                    });
                    return null;
                });
        
        return true;
    }
}