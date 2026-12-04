# Status energieverstand.nl

Lees dit eerst in elk gesprek over deze site. Werk het bij aan het eind van een gesprek waarin iets is veranderd: zet de datum bovenaan, pas de regels aan die niet meer kloppen, en zet wat je niet zeker weet onder "Onbekend". Geen wachtwoorden, sleutels of persoonsgegevens in dit bestand: de map is openbaar.

Laatst bijgewerkt: 4 december 2026.

## De site

- Adres: https://energieverstand.nl. Nederlandstalige uitlegsite over energie in huis: thuisbatterij, stekkerbatterij, laadpaal, regels en geld.
- Hosting en domein: mijn.host, Starter-pakket (gedeeld met zwolsblond.nl). Domein geregistreerd op 29 november 2026.
- WordPress, sitetaal Nederlands, tijdzone Amsterdam, adressen in de vorm `/titel/`.
- Thema: Energieverstand (bron in `wordpress/thema/`). Op de site draait versie 1.0.0. Versie 1.0.1 in deze map verschilt alleen in de standaardteksten voor een verse installatie; de live site heeft die teksten al met de hand goed staan. Ontwerp: https://claude.ai/artifact/1zkJY97fmXGLJGEMYR86AF
- Plugins: Energieverstand – artikelen ophalen 1.1.0 (bron in `wordpress/plugin/`), LiteSpeed Cache, Site Kit by Google, Complianz (cookiemelding met weigerknop). Akismet en Hello Dolly staan uit.
- Footer: "© 2026 energieverstand.nl. De informatie op deze site is algemeen en geen persoonlijk advies."
- Contact op de site: info@energieverstand.nl (alias bij mijn.host). Geen naam, bedrijfsnaam, adres of KVK-nummer op de site: uitdrukkelijke wens van de eigenaar.
- WordPress-gebruiker heet naar buiten "Redactie". Auteurspagina's sturen door naar de homepage, de gebruikerslijst is dicht, geen gebruikers in de sitemap.
- Na een wijziging op de site: cache van LiteSpeed legen (bovenbalk > Alles opschonen).

## Zoekmachines

- Google Search Console: domein geverifieerd via TXT-record bij mijn.host (naast het SPF-record van mijn.host, dat moet blijven). Sitemap `wp-sitemap.xml` ingediend, indexering aangevraagd voor homepage en eerste artikelen.
- Google Analytics via Site Kit, met toestemmingsmodus via Complianz.

## Hoe artikelen op de site komen

1. De artikelrobot `tools/robot/robot.py` draait op de eigen server van de eigenaar en schrijft maandag, woensdag en vrijdag rond 12:00 één artikel. Hij werkt met de Claude-API (eigen API-sleutel, apart afgerekend): Haiku zoekt bronnen, Sonnet schrijft, een tweede Sonnet controleert. Instellingen in `tools/robot/robot.json`, opdracht voor de controleur in `tools/robot/controle.md`, verslag per run in `tools/robot/logboek.txt`. Daarnaast werkt hij wekelijks artikelen bij die ouder zijn dan 90 dagen.
2. De robot zet het artikel als `artikelen/<slug>.json` in deze map, werkt `index.json` bij en pusht naar `main`.
3. De plugin op de site haalt elk uur nieuwe en bijgewerkte artikelen op, en direct na een push via `.github/workflows/site-seintje.yml`. Onder Gereedschap > Artikelen ophalen staat het laatste resultaat.

Regels voor de inhoud: `REDACTIE.md`, `SJABLONEN.md`. Volgorde van onderwerpen: `ONDERWERPEN.md`. Toegestane affiliatelinks: `AFFILIATE.md` (leeg = geen links).

Reserve: de geplande taak "Energieverstand – nieuw artikel" in Claude (in de cloud, ma/wo/vr 12:07) doet hetzelfde zonder server. Hij staat sinds 30 november 2026 uit, omdat de robot het overnam. Niet tegelijk met de robot aanzetten, anders komen er dubbele artikelen.

## Artikelen

| Datum | Artikel |
|---|---|
| 29 nov 2026 | thuisbatterij-met-stekker (met de hand) |
| 29 nov 2026 | salderingsregeling-2027 (met de hand) |
| 29 nov 2026 | wat-kost-een-thuisbatterij |
| 30 nov 2026 | subsidie-thuisbatterij |
| 2 dec 2026 | thuisbatterij-capaciteit |
| 4 dec 2026 | btw-terugvragen-thuisbatterij |

De twee eerste artikelen staan alleen in WordPress, niet in `artikelen/`. De robot werkt ze dus niet bij.

## Geld

- Affiliate: Daisycon (en later eventueel Awin en Impact) aanvragen bij ongeveer tien artikelen. Goedgekeurde links gaan in `AFFILIATE.md`.
- AdSense: gepland voor half januari 2027. Dan is een door Google gecertificeerde cookiemelding nodig; bij Complianz zit dat in een betaald pakket.

## Open

- Cookiemelding nalopen in een privévenster: verschijnt de melding en meet Analytics pas na akkoord.
- Testen of mail aan info@energieverstand.nl aankomt.
- Bing Webmaster Tools: aanmelden door Search Console te importeren.
- Daisycon-status doorgeven en links in `AFFILIATE.md` zetten.
- Beslissen of de uitgeschakelde reservetaak blijft staan of weg mag.

## Onbekend

- Welke server de robot precies draait en hoe hij gestart wordt (cron of anders). Gebouwd in een ander gesprek, zie de commit "Artikelrobot voor eigen server" van 30 november 2026.
- Of Daisycon al is aangevraagd of goedgekeurd.
