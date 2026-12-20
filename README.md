# Domains4all.at Hosting Shop

Verkauf von Webhosting (ISPConfig), virtuellen Servern (Proxmox), SIP-Trunks, Domains. PHP 8.1+, kein Framework, kein Composer. Zweisprachig (DE/EN), weitere Sprachen durch eine neue Datei in `lang/`.

## Start in 2 Minuten

```bash
php bin/install.php --admin=du@example.com --url=https://shop.example.com
php -S localhost:8080 -t public public/router.php     # nur zum Testen
```

Der Installer legt `config/config.php` (mit neuem Secret), die Datenbank, einen Admin und Demo-Produkte an. Das Admin-Passwort steht in der Ausgabe. Danach unter `/admin` Preise und Pakete anpassen.

Produktiv: Webserver-Docroot auf `public/` setzen (Apache: `.htaccess` liegt bei, nginx: `try_files $uri /index.php?$query_string;`), PHP-Erweiterungen `pdo_sqlite` oder `pdo_mysql`, `curl`, `openssl`, `mbstring`. Für MySQL `db.driver` in der Config umstellen.

## Ablauf einer Bestellung

Warenkorb → Checkout (Rechnung, Stripe, PayPal) → Zahlung bestätigt → `Orders::markPaid()` → `Provisioning::activate()` legt den Dienst im Backend an → Zugangsdaten (verschlüsselt gespeichert, AES-256-GCM) erscheinen im Kundenbereich, Kunde bekommt eine Mail. Schlägt das Backend fehl, steht der Dienst auf „Fehler", der Admin bekommt eine Mail und kann unter `/admin/services` erneut einrichten.

## Anbindungen (alle in `config/config.php`)

| Produkt | Klasse | Was passiert |
|---|---|---|
| Hosting | `Provisioning/IspConfigProvider` | ISPConfig-JSON-API: Kunde (`client_add`) mit Limits aus dem Paket, Website (`sites_web_domain_add`, Let's Encrypt, PHP-FPM), FTP-Benutzer. Sperren, Entsperren, Löschen. |
| VM | `Provisioning/ProxmoxProvider` | Proxmox-API mit API-Token: Cloud-Init-Template klonen, CPU/RAM/Disk setzen, Passwort und IP (DHCP oder Pool), starten. Stoppen, Starten, Löschen. |
| SIP-Trunk | `Provisioning/VoipProvider` | Asterisk PJSIP Realtime (`ps_aors`, `ps_auths`, `ps_endpoints`) oder Webhook an eigene Plattform. |
| Domain | `Registrar/*` | `demo` (DNS-Check, simulierte Registrierung), `resellerclub`, `inwx`. Eigener Anbieter: `RegistrarInterface` implementieren und in `RegistrarFactory` eintragen. |

**Voraussetzungen**
- ISPConfig: Remote-User mit Rechten für Client, Sites, FTP anlegen und die Server-IP freigeben.
- Proxmox: API-Token mit `VM.Allocate, VM.Clone, VM.Config.*, VM.PowerMgmt, Datastore.AllocateSpace, Sys.Audit`. Templates mit Cloud-Init und `scsi0` als Systemdisk, VMIDs in `proxmox.templates`.
- Asterisk: Kontext `from-trunk` und Transport `transport-udp` müssen existieren. Die Kanalzahl wird als `device_state_busy_at` gesetzt, die harte Begrenzung machst du im Dialplan.

## Zahlung

- **Stripe**: Secret Key eintragen, Webhook auf `https://DEINE-URL/webhook/stripe` (Event `checkout.session.completed`, `checkout.session.async_payment_succeeded`) und `webhook_secret` eintragen.
- **PayPal**: Client-ID und Secret, `sandbox` auf `false` für live. Rückkehr wird serverseitig per Capture bestätigt.
- **Rechnung**: Bestellung bleibt offen, bis du sie unter `/admin/orders/{id}` als bezahlt markierst. Druckbare Rechnung unter `/account/invoice/{id}` (im Browser als PDF speichern).

Zahlungen werden idempotent verbucht (Webhook und Browser-Rückkehr können gleichzeitig kommen). Beträge werden gegen die Bestellung geprüft.

## Cron (täglich)

```
17 3 * * *  php /pfad/zum/shop/bin/cron.php
```
Erzeugt 14 Tage vor Ablauf Verlängerungsrechnungen und sperrt Dienste, die 7 Tage überfällig sind (Domains nie).

## Wichtig vor dem Livegang

1. **Alle Backend-Anbindungen sind gegen die dokumentierten APIs geschrieben, aber nicht gegen echte Systeme getestet.** Teste ISPConfig, Proxmox, ResellerClub/INWX zuerst mit einer Testinstanz bzw. dem Testsystem des Registrars (siehe Kommentare in den Klassen). TLD-spezifische Kontaktdaten (.at, .de, .eu) musst du bei den Registraren ggf. ergänzen.
2. Preise sind **netto** hinterlegt und so angezeigt (B2B). Für Privatkunden in der EU brauchst du Bruttopreise. USt-Regeln sind vereinfacht (Inland mit USt., EU mit USt-IdNr. Reverse Charge, EU-Privatkunden zum Heimatsatz, Drittland ohne). OSS-Länder-Sätze fehlen.
3. `legal.*` Texte (AGB, Datenschutz, Impressum) sind Platzhalter, bitte rechtlich prüfen lassen.
4. Wird eine Einrichtung nach teilweisem Erfolg wiederholt (z. B. ISPConfig-Kunde existiert, Website nicht), kann der Benutzername kollidieren. Dann im Backend aufräumen und erneut einrichten.
5. Sicherheit eingebaut: CSRF auf allen POSTs, Passwort-Hashing, Login-Drosselung, Session-Cookie `HttpOnly`/`SameSite`, CSP, verschlüsselte Zugangsdaten, Passwort-Reset und 2FA (siehe unten). Nicht eingebaut: E-Mail-Bestätigung bei der Registrierung.
6. **Mail-Versand einrichten.** Der Standard `mail.transport = 'log'` schreibt Mails nur in `storage/mail.log`. Ohne echten Versand (`smtp` oder `mail`) kommt kein Reset-Link bei Kunden an.

## Passwort-Reset und Zwei-Faktor-Authentifizierung

**Passwort vergessen** (`/forgot`): Der Kunde bekommt einen Link, der eine Stunde gültig und nur einmal nutzbar ist. In der Datenbank liegt nur der Hash des Tokens. Die Antwort ist immer gleich, egal ob die Adresse existiert, und pro IP sind 5 Anfragen pro Stunde erlaubt. Nach dem Zurücksetzen werden alle bestehenden Sitzungen dieses Kunden abgemeldet und er bekommt eine Info-Mail. Dasselbe gilt, wenn jemand sein Passwort im Profil ändert (die aktuelle Sitzung bleibt). Ein Reset umgeht die 2FA nicht.

**2FA** (`/account/security`): Zeitbasierte Codes nach RFC 6238, kompatibel mit Aegis, 2FAS, Google und Microsoft Authenticator, 1Password u. a. Das Secret wird verschlüsselt gespeichert. Bei der Anmeldung ist die Sitzung nach dem Passwort noch nicht angemeldet, erst der zweite Faktor schaltet sie frei (10 Minuten Zeit). Ein Code ist nur einmal verwendbar, ein Zeitfenster von ±30 Sekunden wird toleriert. Es gibt 10 Wiederherstellungscodes, die einmalig angezeigt und nur als Hash gespeichert werden. Neue Codes, Deaktivieren und Neuanlegen verlangen das Passwort. Falsche Codes zählen zur Login-Drosselung (8 pro 15 Minuten und IP).

- **Admins müssen 2FA aktivieren**, sonst leitet `/admin` auf die Sicherheitsseite um. Abschaltbar mit `security.require_2fa_admin = false`.
- **Gerät verloren, keine Codes mehr:** Admin → Kunden → „2FA zurücksetzen". Das meldet den Kunden auch überall ab.
- **Kein QR-Code:** Die Einrichtung läuft über den Schlüssel zum Abtippen und einen Link, der die App auf dem Handy direkt öffnet. Ein QR-Code würde eine Bibliothek brauchen, die ich bewusst nicht eingebaut habe.

**Upgrade einer bestehenden Installation:** Dateien ersetzen (`config/config.php` behalten) und einmal `php bin/install.php --no-demo` ausführen. Das ergänzt die neuen Spalten und die Tabelle, ohne Daten anzufassen. Der Befehl legt nur dann einen Admin an, wenn die angegebene Adresse (Standard `admin@example.com`) noch nicht existiert. Gib deshalb `--admin=` mit deiner echten Adresse an.

## Whois-Abfrage mit Übernahme in Produkte

Unter `/whois` (Link im Footer und bei vergebenen Domains in der Domainsuche) kann jeder eine Domain abfragen. Angezeigt werden Status (frei, registriert, unklar), Registrar, Registrant (nur wenn öffentlich), Erstellt, Läuft ab, Geändert, Status-Codes, Nameserver und der Rohtext.

- **Quelle:** Zuerst RDAP (Bootstrap von `data.iana.org`, 24 Stunden gecacht). Gibt es dafür keine Antwort, wird per WHOIS über Port 43 abgefragt. Den Server liefert `whois.iana.org`, 30 Tage gecacht. Der Server wird nur genutzt, wenn er auf eine öffentliche Adresse zeigt (Schutz gegen SSRF). E-Mail-Adressen im Rohtext werden entfernt.
- **Voraussetzung:** Der Server muss ausgehend HTTPS und TCP Port 43 erreichen. Ohne das erscheint „Abfrage gerade nicht möglich“ und es wird nichts gecacht.
- **Cache und Limit:** Ergebnisse liegen 10 Minuten in `storage/cache/`. Pro IP sind 30 Abfragen pro Stunde erlaubt.
- **Übernahme:** Ist die Domain frei und die Endung im Shop verkäuflich, gibt es „Domain registrieren“ und „Domain + Hosting“. Dabei kommen Registrierung und Hostingpaket gemeinsam in den Warenkorb. Ist sie vergeben, kann man sie als bestehende Domain für ein Hostingpaket übernehmen. Zu den Virtuellen Maschinen führt ein Link, der den Hostnamen aus dem Domainnamen vorbelegt. „Anpassen“ öffnet die Produktseite mit der Domain vorausgefüllt.
- **Prüfung im Warenkorb:** Beim Hinzufügen fragt der Shop zusätzlich den Registrar, ob die Domain frei ist. Das verlässt sich nicht auf das Whois-Ergebnis.

## Domain-Transfer

Kunden können eine bestehende Domain mit dem Auth-Code (EPP-Code) zu euch umziehen, entweder allein unter `/transfer` oder beim Hostingkauf. Auf der Produktseite wählt man dort zwischen „bleibt beim bisherigen Anbieter“, „neu registrieren“ und „transferieren“. Auch die Whois-Seite und die Domainsuche verlinken auf den Transfer.

- **Preis:** Es gilt `price_transfer` aus der Preisliste (Admin → Endungen), einmalig und inklusive einem Jahr Verlängerung. 0 bedeutet kostenloser Transfer. Bei Endungen ohne Transfer setzt ihr die Endung inaktiv oder lasst sie aus der Preisliste.
- **Auth-Code:** Er wird schon im Warenkorb verschlüsselt (AES-256-GCM) und nie im Klartext gespeichert, auch nicht in der Session. Sobald der Registrar den Transfer angenommen hat, wird er aus Dienst und Bestellposition gelöscht. Lehnt der Registrar die Anfrage ab, bleibt er erhalten und „Einrichten“ im Admin versucht es erneut.
- **Ablauf:** Bezahlt → Transfer beim Registrar gestartet → Status **Transfer läuft** → `bin/cron.php` fragt den Registrar ab. Fertig: Dienst wird aktiv (Fälligkeit +1 Jahr) und der Kunde bekommt eine Mail. Abgelehnt oder abgebrochen: Status „Fehler“, Mail an Kunde und Admin. Der Kunde gibt dann auf der Dienstseite einen neuen Auth-Code ein und der Transfer startet neu. Läuft ein Transfer länger als 10 Tage, bekommt der Admin einmal eine Mail.
- **Cron:** Transfers dauern meist 5 bis 7 Tage. Täglich reicht, stündlich ist angenehmer: `php bin/cron.php` kann beliebig oft laufen. Im Admin gibt es bei laufenden Transfers den Knopf „Status prüfen“.
- **Prüfung beim Bestellen:** Ist die Domain laut Registrar noch frei, wird der Transfer abgelehnt und die Registrierung angeboten. Auf der Transferseite sieht der Kunde per Whois den bisherigen Registrar, das Ablaufdatum und eine Warnung, wenn eine Transfersperre aktiv ist.
- **Registrar-Anbindung:** `RegistrarInterface` hat dafür `transfer()` und `transferStatus()`. Die Demo-Registrierstelle simuliert alles: Domains mit dem Anfang `taken-` gelten als vergeben, `fail-` wird abgelehnt, `slow-` bleibt offen, alles andere ist beim nächsten Cron-Lauf fertig. **ResellerClub und INWX sind nach deren API-Dokumentation umgesetzt, aber noch nicht gegen die echten Systeme getestet.** Testet einen Transfer zuerst in deren Testumgebung (ResellerClub-Demo, INWX OTE) und prüft vor allem `transferStatus()`, denn die Statuswerte unterscheiden sich je nach Endung.
- **Hinweis zu Hosting + Transfer:** Das Hostingpaket wird sofort eingerichtet und ist nutzbar, während der Transfer noch läuft. Die Nameserver stellt der Kunde bis zum Abschluss beim bisherigen Anbieter ein oder sie werden beim Transfer gesetzt (`registrar.nameservers`).
- **Upgrade:** Dateien ersetzen, kein Datenbank-Update nötig. Der neue Status ist nur ein Textwert.

## Struktur

```
public/        Webroot (index.php, assets)
app/Core/      Router, DB, Session, I18n, Auth, Crypto, Mailer
app/Controllers/  Public, Cart, Checkout, Auth, Account, Admin
app/Services/  Catalog, Cart, Orders, Notify, Provisioning/*, Registrar/*, Payment/*
views/  lang/  config/  bin/ (install, cron, check-lang)
```
`php bin/check-lang.php` prüft, ob alle Übersetzungen vollständig sind.

## Designs (Admin → Einstellungen)
The shop ships with three complete designs: **Rack** (default), **Konsole** (dark, with a server configurator on the home page) and **Farbflächen** (light, large colour fields).
- Choose one under Admin → Einstellungen. It applies to the whole shop at once. "Vorschau ansehen" shows a design on the home page without saving (admins only).
- The choice is stored in the new table `settings`. It is created automatically on the first save; `php bin/install.php` also creates it.
- Files: `views/pages/home/{rack,konsole,farbflaechen}.php` (home layouts), `public/assets/css/design-*.css` (colours, fonts, header/footer/buttons for all pages), `public/assets/css/home.css` (shared home structure).
- Only system fonts are used (no external requests, strict CSP).
