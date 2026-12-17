# Aansluiten op de Publicatie API

Op deze pagina lees je wat er nodig is om een bronsysteem aan te sluiten op de Publicatie API. Hoe de API werkt en
waarom hij zo is opgezet, lees je in [De Publicatie API](../werking/publicatie-api.md).

## Certificaat aanvragen

Ieder bronsysteem (consumer) dat op de API aansluit, heeft voor de productieomgeving een eigen PKIoverheid
G1-certificaat nodig. Voor de acceptatieomgeving zorgen wij voor het certificaat.

Hoe je een PKIoverheid-certificaat aanvraagt, beschrijft Logius op
[PKIoverheidcertificaat aanvragen](https://www.logius.nl/onze-dienstverlening/toegang/pkioverheid/pkioverheidcertificaat-aanvragen).

Voor de meeste ministeries is SSC-ICT gemachtigd om PKIoverheid-certificaten aan te vragen, via het contract met
DigiCert. Vraag het certificaat aan in het Self Service Portaal van SSC-ICT met het formulier *Aanvragen/verlengen/intrekken
extern PKI servercertificaat*. Dit formulier is alleen beschikbaar voor medewerkers met de rol *change aanvrager* of
*regie medewerker*. Heb je geen van beide rollen, neem dan contact op met de ICT-coördinator van je afdeling.

Stuur ons de public key van het certificaat als `.pem`-bestand. Omdat het een public key is, kan dat per e-mail of via
Teams.

## Wat het platform controleert

Digikoppeling REST schrijft voor dat PKIoverheid-certificaten worden gebruikt voor authenticatie met mutual TLS (mTLS).
De API voldoet hieraan, zodat de communicatie tussen het bronsysteem en het platform beveiligd is. Om toegang te krijgen
tot de API moet de client tijdens de TLS-handshake een geldig PKIoverheid-certificaat aanbieden. Het platform controleert
het certificaat tegen het rootcertificaat 'Staat der Nederlanden' en controleert dat het certificaat niet is ingetrokken.
Daarnaast moeten de organisatie-identificatie in het certificaat bij de omgeving horen en moet de naam (common name) van
het bronsysteem zijn toegestaan.

## API-adres

Iedere [omgeving](../werking/omgevingen.md) heeft een eigen adres voor de API, bijvoorbeeld
`https://api.open.minvws.nl/api/publication/v1`. Het adres stemmen we af bij het aanvragen van de omgeving, zie
[Naam en domein](eigen-omgeving.md#naam-en-domein). Aan het adres herkent het platform bij welke omgeving een verzoek
hoort. Binnen een omgeving kunnen meerdere organisaties bestaan.

## Documentatie en testen

De OpenAPI-documentatie van de Publicatie API staat op {public}`api`.

Om de API te testen is er een [Bruno](https://www.usebruno.com/)-collectie beschikbaar in onze
[publieke repository](https://github.com/minvws/nl-rdo-woo-web/tree/main/docs/bruno-collection). Zie de
[README](https://github.com/minvws/nl-rdo-woo-web/tree/main/docs/bruno-collection/README.md) voor instructies.
