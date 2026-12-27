<?php
    interface PluginInterface
    {
        public function install(PDO $pdo): bool;
        public function uninstall(PDO $pdo): bool;
    }