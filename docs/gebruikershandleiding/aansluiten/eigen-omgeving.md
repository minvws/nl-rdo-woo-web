# Een eigen omgeving aanvragen

Een ministerie kan een eigen [omgeving](../werking/omgevingen.md) op het Woo Publicatieplatform krijgen, met een eigen
publieke website, een eigen Balie en een eigen adres voor de Publicatie API op het domein van het ministerie. Binnen die
omgeving kunnen daarna één of meer organisaties worden ingericht, zie [Organisatie inrichten](organisatie-inrichten.md).

Wij richten de omgeving in op acceptatie en op productie. Op acceptatie draait de omgeving op een domein van
iRealisatie; de DNS daarvoor regelen wij. Voor productie, op jullie eigen domein, hebben we van jullie de onderstaande
zaken nodig.

## Naam en domein

Voordat we beginnen, stemmen we de naam en het domein van de productieomgeving met jullie af:

| Gegeven          | Voorbeeld                                        |
|------------------|--------------------------------------------------|
| Volledige naam   | Ministerie van Volksgezondheid, Welzijn en Sport |
| Korte naam       | `minvws`                                         |
| Domein           | `minvws.nl`                                      |
| Publieke website | `open.minvws.nl`                                 |
| Balie            | `balie.open.minvws.nl`                           |
| Publicatie API   | `api.open.minvws.nl`                             |

De korte naam bestaat uit `min` en de officiële afkorting van het ministerie.

## Certificaten voor het domein

Voor de publieke website en de Balie vragen wij certificaten aan op jullie domein. Het aanvragen en verlengen gebeurt
automatisch via ACME. De Publicatie API gebruikt geen ACME-certificaat maar PKIoverheid, zie
[Toegang tot de Publicatie API](#toegang-tot-de-publicatie-api). Daarvoor hebben we een ACME-directory in DigiCert CertCentral nodig:

1. Controleer in DigiCert CertCentral dat het domein gevalideerd is.
2. Maak onder **Automation** > **ACME** een ACME-directory aan.
3. Stuur ons de directory-URL, de Key ID en de HMAC-sleutel. De HMAC-sleutel is geheim; we spreken af hoe je die
   veilig aanlevert.
4. Laat ons weten wie de DNS-validatie (het `_acme-challenge`-record) uitvoert.

Daarna regelen wij de aanvraag en de verlenging van de certificaten.

## DNS-records

Maak voor productie, voor de hostnamen die we samen hebben afgestemd, de volgende DNS-records aan. Het gaat om zes records op dezelfde
naam: drie A-records en drie AAAA-records.

| Type        | Waarde                          |
|-------------|---------------------------------|
| A (IPv4)    | `62.204.64.34`                  |
| A (IPv4)    | `62.204.64.35`                  |
| A (IPv4)    | `62.204.64.36`                  |
| AAAA (IPv6) | `2a00:d00:123:405:62:204:64:34` |
| AAAA (IPv6) | `2a00:d00:123:405:62:204:64:35` |
| AAAA (IPv6) | `2a00:d00:123:405:62:204:64:36` |

Laat ons weten zodra de records zijn aangemaakt.

## Toegang tot de Publicatie API

Willen jullie publiceren vanuit een bronsysteem, dan heeft ieder bronsysteem (consumer) voor de productieomgeving een
eigen PKIoverheid G1-certificaat nodig. Voor de acceptatieomgeving zorgen wij voor het certificaat. Hoe je het
certificaat aanvraagt, lees je in [Aansluiten op de Publicatie API](publicatie-api.md#certificaat-aanvragen).

## Wat we van jullie terug ontvangen

Stuur de gegevens per e-mail naar <woo-platform@irealisatie.nl>. Voor de HMAC-sleutel spreken we een veilige manier van
aanleveren af.

- De directory-URL, Key ID en HMAC-sleutel van de ACME-directory.
- Wie de DNS-validatie (`_acme-challenge`) uitvoert.
- Een bevestiging dat de DNS-records zijn aangemaakt.
- Als jullie de Publicatie API gebruiken: per bronsysteem de public key van het PKIoverheid-certificaat (`.pem`).

## Daarna

Staat de omgeving klaar, dan richten we de organisaties in, met voor iedere organisatie een eerste
organisatiebeheerder. Welke gegevens we daarvoor nodig hebben, lees je in
[Organisatie inrichten](organisatie-inrichten.md).

Daarna richten jullie de omgeving zelf verder in:

- De organisatiebeheerder geeft collega's toegang en maakt de onderwerpen aan, zie
  [Gebruikersbeheer](../balie/gebruikersbeheer/index.md) en [Onderwerpen](../balie/contentbeheer/onderwerpen.md).
- Een Contentbeheerder vult de vaste pagina's en teksten van de publieke website, zoals contact, privacy en
  toegankelijkheid, en de blokken op de homepage. Zie [Contentpagina's](../balie/contentbeheer/contentpaginas.md).
  Geef door wie Contentbeheerder wordt; die rol kennen wij toe.
