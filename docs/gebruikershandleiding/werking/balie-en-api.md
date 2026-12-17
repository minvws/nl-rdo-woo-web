# Publiceren via de Balie of de API

Er zijn twee manieren om te publiceren op het Woo Publicatieplatform:

- **Via de Balie**: een gebruiker met de rol Publicatiebeheerder maakt de publicatie met de hand aan en doorloopt de
  stappen van de uploadstraat. Zie [Werken in de Balie](../balie/index.md).
- **Via de Publicatie API**: een bronsysteem van de organisatie, bijvoorbeeld een document- of zaaksysteem, levert de
  publicatie automatisch aan, zonder tussenkomst van de Balie. Zie [De Publicatie API](publicatie-api.md).

## Wat hetzelfde is

Beide manieren publiceren binnen een [organisatie](organisatie-en-bestuursorgaan.md), namens een bestuursorgaan dat aan
die organisatie is gekoppeld. Dezelfde [publicatietypes](publicatietypes.md) en dezelfde regels gelden, en de
publicatie ziet er op de publieke website hetzelfde uit. Publicaties die via de API zijn aangeleverd, staan ook in de
Balie tussen de publicaties van de organisatie.

## Wat anders is

- **Wie leidend is**: bij de API is het bronsysteem leidend. Het stuurt steeds de volledige publicatie, en wijzigingen
  worden daar gedaan en opnieuw aangeleverd.
- **Kenmerken**: het bronsysteem gebruikt zijn eigen kenmerken (external ID's) om publicaties en documenten aan te
  duiden. Het platform koppelt die aan zijn eigen kenmerken.
- **Toegang**: een bronsysteem logt niet in met een gebruikersaccount, maar maakt verbinding met een
  PKIoverheid-certificaat. Rollen uit de Balie gelden daarom niet voor de API.
