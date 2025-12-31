package net.unitynetwork.bridge.managers;

import java.util.HashMap;
import java.util.Map;
import java.util.UUID;
import java.util.concurrent.ConcurrentHashMap;

public class CooldownManager {
    
    private final Map<String, Long> cooldowns;
    
    public CooldownManager() {
        this.cooldowns = new ConcurrentHashMap<>();
    }
    
    public void setCooldown(UUID playerId, String command, int seconds) {
        String key = playerId.toString() + ":" + command;
        long expireTime = System.currentTimeMillis() + (seconds * 1000L);
        cooldowns.put(key, expireTime);
    }
    
    public boolean isOnCooldown(UUID playerId, String command) {
        String key = playerId.toString() + ":" + command;
        Long expireTime = cooldowns.get(key);
        
        if (expireTime == null) {
            return false;
        }
        
        if (System.currentTimeMillis() >= expireTime) {
            cooldowns.remove(key);
            return false;
        }
        
        return true;
    }
    
    public long getRemainingCooldown(UUID playerId, String command) {
        String key = playerId.toString() + ":" + command;
        Long expireTime = cooldowns.get(key);
        
        if (expireTime == null) {
            return 0;
        }
        
        long remaining = (expireTime - System.currentTimeMillis()) / 1000;
        return Math.max(0, remaining);
    }
    
    public void removeCooldown(UUID playerId, String command) {
        String key = playerId.toString() + ":" + command;
        cooldowns.remove(key);
    }
    
    public void cleanup() {
        long currentTime = System.currentTimeMillis();
        cooldowns.entrySet().removeIf(entry -> entry.getValue() <= currentTime);
    }
    
    public int getActiveCooldowns() {
        cleanup();
        return cooldowns.size();
    }
}