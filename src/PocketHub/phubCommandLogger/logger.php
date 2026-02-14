<?php

namespace PocketHub\phubCommandLogger;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\event\server\CommandEvent;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\utils\Config;
use pocketmine\player\Player;

class logger extends PluginBase implements Listener {

    private $loggingEnabled = false;
    private $config;

    public function onEnable(): void {
        $this->saveResource("config.yml");
        $this->config = new Config($this->getDataFolder() . "config.yml", Config::YAML);
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool {
        if(strtolower($command->getName()) === "console") {
            if(!$sender->hasPermission("phubcommandlogger.admin")) {
                $sender->sendMessage("§b§lКонсоль§r | §cУ вас нет прав на использование этой команды!");
                return true;
            }

            if(count($args) === 0) {
                $sender->sendMessage("§7Текущий статус: " ($this->loggingEnabled ? "§aВключен" : "§cВыключен"));
                return true;
            }

            $arg = strtolower($args[0]);
            if($arg === "on") {
                $this->loggingEnabled = true;
                $sender->sendMessage("§b§lКонсоль§r | §aЛогирование команд включено!");
            } elseif($arg === "off") {
                $this->loggingEnabled = false;
                $sender->sendMessage("§b§lКонсоль§r | §cЛогирование команд выключено!");
            } else {
                $sender->sendMessage("§b§lКонсоль§r | §fИспользуйте: §6/console <on|off>§r");
            }
            return true;
        }
        return false;
    }

    private function notifyAdmins(string $message): void {
        foreach($this->getServer()->getOnlinePlayers() as $player) {
            if($player->hasPermission("phubcommandlogger.view")) {
                $player->sendMessage($message);
            }
        }
        $this->getLogger()->info($message);
    }

    public function onCommandExecute(CommandEvent $event): void {
        if(!$this->loggingEnabled) return;

        $sender = $event->getSender();
        $command = $event->getCommand();

        if(strpos($command, "/console") === 0) return;

        $placeholders = [
            "{time}" => date($this->config->get("date-format", "H:i:s")),
            "{player}" => $sender->getName(),
            "{command}" => $command,
            "{world}" => $sender instanceof Player ? $sender->getWorld()->getDisplayName() : "console"
        ];

        $message = str_replace(
            array_keys($placeholders),
            array_values($placeholders),
            $this->config->get("log-format", "[{time}] {player}: {command}")
        );

        $this->notifyAdmins($message);
    }

    public function onTabComplete(CommandSender $sender, Command $command, string $alias, array $args): array {
        if($command->getName() === "console" && count($args) === 1) {
            return array_filter(["on", "off"], function(string $v) use ($args) {
                return stripos($v, $args[0]) !== false;
            });
        }
        return [];
    }
}