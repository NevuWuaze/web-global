package net.unitynetwork.bridge.commands;

import net.unitynetwork.bridge.UnityBridge;
import org.bukkit.Bukkit;
import org.bukkit.command.Command;
import org.bukkit.command.CommandExecutor;
import org.bukkit.command.CommandSender;
import org.bukkit.entity.Player;

public class PlaytimeCommand implements CommandExecutor {
    
    private final UnityBridge plugin;
    
    public PlaytimeCommand(UnityBridge plugin) {
        this.plugin = plugin;
    }
    
    @Override
    public boolean onCommand(CommandSender sender, Command command, String label, String[] args) {
        if (!(sender instanceof Player)) {
            sender.sendMessage("This command can only be used by players.");
            return true;
        }
        
        Player player = (Player) sender;
        
        if (!player.hasPermission("unity.playtime")) {
            player.sendMessage(plugin.getFormattedMessage("no_permission"));
            return true;
        }
        
        if (plugin.getCooldownManager().isOnCooldown(player.getUniqueId(), "playtime")) {
            long remaining = plugin.getCooldownManager().getRemainingCooldown(player.getUniqueId(), "playtime");
            player.sendMessage(plugin.getFormattedMessage("cooldown", "%seconds%", String.valueOf(remaining)));
            return true;
        }
        
        Player target = player;
        if (args.length > 0) {
            target = Bukkit.getPlayer(args[0]);
            if (target == null) {
                player.sendMessage(plugin.getFormattedMessage("player_not_found"));
                return true;
            }
        }
        
        plugin.getCooldownManager().setCooldown(player.getUniqueId(), "playtime", 
                plugin.getConfig().getInt("cooldowns.playtime", 5));
        
        // Calculate playtime
        long totalTime = target.getStatistic(org.bukkit.Statistic.PLAY_ONE_MINUTE);
        int playtimeMinutes = (int) (totalTime / (20 * 60)); // Convert ticks to minutes
        
        String formattedTime = formatPlaytime(playtimeMinutes);
        
        player.sendMessage(plugin.getFormattedMessage("playtime_format", 
                "%player%", target.getName(),
                "%time%", formattedTime));
        
        return true;
    }
    
    private String formatPlaytime(int minutes) {
        if (minutes < 60) {
            return minutes + " minutes";
        } else if (minutes < 1440) {
            int hours = minutes / 60;
            int mins = minutes % 60;
            return hours + " hours " + mins + " minutes";
        } else {
            int days = minutes / 1440;
            int hours = (minutes % 1440) / 60;
            int mins = minutes % 60;
            
            StringBuilder sb = new StringBuilder();
            if (days > 0) sb.append(days).append(" days ");
            if (hours > 0) sb.append(hours).append(" hours ");
            if (mins > 0) sb.append(mins).append(" minutes");
            
            return sb.toString().trim();
        }
    }
}