#!/usr/bin/env python3
"""Haalt de kale stroomprijs (day-ahead, biedzone Nederland) op en bewaart die per dag.

Bron: Bundesnetzagentur | SMARD.de, via api.energy-charts.info. De API noemt CC BY 4.0; SMARD zelf meldt dat de
licentie van groothandelsprijzen nog juridisch wordt onderzocht (zie STATUS.md). Altijd de bron vermelden.
Draait dagelijks via .github/workflows/stroomprijzen.yml. Alleen de standaardbibliotheek.

  python3 tools/prijzen/prijzen.py                 # gisteren, vandaag en morgen ophalen, laatste.json bijwerken
  python3 tools/prijzen/prijzen.py --vanaf 2025-10-01   # terugwerkend aanvullen vanaf een datum
  python3 tools/prijzen/prijzen.py --alleen-rekenen     # niets ophalen, alleen laatste.json opnieuw maken

Bestanden:
  prijzen/JJJJ/JJJJ-MM-DD.json   de prijzen van één dag (Nederlandse tijd), in euro per MWh zoals de bron ze geeft
  prijzen/laatste.json           wat de site toont: gisteren, vandaag, morgen, een reeks per dag en per maand
"""
import argparse, datetime as dt, json, pathlib, sys, time, urllib.error, urllib.request
from zoneinfo import ZoneInfo

ROOT = pathlib.Path(__file__).resolve().parent.parent.parent
MAP = ROOT / "prijzen"
NL = ZoneInfo("Europe/Amsterdam")
API = "https://api.energy-charts.info/price?bzn=NL&start={start}&end={eind}"
BRON = {"naam": "Bundesnetzagentur | SMARD.de", "via": "energy-charts.info"}

# Rekenaannames voor het voorbeeld 'één keer laden en ontladen per dag'.
BTW = 0.21
RENDEMENT = 0.85          # wat er overblijft van stroom die de batterij in en weer uit gaat
UREN = 3                  # laden in de goedkoopste 3 uur, daarna gebruiken in de duurste 3 uur
# Energiebelasting op stroom in cent per kWh, zonder btw (Belastingdienst; 2027: Belastingplan 2027).
ENERGIEBELASTING = {2025: 10.154, 2026: 9.161, 2027: 8.80}
REEKS_DAGEN = 400


def ophalen(start, eind):
    """Geeft een lijst (unix, euro per MWh) voor start t/m eind (datums), of None als de bron niet antwoordt.

    De bron staat maar een beperkt aantal verzoeken toe. Zegt hij 'te veel verzoeken', dan wachten we zo lang
    als hij vraagt (hooguit een paar minuten) en proberen het opnieuw; we gaan er niet omheen.
    """
    url = API.format(start=start.isoformat(), eind=eind.isoformat())
    for poging in range(4):
        wachten = 30 * (2 ** poging)
        try:
            verzoek = urllib.request.Request(url, headers={"User-Agent": "energieverstand.nl prijsarchief (info@energieverstand.nl)"})
            with urllib.request.urlopen(verzoek, timeout=90) as antwoord:
                gegevens = json.load(antwoord)
            tijden, prijzen = gegevens.get("unix_seconds") or [], gegevens.get("price") or []
            if len(tijden) != len(prijzen):
                raise ValueError("tijden en prijzen zijn niet even lang")
            if "MWh" not in str(gegevens.get("unit", "")):
                raise ValueError("onverwachte eenheid: %r" % gegevens.get("unit"))
            return [(int(t), float(p)) for t, p in zip(tijden, prijzen) if p is not None]
        except urllib.error.HTTPError as e:
            print("bron antwoordt met %s" % e.code, flush=True)
            try:
                wachten = max(wachten, min(300, int(e.headers.get("Retry-After", "0"))))
            except (TypeError, ValueError):
                pass
        except Exception as e:  # netwerk of een kapot antwoord
            print("ophalen lukte niet: %s" % e, flush=True)
        if poging < 3:
            time.sleep(wachten)
    return None


def per_dag(punten):
    """Verdeelt de punten over Nederlandse kalenderdagen."""
    dagen = {}
    for t, p in punten:
        if not (-600 <= p <= 5000):   # buiten de grenzen van de beurs: weglaten
            continue
        dag = dt.datetime.fromtimestamp(t, NL).date()
        dagen.setdefault(dag, {})[t] = p
    return dagen


def stap_van(tijden):
    verschillen = sorted(b - a for a, b in zip(tijden, tijden[1:]))
    return verschillen[len(verschillen) // 2] if verschillen else 3600


def volledig(tijden, dag):
    """Een dag is volledig als hij van middernacht tot middernacht loopt zonder gaten."""
    if len(tijden) < 20:
        return False
    stap = stap_van(tijden)
    begin = int(dt.datetime.combine(dag, dt.time(0), NL).timestamp())
    einde = int(dt.datetime.combine(dag + dt.timedelta(days=1), dt.time(0), NL).timestamp())
    return tijden[0] == begin and tijden[-1] == einde - stap and len(tijden) == (einde - begin) // stap


def bewaar_dag(dag, punten, nu):
    """Schrijft één dag weg. Een volledige dag wordt nooit vervangen door een onvolledige."""
    tijden = sorted(punten)
    if not volledig(tijden, dag):
        return False
    pad = MAP / str(dag.year) / (dag.isoformat() + ".json")
    nieuw = {
        "datum": dag.isoformat(), "eenheid": "EUR/MWh", "soort": "day-ahead, biedzone NL, zonder belasting en btw",
        "t0": tijden[0], "stap": stap_van(tijden), "prijzen": [round(punten[t], 2) for t in tijden],
        "bron": BRON, "opgehaald": nu,
    }
    if pad.exists():
        oud = json.loads(pad.read_text(encoding="utf-8"))
        if oud.get("prijzen") == nieuw["prijzen"] and oud.get("t0") == nieuw["t0"]:
            return False
    pad.parent.mkdir(parents=True, exist_ok=True)
    pad.write_text(json.dumps(nieuw, ensure_ascii=False, separators=(",", ":")) + "\n", encoding="utf-8")
    return True


def lees_dag(dag):
    pad = MAP / str(dag.year) / (dag.isoformat() + ".json")
    if not pad.exists():
        return None
    return json.loads(pad.read_text(encoding="utf-8"))


def klok(t):
    return dt.datetime.fromtimestamp(t, NL).strftime("%H:%M")


def beste_ronde(ct, stap):
    """Eén keer laden en daarna ontladen. Geeft (laag, hoog, grens, laad-indexen, ontlaad-indexen) of None.

    Laden in de goedkoopste UREN uur vóór een grens, ontladen in de duurste UREN uur erna; de grens die het
    grootste verschil geeft. laag en hoog zijn de gemiddelde kale prijzen (cent per kWh) in die uren.
    """
    k = max(1, round(UREN * 3600 / stap))
    n = len(ct)
    beste = None
    for grens in range(k, n - k + 1):
        voor = sorted(range(grens), key=lambda i: (ct[i], i))[:k]
        na = sorted(range(grens, n), key=lambda i: (-ct[i], i))[:k]
        laag = sum(ct[i] for i in voor) / k
        hoog = sum(ct[i] for i in na) / k
        if beste is None or hoog - laag / RENDEMENT > beste[1] - beste[0] / RENDEMENT + 1e-9:
            beste = (laag, hoog, grens, sorted(voor), sorted(na))
    return beste


def winst_per_kwh(laag, hoog, jaar):
    """Wat één kWh uit de batterij scheelt, in cent, met energiebelasting en btw.

    Je koopt 1/RENDEMENT kWh in de goedkope uren en hoeft 1 kWh niet te kopen in de dure uren.
    """
    eb = ENERGIEBELASTING.get(jaar, ENERGIEBELASTING[max(ENERGIEBELASTING)])
    duur = (hoog + eb) * (1 + BTW)
    goedkoop = (laag + eb) * (1 + BTW)
    return max(0.0, duur - goedkoop / RENDEMENT)


def dag_cijfers(d):
    """Alle cijfers van één dag, in cent per kWh (kale prijs, zonder belasting en btw)."""
    stap, t0 = int(d["stap"]), int(d["t0"])
    ct = [p / 10 for p in d["prijzen"]]
    n = len(ct)
    jaar = int(d["datum"][:4])
    laagste, hoogste = min(range(n), key=lambda i: ct[i]), max(range(n), key=lambda i: ct[i])
    uren = {}
    for i, p in enumerate(ct):
        uren.setdefault(dt.datetime.fromtimestamp(t0 + i * stap, NL).strftime("%H"), []).append(p)
    uit = {
        "datum": d["datum"], "stap": stap,
        "gem": round(sum(ct) / n, 2), "min": round(ct[laagste], 2), "max": round(ct[hoogste], 2),
        "min_om": klok(t0 + laagste * stap), "max_om": klok(t0 + hoogste * stap),
        "negatief_uren": round(sum(1 for p in ct if p < 0) * stap / 3600, 2),
        "uren": [[u, round(sum(v) / len(v), 2)] for u, v in sorted(uren.items())],
        "energiebelasting": ENERGIEBELASTING.get(jaar, ENERGIEBELASTING[max(ENERGIEBELASTING)]),
    }
    ronde = beste_ronde(ct, stap)
    if ronde:
        laag, hoog, _, voor, na = ronde
        uit.update({
            "laag": round(laag, 2), "hoog": round(hoog, 2),
            "laden_van": klok(t0 + voor[0] * stap), "laden_tot": klok(t0 + (voor[-1] + 1) * stap),
            "ontladen_van": klok(t0 + na[0] * stap), "ontladen_tot": klok(t0 + (na[-1] + 1) * stap),
            "winst": round(winst_per_kwh(laag, hoog, jaar), 2),
        })
    return uit


def maak_laatste(nu_dt):
    vandaag = nu_dt.astimezone(NL).date()
    dagen = {}
    for verschil in (-1, 0, 1):
        d = lees_dag(vandaag + dt.timedelta(days=verschil))
        if d:
            dagen[d["datum"]] = dag_cijfers(d)
    reeks, maanden = [], {}
    for terug in range(REEKS_DAGEN, -2, -1):
        dag = vandaag - dt.timedelta(days=terug)
        d = lees_dag(dag)
        if not d:
            continue
        c = dag_cijfers(d)
        reeks.append([c["datum"], c["gem"], c["min"], c["max"], c["negatief_uren"], c.get("winst", 0.0)])
        if dag <= vandaag:
            m = maanden.setdefault(c["datum"][:7], {"dagen": 0, "gem": 0.0, "winst": 0.0, "negatief_uren": 0.0, "hoogste": c["max"], "laagste": c["min"]})
            m["dagen"] += 1
            m["gem"] += c["gem"]
            m["winst"] += c.get("winst", 0.0)
            m["negatief_uren"] += c["negatief_uren"]
            m["hoogste"] = max(m["hoogste"], c["max"])
            m["laagste"] = min(m["laagste"], c["min"])
    lijst = []
    for maand in sorted(maanden)[-13:]:
        m = maanden[maand]
        lijst.append({
            "maand": maand, "dagen": m["dagen"], "gem": round(m["gem"] / m["dagen"], 2),
            "laagste": round(m["laagste"], 2), "hoogste": round(m["hoogste"], 2),
            "negatief_uren": round(m["negatief_uren"], 1),
            "winst_per_dag": round(m["winst"] / m["dagen"], 2), "winst_som": round(m["winst"], 1),
        })
    if not dagen and not reeks:
        return False   # nooit een leeg bestand wegschrijven
    laatste = {
        "bron": BRON,
        "aannames": {"rendement": RENDEMENT, "uren": UREN, "btw": BTW, "energiebelasting": {str(j): v for j, v in ENERGIEBELASTING.items()}},
        "dagen": dagen, "reeks": reeks, "maanden": lijst,
    }
    pad = MAP / "laatste.json"
    if pad.exists():
        oud = json.loads(pad.read_text(encoding="utf-8"))
        oud.pop("bijgewerkt", None)
        if oud == json.loads(json.dumps(laatste)):
            return False
    laatste = {"bijgewerkt": nu_dt.astimezone(NL).strftime("%Y-%m-%dT%H:%M:%S%z"), **laatste}
    MAP.mkdir(parents=True, exist_ok=True)
    pad.write_text(json.dumps(laatste, ensure_ascii=False, separators=(",", ":")) + "\n", encoding="utf-8")
    return True


def main():
    p = argparse.ArgumentParser()
    p.add_argument("--vanaf", help="terugwerkend aanvullen vanaf deze datum (JJJJ-MM-DD)")
    p.add_argument("--alleen-rekenen", action="store_true")
    a = p.parse_args()
    nu_dt = dt.datetime.now(dt.timezone.utc)
    nu = nu_dt.strftime("%Y-%m-%dT%H:%M:%SZ")
    vandaag = nu_dt.astimezone(NL).date()
    nieuw = 0
    if not a.alleen_rekenen:
        begin = dt.date.fromisoformat(a.vanaf) if a.vanaf else vandaag - dt.timedelta(days=7)
        eind = vandaag + dt.timedelta(days=1)
        if begin > eind or begin < dt.date(2015, 1, 1):
            raise SystemExit("ongeldige begindatum")
        blok = begin
        gelukt = True
        while blok <= eind:
            tot = min(blok + dt.timedelta(days=89), eind)
            # Een dag extra aan beide kanten: de bron rekent in een andere tijdzone dan wij.
            punten = ophalen(blok - dt.timedelta(days=1), tot + dt.timedelta(days=1))
            if punten is None:
                gelukt = False
                break
            for dag, waarden in sorted(per_dag(punten).items()):
                if blok <= dag <= tot and bewaar_dag(dag, waarden, nu):
                    nieuw += 1
            blok = tot + dt.timedelta(days=1)
            if blok <= eind:
                time.sleep(20)
        if not gelukt:
            print("de bron antwoordde niet; wat er al was blijft staan", flush=True)
            if not nieuw:
                maak_laatste(nu_dt)
                raise SystemExit(1)
    veranderd = maak_laatste(nu_dt)
    print("dagen nieuw of gewijzigd: %d; laatste.json %s" % (nieuw, "bijgewerkt" if veranderd else "ongewijzigd"))


if __name__ == "__main__":
    main()
