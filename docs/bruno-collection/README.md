# Bruno

Deze map bevat een Bruno collection die je in de gelijknamige open-source API testing tool [Bruno](https://www.usebruno.com/) kan importeren.

Om je Bruno omgeving voor te bereiden, doe het volgende:

1. [Download](https://www.usebruno.com/downloads), installeer en open Bruno.
2. Klik op het plusje linksboven en kies **Open collection**. Kies de bruno-collection map in de repo.
3. Als er rechtsboven een groen schildje met vinkje te zien is dan zit je in safe mode. Klik hierop en schakel de `developer mode` in waarna icoontje verandert naar `</>`. Dit is nodig voor de uitvoer van pre-request scripts.

## Init

Voordat je andere requests uitvoert, vul je met de map **Init** de variabelen voor de organisatie, afdeling en het onderwerp
waarmee je wilt werken:

1. In Bruno, selecteer rechtsboven de environment van je omgeving.
2. In Bruno, rechtermuisklik op de map Init en kies Run.
3. In de dialog, klik nogmaals op Run.

Dit vult de volgende variabelen:

- `organisationId`: de organisatie met naam `organisationName`, anders de eerste organisatie;
- `departmentId`: de afdeling met naam `departmentName`, anders de eerste afdeling;
- `subjectId`: het onderwerp met naam `subjectName`, anders het eerste onderwerp.

De variabelen `organisationName`, `departmentName` en `subjectName` zijn optioneel. Zet ze in je environment als je met
een specifiek object wilt werken. Zonder deze variabelen gebruikt Init het eerste object dat de API teruggeeft.

Heeft de organisatie nog geen onderwerpen, dan blijft `subjectId` leeg en worden publicaties zonder onderwerp aangemaakt.
Met **Subject > Create a subject** maak je een onderwerp aan; `subjectId` wordt dan automatisch gevuld.

Je bent nu klaar om Bruno requests uit te voeren.

## Lokaal

Kies rechtsboven de **Local - minvws** of **Local - minfin** environment en voer Init uit. Deze environments verwijzen naar de
E2E-testobjecten uit de fixtures.

## Test en Acceptatie

Om met de Test en Acceptatie te communiceren, doe dan het volgende:

1. Maak de file `docs/bruno-collection/.env` aan met de volgende inhoud:

   ```text
   DOMAIN_TEST_MINVWS=
   DOMAIN_TEST_MINFIN=
   DOMAIN_ACC_MINVWS=
   DOMAIN_ACC_MINFIN=
   DOMAIN_ACC_MINOCW=
   DOMAIN_ACC_MINIENW=
   ```

   Neem voor de waardes contact op met het team.
2. Plaats in `/certs/test` en/of `/certs/acc` de `.pem` en `.key` files van een instantie (bijvoorbeeld VWS of MinFin) van de omgeving. Neem voor deze files ook contact op met het team.
3. In Bruno, kies rechtsboven de environment, bijvoorbeeld **Test - minvws** of **Acc - minvws**, en voer Init uit.

Nu zullen alle queries naar het betreffende organisation en environment gaan.

## WooDecision-documenten

Bij het aanleveren of wijzigen van WooDecision-documenten is `publicationContext` verplicht. Het documentnummer wordt samengesteld
als `{publicationContext}-{documentId}`. Het veld `matter` hoort niet meer bij het API-contract en mag niet worden meegestuurd.
