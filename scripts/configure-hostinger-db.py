#!/usr/bin/env python3
"""Configurer MariaDB via SSH sans écrire ou afficher le mot de passe localement."""
import argparse
import getpass
import json
import shlex
from pathlib import Path
import subprocess
import sys

REMOTE_PHP = r'''
$d = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
foreach (['database', 'user'] as $field) {
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $d[$field] ?? '')) { fwrite(STDERR, "Nom de base ou utilisateur invalide.\n"); exit(1); }
}
if (!preg_match('/^[A-Za-z0-9.-]+$/D', $d['host'] ?? '') || !($d['password'] ?? '') || $d['port'] < 1 || $d['port'] > 65535) { exit(1); }
try {
    $pdo = new PDO('mysql:host='.$d['host'].';port='.$d['port'].';dbname='.$d['database'].';charset=utf8mb4', $d['user'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        if (!in_array($table, ['article', 'section', 'user', 'doctrine_migration_versions'], true)) { fwrite(STDERR, "Cette base contient des tables étrangères à THILA. Configuration conservée.\n"); exit(1); }
    }
    $version = preg_replace('/^5\.5\.5-/', '', $pdo->query('SELECT VERSION()')->fetchColumn());
    if (!preg_match('/\d+\.\d+\.\d+/', $version, $match)) { exit(1); }
    $version = $match[0].(stripos($version, 'mariadb') !== false ? '-MariaDB' : '');
} catch (Throwable $error) { fwrite(STDERR, "Connexion MariaDB refusée. Vérifier les paramètres dans hPanel ; aucune configuration modifiée.\n"); exit(1); }
$url = 'mysql://'.rawurlencode($d['user']).':'.rawurlencode($d['password']).'@'.$d['host'].':'.$d['port'].'/'.rawurlencode($d['database']).'?serverVersion='.rawurlencode($version).'&charset=utf8mb4';
$file = getenv('HOME').'/thila/shared/.env.local';
if (!is_file($file) || is_link($file)) { fwrite(STDERR, "Configuration privée THILA absente ou inattendue.\n"); exit(1); }
$text = file_get_contents($file);
$line = "DATABASE_URL='".$url."'";
$text = preg_replace_callback('/^DATABASE_URL=.*$/m', static fn () => $line, $text, 1, $count);
if (!$count) { $text .= "\n".$line."\n"; }
umask(0077);
$temp = tempnam(dirname($file), '.database-');
file_put_contents($temp, $text); chmod($temp, 0600); rename($temp, $file);
echo "Connexion MariaDB vérifiée. Configuration privée enregistrée sur Hostinger.\n";
'''


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--database', default='u206477495_thila')
    parser.add_argument('--user', default='u206477495_thila')
    parser.add_argument('--host', default='localhost')
    parser.add_argument('--port', type=int, default=3306)
    args = parser.parse_args()
    if not sys.stdin.isatty():
        print("Exécuter cette commande dans votre terminal pour saisir le mot de passe sans l’afficher.", file=sys.stderr)
        return 1
    print("Connexion de la base", args.database, "avec l’utilisateur", args.user)
    data = {
        "database": args.database,
        "user": args.user,
        "host": args.host,
        "port": args.port,
        "password": getpass.getpass("Mot de passe MariaDB (saisie masquée) : "),
    }
    command = [
        "ssh", "-i", str(Path.home() / ".ssh/thila_hostinger"),
        "-o", "IdentitiesOnly=yes", "-o", "BatchMode=yes",
        "-o", "StrictHostKeyChecking=yes", "-o", "UserKnownHostsFile=" + str(Path.home() / ".ssh/thila_hostinger_known_hosts"),
        "-o", "ConnectTimeout=15", "-p", "65002", "u206477495@82.25.113.135",
        "/opt/alt/php84/usr/bin/php", "-r", shlex.quote(REMOTE_PHP),
    ]
    result = subprocess.run(command, input=json.dumps(data).encode(), check=False)
    return result.returncode


if __name__ == "__main__":
    sys.exit(main())
