# Prefix, referentienummer en documentnummer

Iedere publicatie en ieder document op het platform heeft een vaste, unieke aanduiding. Deze aanduiding wordt onder
andere gebruikt in de URL op de publieke website.

## Prefix

Iedere [organisatie](organisatie-en-bestuursorgaan.md) heeft één vaste prefix, bijvoorbeeld `MINVWS`. De prefix wordt
vastgelegd bij het inrichten van de organisatie en automatisch gebruikt bij iedere nieuwe publicatie. Als gebruiker hoef
je dus geen prefix te kiezen.

Een prefix bestaat uit 5 tot 30 letters, cijfers en/of streepjes en wordt altijd in hoofdletters opgeslagen. Iedere
prefix komt op het platform maar één keer voor. Zodra een organisatie haar eerste publicatie heeft, kan de prefix niet
meer worden gewijzigd.

## Referentienummer

Het referentienummer vul je zelf in bij het aanmaken van een publicatie. Samen met de prefix vormt het de unieke
aanduiding van de publicatie: binnen een organisatie kan een referentienummer maar één keer voorkomen.

De prefix en het referentienummer worden gebruikt in de URL van de publicatie op de publieke website:
`/[informatiecategorie]/[prefix]/[referentienummer]`, bijvoorbeeld `/convenant/MINVWS/123456`. Zolang een
publicatie een concept is, kun je het referentienummer nog aanpassen. Na publicatie kan alleen een organisatiebeheerder
het nog wijzigen; daarmee verandert ook de URL van de publicatie. Zie [Overzicht van rollen](../naslag/rollen.md).

## Documentnummer en publicatiecontext

De documenten van een **Woo-besluit** hebben ieder een eigen documentnummer. Dit nummer bestaat uit de
**publicatiecontext** en het document-ID: `{publicatiecontext}-{document-ID}`.

- De **publicatiecontext** geeft aan binnen welke context een document wordt gepubliceerd, bijvoorbeeld `VWS-WOO-123-456`.
- Het **document-ID** is het kenmerk van het document zelf, bijvoorbeeld het ID uit Zylab.

Beide waarden komen uit het [productierapport](../naslag/productierapport.md). De combinatie moet uniek
zijn.
