<div align="center">

<img height="84" alt="MC Návody Pastebin" src="web/public/img/logo.png" />

# MN Pastebin – Sdílení a analýza logů

**Open-source nástroj pro vkládání, sdílení a automatickou analýzu logů z Minecraftu a Hytale – s ochranou citlivých údajů, deobfuskací a HTTP API.**

[![PHP 8.5+](https://img.shields.io/badge/PHP-8.5%2B-2ECC71?style=for-the-badge&labelColor=1F1F1F)](https://www.php.net/)
[![FrankenPHP](https://img.shields.io/badge/FrankenPHP-Caddy-2ECC71?style=for-the-badge&labelColor=1F1F1F)](https://frankenphp.dev/)
[![MongoDB](https://img.shields.io/badge/Database-MongoDB-2ECC71?style=for-the-badge&labelColor=1F1F1F)](https://www.mongodb.com/)
[![Codex](https://img.shields.io/badge/Codex-Minecraft%20%26%20Hytale-2ECC71?style=for-the-badge&labelColor=1F1F1F)](https://log.mcnavody.eu/)
[![Docker Build](https://img.shields.io/github/actions/workflow/status/MC-Navody/Pastebin/publish.yml?branch=main&style=for-the-badge&label=Docker%20Build&labelColor=1F1F1F&color=2ECC71)](https://github.com/MC-Navody/Pastebin/actions/workflows/publish.yml)
[![Licence MIT](https://img.shields.io/badge/Licence-MIT-2ECC71?style=for-the-badge&labelColor=1F1F1F)](LICENSE)

</div>

---

## Co pastebin umí

<table>
  <tr>
    <td width="50%" valign="top">
      <strong>Rychlé vkládání a sdílení logů</strong><br />
      Vložení ze schránky, výběr souboru nebo přetažení (<em>drag &amp; drop</em>) včetně komprimovaných archivů <code>.gz</code>, krátké URL adresy, číslování řádků s přímými odkazy (<code>#L</code>) a surový výstup (<code>raw</code>).
    </td>
    <td width="50%" valign="top">
      <strong>Automatická analýza a detekce chyb</strong><br />
      Rozpoznání typu serveru a verze, zvýraznění syntaxe, souhrn chyb a návrhy řešení známých problémů pro <strong>Minecraft</strong> i <strong>Hytale</strong> pomocí knihoven <strong>Codex</strong>.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <strong>Automatická cenzura citlivých dat</strong><br />
      Před uložením automaticky skrývá <strong>IPv4/IPv6 adresy</strong>, uživatelská jména v systémových cestách i přístupové a refresh tokeny – a stejné filtry aplikuje už na straně klienta před odesláním.
    </td>
    <td width="50%" valign="top">
      <strong>Deobfuskace stacktrace (Sherlock)</strong><br />
      Automaticky deobfuskuje stacktrace u <strong>Vanilla</strong> a <strong>Fabric</strong> logů Minecraftu pomocí knihovny <code>aternos/sherlock</code> s cachováním mapování v MongoDB.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <strong>HTTP API a správa logů</strong><br />
      Kompletní REST API na <strong>api.mcnavody.eu</strong> pro nahrávání logů s vlastními metadaty, čtení analýzy, jednorázovou analýzu bez uložení (<code>/1/analyse</code>) i mazání tokenem (jednotlivě i hromadně až 256 logů).
    </td>
    <td width="50%" valign="top">
      <strong>Výkonný provoz a automatická expirace</strong><br />
      Běží na <strong>FrankenPHP</strong> (worker režim, HTTP/3, zstd/Brotli/gzip přes Caddy) s ukládáním do <strong>MongoDB</strong>, automatickou expirací po <strong>90 dnech</strong> od posledního zobrazení a multi-arch Docker obrazem.
    </td>
  </tr>
</table>

---

## Rychlá instalace

> [!TIP]
> Pro lokální vývoj je potřeba **Docker** (včetně Docker Compose), **PHP 8.5+** a **Composer**. Pokud spouštíte Composer mimo kontejner s FrankenPHP, přidejte parametr `--ignore-platform-req=ext-frankenphp`.

1. Naklonujte repozitář a nainstalujte PHP závislosti:
    ```bash
    git clone https://github.com/MC-Navody/Pastebin.git
    cd Pastebin
    composer install --ignore-platform-req=ext-frankenphp
    ```
2. *(Volitelně)* Vytvořte vlastní soubor `config.json` podle šablony [`example.config.json`](example.config.json) nebo předejte nastavení pomocí proměnných prostředí `MCLOGS_*`.
3. Přejděte do složky [`dev/`](dev/) a spusťte vývojové kontejnery (FrankenPHP + MongoDB):
    ```bash
    cd dev
    docker compose up
    ```
    Aplikace poběží na [http://localhost](http://localhost).

<details>
<summary>Produkční nasazení (Docker), build assetů a CI/CD</summary>

- **Produkční Docker Compose**: ukázková konfigurace je v [`docker/compose.production.yaml`](docker/compose.production.yaml); připravený multi-arch obraz (`linux/amd64`, `linux/arm64`) se publikuje do GHCR jako `ghcr.io/mc-navody/pastebin`.
- **HTTPS a reverzní proxy**: nastavte proměnnou `SERVER_NAME` na vlastní doménu pro automatické TLS certifikáty v Caddy, nebo na `:80` při provozu za reverzní proxy (Cloudflare / Nginx, s konfigurací `TRUSTED_PROXIES`).
- **Sestavení cache assetů (SRI)**: při úpravě statických souborů v [`web/public/`](web/public/) obnovte [`assets.cache`](assets.cache) příkazem `php build.php` (v Docker buildu probíhá automaticky).
- **CI/CD (GitHub Actions)**: automatické sestavení a publikování multi-arch Docker obrazu při pushi do větve `main` nebo vydání tagu `v*` zajišťuje [`.github/workflows/publish.yml`](.github/workflows/publish.yml).

</details>

---

## Technologický stack a architektura

Aplikace běží ve worker režimu **FrankenPHP** ([`worker.php`](worker.php)) za serverem **Caddy** ([`docker/Caddyfile`](docker/Caddyfile)) a ukládá logy i cache do **MongoDB** s automatickými TTL indexy. Aplikační logika (API, router, filtry, konfigurace, úložiště a deobfuskace) je rozdělena ve složce [`src/`](src/), šablony a statické assety se nacházejí v [`web/`](web/).

| Oblast | Použité technologie a balíčky |
| --- | --- |
| **Backend a runtime** | PHP 8.5+ (Docker obraz na PHP 8.6.1+), FrankenPHP (`dunglas/frankenphp:1-php8.6`, worker režim), Caddy (HTTP/3, zstd / Brotli / gzip) |
| **Databáze a ukládání** | MongoDB, `mongodb/mongodb` 2.6 (`ext-mongodb`), automatické TTL indexy pro logy i cache |
| **Analýza a deobfuskace** | `aternos/codex-minecraft` 7, `aternos/codex-hytale` 2, `aternos/sherlock` 1 (Vanilla a Fabric mapování) |
| **Frontend** | PHP šablony ([`web/frontend/`](web/frontend/)), vanilla JS (klientské filtrování, `.gz` přes `CompressionStream` / `DecompressionStream`), lokální fonty Plus Jakarta Sans a JetBrains Mono, Font Awesome 7.3 |
| **Bezpečnost a filtry** | Klientské i serverové filtry (`IPv4`, `IPv6`, uživatelská jména, přístupové a refresh tokeny), SRI kontrola assetů ([`build.php`](build.php)), mazání chráněné Bearer tokenem / cookie, blokování `multipart/*` v Caddy a vypnuté PHP parsování POST dat (`enable_post_data_reading = Off`) |
| **Kontejnerizace a CI/CD** | Docker ([`Dockerfile`](Dockerfile), [`dev/compose.yaml`](dev/compose.yaml), [`docker/compose.production.yaml`](docker/compose.production.yaml)), GitHub Actions ([`publish.yml`](.github/workflows/publish.yml)) → GHCR (`linux/amd64`, `linux/arm64`) |

---

## HTTP API, konfigurace a filtry

<details>
<summary>Přehled HTTP API endpointů (<code>api.mcnavody.eu</code>)</summary>

| Endpoint | Metoda | Účel |
| --- | --- | --- |
| `/` | `GET` | Interaktivní API dokumentace v češtině |
| `/1/log` | `POST` | Vytvoření a uložení logu (`application/json` s volitelným `source` a `metadata`, případně `application/x-www-form-urlencoded`); vrací ID, URL a jednorázový `token` pro smazání |
| `/1/log/{id}` | `GET` | Informace a metadata logu; s volitelnými GET parametry `raw`, `parsed` a `insights` vrací i obsah a analýzu |
| `/1/log/{id}` | `DELETE` | Trvalé smazání logu pomocí hlavičky `Authorization: Bearer <token>` |
| `/1/bulk/log/delete` | `POST` | Hromadné smazání až `256` logů najednou (pole objektů `{id, token}`, stavový kód `207`) |
| `/1/raw/{id}` | `GET` | Surový text logu (`text/plain`) |
| `/1/insights/{id}` | `GET` | Automaticky detekovaná analýza logu (pro zpětnou kompatibilitu) |
| `/1/analyse` | `POST` | Jednorázová analýza logu bez uložení do databáze |
| `/1/limits` | `GET` | Aktuální limity úložiště (`storageTime`, `maxLength`, `maxLines`) |
| `/1/filters` | `GET` | Seznam aktivních filtrů pro klientské i serverové zpracování |

</details>

<details>
<summary>Konfigurační volby (<code>config.json</code>, proměnné <code>MCLOGS_*</code> a FrankenPHP / Caddy)</summary>

Konfiguraci lze zadat v souboru `config.json` (šablona: [`example.config.json`](example.config.json)) nebo pomocí proměnných prostředí, které mají před souborem přednost.

| Proměnná / cesta v JSON | Výchozí hodnota | Popis |
| --- | --- | --- |
| `MCLOGS_STORAGE_TTL` / `storage.ttl` | `7776000` (90 dní) | Doba uložení logu v sekundách od posledního zobrazení |
| `MCLOGS_STORAGE_LIMIT_BYTES` / `storage.limit.bytes` | `10485760` (10 MiB) | Maximální velikost logu v bajtech |
| `MCLOGS_STORAGE_LIMIT_LINES` / `storage.limit.lines` | `25000` | Maximální počet řádků v logu |
| `MCLOGS_MONGODB_URL` / `mongodb.url` | `mongodb://mongo:27017` | Připojovací URL k databázi MongoDB |
| `MCLOGS_MONGODB_DATABASE` / `mongodb.database` | `mclogs` | Název databáze v MongoDB |
| `MCLOGS_ID_LENGTH` / `id.length` | `7` | Výchozí délka generovaných ID logů |
| `MCLOGS_FRONTEND_NAME` / `frontend.name` | `null` | Název instance (výchozí je doména) |
| `MCLOGS_FRONTEND_COLOR_BACKGROUND` / `frontend.color.background` | `#1a1a1a` | Barva pozadí webového rozhraní |
| `MCLOGS_FRONTEND_COLOR_TEXT` / `frontend.color.text` | `#e8e8e8` | Barva textu webového rozhraní |
| `MCLOGS_FRONTEND_COLOR_ACCENT` / `frontend.color.accent` | `#5cb85c` | Primární zvýrazňovací barva |
| `MCLOGS_FRONTEND_COLOR_ERROR` / `frontend.color.error` | `#f62451` | Barva pro zobrazení chyb |
| `MCLOGS_FRONTEND_ASSETS_INTEGRITY` / `frontend.assets.integrity` | `true` | Kontrola integrity statických assetů (SRI) |
| `MCLOGS_FRONTEND_ANALYTICS` / `frontend.analytics` | `false` | Zapnutí analytiky na frontendu |
| `MCLOGS_LEGAL_ABUSE` / `legal.abuse` | `null` | Veřejný e-mail pro hlášení závadného obsahu |
| `MCLOGS_LEGAL_IMPRINT` / `legal.imprint` | `null` | URL odkazu na kontakt / tiráž v patičce |
| `MCLOGS_LEGAL_PRIVACY` / `legal.privacy` | `null` | URL odkazu na zásady ochrany soukromí |
| `MCLOGS_WORKER_REQUESTS` / `worker.requests` | `500` | Maximální počet požadavků na jeden FrankenPHP worker |
| `SERVER_NAME` | `:80` | Doména pro automatické SSL v Caddy, nebo `:80` za reverzní proxy |
| `TRUSTED_PROXIES` | `private_ranges` | Důvěryhodné rozsahy IP adres reverzních proxy serverů |
| `FRANKENPHP_WORKERS` | `16` | Počet běžících FrankenPHP workerů |

</details>

<details>
<summary>Automatické filtry citlivých dat a struktura projektu</summary>

Filtry definované v [`src/Filter/Filter.php`](src/Filter/Filter.php) se spouštějí automaticky při ukládání logu na serveru a jsou zároveň dostupné přes `/1/filters` i pro klientské předzpracování:

| Filtr | Typ | Účel |
| --- | --- | --- |
| `TrimFilter` | `trim` | Odstraní bílé znaky ze začátku a konce logu |
| `LimitBytesFilter` / `LimitLinesFilter` | `limit-bytes` / `limit-lines` | Omezí maximální velikost a počet řádků podle limitů úložiště |
| `IPv4Filter` | `regex` | Maskuje IPv4 adresy jako `**.**.**.**` *(výjimky: `127.x.x.x`, `0.0.0.0`, `1.x.x.1`, `8.8.x.x`)* |
| `IPv6Filter` | `regex` | Maskuje IPv6 adresy jako `****:****:****:****:****:****:****:****` *(výjimka: loopback `::1` / `::`)* |
| `UsernameFilter` | `regex` | Skrývá uživatelská jména v cestách Windows (`C:\Users\...`), Linux (`/home/...`), macOS (`/Users/...`) a v `USERNAME=...` |
| `AccessTokenFilter` | `regex` | Cenzuruje session tokeny, parametry `--accessToken` a pole `authToken` / `refreshToken` |

```text
pastebin/
├── .github/workflows/   # CI/CD pro build a publikování Docker obrazu (publish.yml)
├── dev/                 # Konfigurace lokálního vývojového prostředí (Compose + PHP ini)
├── docker/              # Produkční konfigurace (Caddyfile, Compose, mclogs.ini)
├── src/
│   ├── Api/             # REST API router, akce a odpovědi
│   ├── Config/          # Načítání config.json a proměnných MCLOGS_*
│   ├── Data/            # Deobfuskace (Sherlock), metadata a tokeny
│   ├── Filter/          # Filtry pro cenzuru citlivých dat a omezení velikosti
│   ├── Frontend/        # Frontend router, akce, SRI loader, cookies a nastavení
│   ├── Printer/         # Formátování a renderování logů
│   ├── Router/          # Základní HTTP router
│   └── Storage/         # Práce s databází MongoDB a TTL indexy
├── web/
│   ├── frontend/        # PHP šablony stránek a API dokumentace
│   └── public/          # Veřejné statické soubory (CSS, JS, obrázky, fonty)
├── Dockerfile           # Produkční FrankenPHP obraz
├── build.php            # Generátor cache assetů a SRI hashů
├── composer.json        # Závislosti projektu
├── example.config.json  # Ukázkový konfigurační soubor
└── worker.php           # Worker skript pro FrankenPHP
```

</details>

---

## Licence a provozovatel

- **Provozovatel**: [MC Návody](https://mcnavody.eu/) – veřejná instance na [log.mcnavody.eu](https://log.mcnavody.eu/) ([API](https://api.mcnavody.eu/), [Discord](https://discord.mcnavody.eu/), [GDPR](https://mcnavody.eu/gdpr/))
- **Založeno na**: [aternosorg/mclogs](https://github.com/aternosorg/mclogs) (Aternos GmbH)
- **Licence**: Šířeno pod licencí [MIT](LICENSE).
