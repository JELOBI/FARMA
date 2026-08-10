# Farm Web Unos — integracija

Glavni kanal za unos je sada **web forma** (bez instalacije, bez verifikacije broja).
Telegram bot kod je i dalje u paketu i potpuno funkcionalan — ostaje kao opcioni dodatni
kanal ako ga kasnije poželiš uključiti za radnike, ali nije potreban za osnovni rad sistema.

## 1. Kopiranje fajlova u postojeći Laravel projekat

Kopiraj foldere/fajlove iz ovog paketa u odgovarajuće lokacije u svom projektu:

```
database/migrations/2026_08_05_000000_create_farm_entries_table.php  → tvoj database/migrations/
app/Models/FarmEntry.php                                              → tvoj app/Models/
app/Services/FarmEntryParser.php                                      → tvoj app/Services/
app/Http/Controllers/FarmEntryFormController.php                      → tvoj app/Http/Controllers/  (web forma — glavni kanal)
app/Http/Controllers/TelegramWebhookController.php                    → tvoj app/Http/Controllers/  (opciono)
app/Console/Commands/GenerateDailyFarmCsv.php                         → tvoj app/Console/Commands/
resources/views/farm-entry-form.blade.php                             → tvoj resources/views/
config/telegram.php                                                   → tvoj config/
```

Iz `routes/web.php` i `routes/api.php` u paketu **ne kopiraj cijele fajlove** — samo dodaj
te linije u svoje postojeće rute:

**routes/web.php:**
```php
use App\Http\Controllers\FarmEntryFormController;

Route::get('/unos-farme', [FarmEntryFormController::class, 'create'])->name('farm.entry.form');
Route::post('/unos-farme', [FarmEntryFormController::class, 'store'])->name('farm.entry.store');
```

**routes/api.php (samo ako kasnije aktiviraš i Telegram):**
```php
use App\Http\Controllers\TelegramWebhookController;

Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle']);
```

## 2. Migracija

```bash
php artisan migrate
```

## 3. Pristup za radnike (web forma)

Nakon deploya, forma je dostupna na:

```
https://tvoj-domen.ba/unos-farme
```

Preporuke za lakše korištenje na terenu:
- Odštampaj QR kod koji vodi na taj link i zalijepi ga na svaku štalu (Google "QR code generator", nalijepi URL)
- Reci radnicima da na telefonu otvore link i izaberu "Dodaj na početni ekran" (Add to Home Screen) — dobiju ikonicu skoro identičnu pravoj aplikaciji, bez ikakve instalacije ili naloga
- U `config/telegram.php` postavi `staje_count` (broj staja) preko `.env` varijable ako imaš manje/više od 6 staja:
  ```
  FARM_STAJE_COUNT=6
  ```
  (dodaj i u `config/telegram.php`: `'staje_count' => env('FARM_STAJE_COUNT', 6),`)

Forma je jednostavna za korištenje: veliki dugmad za staju i status, uslovna polja koja se
mijenjaju zavisno od izabranog statusa, pregled unosa prije slanja, potvrda i toast poruka.
Unosi sa forme se čuvaju odmah kao `confirmed` (radnik već pregleda rezime prije slanja),
pa ulaze direktno u dnevni CSV.

## 3b. (Opciono) Kreiranje Telegram bota — ako kasnije poželiš i taj kanal

1. U Telegramu otvori `@BotFather`
2. Pošalji `/newbot`, daj mu ime i username (mora se završavati na `bot`, npr. `farma_ovce_bot`)
3. BotFather vraća token — to je `TELEGRAM_BOT_TOKEN`

## 4. .env podešavanja

Dodaj u `.env`:

```
TELEGRAM_BOT_TOKEN=xxxxxxxxx:AA...
TELEGRAM_ALLOWED_CHAT_IDS=
TELEGRAM_OWNER_CHAT_ID=
```

`TELEGRAM_ALLOWED_CHAT_IDS` i `TELEGRAM_OWNER_CHAT_ID` popuni u koraku 6 kad saznaš ID-eve.

## 5. Registracija webhook-a kod Telegrama

Pošto je aplikacija već na Plesku i ima javni HTTPS URL, samo pozovi (jednom, iz browsera ili terminala):

```
https://api.telegram.org/bot<TOKEN>/setWebhook?url=https://tvoj-domen.ba/api/telegram/webhook
```

Provjeri da je uspjelo:

```
https://api.telegram.org/bot<TOKEN>/getWebhookInfo
```

## 6. Dobijanje Chat ID-a grupe / vlasnika

1. Dodaj bota u Telegram grupu gdje će radnici slati unose (ili koristi privatan chat)
2. Pošalji bilo koju poruku u tom chatu (npr. "test")
3. Otvori u browseru: `https://api.telegram.org/bot<TOKEN>/getUpdates`
4. U JSON odgovoru pronađi `"chat":{"id": -123456789, ...}` — to je Chat ID
5. Za grupu radnika: upiši u `TELEGRAM_ALLOWED_CHAT_IDS` (može više odvojenih zarezom ako ima više staja/grupa)
6. Za vlasnika (kome se šalje dnevni CSV): upiši u `TELEGRAM_OWNER_CHAT_ID` — najlakše da vlasnik otvori privatan chat sa botom i pošalje `/start`, pa iz `getUpdates` pokupiš njegov chat_id

## 7. Scheduler — automatsko dnevno generisanje CSV-a

U `app/Console/Kernel.php`, u metodi `schedule()`, dodaj:

```php
$schedule->command('farm:generate-daily-csv --send-telegram')
         ->dailyAt('20:00'); // prilagodi vrijeme kraja radnog dana na farmi
```

Provjeri da je cron već podešen na serveru (uobičajeno je već postavljen ako koristiš Laravel scheduler za druge taskove):

```bash
* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
```

Ako želiš ručno testirati generisanje bez čekanja na cron:

```bash
php artisan farm:generate-daily-csv --send-telegram
```

CSV se čuva i lokalno u `storage/app/farm-exports/farm_export_YYYY-MM-DD.csv`.

## 8. Testiranje toka

**Web forma:** otvori `/unos-farme`, izaberi staju i status, popuni polja, klikni "Pregledaj unos", provjeri rezime, klikni "Potvrdi i pošalji". Unos odmah ide u `farm_entries` sa statusom `confirmed`.

**Telegram (ako je aktiviran):** pošalji u grupi `S1 JANJE 8 ZELENA R 068` — bot odgovara dugmadima "✅ Potvrdi / ❌ Otkaži".

## 9. Format komandi (samo ako koristiš i Telegram kanal)

**Novo janje:**
```
S<staja> JANJE <interni_broj> <boja> <R/E> [otac]
npr: S1 JANJE 8 ZELENA R 068
```

**Sve ostalo (postojeće ovce):**
```
S<staja> <STATUS> <zadnjih_5_brojeva> [otac]
npr: S1 NAP 56313 068
```

Statusi: `NAP`, `PLAN`, `SKART`, `AKIKE`, `MESO`, `KURBANI`, `RASPLOD`
(otac obavezan samo za `JANJE`, `NAP`, `PLAN`)

Bot na `/help` ispisuje ovo isto u chatu.

## 10. Šta dalje možeš doraditi

- **Zaštita forme** — trenutno `/unos-farme` je javno dostupna svakome ko ima link. Ako to nije dovoljno (npr. link procuri van kruga radnika), može se dodati jednostavan pristupni kod (zajednička lozinka za sve radnike) ili individualni linkovi po radniku.
- **Provjera duplikata** — ako neko slučajno pošalje isti unos dvaput istog dana, može se dodati provjera prije čuvanja.
- **Admin panel** za pregled/izmjenu/brisanje unosa istog dana prije generisanja CSV-a (koristan ako radnik pogriješi, a ne primijeti prije slanja).
- **Slanje dnevnog CSV-a vlasniku** — trenutno `--send-telegram` opcija u `GenerateDailyFarmCsv` šalje CSV na Telegram; ako ni to ne odgovara, lako se zamijeni/dopuni sa slanjem na email (`Mail::to(...)->send(...)` sa CSV-om kao attachment) — reci ako to želiš pa dodajem.
- **PWA manifest** (mala dodatna konfiguracija) da "Dodaj na početni ekran" izgleda još više kao prava aplikacija (ikonica, ime, boja statusne trake).
