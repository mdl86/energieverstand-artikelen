# Status energieverstand.nl

Lees dit eerst in elk gesprek over deze site. Werk het bij aan het eind van een gesprek waarin iets is veranderd: zet de datum bovenaan, pas de regels aan die niet meer kloppen, en zet wat je niet zeker weet onder "Onbekend". Geen wachtwoorden, sleutels of persoonsgegevens in dit bestand: de map is openbaar.

Laatst bijgewerkt: 14 december 2026 (weekmail, Analytics in het weekoverzicht, Daisycon goedgekeurd).

## De site

- Adres: https://energieverstand.nl. Nederlandstalige uitlegsite over energie in huis: thuisbatterij, stekkerbatterij, laadpaal, regels en geld.
- Hosting en domein: mijn.host, Starter-pakket (gedeeld met andere sites van de eigenaar). Domein geregistreerd op 29 november 2026.
- WordPress, sitetaal Nederlands, tijdzone Amsterdam, adressen in de vorm `/titel/`.
- Thema: Energieverstand (bron in `wordpress/thema/`). Op de site draait versie 1.0.5 (sinds 14 december 2026: advertentieplekken onder het artikel, in de zijbalk, op overzichtspagina's en als rij op de homepage, net als proudkids), gelijk aan deze map. Ontwerp: https://claude.ai/artifact/1zkJY97fmXGLJGEMYR86AF
- Plugins: Energieverstand – artikelen ophalen 1.6.4 (live sinds 14 december 2026, avond; banner bij het onderwerp en minder witruimte, zie hieronder; foute sleutelpogingen blokkeren de weekmail niet; weekmail, plus een proefmailformulier onder Gereedschap > Artikelen ophalen dat ook opgemaakte HTML verstuurt) (bron in `wordpress/plugin/`), LiteSpeed Cache, Site Kit by Google, Complianz (cookiemelding met weigerknop), WP Consent API (sinds 4 december 2026). Akismet en Hello Dolly staan uit.
- Footer: "© 2026 energieverstand.nl. De informatie op deze site is algemeen en geen persoonlijk advies."
- Contact op de site: info@energieverstand.nl (alias bij mijn.host; mail komt aan, getest 7 december 2026). Geen naam, bedrijfsnaam, adres of KVK-nummer op de site: uitdrukkelijke wens van de eigenaar.
- WordPress-gebruiker heet naar buiten "Redactie". Auteurspagina's sturen door naar de homepage, de gebruikerslijst is dicht, geen gebruikers in de sitemap.
- Na een wijziging op de site: cache van LiteSpeed legen (bovenbalk > Alles opschonen).



## Banners bij het onderwerp (sinds 14 december 2026, plugins live 14 december 21:35)
- Banners bij het onderwerp, controle 16 december 2026: de nachtrun draaide de nieuwe code (daisycon-trefwoorden.json bestaat), maar het kleine model gaf bijna nergens trefwoorden terug (alleen Van Asten BE); waarschijnlijk werd het antwoord afgekapt (max_tokens 400). Opgelost in daisycon.py (gelijk in beide mappen): max_tokens 1200, losse woorden uit een afgekapt antwoord halen, en een campagne met alleen de naam wordt de volgende nacht opnieuw geprobeerd (was 7 dagen). Daarnaast eigen trefwoorden in robot.json (`daisycon_trefwoorden`) voor energiedirect en Vattenfall (energiecontract, terugleverkosten, salderen …) en voor Oppasland, Goedgemerkt, invulboekjes.nl, Van Asten en Little Dutch. Die werken al vannacht (robot.json wordt na de pull gelezen); de codefix pas de nacht erna. Lokale test: energiedirect/Vattenfall bij energieleverancier-zonder-terugleverkosten (37) en de thuisbatterij-artikelen; Oppasland bij kinderopvangtoeslag-2027; Van Asten bij best-getest-kinderwagens en babyuitzet.

- `daisycon.py bijwerken` vraagt per nieuwe campagne één keer aan het kleine model (Haiku, eigen API-sleutel van de site) 10 tot 25 trefwoorden en bewaart die in `tools/robot/daisycon-trefwoorden.json` (eigen woorden kunnen erbij via `daisycon_trefwoorden` in `robot.json`, op campagnenaam). Daarna telt het script per gepubliceerd artikel hoe goed elke campagne past (treffers in titel en samenvatting tellen drie keer; alleen als een trefwoord in titel/samenvatting staat of 6 keer of vaker in de tekst) en zet de scores als `artikelen` in `banners.json`.
- De plugin (proudkids 1.5.1, energieverstand 1.6.4) toont in een artikel (onder de tekst en in de zijbalk) de campagne met de hoogste score; past er niets, dan per dag een andere.
- Gewicht naar opbrengst: zodra er minstens 100 kliks in 90 dagen zijn (`daisycon_gewicht_min_kliks`) krijgt elke campagne met 20+ kliks een gewicht 1 tot 5 naar opbrengst per klik (campagnes met minder kliks gewicht 2), en komen zwaardere campagnes vaker aan de beurt op de homepage en waar geen onderwerp past. Daarvoor is alles gelijk verdeeld.
- Witruimte rond de advertenties op de homepage kleiner (24 px boven en onder de advertentie, 24 en 32 px voor de secties ervoor en erna), via een stukje CSS in de plugin.
- Let op: de server start `daisycon.py` en haalt daarna pas de nieuwe versie op (de pull zit in het script zelf). Een wijziging aan `daisycon.py` werkt dus pas de tweede nacht. De eerste run met onderwerpkoppeling is daardoor die van 16 december 2026 (de run van 15 december draaide nog de oude versie; nagekeken).

## Scheiding van ander werk (sinds 14 december 2026)

- Wens van de eigenaar: niets van deze sites mag zijn andere bedrijf, andere sites, servers of Shopify raken, en andersom. De robot draait op een eigen server (ubuntu-4gb-fsn1-2); het andere werk heeft een eigen server. De Google Cloud-gebruiker voor de rapporten heeft alleen leesrecht op deze twee sites.
- De geplande taken (vangnet en mail ma/wo/vr) hebben in hun opdracht een harde regel: alleen git met deze twee repositories, WebFetch, WebSearch en de Agent-tool; nooit Shopify, Google Drive/Docs/Sheets/Slides, Claude Docs, Ubersuggest, SlickTrip, Spotify of Popi. De koppelingen zelf zijn per taak niet uit te zetten (ze volgen de accountinstellingen), dus deze regel is de afscherming. Nieuwe taken voor deze sites krijgen dezelfde regel.

## Zoekmachines

- Search Console-cijfers staan sinds 7 december 2026 in het weekoverzicht (privé-repository `mdl86/sites-rapport`): de robotgebruiker `artikelrobot-rapport@primeval-camera-517013-k3.iam.gserviceaccount.com` heeft hier rechten "Beperkt".
- Google Search Console onder het Google-account info@energieverstand.nl (los van de andere sites van de eigenaar): domein geverifieerd via TXT-record bij mijn.host (naast het SPF-record van mijn.host, dat moet blijven). Sitemap `wp-sitemap.xml` ingediend, indexering aangevraagd voor homepage en eerste artikelen.
- Google Analytics (GA4, G-KT057RCWGT) via Site Kit. Sinds 4 december 2026 staat in Site Kit de Toestemmingsmodus aan, samen met WP Consent API: Analytics staat standaard op 'geweigerd' tot de bezoeker in de Complianz-melding akkoord geeft (gecontroleerd in de broncode van de site).

## Hoe artikelen op de site komen

1. De artikelrobot `tools/robot/robot.py` draait op de eigen server van de eigenaar en schrijft maandag, woensdag en vrijdag rond 12:00 één artikel. Hij werkt met de Claude-API (eigen API-sleutel, apart afgerekend): Haiku zoekt bronnen, Sonnet schrijft, een tweede Sonnet controleert. Instellingen in `tools/robot/robot.json`, opdracht voor de controleur in `tools/robot/controle.md`, verslag per run in `tools/robot/logboek.txt`. Mislukt een run, dan staat de reden daar sinds 9 december 2026 ook in (regel met `mislukt`, commit `Robot: mislukt (<slug>)`); het weekoverzicht neemt die regels mee. Daarnaast werkt hij wekelijks artikelen bij die ouder zijn dan 90 dagen.
2. De robot zet het artikel als `artikelen/<slug>.json` in deze map, werkt `index.json` bij en pusht naar `main`.
3. De plugin op de site haalt elk uur nieuwe en bijgewerkte artikelen op, en direct na een push via `.github/workflows/site-seintje.yml`. Onder Gereedschap > Artikelen ophalen staat het laatste resultaat.

Regels voor de inhoud: `REDACTIE.md`, `SJABLONEN.md`. Volgorde van onderwerpen: `ONDERWERPEN.md`. Toegestane affiliatelinks: `AFFILIATE.md` (leeg = geen links).

Reserve: de oude geplande taak "Energieverstand – nieuw artikel" (uit sinds 30 november 2026) is op 14 december 2026 op verzoek van de eigenaar verwijderd. Het vangnet (zie hieronder) vangt een mislukte robotrun op.

## Artikelen

| Datum | Artikel |
|---|---|
| 29 nov 2026 | thuisbatterij-met-stekker (met de hand) |
| 29 nov 2026 | salderingsregeling-2027 (met de hand) |
| 29 nov 2026 | wat-kost-een-thuisbatterij |
| 30 nov 2026 | subsidie-thuisbatterij |
| 2 dec 2026 | thuisbatterij-capaciteit |
| 4 dec 2026 | btw-terugvragen-thuisbatterij |
| 7 dec 2026 | beste-thuisbatterij-met-stekker |
| 9 dec 2026 | buurtbatterij (met de hand na mislukte robotrun, 9 bronnen, aparte controleur; foto door de robot op 11 dec) |
| 11 dec 2026 | subsidie-thuisbatterij-provincie-gemeente (robot, 7 bronnen, goedgekeurd na verbetering) |

De twee eerste artikelen staan alleen in WordPress, niet in `artikelen/`. De robot werkt ze dus niet bij.

## Geld

- Daisycon: de koppeling op de server werkt sinds 7 december 2026 (zie de STATUS van proudkids). Media "Energieverstand" (id 457574) is aangemeld en wordt op 7 december 2026 door Daisycon beoordeeld (kan een paar dagen duren). Daarna aanmelden voor campagnes die passen (thuisbatterij, laadpaal, energiecontract).
- `tools/robot/daisycon.py` (draait vanuit de proudkids-kloon op de server, elke nacht 4:43 UTC) zet goedgekeurde campagnes vanzelf in `AFFILIATE.md`, tussen de daisycon-markeringen, en brede banners in `banners.json`. Plugin 1.5.0 en thema 1.0.4 (live sinds 7 december 2026, avond) tonen banners uit `banners.json` op dezelfde plekken als proudkids (homepage; in het artikel en zijbalk alleen in het proudkids-thema). Zolang `banners.json` leeg is, verandert er niets zichtbaars.
- AdSense: gepland voor half januari 2027. Dan is een door Google gecertificeerde cookiemelding nodig; bij Complianz zit dat in een betaald pakket.

## Volgende site (analyse 7 december 2026)

- Uitgezocht met Daisycon, Ubersuggest, Keyword Planner en Google Trends. Beste kandidaat: private lease (naam privateleaseverstand.nl, nog niet geregistreerd). Tweede: uitvaartverzekering (uitvaartverzekeringgids.nl). Voor energieverstand: "energie vergelijken".
- Advies: nog niet bouwen. In maart/april 2027 in Search Console en Daisycon kijken of energieverstand werkt; zo ja, dan private lease met dezelfde robot. Hosting regelt de eigenaar zelf (Starter-pakket bij mijn.host is vol). Afgesproken: sites blijven bij mijn.host (beheer, back-ups en mail geregeld), de robot op Hetzner; bij de volgende site ophogen naar Basic (5 domeinen: zwolsblond, energieverstand, proudkids, welkvakantiepark en ruimte voor één meer; besloten 15 december 2026, upgrade wordt verrekend). Bij een zesde site naar Advance.
- Volledige analyse: Google Doc "Nieuwe sites - analyse uitvaart en private lease (7 december 2026)" in de Google Drive van de eigenaar.
- Nieuwe analyse 14 december 2026 (Ubersuggest NL + openbare Daisycon-campagnepagina's, zonder Daisycon-login): top 3 (1) vakantieparken ("vakantiepark" 60.500/mnd, moeilijkheid 17; 189 van 300 long-tail-zoekwoorden moeilijkheid ≤30, samen ruim 540.000/mnd; Daisycon o.a. Dierenbos 5-12%, Beekse Bergen 3-8%, Campings.com NL 12%, Bungalows.nl; past bij het publiek van proudkids), (2) private lease (40.500/mnd, moeilijkheid 24; DirectLease €35, Lease'm €140 per contract, Daisycon Autoleasevergelijker; AFM-regels), (3) uitvaart(verzekering) (12.100/mnd, klikprijs €46, moeilijkheid 30; Monuta €80-145, DELA €145; alleen via de Daisycon-uitvaartverzekeringentool, geen advies, provisieverbod). Afgevallen: auto- en zorgverzekering (moeilijkheid 62-65), sim only (advertentiemoeilijkheid 100), huisdierenverzekering (60). "Warmtepomp" (40.500/mnd, moeilijkheid 12) hoort bij energieverstand, geen nieuwe site.
- Domeinkeuze vakantieparken (14 december 2026, eigenaar): welkvakantiepark.nl (toen nog vrij bij SIDN). De eigenaar registreert zelf bij mijn.host en hoogt het pakket op naar Basic; daarna site, robot en Daisycon opzetten zoals bij energieverstand.
- welkvakantiepark.nl geregistreerd en hosting opgehoogd naar Basic (15 december 2026, 20:17). Hoofddomein in het pakket; WordPress 7.2 geïnstalleerd via mijn.host Apps (geen submap, Nederlands, naam 'Welk vakantiepark', omschrijving 'Vakantieparken eerlijk vergeleken, met feiten van de parken zelf', beheerder 'wkp-beheer'; e-mail en wachtwoord heeft de eigenaar zelf ingevuld). Nog te doen: permalinks op berichtnaam, tijdzone, info@welkvakantiepark.nl, thema, eigen repository, plugin, robot.
- Afspraak inrichting welkvakantiepark (15 december 2026): een parkenbestand als basis. Alle parken meteen in het bestand (naam, plaats, provincie, keten, website; bronnen: sites van de ketens + OpenStreetMap met bronvermelding), zichtbaar op kaart en in lijsten maar zonder eigen pagina in Google (noindex, niet in de sitemap). Volledige parkpagina's met gecontroleerde feiten: eerst 10 met de hand nagekeken, daarna 3 per dag door de robot; volgorde: eerst parken die via een Daisycon-partner te boeken zijn, dan de meest gezochte. Overzichtspagina's (provincie + voorziening) alleen in Google bij minstens 3 parken met volledige feiten. Elk park elke 3 maanden opnieuw nagekeken, met datum. Daarnaast 3 artikelen per week ('Goed om te weten', seizoen voorop). Prijzen alleen uit Daisycon-feeds; Daisycon aanmelden bij ongeveer 15 volledige parkpagina's. Foto's: Pixabay (sleutel op de server) voor sfeer; echte parkfoto's alleen uit Daisycon-feeds, nooit van de sites van de parken. Reden voor het tempo: Googles regel tegen scaled content abuse.
- welkvakantiepark.nl online sinds 15 december 2026 (~20:55, https werkt). Ingesteld: permalinks /%postname%/, tijdzone Europe/Amsterdam, datum 'j F Y', tijd H:i, reacties en pingbacks uit, zoekmachines ontmoedigd (aan laten tot thema en eerste parkpagina's staan; daarna uitzetten). Let op: de inlognaam van de eigenaar is 'mdl' (niet 'wkp-beheer'); thema en plugin verbergen de auteur. Standaardinhoud (Hallo wereld, voorbeeldpagina) nog niet weg.
- welkvakantiepark heeft een eigen repository: `mdl86/welkvakantiepark-artikelen` (openbaar; eigen STATUS.md). Thema en plugin 1.0.0 live sinds 15 december 2026, avond; parkenbestand nog leeg.
- Ontwerp welkvakantiepark.nl (15 december 2026): Design-canvas in Claude "Welkvakantiepark.nl ontwerp" (https://claude.ai/artifact/8iKks4JbPtuqoiwoGDoyi4) met homepage + keuzehulp, lijstpagina met filters en vergelijken, parkpagina (feiten in een tabel, extra kosten, partnerlink gemarkeerd), vergelijkpagina en telefoonversie. Tweede versie (15 december 2026, na opmerking eigenaar dat de eerste te veel op de andere sites leek): eigen opbouw met zoekbalk, wensknoppen, tegelkaart van Nederland, lijst met kaart, tabbladen en boekbalk onderin; wit met meerblauw #0F6E74 en koraal #E8664A, Young Serif + Figtree. Namen en prijzen zijn voorbeelden.
- Ontwerpkeuze welkvakantiepark (15 december 2026, eigenaar): versie 2. Uitgewerkt met: seizoensknoppen onder de zoekbalk, 'Deals van partners' (native, uit productfeeds) i.p.v. losse banner op de homepage, per park in de lijst een knop 'Prijs bij [winkel]' (partnerlink) naast 'Bekijk park', één gesponsorde plek na het tweede resultaat, op de parkpagina 'Waar boek je dit park?' (prijsvergelijking, volgorde op prijs), boekbalk met laagste prijs, en telefoonschermen voor homepage en parkpagina. Versie 1 bewaard als aparte pagina in hetzelfde canvas.
- 15 december 2026: ophogen bij mijn.host wordt verrekend (gezien in het winkelmandje van de eigenaar: Basic €31,45 incl. btw voor een jaar na verrekening). Basic = max. 5 domeinen, Advance = max. 10. Bijgesteld advies: Basic is genoeg (3 sites nu + welkvakantiepark + later één); nu alleen welkvakantiepark starten, klein en zorgvuldig (eigen werkwijze voor parkpagina's: lijstjes en feiten van de parken zelf, eerst 10 pagina's die nagelopen zijn, dan pas de robot); private lease en uitvaart wachten tot de cijfers van maart 2027. De eigenaar moet nog kiezen.

## Vangnet (sinds 9 december 2026)

- Afspraak met de eigenaar: elke maandag, woensdag en vrijdag een nieuw artikel op beide sites.
- Geplande taak in Claude (cloud, computer hoeft niet aan): "Vangnet artikelen energieverstand en proudkids (ma/wo/vr)", om 15:43 Amsterdamse tijd. Kijkt of er die dag een nieuw bestand in `artikelen/` is gekomen. Zo niet, dan schrijft hij er zelf één volgens REDACTIE.md (twee controleurs na elkaar; alleen online als alles klopt, anders concept), zet "vangnet" in het logboek en een regel onder Open, en stuurt een pushmelding met de reden. Alles goed: geen melding.
- Geen dubbele artikelen: hij draait ruim drie uur na de robot en schrijft alleen als er die dag geen nieuw artikel is. De oude reservetaak "Energieverstand – nieuw artikel" is op 14 december 2026 verwijderd.
- Mail aan de eigenaar (sinds 10 december 2026): geplande taak "Mail: nieuwe artikelen energieverstand en proudkids (ma/wo/vr)" om 16:37, na robot en vangnet. Alleen lezen; stuurt per site titel, adres, online of concept, robot of vangnet. Gaat naar het e-mailadres van zijn Claude-account.

## Weekmail (sinds 14 december 2026)

- Elke maandag maakt `daisycon.py rapport` (cron 6:13 UTC, op de server vanuit de proudkids-kloon) het weekoverzicht van beide sites, nu ook met bezoekers uit Google Analytics (GA4 Data API; property-id's als `ga4_property` in elk `robot.json`; telt alleen bezoekers die cookies accepteren). Om 8:00 Amsterdamse tijd biedt de server het aan bij energieverstand.nl (`POST /wp-json/energieverstand/v1/rapport`, plugin 1.6.0), die het met wp_mail verstuurt vanaf info@energieverstand.nl.
- Ontvangers staan alleen in WordPress van energieverstand.nl (Gereedschap > Artikelen ophalen > Weekmail), niet in GitHub. Daar staat ook wanneer de laatste weekmail ging.
- Beveiliging: de server maakt zelf een geheime sleutel (`~/artikelrobot/rapport-token`, alleen op de server); alleen de SHA-256-hash staat in `rapport-sleutel.json` in de map van energieverstand (wordt 's nachts door `daisycon.py bijwerken` gepusht). De plugin vergelijkt de hash; hooguit één mail per 5 dagen; alleen foute sleutelpogingen tellen mee voor de blokkade (max. 20 per 10 minuten, plugin 1.6.3), dus de echte maandagmail kan niet geblokkeerd worden.
- Robotgebruiker `artikelrobot-rapport@…` is in Google Analytics van beide sites Kijker (14 december 2026); Google Analytics Data API staat aan in het Cloud-project "Sites rapport".
- Opmaak van de weekmail: `tools/robot/weekmail.py` (per site een kaart in de huisstijl, vier grote cijfers met pijl t.o.v. vorige week, nieuwe artikelen, meest gelezen, zoekwoorden, 'Verder'; bovenaan een groene of gele statusregel). De eigenaar vond de eerste platte versie onleesbaar; deze opmaak is op 14 december 2026 als proefmail gestuurd. Lukt de opmaak niet, dan valt `daisycon.py` terug op de eenvoudige versie.
- Eerste weekmail: maandag 21 december 2026. Nakijken: kwam hij aan, staan de bezoekers erin?

## Open

- Bing Webmaster Tools: klaar (14 december 2026). Beide sites geïmporteerd uit Search Console (alleen leesrecht), sitemap `wp-sitemap.xml` ingediend; Bing heeft tot 48 uur nodig voor de eerste cijfers.
- Daisycon heeft energieverstand goedgekeurd (gemeld door de eigenaar op 14 december 2026). `robot.json`: categorieën Energie (42) en Duurzaam (48), elke maandag 6 nieuwe aanmeldingen, niet bij 'zakelijk' en 'foodello'. Goedgekeurde campagnes komen 's nachts vanzelf in `AFFILIATE.md` en `banners.json`. Eerste automatische aanmeldingen: maandag 21 december 2026.
- Op 14 december 2026 met de hand aangemeld (op verzoek van de eigenaar): direct goedgekeurd Daisycon Energievergelijker NL (13017) en energiedirect (924); aangevraagd Vattenfall (2036), Energie van Budget Thuis (9946), Essent (9787), Eneco (12392) en Innova (15501). Voorwaarden van Vattenfall en Eneco staan onder in `AFFILIATE.md`.
- 14 december 2026 (middag): links en banners van de Energievergelijker en energiedirect met de hand in `AFFILIATE.md` en `banners.json` gezet in het formaat van `daisycon.py` (de nachtelijke run neemt het over). Bannervoorkeur in `robot.json` (`daisycon_banner_voorkeur`): energiedirect 1825929 (300x250) en 1780254 (970x250), zodat de nacht geen verlopen Black Friday-banner kiest. Links in lopende tekst komen alleen waar een winkel al genoemd wordt; dat was nog nergens het geval.
- Geen aparte dataset voor terugleverkosten (besloten 9 december 2026). Bij het ophalen van de tarieven bleek dat minstens zeven sites al een tabel "terugleverkosten 2027 per leverancier" bijhouden (onder meer keuze.nl, energievergelijk.nl, e-wndr.nl en zonnesaldo.nl, deels met een controledatum per regel) en dat vergelijkers en Zonneplan ook de vraag "zonder terugleverkosten" al bedienen. De robot schrijft de gewone artikelen (nr. 8 en 19 op de lijst). De subsidiezoeker per provincie en gemeente (nr. 7) eerst op dezelfde manier natrekken, met de zoekresultaten van die dag, voordat er iets gebouwd wordt. Het volledige plan staat in de STATUS van proudkids onder "Open".

## De robot op de server

- Hetzner-server van de eigenaar (naam ubuntu-4gb-fsn1-2; de eigenaar logt in met ssh vanaf zijn MacBook, in de terminal van VS Code). Ander werk van de eigenaar draait op een aparte server.
- Map `~/artikelrobot`: één kloon per site, deploy key per site (bij GitHub onder Settings > Deploy keys, met schrijfrecht), API-sleutels in `~/artikelrobot/.env`. Deze site gebruikt een eigen sleutel (`ANTHROPIC_API_KEY_ENERGIEVERSTAND`), zodat de kosten per site te zien zijn in console.anthropic.com.
- Gestart door cron (tijden in UTC): nieuw artikel ma/wo/vr 11:22, bijwerken zo 12:07. Installeren of bijwerken: `bash <(curl -fsSL https://raw.githubusercontent.com/mdl86/proudkids-artikelen/main/tools/robot/installeer.sh)`; het script laat daarna de planning zien.
- Met de hand: `~/artikelrobot/draai.sh energieverstand nieuw` (met `--proef` om niets te publiceren). Log: `~/artikelrobot/logs/energieverstand.log`.
- De code van de robot (ook `daisycon.py`) is gelijk aan die in `mdl86/proudkids-artikelen`; wijzig hem in beide mappen. De Daisycon-sleutels en het log staan bij proudkids beschreven. Sinds 7 december (avond) kan het script ook zelf links in bestaande artikelen zetten en zich aanmelden bij campagnes; hier staat dat uit (`daisycon_categorieen` leeg) tot de media is goedgekeurd. De nieuwe advertentieplekken (artikel, zijbalk, overzichten) zitten alleen in het proudkids-thema; overnemen als energieverstand campagnes heeft.
- Sinds 7 december kan de robot ook: seizoenen (vijfde veld `piek: 8` in `ONDERWERPEN.md`, voorrang vanaf twee maanden vóór de piek), foto's van Pixabay (staat ook voor deze site aan: `foto_zoeken` is true in `robot.json`), prijstabellen uit Daisycon-productfeeds via een `PRIJZEN.md` (deze site heeft er nog geen) en een wekelijks overzicht in de privé-repository `mdl86/sites-rapport`. Zie de STATUS van proudkids.
- Kosten per artikel ruwweg 70.000 tokens in en 15.000 uit (orde van grootte enkele tientallen centen).
- 9 december 2026: de run van 11:22 UTC plaatste alleen een foto (bij `beste-thuisbatterij-met-stekker`) en geen artikel. Aan de beurt was onderwerp 6, `buurtbatterij`. De reden stond nergens op GitHub: een mislukte run schreef tot dan toe alleen naar het serverlog, en dat is vanuit een gesprek niet te lezen. Waarschijnlijke oorzaak (niet bewezen): te weinig leesbare bronnen. De officiële bronnen over dit onderwerp zijn vooral pdf-rapporten (Rijksoverheid, RVO, Enexis) en de robot leest geen pdf's; onder de vier bronnen stopt hij. De fotostap vlak ervoor werkte wel, dus de sleutel en de server deden het.
- Aangepast in `robot.py` op 9 december 2026 (gelijk in beide mappen): (1) een mislukte run of onverwachte fout komt met de reden in `logboek.txt` en wordt gepusht; sleutels worden uit de melding gehaald; (2) bij het zoeken vraagt de robot 8 tot 10 gewone webpagina's, slaat pdf's en andere downloads over en haalt adressen op tot er genoeg bronnen zijn (hooguit `max_bronnen`); (3) zijn het er dan nog minder dan vier, dan volgt één tweede zoekronde met andere adressen. Getest in een zandbak met nagebootste API en nagebootst internet (vier gevallen: vooral pdf's, te weinig bronnen, API-fout, gewone geslaagde run), niet met de echte API.
- Een onderwerp dat twee keer mislukt, slaat de robot daarna over (teller in `~/.artikelrobot-staat.json` op de server). `buurtbatterij` is op 9 december 2026 (avond) met de hand geschreven en geplaatst, dus de teller doet er niet meer toe.
- Aangepast in `robot.py` op 9 december 2026, avond (gelijk in beide mappen; geldt vanzelf, want `draai.sh` haalt eerst de nieuwste code op): (1) de robot leest nu ook pdf's (officiële rapporten staan vaak alleen als pdf online); `pypdf` installeert hij zelf in zijn venv als het ontbreekt, en `installeer.sh` neemt het mee; (2) mislukt een nieuw onderwerp (te weinig bronnen, keuring niet gehaald), dan probeert dezelfde run het volgende onderwerp, hooguit 3 (`onderwerpen_per_run` in `robot.json`, standaard 3). Elke mislukte poging staat in het logboek. Zo komt er op een schrijfdag altijd een artikel bij, tenzij drie onderwerpen achter elkaar mislukken. Lokaal getest met een nagemaakte pdf en drie onderwerpen.

## Privacy

- 7 december 2026 (avond, later): thema 1.0.4 en plugin 1.5.0 staan live (privé-adresbeveiliging, keuzehulpknop licht de keuzehulp op, plugin haalt foto's op en kent de advertentieplekken). 4 van de 7 artikelen hebben een foto; stekkerbatterij, salderingsregeling en thuisbatterij-met-stekker nog niet (de robot probeert het bij elke run).
- 7 december 2026 (avond): thema 1.0.3 in deze map valt nooit meer terug op het WordPress-beheerdersadres (dat is privé); `[ev_email]` toont alleen een adres op @energieverstand.nl, anders info@energieverstand.nl. Nog niet geüpload (niet ingelogd), maar de live site toont al info@energieverstand.nl; scan van alle pagina's, feeds en wp-json/users: geen privé-adres gevonden. Uploaden bij de volgende keer inloggen.

## Onbekend

- Wanneer Daisycon de media goedkeurt.
- De robot op de server, voor zover bekend: Hetzner-server ubuntu-4gb-fsn1-2, map `~/artikelrobot/energieverstand`, eigen sleutel `ANTHROPIC_API_KEY_ENERGIEVERSTAND` in `~/artikelrobot/.env`, cron (UTC) nieuw ma/wo/vr 11:22 en bijwerken zo 12:07, log in `~/artikelrobot/logs/energieverstand.log`. Laatste artikel door de robot: 7 december 2026. Vanaf hier niet te controleren: of de cron-regels er nog zo staan (`crontab -l | grep artikelrobot`) en of de eigen sleutel echt in `.env` staat (anders valt hij terug op de algemene `ANTHROPIC_API_KEY`; te zien in console.anthropic.com).

- 18 december 2026: de artikelen over AEG en Enphase bevatten zinnen over de werkwijze ('in deze run', 'geen productpagina's opgehaald'), omdat de robot bij merkonderwerpen alleen officiële sites mocht doorzoeken. Met de hand herschreven: AEG (Solarcube en Solarcube Pro, prijzen in de AEG-webshop op 18-12, Albert Heijn via SolarNRG, en de veiligheidswaarschuwing van de Consumentenbond van 30-11-2026) en Enphase (IQ Battery 5P, gegevens uit het productblad). Robot aangepast (ook bij proudkids en welkvakantiepark): zinnen over de werkwijze houden een artikel als concept tegen; ONDERWERPEN.md heeft bij merken een veld 'domeinen:' zodat de robot de eigen site van het merk mag gebruiken; zonder pagina van het merk geen merkartikel. REDACTIE.md en controle.md aangevuld.

- 20 december 2026: nieuw onderwerp vooraan in ONDERWERPEN.md: salderingsregeling-stopt (piek januari, met aanwijzing om 'per 1 januari 2027' te schrijven); de robot schrijft het bij de eerstvolgende run (ma 21-12). Geplande taak 'Energieverstand: saldering gestopt bijwerken' draait eenmalig op 1 januari 2027 om 9:17 en zet alle zinnen over het einde van de saldering om naar de huidige situatie, na controle bij de Rijksoverheid.
