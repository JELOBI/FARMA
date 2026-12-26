# RFID čitač, režim štale i izvještaji

## 1. Povezivanje čitača AWR250 sa telefonom (jednom)

1. Na čitaču otvorite meni → **Bluetooth** → **Set BT Profile** → izaberite **HID**.
   (Ne birati "HID Smart" ni "BLE".)
2. Na telefonu: **Postavke → Bluetooth** → uparite uređaj **AWR250**.
3. Provjera: otvorite Bilješke (Notes) i skenirajte ovcu. Treba se pojaviti broj od 15 cifara,
   npr. `070000012345678`.

Dok je čitač spojen, telefon ponekad sakrije svoju tastaturu. Zato aplikacija na ekranima
za skeniranje ima **svoju numeričku tastaturu**. Dugme ⌨ vraća sistemsku tastaturu (za slova).

## 2. Brzo pronalaženje ovce

Na bilo kojoj stranici:
- **skenirajte ovcu** → odmah se otvara njen karton, ili
- u polje **"Skeniraj / traži ovcu"** (gore u meniju) upišite CIPS, interni broj ili **zadnjih 5 cifara CIPS-a** (npr. 33669 za markicu BA 4 2 01733669).

Ako više ovaca ima iste zadnje cifre, aplikacija ponudi listu za izbor.

### Kamera telefona: barkod ili broj sa žute markice

Gdje god postoji dugme 📷 (pretraga, meni, ekran Štala, režim štale, povezivanje RFID-a):
1. pritisnite 📷 — prvi put telefon pita dozvolu za kameru → **Dozvoli**,
2. držite telefon 10–20 cm od markice, tako da barkod bude unutar žutog okvira,
3. kad se čuje "bip" i okvir pozeleni, ovca je pronađena.

**Ako se barkod ne očita** (prljava ili izgrebana markica), pritisnite **Pročitaj broj**: aplikacija
uslika markicu, a AI pročita otisnuti broj (npr. BA 4 2 01733669) za 2–5 sekundi. Markica može biti
i naopako okrenuta. Ovca se otvara samo ako postoji u bazi; ako ne postoji, ili se broj sa zelene
markice ne slaže sa kartonom, aplikacija upozori i pita **Nastavi / Ponovo**.

Savjeti: u mraku upalite **Lampa** (💡); za sitnu markicu probajte **2×**. Ispod slike piše pročitani broj.

RFID čitač je i dalje najbrži (ne mora se vidjeti markica); kamera je zamjena kad čitač nije pri ruci.

> **Za administratora:** čitanje broja radi samo kad je u `.env` na serveru postavljen
> `ANTHROPIC_API_KEY` (Anthropic račun sa kreditom). Svako čitanje košta oko 0,04 centa (USD).
> Dnevno je dozvoljeno najviše 500 čitanja (`FARMA_AI_DNEVNI_LIMIT`). Fotografije se šalju Anthropicu
> na čitanje i ne čuvaju se na serveru.

## 3. Povezivanje RFID markica sa ovcama (jednom za svaku ovcu)

Broj na RFID markici **nije isti** kao CIPS, pa se svaka markica jednom poveže sa ovcom.

**Meni → RFID**:
1. skenirajte markicu,
2. ukucajte zadnjih 5 cifara CIPS-a (ili interni broj),
3. dodirnite **Poveži**. Zatim sljedeća ovca.

Gore se vidi koliko ovaca već ima markicu, a na dnu je lista **Bez RFID-a**, po štalama. Ako se u radu skenira markica koja još nije
povezana, aplikacija odmah ponudi povezivanje.

## 4. Režim štale (meni → Više → Režim štale)

Izaberite šta radite, podesite (lijek, štala, datum…), dodirnite **Počni skeniranje** i
skenirajte ovce jednu za drugom:

| Akcija | Šta se upisuje |
|---|---|
| Samo pregled | ništa, samo prikaže ovcu i upozorenja (karenca) |
| Popis / inventura | ovca označena "u štali"; vidi se koliko je prebrojano i, na dugme **Koje fale**, koje još nisu nađene |
| Davanje lijeka | lijek, doza i datum; upozori ako je već dobila isti lijek tog dana |
| Premještanje | nova štala/tor + historija premještanja |
| Mjerenje težine | nakon skeniranja se ukuca težina; odmah se vidi prirast g/dan |
| Parenje | datum parenja, status "Parenje" |

- Zeleno + kratak zvuk = upisano. Žuto = upozorenje (npr. karenca). Crveno + dug zvuk = greška.
- Svaki upis se može **poništiti** (dugme ↺ u listi "Ova sesija") u roku od 24 sata.
- Popis i premještanje mogu raditi farmer i administrator, a lijek i pregled svi korisnici.
- **Reset popisa** (početak novog) može uraditi samo administrator: izabere štalu i po potrebi tor, pa
  **Reset: počni novi popis…**. Prozor pokaže koliko oznaka se briše i traži saglasnost. Obrisane oznake se ne mogu vratiti,
  a životinje i svi ostali podaci ostaju netaknuti.
- Ručne ispravke popisa administrator radi na listi **Ovce**: ✓ znači „U štali", ✗ „Nema je", a ponovni klik briše oznaku.

## 5. Izlazak iz stada

Uginuće radnik najlakše upisuje na ekranu **Štala → Uginuće** (vidi UPUTSTVO-STALA-JANJAD.md).
Farmer na kartonu ovce, meni **⋮** → **Izlazak iz stada**: razlog (uginuće, prodaja, klanje, ostalo),
datum i napomena. Greška se ispravlja sa **⋮ → Vrati u stado**.

## 6. Lijekovi i karenca (administrator)

**Više → Lijekovi i karenca**: za svaki lijek unesite karencu za meso i mlijeko
(piše na uputstvu lijeka). Nakon toga aplikacija upozorava na kartonu ovce, u režimu štale,
pri izlasku iz stada i u izvještaju "Tretmani i karenca".

## 7. Izvještaji (meni → Izvještaji)

Stanje stada, janjenja i mortalitet, očekivana janjenja, tretmani i karenca, izlasci iz stada,
registar ovaca (za veterinara/ministarstvo) i prirast. Svaki izvještaj ima dugme **Excel**
i **Štampaj / PDF**.
