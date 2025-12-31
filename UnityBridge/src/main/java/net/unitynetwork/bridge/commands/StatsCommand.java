package net.unitynetwork.bridge.commands;

import com.google.gson.JsonObject;
import net.unitynetwork.bridge.UnityBridge;
import org.bukkit.Bukkit;
import org.bukkit.command.Command;
import org.bukkit.command.CommandExecutor;
import org.bukkit.command.CommandSender;
import org.bukkit.entity.Player;

public class StatsCommand implements CommandExecutor {
    
    private final UnityBridge plugin;
    
    public StatsCommand(UnityBridge plugin) {
        this.plugin = plugin;
    }
    
    @Override
    public boolean onCommand(CommandSender sender, Command command, String label, String[] args) {
        if (!(sender instanceof Player)) {
            sender.sendMessage("This command can only be used by players.");
            return true;
        }
        
        Player player = (Player) sender;
        
        if (!player.hasPermission("unity.stats")) {
            player.sendMessage(plugin.getFormattedMessage("no_permission"));
            return true;
        }
        
        if (plugin.getCooldownManager().isOnCooldown(player.getUniqueId(), "stats")) {
            long remaining = plugin.getCooldownManager().getRemainingCooldown(player.getUniqueId(), "stats");
            player.sendMessage(plugin.getFormattedMessage("cooldown", "%seconds%", String.valueOf(remaining)));
            return true;
        }
        
        // Determine target player
        Player target = player;
        if (args.length > 0) {
            target = Bukkit.getPlayer(args[0]);
            if (target == null) {
                player.sendMessage(plugin.getFormattedMessage("player_not_found"));
                return true;
            }
        }
        
        plugin.getCooldownManager().setCooldown(player.getUniqueId(), "stats", 
                plugin.getConfig().getInt("cooldowns.stats", 5));
        
        final Player finalTarget = target;
        
        // Get stats from API
        plugin.getApiManager().getPlayerStats(finalTarget.getUniqueId().toString())
                .thenAccept(response -> {
                    plugin.getServer().getScheduler().runTask(plugin, () -> {
                        if (response.isSuccess()) {
                            JsonObject jsonResponse = response.getJsonResponse();
                            if (jsonResponse.has("success") && jsonResponse.get("success").getAsBoolean()) {
                                JsonObject stats = jsonResponse.getAsJsonObject("data");
                                displayStats(player, finalTarget.getName(), stats);
                            } else {
                                // Fallback to local stats
                                displayLocalStats(player, finalTarget);
                            }
                        } else {
                            displayLocalStats(player, finalTarget);
                        }
                    });
                })
                .exceptionally(throwable -> {
                    plugin.getServer().getScheduler().runTask(plugin, () -> {
                        displayLocalStats(player, finalTarget);
                    });
                    return null;
                });
        
        return true;
    }
    
    private void displayStats(Player viewer, String targetName, JsonObject stats) {
        viewer.sendMessage(plugin.getFormattedMessage("stats_header", "%player%", targetName));
        
        if (stats.has("kills")) {
            viewer.sendMessage(plugin.getFormattedMessage("stats_kills", "%kills%", 
                    stats.get("kills").getAsString()));
        }
        
        if (stats.has("deaths")) {
            viewer.sendMessage(plugin.getFormattedMessage("stats_deaths", "%deaths%", 
                    stats.get("deaths").getAsString()));
        }
        
        if (stats.has("kd_ratio")) {
            viewer.sendMessage(plugin.getFormattedMessage("stats_kd", "%kd%", 
                    String.format("%.2f", stats.get("kd_ratio").getAsDouble())));
        }
        
        if (stats.has("playtime_minutes")) {
            String playtime = formatPlaytime(stats.get("playtime_minutes").getAsInt());
            viewer.sendMessage(plugin.getFormattedMessage("stats_playtime", "%playtime%", playtime));
        }
        
        if (stats.has("blocks_broken")) {
            viewer.sendMessage(plugin.getFormattedMessage("stats_blocks_broken", "%blocks_broken%", 
                    stats.get("blocks_broken").getAsString()));
        }
        
        if (stats.has("blocks_placed")) {
            viewer.sendMessage(plugin.getFormattedMessage("stats_blocks_placed", "%blocks_placed%", 
                    stats.get("blocks_placed").getAsString()));
        }
    }
    
    private void displayLocalStats(Player viewer, Player target) {
        // Get local stats from StatsManager
        JsonObject localStats = plugin.getStatsManager().getPlayerStats(target.getUniqueId());
        
        viewer.sendMessage(plugin.getFormattedMessage("stats_header", "%player%", target.getName()));
        
        int kills = localStats.has("kills") ? localStats.get("kills").getAsInt() : 0;
        int deaths = localStats.has("deaths") ? localStats.get("deaths").getAsInt() : 0;
        double kd = deaths > 0 ? (double) kills / deaths : kills;
        
        viewer.sendMessage(plugin.getFormattedMessage("stats_kills", "%kills%", String.valueOf(kills)));
        viewer.sendMessage(plugin.getFormattedMessage("stats_deaths", "%deaths%", String.valueOf(deaths)));
        viewer.sendMessage(plugin.getFormattedMessage("stats_kd", "%kd%", String.format("%.2f", kd)));
        
        // Calculate playtime (rough estimate based on current session)
        long sessionTime = System.currentTimeMillis() - target.getFirstPlayed();
        int playtimeMinutes = (int) (sessionTime / (1000 * 60));
        String playtime = formatPlaytime(playtimeMinutes);
        viewer.sendMessage(plugin.getFormattedMessage("stats_playtime", "%playtime%", playtime));
    }
    
    private String formatPlaytime(int minutes) {
        if (minutes < 60) {
            return minutes + "m";
        } else if (minutes < 1440) {
            int hours = minutes / 60;
            int mins = minutes % 60;
            return hours + "h " + mins + "m";
        } else {
            int days = minutes / 1440;
            int hours = (minutes % 1440) / 60;
            return days + "d " + hours + "h";
        }
    }
}