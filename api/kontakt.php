<?php
// Kontaktformular: sendet eine E-Mail an das Büro, speichert nichts. Benötigt PHP 8 und eingerichteten Mailversand.
// Empfänger und Absender stehen nicht im Code. Bitte beim Hoster als Umgebungsvariablen setzen
// oder in der .htaccess mit SetEnv KONTAKT_EMPFAENGER ... und SetEnv KONTAKT_ABSENDER ...
declare(strict_types=1);
$wert = fn(string $k): string => (string)($_SERVER[$k] ?? $_SERVER["REDIRECT_$k"] ?? getenv($k) ?: '');
$an = $wert('KONTAKT_EMPFAENGER');
$von = $wert('KONTAKT_ABSENDER') ?: $an;

function antwort(int $code, bool $ok): never {
    http_response_code($code);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok]);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="de"><meta charset="utf-8"><title>Kontakt</title><p>'
            . ($ok ? 'Vielen Dank. Ihre Anfrage ist bei uns angekommen.' : 'Die Anfrage konnte nicht gesendet werden. Bitte schreiben Sie uns direkt oder rufen Sie an.')
            . '</p><p><a href="/kontakt/">Zurück</a></p></html>';
    }
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') antwort(405, false);
if (trim((string)($_POST['webseite'] ?? '')) !== '') antwort(200, true); // Falle für Spam-Bots
if (!filter_var($an, FILTER_VALIDATE_EMAIL)) { error_log('KONTAKT_EMPFAENGER ist nicht gesetzt'); antwort(500, false); }

$zeile = fn(string $k, int $n): string => mb_substr(trim(preg_replace('/[\r\n\t]+/', ' ', (string)($_POST[$k] ?? ''))), 0, $n);
$name = $zeile('name', 120);
$tel = $zeile('telefon', 60);
$mail = filter_var($zeile('email', 200), FILTER_VALIDATE_EMAIL);
$text = mb_substr(trim((string)($_POST['nachricht'] ?? '')), 0, 5000);
if ($name === '' || !$mail || $text === '' || ($_POST['einwilligung'] ?? '') !== 'ja') antwort(422, false);

$ok = mail($an, mb_encode_mimeheader("Anfrage über die Website: $name", 'UTF-8'),
    "Name: $name\nE-Mail: $mail\nTelefon: " . ($tel ?: 'nicht angegeben') . "\n\n$text\n",
    ['From' => $von, 'Reply-To' => $mail, 'Content-Type' => 'text/plain; charset=UTF-8', 'MIME-Version' => '1.0']);
antwort($ok ? 200 : 500, $ok);
