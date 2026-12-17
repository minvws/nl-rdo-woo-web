# De Publicatie API

Met de Publicatie API levert een bronsysteem van de organisatie, bijvoorbeeld een document- of zaaksysteem, publicaties
automatisch aan het Woo Publicatieplatform aan. De API is bedoeld voor bronsystemen van de organisatie, niet voor
burgers of andere externe partijen. Op deze pagina lees je hoe de API werkt en waarom hij zo is opgezet. Wat het verschil
is met publiceren via de Balie, lees je in [Publiceren via de Balie of de API](balie-en-api.md). Wat nodig is om een
bronsysteem aan te sluiten, lees je in [Aansluiten op de Publicatie API](../aansluiten/publicatie-api.md).

## Ontwerpprincipes

Bij het ontwerp van de API zijn we uitgegaan van de metafoor van een *printer*: het bronsysteem stuurt een publicatie naar
het platform, en het platform zorgt dat die openbaar wordt. De API is sindsdien uitgebreid, maar de belangrijkste
principes komen daar nog uit voort:

- **De volledige publicatie**: het bronsysteem stuurt steeds de volledige toestand van een publicatie (of 'dossier') met
  een PUT op de `dossierExternalId`. Bestaat de publicatie nog niet, dan wordt hij aangemaakt; anders wordt hij vervangen.
  Gedeeltelijke wijzigingen (PATCH) zijn niet mogelijk, omdat die tot inconsistente toestanden kunnen leiden. De
  bestanden zelf, zoals het hoofddocument, bijlagen en documenten, lever je apart aan via upload-endpoints. Zo zijn de
  metadata en de bestanden gescheiden.
- **De kenmerken van het bronsysteem zijn leidend**: het bronsysteem gebruikt zijn eigen kenmerken (external ID's) voor
  publicaties en documenten. Het platform koppelt die intern aan eigen ID's; die interne ID's zijn niet zichtbaar via de
  API.
- **Status opvragen in plaats van terugmelden**: het liefst hadden we het platform een signaal laten sturen over de status
  van de publicatie. Onze eerste belanghebbenden gaven echter aan dat hun systemen achter een firewall staan en geen
  inkomende verbindingen toestaan. Daarom zijn er geen webhooks; de status van een publicatie en van de geüploade
  bestanden vraag je op met een GET.
- **Beperkingen na publicatie**: zodra een publicatie niet meer in concept is, liggen een aantal gegevens vast, zoals het
  referentienummer en de publicatiedatum, en kunnen documenten en bijlagen niet meer worden weggelaten. Het bronsysteem
  moet dus rekening houden met de status van een publicatie. Zie
  [Herstellen van fouten](#herstellen-van-fouten).
- **Aparte endpoints voor handelingen**: wat niet als volledige toestand te versturen is, heeft een eigen endpoint. Zo
  trek je een document van een Woo-besluit in met een reden en een toelichting, en beheer je onderwerpen los van de
  publicaties.

Wij denken dat deze aanpak zorgt voor een eenvoudige en robuuste koppeling, die het bronsysteem zo min mogelijk belast.

## Herstellen van fouten

Een fout herstel je door de volledige publicatie opnieuw te sturen met een PUT op dezelfde `dossierExternalId`. Dat kan
ook nadat de publicatie is gepubliceerd. Zodra een publicatie geen concept meer is (gepland, preview of gepubliceerd),
gelden wel een aantal beperkingen:

- Het referentienummer (`dossierNumber`) kan niet meer worden gewijzigd.
- De publicatiedatum kan niet meer worden gewijzigd, en bij een Woo-besluit ook de previewdatum niet. Is de publicatie
  gepubliceerd, dan worden deze datums in het verzoek genegeerd.
- Bij een Woo-besluit kan het besluit (`decision`) niet meer worden gewijzigd.
- Bij de documenten van een Woo-besluit kunnen de publicatiecontext en het document-ID, en daarmee het documentnummer,
  niet meer worden gewijzigd.
- Documenten en bijlagen kunnen worden toegevoegd, maar niet worden weggelaten. Een document van een Woo-besluit trek
  je in via het aparte endpoint voor intrekken, met een reden en een toelichting.
- Het hoofddocument en de kennisgeving 'niet openbaar' kunnen alleen in een concept worden verwijderd.

Wordt een van deze regels overtreden, dan geeft de API een validatiefout.

## Documentnummer

Voor documenten in een Woo-besluit is `publicationContext` verplicht. Het platform stelt het documentnummer samen uit de
publicatiecontext en het document-ID, in de vorm `{publicationContext}-{documentId}`. Zie
[Prefix, referentienummer en documentnummer](../werking/prefix-en-referentienummer.md).

Het verouderde veld `matter` maakt geen deel uit van het contract van de Publicatie API. Verzoeken met `matter` worden
geweigerd; stuur dit veld dus niet mee.

## Een eigen API-adres per omgeving

De code van de API is voor alle [omgevingen](omgevingen.md) hetzelfde, maar iedere omgeving heeft een eigen adres. Aan
het adres herkent het platform bij welke omgeving een verzoek hoort. Het PKIoverheid-certificaat van het bronsysteem
moet bij die omgeving horen.

## Standaarden

De Nederlandse overheid verplicht dat software die zij ontwikkelt aan een aantal standaarden voldoet. Het Woo
Publicatieplatform wil hier, waar relevant, volledig aan voldoen. De belangrijkste standaard, en de basis voor het
ontwerp, is Digikoppeling (REST). Wie aan Digikoppeling voldoet, voldoet daarmee ook aan een groot aantal andere
standaarden. Daarnaast hebben we een flink aantal standaarden van de 'pas toe of leg uit'-lijst overgenomen.

- Verplicht HTTPS + mTLS, en HSTS
- DNSSEC
- OpenAPI Specificatie

Het platform behaalt een score van 100% ('Hall of Fame') op de websitetest van Internet.nl, die controleert of aan de
meest gangbare beveiligingsstandaarden wordt voldaan. Daarnaast gebruikt het platform de TOOI-standaarden voor het
benoemen van kernentiteiten zoals ministeries, zodat de uitwisseling tussen het bronsysteem en het platform eenduidig is.

### Uitzondering: Grote Berichten

Digikoppeling biedt ook een standaard voor het uitwisselen van grote bestanden tussen systemen, zodat de reguliere API
daar niet mee wordt belast. We hebben ervoor gekozen deze niet te gebruiken, om de volgende redenen:

- Meer complexiteit: Grote Berichten maakt het ontwerp en de implementatie van de API een stuk complexer, en daarmee
  lastiger in gebruik voor ontwikkelaars.
- Prestaties: het platform verwerkt grote bestanden al efficiënt via de bestaande HTTP-laag.
- Beperkte toegevoegde waarde: Grote Berichten is ontworpen als aanvulling op oudere verbindingen tussen platformen die
  niet op HTTP zijn gebaseerd.

Logius geeft aan dat Grote Berichten voor REST optioneel is en alleen moet worden geïmplementeerd als daar een duidelijke
behoefte aan is. Wij denken dat de huidige aanpak de juiste balans biedt tussen functionaliteit, eenvoud en prestaties.
De upload-endpoints verwerken grote bestanden met standaard HTTP-mechanismen. Wel hebben we één idee van Grote Berichten
overgenomen: ook bij ons zijn de metadata en de aanlevering van het bestand zelf gescheiden.
