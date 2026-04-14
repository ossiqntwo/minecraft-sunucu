package tr.com.giyuwb.sync;

import org.bukkit.Bukkit;
import org.bukkit.plugin.java.JavaPlugin;
import org.bukkit.scheduler.BukkitRunnable;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;

public class GiyuwbSync extends JavaPlugin {

    private Connection connection;
    private String host, database, username, password;
    private int port;

    @Override
    public void onEnable() {
        saveDefaultConfig();
        host = getConfig().getString("mysql.host");
        port = getConfig().getInt("mysql.port");
        database = getConfig().getString("mysql.database");
        username = getConfig().getString("mysql.username");
        password = getConfig().getString("mysql.password");

        connectMySQL();

        new BukkitRunnable() {
            @Override
            public void run() {
                checkPendingGifts();
            }
        }.runTaskTimerAsynchronously(this, 100L, 100L); // Her 5 saniyede bir kontrol
        
        getLogger().info("GiyuwbSync basariyla aktif edildi!");
    }

    @Override
    public void onDisable() {
        try {
            if (connection != null && !connection.isClosed()) {
                connection.close();
            }
        } catch (SQLException e) {
            e.printStackTrace();
        }
    }

    private void connectMySQL() {
        try {
            if (connection != null && !connection.isClosed()) return;
            String url = "jdbc:mysql://" + host + ":" + port + "/" + database + "?autoReconnect=true&useSSL=false&characterEncoding=utf8";
            connection = DriverManager.getConnection(url, username, password);
            getLogger().info("Veritabanina basariyla baglanildi.");
        } catch (SQLException e) {
            getLogger().severe("Veritabani baglanti hatasi! Bilgileri kontrol edin.");
        }
    }

    private void checkPendingGifts() {
        try {
            connectMySQL();
            if (connection == null || connection.isClosed()) return;

            PreparedStatement ps = connection.prepareStatement("SELECT id, item_command FROM admin_gifts WHERE status = 'pending'");
            ResultSet rs = ps.executeQuery();

            while (rs.next()) {
                int id = rs.getInt("id");
                String cmd = rs.getString("item_command");

                Bukkit.getScheduler().runTask(this, () -> {
                    Bukkit.dispatchCommand(Bukkit.getConsoleSender(), cmd);
                });

                PreparedStatement update = connection.prepareStatement("UPDATE admin_gifts SET status = 'done' WHERE id = ?");
                update.setInt(1, id);
                update.executeUpdate();
            }
            
            rs.close();
            ps.close();
        } catch (Exception e) {
            getLogger().warning("Siparisler kontrol edilirken bir hata olustu: " + e.getMessage());
        }
    }
}